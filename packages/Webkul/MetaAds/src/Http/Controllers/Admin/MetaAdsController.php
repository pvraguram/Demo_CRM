<?php

namespace Webkul\MetaAds\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Lead\Repositories\PipelineRepository;
use Webkul\Lead\Repositories\TypeRepository;
use Webkul\MetaAds\DataGrids\MetaAdLeadDataGrid;
use Webkul\MetaAds\Models\MetaAdAccount;
use Webkul\MetaAds\Models\MetaAdForm;
use Webkul\MetaAds\Models\MetaAdLead;
use Webkul\MetaAds\Services\MetaGraphClient;
use Webkul\MetaAds\Services\MetaLeadProcessor;
use Webkul\MetaAds\Services\MetaLeadRouter;
use Webkul\User\Models\Group;
use Webkul\User\Models\User;

class MetaAdsController extends Controller
{
    public function __construct(
        protected MetaGraphClient $client,
        protected MetaLeadProcessor $processor,
        protected MetaLeadRouter $router,
        protected PipelineRepository $pipelineRepository,
        protected TypeRepository $typeRepository,
        protected AttributeRepository $attributeRepository,
    ) {}

    /**
     * Display Meta Ads configuration, forms, queue status, and sync logs.
     */
    public function index(): View|JsonResponse
    {
        if (request()->ajax()) {
            return datagrid(MetaAdLeadDataGrid::class)->process();
        }

        return view('meta_ads::admin.index', [
            'accounts' => MetaAdAccount::query()->withCount('forms')->orderByDesc('id')->get(),
            'forms' => MetaAdForm::query()->with(['account', 'pipeline', 'stage', 'routingGroup'])->orderByDesc('id')->get(),
            'queuedCount' => MetaAdLead::query()->where('status', 'synced')->where('assignment_status', 'queued')->count(),
            'failedCount' => MetaAdLead::query()->where('status', 'failed')->count(),
            'syncedCount' => MetaAdLead::query()->where('status', 'synced')->count(),
            'webhookUrl' => url('/api/webhooks/meta-ads'),
        ]);
    }

