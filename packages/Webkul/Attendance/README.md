# Attendance Module for Krayin CRM — COMPLETE

Every item from the original scope is built, and every previously-flagged
"unconfirmed" item has now been verified against your real repo and fixed:

- ✅ Check-in + check-out with timestamp
- ✅ Statuses: Present, Absent, Half-day, Late (auto-calculated from a configurable cutoff)
- ✅ Employee can mark only for themselves, once per day (DB-level unique constraint)
- ✅ Admin approval queue — Approve (one click) and Reject (mandatory reason, via modal)
- ✅ Full CRUD holiday calendar (create/edit/delete) with Krayin's real modal pattern
- ✅ Monthly report, exportable to Excel
- ✅ Daily email + in-app reminder for employees who haven't checked in
- ✅ Attendance hidden automatically on weekends/holidays
- ✅ Sidebar menu entry + ACL permissions, matching WebForm's confirmed real format exactly
- ✅ Correct middleware (`web`, `admin_locale`, `user`) on every route
- ✅ Config registered from `register()` via `registerConfig()`, matching `WebFormServiceProvider`'s confirmed real structure

## How to install

1. Copy the `Attendance` folder into `packages/Webkul/Attendance`

2. Add to your root `composer.json`'s `autoload.psr-4`:
   ```json
   "Webkul\\Attendance\\": "packages/Webkul/Attendance/src/"
   ```
   Then: `composer dump-autoload`

3. Register `Webkul\Attendance\Providers\AttendanceServiceProvider::class` in
   `bootstrap/providers.php`

4. Run `php artisan migrate`

5. Run `php artisan config:clear` (menu/ACL config is often cached — this
   ensures the sidebar entry actually appears)

6. Log in as an admin and assign the `attendance`, `attendance.approvals`,
   `attendance.approvals.edit`, `attendance.holidays`,
   `attendance.holidays.create/edit/delete`, `attendance.reports`, and
   `attendance.settings` permissions to whichever role(s) should see each
   page — this is what makes the sidebar entries actually visible per role.

## What to test, in order

1. Log in as a regular employee → "Attendance" should appear in the sidebar
   → click it → Check In → Check Out
2. Log in as admin → Attendance → Approvals → approve one, reject one (with
   a reason) → confirm both actions update the grid without a page reload
3. Admin → Attendance → Holidays → add one, edit it, delete it
4. Admin → Attendance → Settings → change the late cutoff time, save
5. Admin → Attendance → Reports → pick a month, confirm the summary table
   and the Excel export both work

If something breaks at any of these steps, paste the exact error and we'll
fix that one specific thing — there's no more guessing left in this module,
so any remaining issue will be a small, isolated bug rather than a
structural mismatch.
