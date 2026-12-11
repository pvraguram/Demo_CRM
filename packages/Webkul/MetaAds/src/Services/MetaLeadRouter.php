<?php

namespace Webkul\MetaAds\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Webkul\Attendance\Models\Attendance;
use Webkul\Attendance\Models\CompanyHoliday;
use Webkul\MetaAds\Models\MetaAdForm;
use Webkul\MetaAds\Models\MetaAdLead;
use Webkul\User\Models\User;

class MetaLeadRouter
{
    /**
     * Determine whether the current moment falls within the form's daytime routing window.
     */
    public function isWithinDaytimeWindow(MetaAdForm $form, ?Carbon $now = null): bool
    {
        $current = $this->inAppTimezone($now);

        if (CompanyHoliday::isHoliday($current)) {
            return false;
        }

        $currentTime = $current->format('H:i:s');
        $startTime = $this->normalizeTime($form->assignment_start_time ?: config('meta_ads.default_start_time', '09:30'));
        $endTime = $this->normalizeTime($form->assignment_end_time ?: config('meta_ads.default_end_time', '19:00'));

        return $currentTime >= $startTime && $currentTime <= $endTime;
    }

    /**
     * Return sorted IDs of active sales reps who are checked in today and not checked out or absent.
     *
     * @return array<int, int>
     */
    public function eligibleCheckedInRepIds(MetaAdForm $form, ?Carbon $now = null): array
    {
        $current = $this->inAppTimezone($now);

        $candidateQuery = User::query()->where('status', 1);

        $explicitIds = array_values(array_filter(array_map('intval', $form->eligible_user_ids ?? [])));

        if (! empty($explicitIds)) {
            $candidateQuery->whereIn('id', $explicitIds);
        } elseif ($form->routing_group_id) {
            $candidateQuery->whereHas('groups', fn ($query) => $query->where('groups.id', $form->routing_group_id));
        }

        $candidateIds = $candidateQuery->pluck('id')->all();

        if (empty($candidateIds)) {
            return [];
        }

        $checkedInIds = Attendance::query()
            ->whereIn('user_id', $candidateIds)
            ->whereDate('date', $current->toDateString())
            ->whereNotNull('check_in_time')
            ->whereNull('check_out_time')
            ->whereIn('status', ['present', 'late', 'half_day'])
            ->orderBy('user_id')
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        sort($checkedInIds);

        return $checkedInIds;
    }

    /**
     * Select the next active checked-in rep via round-robin, or null when leads should queue.
     */
    public function assignNextRep(MetaAdForm $form, ?Carbon $now = null): ?int
    {
        $current = $this->inAppTimezone($now);

        if (! $this->isWithinDaytimeWindow($form, $current)) {
            return null;
        }

        $eligibleIds = $this->eligibleCheckedInRepIds($form, $current);

        if (empty($eligibleIds)) {
            return null;
        }

        return DB::transaction(function () use ($form, $eligibleIds): int {
            $lockedForm = MetaAdForm::query()->whereKey($form->id)->lockForUpdate()->firstOrFail();

            $cursor = (int) ($lockedForm->last_assigned_user_id ?? 0);
            $nextRepId = null;

            foreach ($eligibleIds as $repId) {
                if ($repId > $cursor) {
                    $nextRepId = $repId;

                    break;
                }
            }

            if ($nextRepId === null) {
                $nextRepId = $eligibleIds[0];
            }

            $lockedForm->update(['last_assigned_user_id' => $nextRepId]);
            $form->last_assigned_user_id = $nextRepId;

            return $nextRepId;
        });
    }

    /**
     * Drain queued overnight/offline Meta leads oldest-first across checked-in daytime reps.
     */
    public function assignQueuedLeads(?MetaAdForm $onlyForm = null, ?Carbon $now = null): int
    {
        $current = $this->inAppTimezone($now);

        $query = MetaAdLead::query()
            ->with(['form', 'lead', 'person'])
            ->where('status', 'synced')
            ->where('assignment_status', 'queued')
            ->orderBy('queued_at')
            ->orderBy('id');

        if ($onlyForm) {
            $query->where('meta_ad_form_id', $onlyForm->id);
        }

        $assignedCount = 0;

        foreach ($query->get() as $adLead) {
            $form = $onlyForm ?? $adLead->form;

            if (! $form || ! $form->is_active) {
                continue;
            }

            $repId = $this->assignNextRep($form, $current);

            if (! $repId) {
                continue;
            }

            DB::transaction(function () use ($adLead, $repId, $current): void {
                if ($adLead->lead) {
                    $adLead->lead->update(['user_id' => $repId]);
                }

                if ($adLead->person && $adLead->person->user_id === null) {
                    $adLead->person->update(['user_id' => $repId]);
                }

                $adLead->update([
                    'assigned_user_id' => $repId,
                    'assignment_status' => 'assigned',
                    'assigned_at' => $current,
                ]);
            });

            if ($adLead->lead) {
                Event::dispatch('lead.update.after', $adLead->lead->fresh());
            }

            $assignedCount++;
        }

        return $assignedCount;
    }

    /**
     * Convert a Carbon timestamp (or now) into the configured application timezone.
     */
    protected function inAppTimezone(?Carbon $now): Carbon
    {
        $timezone = config('app.timezone', 'Asia/Kolkata');

        return ($now ? $now->copy() : Carbon::now())->timezone($timezone);
    }

    /**
     * Normalize `HH:MM` or `HH:MM:SS` strings to `H:i:s`.
     */
    protected function normalizeTime(string $time): string
    {
        return strlen($time) === 5 ? $time.':00' : $time;
    }
}
