<?php

namespace Webkul\MetaAds\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Throwable;
use Webkul\Contact\Contracts\Person;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Lead\Repositories\LeadRepository;
use Webkul\Lead\Repositories\PipelineRepository;
use Webkul\Lead\Repositories\SourceRepository;
use Webkul\Lead\Repositories\TypeRepository;
use Webkul\MetaAds\Models\MetaAdAccount;
use Webkul\MetaAds\Models\MetaAdForm;
use Webkul\MetaAds\Models\MetaAdLead;

class MetaLeadProcessor
{
    public function __construct(
        protected PersonRepository $personRepository,
        protected LeadRepository $leadRepository,
        protected PipelineRepository $pipelineRepository,
        protected SourceRepository $sourceRepository,
        protected TypeRepository $typeRepository,
        protected MetaLeadRouter $router,
    ) {}

    /**
     * Persist a Meta lead payload into CRM Person + Lead tables idempotently.
     *
     * @param  array<string, mixed>  $payload
     */
    public function processPayload(
        MetaAdAccount $account,
        array $payload,
        ?MetaAdForm $form = null,
        ?Carbon $now = null
    ): MetaAdLead {
        $leadgenId = (string) ($payload['id'] ?? $payload['leadgen_id'] ?? '');

        if ($leadgenId === '') {
            throw new \InvalidArgumentException('Meta lead payload is missing a leadgen id.');
        }

        $existing = MetaAdLead::query()->where('meta_leadgen_id', $leadgenId)->first();

        if ($existing && $existing->status === 'synced' && $existing->lead_id) {
            return $existing;
        }

        $formRawId = (string) ($payload['form_id'] ?? $form?->meta_form_id ?? '');
        $resolvedForm = $form ?? $this->resolveOrCreateForm($account, $formRawId);
        $current = $now ? $now->copy() : Carbon::now();

        $adLead = $existing ?? MetaAdLead::create([
            'meta_ad_account_id' => $account->id,
            'meta_ad_form_id' => $resolvedForm?->id,
            'meta_leadgen_id' => $leadgenId,
            'meta_form_raw_id' => $formRawId ?: null,
            'meta_ad_id' => $payload['ad_id'] ?? null,
            'meta_adset_id' => $payload['adset_id'] ?? null,
            'meta_campaign_id' => $payload['campaign_id'] ?? null,
            'raw_payload' => $payload,
            'status' => 'pending',
            'assignment_status' => 'pending',
            'meta_created_at' => isset($payload['created_time']) ? Carbon::parse($payload['created_time']) : null,
        ]);

        try {
            $answers = $this->flattenFieldData($payload['field_data'] ?? []);
            $mapped = $this->mapFields($answers, $resolvedForm?->field_mapping ?? []);
            $assignedUserId = $resolvedForm ? $this->router->assignNextRep($resolvedForm, $current) : null;

            $person = $this->findOrCreatePerson($mapped, $assignedUserId);

            Event::dispatch('lead.create.before');

            [$pipelineId, $stageId] = $this->resolvePipelineAndStage($resolvedForm);
            $sourceId = $this->resolveMetaAdsSourceId();
            $typeId = $resolvedForm?->lead_type_id ?: $this->typeRepository->first()?->id;

            $leadData = array_merge($mapped['leads'], [
                'entity_type' => 'leads',
                'title' => $mapped['leads']['title'] ?? $this->defaultLeadTitle($person, $resolvedForm),
                'description' => $this->buildLeadDescription($mapped['leads']['description'] ?? null, $answers, $payload, $resolvedForm),
                'lead_value' => $mapped['leads']['lead_value'] ?? 0,
                'status' => 1,
                'user_id' => $assignedUserId,
                'person_id' => $person->id,
                'lead_source_id' => $sourceId,
                'lead_type_id' => $typeId,
                'lead_pipeline_id' => $pipelineId,
                'lead_pipeline_stage_id' => $stageId,
            ]);

            $lead = $this->leadRepository->create($leadData);

            Event::dispatch('lead.create.after', $lead);

            $adLead->update([
                'meta_ad_account_id' => $account->id,
                'meta_ad_form_id' => $resolvedForm?->id,
                'meta_form_raw_id' => $formRawId ?: $adLead->meta_form_raw_id,
                'meta_ad_id' => $payload['ad_id'] ?? $adLead->meta_ad_id,
                'meta_adset_id' => $payload['adset_id'] ?? $adLead->meta_adset_id,
                'meta_campaign_id' => $payload['campaign_id'] ?? $adLead->meta_campaign_id,
                'lead_id' => $lead->id,
                'person_id' => $person->id,
                'assigned_user_id' => $assignedUserId,
                'raw_payload' => $payload,
                'status' => 'synced',
                'assignment_status' => $assignedUserId ? 'assigned' : 'queued',
                'error_message' => null,
                'synced_at' => $current,
                'queued_at' => $assignedUserId ? null : $current,
                'assigned_at' => $assignedUserId ? $current : null,
            ]);

            return $adLead->fresh();
        } catch (Throwable $e) {
            $adLead->update([
                'raw_payload' => $payload,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Flatten Meta's `[{name, values}]` field_data array into key => string pairs.
     *
     * @param  array<int, array<string, mixed>>  $fieldData
     * @return array<string, string>
     */
    public function flattenFieldData(array $fieldData): array
    {
        $answers = [];

        foreach ($fieldData as $entry) {
            $key = (string) ($entry['name'] ?? '');

            if ($key === '') {
                continue;
            }

            $values = $entry['values'] ?? [];
            $answers[$key] = is_array($values)
                ? trim(implode(', ', array_filter(array_map('strval', $values), fn ($v) => $v !== '')))
                : trim((string) $values);
        }

        return $answers;
    }

    /**
     * Map Meta answers into CRM `persons` and `leads` arrays using form overrides + standard defaults.
     *
     * @param  array<string, string>  $answers
     * @param  array<string, string>  $customMapping
     * @return array{persons: array<string, mixed>, leads: array<string, mixed>}
     */
    protected function mapFields(array $answers, array $customMapping): array
    {
        $defaultMapping = [
            'full_name' => 'persons.name',
            'email' => 'persons.emails',
            'work_email' => 'persons.emails',
            'phone_number' => 'persons.contact_numbers',
            'phone' => 'persons.contact_numbers',
            'job_title' => 'persons.job_title',
            'company_name' => 'persons.organization_name',
        ];

        $mapping = array_merge($defaultMapping, array_filter($customMapping));
        $persons = [];
        $leads = [];

        foreach ($answers as $metaKey => $value) {
            if ($value === '') {
                continue;
            }

            $target = $mapping[$metaKey] ?? null;

            if (! $target || ! str_contains($target, '.')) {
                continue;
            }

            [$entity, $field] = explode('.', $target, 2);

            if ($entity === 'persons') {
                $persons[$field] = $value;
            } elseif ($entity === 'leads') {
                $leads[$field] = $value;
            }
        }

        if (empty($persons['name'])) {
            $fullName = trim(($answers['first_name'] ?? '').' '.($answers['last_name'] ?? ''));
            $persons['name'] = $fullName !== '' ? $fullName : ($persons['emails'] ?? 'Meta Lead Contact');
        }

        return [
            'persons' => $persons,
            'leads' => $leads,
        ];
    }

    /**
     * Deduplicate an existing Person by exact email (case-insensitive) or phone, or create a new one.
     *
     * @param  array{persons: array<string, mixed>, leads: array<string, mixed>}  $mapped
     */
    protected function findOrCreatePerson(array $mapped, ?int $assignedUserId): Person
    {
        $personData = $mapped['persons'];
        $email = isset($personData['emails']) ? trim((string) $personData['emails']) : '';
        $phone = isset($personData['contact_numbers']) ? trim((string) $personData['contact_numbers']) : '';

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $needle = mb_strtolower($email);
            $existingByEmail = $this->personRepository
                ->getModel()
                ->whereRaw('LOWER(CAST(emails AS CHAR)) LIKE ?', ['%'.addcslashes($needle, '%_\\').'%'])
                ->get()
                ->first(fn ($person) => collect($person->emails)->contains(
                    fn ($item) => mb_strtolower(trim((string) ($item['value'] ?? ''))) === $needle
                ));

            if ($existingByEmail) {
                return $existingByEmail;
            }
        }

        $digits = preg_replace('/\D+/', '', $phone) ?: '';
        if (strlen($digits) >= 7) {
            $tail = substr($digits, -7);
            $existingByPhone = $this->personRepository
                ->getModel()
                ->whereRaw('CAST(contact_numbers AS CHAR) LIKE ?', ['%'.addcslashes($tail, '%_\\').'%'])
                ->get()
                ->first(fn ($person) => collect($person->contact_numbers)->contains(
                    fn ($item) => (preg_replace('/\D+/', '', (string) ($item['value'] ?? '')) ?: '') === $digits
                ));

            if ($existingByPhone) {
                return $existingByPhone;
            }
        }

        $createData = [
            'entity_type' => 'persons',
            'name' => $personData['name'],
            'emails' => $email !== '' ? [['value' => $email, 'label' => 'work']] : [],
            'contact_numbers' => $phone !== '' ? [['value' => $phone, 'label' => 'work']] : [],
            'user_id' => $assignedUserId,
        ];

        if (! empty($personData['job_title'])) {
            $createData['job_title'] = $personData['job_title'];
        }

        if (! empty($personData['organization_name'])) {
            $createData['organization_name'] = $personData['organization_name'];
        }

        return $this->personRepository->create($createData);
    }

    /**
     * Resolve or auto-register the MetaAdForm record for an incoming form_id.
     */
    protected function resolveOrCreateForm(MetaAdAccount $account, string $formRawId): ?MetaAdForm
    {
        if ($formRawId === '') {
            return null;
        }

        $pipeline = $this->pipelineRepository->getDefaultPipeline();
        $stage = $pipeline?->stages()->orderBy('sort_order')->first();

        return MetaAdForm::firstOrCreate(
            ['meta_form_id' => $formRawId],
            [
                'meta_ad_account_id' => $account->id,
                'name' => "Meta Form {$formRawId}",
                'status' => 'ACTIVE',
                'lead_pipeline_id' => $pipeline?->id,
                'lead_pipeline_stage_id' => $stage?->id,
                'lead_type_id' => $this->typeRepository->first()?->id,
                'assignment_start_time' => config('meta_ads.default_start_time', '09:30').':00',
                'assignment_end_time' => config('meta_ads.default_end_time', '19:00').':00',
                'is_active' => true,
            ]
        );
    }

    /**
     * Resolve target pipeline and opening stage IDs.
     *
     * @return array{0: ?int, 1: ?int}
     */
    protected function resolvePipelineAndStage(?MetaAdForm $form): array
    {
        $pipeline = $form?->lead_pipeline_id
            ? $this->pipelineRepository->find($form->lead_pipeline_id)
            : null;

        if (! $pipeline) {
            $pipeline = $this->pipelineRepository->getDefaultPipeline();
        }

        $stageId = $form?->lead_pipeline_stage_id
            ?: $pipeline?->stages()->orderBy('sort_order')->first()?->id;

        return [$pipeline?->id, $stageId];
    }

    /**
     * Find or create the "Meta Ads" entry in `lead_sources`.
     */
    protected function resolveMetaAdsSourceId(): ?int
    {
        $source = $this->sourceRepository
            ->getModel()
            ->whereRaw('LOWER(name) = ?', ['meta ads'])
            ->first();

        if ($source) {
            return $source->id;
        }

        $id = DB::table('lead_sources')->insertGetId([
            'name' => 'Meta Ads',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return (int) $id;
    }

    /**
     * Build a sensible default CRM lead title.
     */
    protected function defaultLeadTitle(Person $person, ?MetaAdForm $form): string
    {
        $formName = $form?->name ?: 'Meta Ads';

        return "{$person->name} — {$formName}";
    }

    /**
     * Format Meta campaign IDs and all submitted answers into the lead description.
     *
     * @param  array<string, string>  $answers
     * @param  array<string, mixed>  $payload
     */
    protected function buildLeadDescription(
        ?string $mappedDescription,
        array $answers,
        array $payload,
        ?MetaAdForm $form
    ): string {
        $lines = [];

        if ($mappedDescription) {
            $lines[] = $mappedDescription;
        }

        $metaInfo = array_filter([
            'Form' => $form?->name ?: ($payload['form_id'] ?? null),
            'Campaign ID' => $payload['campaign_id'] ?? null,
            'Ad Set ID' => $payload['adset_id'] ?? null,
            'Ad ID' => $payload['ad_id'] ?? null,
            'Leadgen ID' => $payload['id'] ?? $payload['leadgen_id'] ?? null,
        ]);

        if (! empty($metaInfo)) {
            $lines[] = 'Meta Ads Attribution: '.collect($metaInfo)
                ->map(fn ($v, $k) => "{$k}: {$v}")
                ->implode(' | ');
        }

        if (! empty($answers)) {
            $lines[] = "Form Responses:\n".collect($answers)
                ->map(fn ($v, $k) => "- {$k}: {$v}")
                ->implode("\n");
        }

        return implode("\n\n", $lines);
    }
}