    /**
     * Store a new Meta Page / System User connection.
     */
    public function storeAccount(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'page_id' => 'required|string|max:100|unique:meta_ad_accounts,page_id',
            'app_id' => 'required|string|max:100',
            'app_secret' => 'required|string|max:255',
            'access_token' => 'required|string',
            'verify_token' => 'nullable|string|max:150',
        ]);

        MetaAdAccount::create([
            'name' => $validated['name'],
            'page_id' => trim($validated['page_id']),
            'app_id' => trim($validated['app_id']),
            'app_secret' => trim($validated['app_secret']),
            'access_token' => trim($validated['access_token']),
            'verify_token' => filled($validated['verify_token'] ?? null)
                ? trim((string) $validated['verify_token'])
                : Str::random(32),
            'is_active' => true,
            'user_id' => auth()->guard('user')->id(),
        ]);

        return back()->with('success', trans('meta_ads::app.admin.accounts.create-success'));
    }

    /**
     * Verify a Meta Page token against the Graph API.
     */
    public function testAccount(int $id): RedirectResponse
    {
        $account = MetaAdAccount::findOrFail($id);

        try {
            $data = $this->client->verifyPageConnection($account);

            $account->update([
                'page_name' => $data['name'] ?? $account->page_name,
                'last_verified_at' => Carbon::now(),
            ]);

            return back()->with('success', trans('meta_ads::app.admin.accounts.verify-success', [
                'page' => $data['name'] ?? $account->page_id,
            ]));
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Subscribe the Meta Page to `leadgen` webhooks via Graph API.
     */
    public function subscribeAccount(int $id): RedirectResponse
    {
        $account = MetaAdAccount::findOrFail($id);

        try {
            $this->client->subscribePageToLeadgen($account);

            $account->update(['subscribed_at' => Carbon::now()]);

            return back()->with('success', trans('meta_ads::app.admin.accounts.subscribe-success'));
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Import Lead Ad Instant Forms from the connected Meta Page.
     */
    public function syncForms(int $id): RedirectResponse
    {
        $account = MetaAdAccount::findOrFail($id);
        $defaultPipeline = $this->pipelineRepository->getDefaultPipeline();
        $defaultStage = $defaultPipeline?->stages()->orderBy('sort_order')->first();
        $defaultType = $this->typeRepository->first();

        try {
            $forms = $this->client->fetchPageForms($account);

            foreach ($forms as $remoteForm) {
                $formId = (string) ($remoteForm['id'] ?? '');
                if ($formId === '') {
                    continue;
                }

                $existing = MetaAdForm::query()->where('meta_form_id', $formId)->first();

                if ($existing) {
                    $existing->update([
                        'name' => $remoteForm['name'] ?? $existing->name,
                        'status' => $remoteForm['status'] ?? $existing->status,
                        'questions' => $remoteForm['questions'] ?? $existing->questions,
                    ]);
                } else {
                    MetaAdForm::create([
                        'meta_ad_account_id' => $account->id,
                        'meta_form_id' => $formId,
                        'name' => $remoteForm['name'] ?? "Meta Form {$formId}",
                        'status' => $remoteForm['status'] ?? 'ACTIVE',
                        'questions' => $remoteForm['questions'] ?? [],
                        'lead_pipeline_id' => $defaultPipeline?->id,
                        'lead_pipeline_stage_id' => $defaultStage?->id,
                        'lead_type_id' => $defaultType?->id,
                        'assignment_start_time' => config('meta_ads.default_start_time', '09:30').':00',
                        'assignment_end_time' => config('meta_ads.default_end_time', '19:00').':00',
                        'is_active' => true,
                    ]);
                }
            }

            return back()->with('success', trans('meta_ads::app.admin.forms.sync-success', ['count' => count($forms)]));
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Delete a Meta Page connection.
     */
    public function destroyAccount(int $id): RedirectResponse
    {
        MetaAdAccount::findOrFail($id)->delete();

        return back()->with('success', trans('meta_ads::app.admin.accounts.delete-success'));
    }

    /**
     * Show field mapping and round-robin routing configuration for a Meta form.
     */
    public function editForm(int $id): View
    {
        $form = MetaAdForm::with(['account', 'pipeline.stages'])->findOrFail($id);

        $personAttributes = $this->attributeRepository->where('entity_type', 'persons')->get();
        $leadAttributes = $this->attributeRepository->where('entity_type', 'leads')->get();

        $crmFields = [];
        foreach ($personAttributes as $attr) {
            $crmFields["persons.{$attr->code}"] = "Person: {$attr->name}";
        }
        $crmFields['persons.organization_name'] = 'Person: Organization Name';
        foreach ($leadAttributes as $attr) {
            if (! in_array($attr->code, ['user_id', 'lead_pipeline_id', 'lead_pipeline_stage_id', 'lead_source_id', 'lead_type_id'], true)) {
                $crmFields["leads.{$attr->code}"] = "Lead: {$attr->name}";
            }
        }

        return view('meta_ads::admin.forms.edit', [
            'form' => $form,
            'pipelines' => $this->pipelineRepository->with('stages')->all(),
            'leadTypes' => $this->typeRepository->all(),
            'groups' => Group::query()->orderBy('name')->get(),
            'users' => User::query()->where('status', 1)->orderBy('name')->get(),
            'crmFields' => $crmFields,
        ]);
    }

    /**
     * Update field mapping, pipeline, and round-robin schedule for a Meta form.
     */
    public function updateForm(Request $request, int $id): RedirectResponse
    {
        $form = MetaAdForm::findOrFail($id);

        $validated = $request->validate([
            'lead_pipeline_id' => 'required|exists:lead_pipelines,id',
            'lead_pipeline_stage_id' => 'required|exists:lead_pipeline_stages,id',
            'lead_type_id' => 'nullable|exists:lead_types,id',
            'routing_group_id' => 'nullable|exists:groups,id',
            'eligible_user_ids' => 'nullable|array',
            'eligible_user_ids.*' => 'integer|exists:users,id',
            'assignment_start_time' => 'required|date_format:H:i',
            'assignment_end_time' => 'required|date_format:H:i',
            'field_mapping' => 'nullable|array',
            'is_active' => 'nullable|boolean',
        ]);

        $form->update([
            'lead_pipeline_id' => (int) $validated['lead_pipeline_id'],
            'lead_pipeline_stage_id' => (int) $validated['lead_pipeline_stage_id'],
            'lead_type_id' => $validated['lead_type_id'] ?: null,
            'routing_group_id' => $validated['routing_group_id'] ?: null,
            'eligible_user_ids' => array_values(array_map('intval', $validated['eligible_user_ids'] ?? [])),
            'assignment_start_time' => $validated['assignment_start_time'].':00',
            'assignment_end_time' => $validated['assignment_end_time'].':00',
            'field_mapping' => array_filter($validated['field_mapping'] ?? []),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.settings.meta_ads.index')
            ->with('success', trans('meta_ads::app.admin.forms.update-success'));
    }

    /**
     * Manually backfill leads for a single Meta form via Graph API.
     */
    public function syncFormLeads(int $id): RedirectResponse
    {
        $form = MetaAdForm::with('account')->findOrFail($id);

        try {
            $leads = $this->client->fetchFormLeads($form->account, $form->meta_form_id, $form->last_synced_at);

            foreach ($leads as $payload) {
                $this->processor->processPayload($form->account, $payload, $form);
            }

            $form->update(['last_synced_at' => Carbon::now()]);

            return back()->with('success', trans('meta_ads::app.admin.leads.sync-success', ['count' => count($leads)]));
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Flush queued overnight/offline leads across active checked-in reps.
     */
    public function assignQueued(): RedirectResponse
    {
        $assigned = $this->router->assignQueuedLeads();

        return back()->with('success', trans('meta_ads::app.admin.leads.assign-queued-success', ['count' => $assigned]));
    }

    /**
     * Retry syncing a failed Meta lead record.
     */
    public function retryLead(int $id): JsonResponse|RedirectResponse
    {
        $adLead = MetaAdLead::with(['account', 'form'])->findOrFail($id);

        try {
            $payload = $adLead->raw_payload ?? [];

            if (empty($payload['field_data']) && $adLead->account) {
                $payload = $this->client->fetchLead($adLead->account, $adLead->meta_leadgen_id);
            }

            if ($adLead->account && ! empty($payload)) {
                $this->processor->processPayload($adLead->account, $payload, $adLead->form);
            }

            $message = trans('meta_ads::app.admin.leads.retry-success');

            return request()->ajax()
                ? response()->json(['message' => $message])
                : back()->with('success', $message);
        } catch (Throwable $e) {
            return request()->ajax()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->with('error', $e->getMessage());
        }
    }
}
