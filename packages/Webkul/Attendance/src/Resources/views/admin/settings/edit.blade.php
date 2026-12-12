<x-admin::layouts>
    <x-slot:title>@lang('attendance::app.admin.settings.title')</x-slot>

    <div class="flex flex-col gap-4">
        <div class="box-shadow rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <h1 class="text-xl font-bold text-gray-800 dark:text-white">@lang('attendance::app.admin.settings.title')</h1>
        </div>

        <form method="POST" action="{{ route('admin.attendance.settings.update') }}" class="box-shadow rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            @csrf
            @method('PUT')

            <p class="mb-4 text-sm text-gray-600 dark:text-gray-300">
                @lang('attendance::app.admin.settings.timezone', ['timezone' => config('app.timezone')])
            </p>

            <div class="grid gap-4 md:grid-cols-2">
                @foreach ([
                    'late_cutoff_time' => ['late-cutoff', $cutoff],
                    'reminder_notification_time' => ['reminder-time', $reminderTime],
                ] as $name => [$label, $value])
                    <x-admin::form.control-group>
                        <x-admin::form.control-group.label :for="$name" class="required">
                            @lang('attendance::app.admin.settings.'.$label)
                        </x-admin::form.control-group.label>

                        <input
                            type="time"
                            id="{{ $name }}"
                            name="{{ $name }}"
                            value="{{ is_string(old($name)) ? old($name) : substr($value, 0, 5) }}"
                            required
                            class="w-full rounded border border-gray-300 px-2.5 py-2 text-sm text-gray-800 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300"
                        >

                        @error($name)
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </x-admin::form.control-group>
                @endforeach
            </div>

            <button type="submit" class="primary-button">@lang('attendance::app.admin.settings.save-btn')</button>
        </form>
    </div>
</x-admin::layouts>
