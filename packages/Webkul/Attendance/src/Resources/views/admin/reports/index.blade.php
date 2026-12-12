@php($label = 'attendance::app.admin.reports.index.')

<x-admin::layouts>
    <x-slot:title>@lang($label.'title')</x-slot>

    <div class="flex flex-col gap-4">
        <div class="box-shadow flex flex-wrap items-center justify-between gap-4 rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <h1 class="text-xl font-bold text-gray-800 dark:text-white">@lang($label.'title')</h1>

            <a href="{{ route('admin.attendance.reports.export', compact('year', 'month')) }}" class="primary-button">
                @lang($label.'export-btn')
            </a>
        </div>

        <form method="GET" action="{{ route('admin.attendance.reports.index') }}" class="box-shadow flex flex-wrap items-end gap-3 rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <div>
                <label for="report-month" class="mb-1 block text-sm font-medium text-gray-800 dark:text-white">@lang($label.'month')</label>
                <select id="report-month" name="month" class="rounded border border-gray-300 px-2.5 py-2 text-sm text-gray-800 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" @selected($m === $month)>
                            {{ now()->setDate($year, $m, 1)->translatedFormat('F') }}
                        </option>
                    @endfor
                </select>
            </div>

            <div>
                <label for="report-year" class="mb-1 block text-sm font-medium text-gray-800 dark:text-white">@lang($label.'year')</label>
                <input type="number" id="report-year" name="year" value="{{ $year }}" min="1000" max="9999" required class="w-24 rounded border border-gray-300 px-2.5 py-2 text-sm text-gray-800 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            </div>

            <button type="submit" class="secondary-button">@lang($label.'filter-btn')</button>

            @error('month')
                <p class="w-full text-sm text-red-600">{{ $message }}</p>
            @enderror

            @error('year')
                <p class="w-full text-sm text-red-600">{{ $message }}</p>
            @enderror
        </form>

        <div class="box-shadow overflow-x-auto rounded-lg border border-gray-300 bg-white dark:border-gray-800 dark:bg-gray-900">
            <table class="w-full whitespace-nowrap text-sm text-gray-800 dark:text-gray-300">
                <thead class="border-b bg-gray-50 dark:border-gray-800 dark:bg-gray-950">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-left font-medium">@lang($label.'employee')</th>

                        @foreach (['present', 'absent', 'half-day', 'late'] as $column)
                            <th scope="col" class="px-4 py-3 text-end font-medium">@lang($label.$column)</th>
                        @endforeach
                    </tr>
                </thead>

                <tbody v-pre>
                    @forelse ($summary as $row)
                        <tr class="border-b dark:border-gray-800">
                            <th scope="row" class="px-4 py-3 text-left font-medium">
                                {{ $row['user']->name ?? trans($label.'unknown-employee') }}
                            </th>

                            @foreach (['present', 'absent', 'half_day', 'late'] as $column)
                                <td class="px-4 py-3 text-end">{{ $row[$column] }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-4 text-center">@lang($label.'empty')</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin::layouts>
