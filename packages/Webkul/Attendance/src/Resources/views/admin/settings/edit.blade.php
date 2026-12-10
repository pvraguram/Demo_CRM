<x-admin::layouts>
    <x-slot:title>
        @lang('attendance::app.admin.settings.title')
    </x-slot>

    <div class="flex flex-col gap-4">
        <p class="text-xl font-bold dark:text-white">
            @lang('attendance::app.admin.settings.title')
        </p>

        <form method="POST" action="{{ route('admin.attendance.settings.update') }}" class="flex flex-col gap-4">
            @csrf
            @method('PUT')

            <x-admin::form.control-group>
                <x-admin::form.control-group.label class="required">
                    @lang('attendance::app.admin.settings.late-cutoff')
                </x-admin::form.control-group.label>

                <x-admin::form.control-group.control
                    type="time"
                    id="late_cutoff_time"
                    name="late_cutoff_time"
                    rules="required"
                    :value="substr($cutoff, 0, 5)"
                    :label="trans('attendance::app.admin.settings.late-cutoff')"
                />

                <x-admin::form.control-group.error control-name="late_cutoff_time" />
            </x-admin::form.control-group>

            <x-admin::form.control-group>
                <x-admin::form.control-group.label class="required">
                    @lang('attendance::app.admin.settings.reminder-time')
                </x-admin::form.control-group.label>

                <x-admin::form.control-group.control
                    type="time"
                    id="reminder_notification_time"
                    name="reminder_notification_time"
                    rules="required"
                    :value="substr($reminderTime, 0, 5)"
                    :label="trans('attendance::app.admin.settings.reminder-time')"
                />

                <x-admin::form.control-group.error control-name="reminder_notification_time" />
            </x-admin::form.control-group>

            <div>
                <button type="submit" class="primary-button">
                    @lang('attendance::app.admin.settings.save-btn')
                </button>
            </div>
        </form>
    </div>
</x-admin::layouts>
