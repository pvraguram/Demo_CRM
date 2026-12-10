<x-admin::layouts>
    <x-slot:title>
        @lang('attendance::app.admin.reports.index.title')
    </x-slot>

    <div class="flex flex-col gap-4">
        <div class="flex items-center justify-between">
            <p class="text-xl font-bold dark:text-white">
                @lang('attendance::app.admin.reports.index.title')
            </p>

            <a href="{{ route('admin.attendance.reports.export', ['year' => $year, 'month' => $month]) }}"
                class="primary-button">
                @lang('attendance::app.admin.reports.index.export-btn')
            </a>
        </div>

        <form method="GET" action="{{ route('admin.attendance.reports.index') }}" class="flex items-center gap-2">
            <select name="month" class="rounded border px-2 py-1 text-sm dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                @for ($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" {{ $m == $month ? 'selected' : '' }}>
                        {{ date('F', mktime(0, 0, 0, $m, 1)) }}
                    </option>
                @endfor
            </select>

            <input type="number" name="year" value="{{ $year }}"
                class="w-24 rounded border px-2 py-1 text-sm dark:border-gray-800 dark:bg-gray-900 dark:text-white">

            <button type="submit" class="rounded border px-3 py-1.5 text-sm dark:border-gray-800 dark:text-white">
                @lang('attendance::app.admin.reports.index.filter-btn')
            </button>
        </form>

        <div class="overflow-x-auto rounded border dark:border-gray-800">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-900">
                    <tr>
                        <th class="px-4 py-2 text-left dark:text-white">@lang('attendance::app.admin.reports.index.employee')</th>
                        <th class="px-4 py-2 text-left dark:text-white">@lang('attendance::app.admin.reports.index.present')</th>
                        <th class="px-4 py-2 text-left dark:text-white">@lang('attendance::app.admin.reports.index.absent')</th>
                        <th class="px-4 py-2 text-left dark:text-white">@lang('attendance::app.admin.reports.index.half-day')</th>
                        <th class="px-4 py-2 text-left dark:text-white">@lang('attendance::app.admin.reports.index.late')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($summary as $row)
                        <tr class="border-t dark:border-gray-800">
                            <td class="px-4 py-2 dark:text-white">{{ $row['user']->name ?? 'N/A' }}</td>
                            <td class="px-4 py-2 dark:text-white">{{ $row['present'] }}</td>
                            <td class="px-4 py-2 dark:text-white">{{ $row['absent'] }}</td>
                            <td class="px-4 py-2 dark:text-white">{{ $row['half_day'] }}</td>
                            <td class="px-4 py-2 dark:text-white">{{ $row['late'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-2 dark:text-white">@lang('attendance::app.admin.reports.index.empty')</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin::layouts>
