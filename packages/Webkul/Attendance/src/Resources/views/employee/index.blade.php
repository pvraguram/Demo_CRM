<x-admin::layouts>
    <x-slot:title>
        @lang('attendance::app.employee.index.title')
    </x-slot>

    <div class="flex flex-col gap-4">
        <p class="text-xl font-bold dark:text-white">
            @lang('attendance::app.employee.index.title')
        </p>

        @if (session('success'))
            <div class="rounded border border-green-300 bg-green-50 px-4 py-2 text-sm text-green-700 dark:border-green-800 dark:bg-green-900/20 dark:text-green-400">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded border border-red-300 bg-red-50 px-4 py-2 text-sm text-red-700 dark:border-red-800 dark:bg-red-900/20 dark:text-red-400">
                {{ session('error') }}
            </div>
        @endif

        <div class="rounded border p-6 dark:border-gray-800">
            @if ($isHoliday || $isWeekend)
                <p class="dark:text-white">@lang('attendance::app.employee.index.holiday-message')</p>
            @else
                @if (! $todayAttendance)
                    <form method="POST" action="{{ route('attendance.check-in') }}">
                        @csrf
                        <button type="submit" class="primary-button">
                            @lang('attendance::app.employee.index.check-in-btn')
                        </button>
                    </form>
                @elseif (! $todayAttendance->check_out_time)
                    <p class="mb-3 dark:text-white">
                        @lang('attendance::app.employee.index.checked-in-at', ['time' => $todayAttendance->check_in_time->format('h:i A')])
                        @if ($todayAttendance->is_late)
                            <span class="ml-1 rounded bg-yellow-100 px-2 py-0.5 text-xs text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300">
                                @lang('attendance::app.employee.index.late-badge')
                            </span>
                        @endif
                    </p>
                    <form method="POST" action="{{ route('attendance.check-out') }}">
                        @csrf
                        <button type="submit" class="rounded border px-4 py-2 text-sm dark:border-gray-700 dark:text-white">
                            @lang('attendance::app.employee.index.check-out-btn')
                        </button>
                    </form>
                @else
                    <p class="dark:text-white">
                        {{ $todayAttendance->check_in_time->format('h:i A') }} &mdash;
                        {{ $todayAttendance->check_out_time->format('h:i A') }}
                    </p>
                    <p class="dark:text-white">
                        @lang('attendance::app.employee.index.status-label'):
                        <strong>{{ ucfirst(str_replace('_', ' ', $todayAttendance->status)) }}</strong>
                        ({{ ucfirst($todayAttendance->approval_status) }})
                    </p>
                @endif
            @endif
        </div>

        <p class="mt-2 text-md font-semibold dark:text-white">
            @lang('attendance::app.employee.index.this-month')
        </p>

        <div class="overflow-x-auto rounded border dark:border-gray-800">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-900">
                    <tr>
                        <th class="px-4 py-2 text-left dark:text-white">@lang('attendance::app.employee.index.date')</th>
                        <th class="px-4 py-2 text-left dark:text-white">@lang('attendance::app.employee.index.check-in')</th>
                        <th class="px-4 py-2 text-left dark:text-white">@lang('attendance::app.employee.index.check-out')</th>
                        <th class="px-4 py-2 text-left dark:text-white">@lang('attendance::app.employee.index.status')</th>
                        <th class="px-4 py-2 text-left dark:text-white">@lang('attendance::app.employee.index.approval')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($monthAttendances as $record)
                        <tr class="border-t dark:border-gray-800">
                            <td class="px-4 py-2 dark:text-white">{{ $record->date->format('d-m-Y') }}</td>
                            <td class="px-4 py-2 dark:text-white">{{ $record->check_in_time ? $record->check_in_time->format('h:i A') : '-' }}</td>
                            <td class="px-4 py-2 dark:text-white">{{ $record->check_out_time ? $record->check_out_time->format('h:i A') : '-' }}</td>
                            <td class="px-4 py-2 dark:text-white">{{ ucfirst(str_replace('_', ' ', $record->status)) }}</td>
                            <td class="px-4 py-2 dark:text-white">{{ ucfirst($record->approval_status) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-2 dark:text-white">@lang('attendance::app.employee.index.empty')</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin::layouts>
