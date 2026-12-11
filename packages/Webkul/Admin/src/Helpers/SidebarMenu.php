<?php

namespace Webkul\Admin\Helpers;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SidebarMenu
{
    /**
     * Return per-menu-key badge counts for the sidebar and hover flyouts.
     *
     * @return array<string, int>
     */
    public function badges(): array
    {
        $badges = [];

        if (! auth()->guard('user')->check()) {
            return $badges;
        }

        if (bouncer()->hasPermission('mail')) {
            $badges = array_merge($badges, $this->mailBadges());
        }

        if (bouncer()->hasPermission('attendance.approvals')) {
            $pendingCount = $this->pendingAttendanceCount();

            if ($pendingCount > 0) {
                $badges['attendance'] = $pendingCount;
                $badges['attendance.approvals'] = $pendingCount;
            }
        }

        return $badges;
    }

    /**
     * Compute unread inbox and draft counts respecting user data scope.
     *
     * @return array<string, int>
     */
    protected function mailBadges(): array
    {
        try {
            if (! Schema::hasTable('emails')) {
                return [];
            }

            $badges = [];

            if (bouncer()->hasPermission('mail.inbox')) {
                $unreadInbox = $this->scopedEmailQuery('inbox')
                    ->where('emails.is_read', 0)
                    ->count();

                if ($unreadInbox > 0) {
                    $badges['mail'] = $unreadInbox;
                    $badges['mail.inbox'] = $unreadInbox;
                }
            }

            if (bouncer()->hasPermission('mail.draft')) {
                $drafts = $this->scopedEmailQuery('draft')->count();

                if ($drafts > 0) {
                    $badges['mail.draft'] = $drafts;
                }
            }

            return $badges;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Build a folder-scoped root-email query mirroring EmailDataGrid authorization.
     */
    protected function scopedEmailQuery(string $folder): Builder
    {
        $query = DB::table('emails')
            ->where('folders', 'like', '%"'.$folder.'"%')
            ->whereNull('parent_id');

        $userIds = bouncer()->getAuthorizedUserIds();

        if ($userIds !== null) {
            foreach (['leads' => 'lead_id', 'persons' => 'person_id'] as $table => $column) {
                $query->whereNotExists(function ($subQuery) use ($table, $column, $userIds) {
                    $subQuery->select(DB::raw(1))
                        ->from($table)
                        ->whereColumn($table.'.id', 'emails.'.$column)
                        ->where(fn ($owner) => $owner
                            ->whereNull($table.'.user_id')
                            ->orWhereNotIn($table.'.user_id', $userIds));
                });
            }
        }

        return $query;
    }

    /**
     * Count pending employee attendance records awaiting admin approval.
     */
    protected function pendingAttendanceCount(): int
    {
        try {
            if (! Schema::hasTable('attendances')) {
                return 0;
            }

            return (int) DB::table('attendances')
                ->where('approval_status', 'pending')
                ->count();
        } catch (Throwable) {
            return 0;
        }
    }
}
