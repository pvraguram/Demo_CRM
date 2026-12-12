@php
    $label = 'attendance::app.employee.index.';
    $hasCheckIn = $todayAttendance?->check_in_time !== null;
@endphp

<x-admin::layouts>
    <x-slot:title>@lang($label.'title')</x-slot>

    <div class="flex flex-col gap-4">
        <div class="box-shadow flex flex-wrap items-center justify-between gap-4 rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <div>
                <h1 class="text-xl font-bold text-gray-800 dark:text-white">@lang($label.'title')</h1>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $today->translatedFormat('l, j F Y') }}</p>
            </div>

            @if ($hasCheckIn && ! $todayAttendance->check_out_time)
                <form method="POST" action="{{ route('attendance.check-out') }}">
                    @csrf
                    <button type="submit" class="primary-button">@lang($label.'check-out-btn')</button>
                </form>
            @elseif (! $todayAttendance && ! $isDayOff)
                <form method="POST" action="{{ route('attendance.check-in') }}">
                    @csrf
                    <button type="submit" class="primary-button">@lang($label.'check-in-btn')</button>
                </form>
            @endif
        </div>

        <section class="box-shadow rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <h2 class="mb-3 text-base font-semibold text-gray-800 dark:text-white">@lang($label.'today')</h2>

            @if ($todayAttendance)
                <dl class="grid grid-cols-2 gap-4 text-sm md:flex">
                    @foreach ([
                        'check-in' => $todayAttendance->check_in_time?->format('h:i A'),
                        'check-out' => $todayAttendance->check_out_time?->format('h:i A'),
                        'status' => trans('attendance::app.status.'.$todayAttendance->status),
                        'approval' => trans('attendance::app.approval.'.$todayAttendance->approval_status),
                    ] as $field => $value)
                        <div class="flex-1">
                            <dt class="text-gray-600 dark:text-gray-300">@lang($label.$field)</dt>
                            <dd class="mt-1 font-semibold text-gray-800 dark:text-white">{{ $value ?? '—' }}</dd>
                        </div>
                    @endforeach
                </dl>

                @if ($todayAttendance->approval_reason)
                    <p v-pre class="mt-3 break-words text-sm text-gray-600 dark:text-gray-300">
                        <strong>@lang($label.'review-note')</strong>
                        {{ $todayAttendance->approval_reason }}
                    </p>
                @endif
            @else
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    @lang($label.($isDayOff ? 'holiday-message' : 'no-check-in'))
                </p>
            @endif
        </section>

        <section class="box-shadow overflow-hidden rounded-lg border border-gray-300 bg-white dark:border-gray-800 dark:bg-gray-900">
            <h2 class="px-4 py-3 text-base font-semibold text-gray-800 dark:text-white">@lang($label.'this-month')</h2>

            <div class="hidden overflow-x-auto md:block">
                <table class="w-full whitespace-nowrap text-sm text-gray-800 dark:text-gray-300">
                    <thead class="border-y bg-gray-50 dark:border-gray-800 dark:bg-gray-950">
                        <tr>
                            @foreach (['date', 'check-in', 'check-out', 'status', 'approval'] as $column)
                                <th scope="col" class="px-4 py-3 text-left font-medium">@lang($label.$column)</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($monthAttendances as $record)
                            <tr class="border-b dark:border-gray-800">
                                <th scope="row" class="px-4 py-3 text-left font-medium">{{ $record->date->translatedFormat('j M Y') }}</th>
                                <td class="px-4 py-3">{{ $record->check_in_time?->format('h:i A') ?? '—' }}</td>
                                <td class="px-4 py-3">{{ $record->check_out_time?->format('h:i A') ?? '—' }}</td>
                                <td class="px-4 py-3">@lang('attendance::app.status.'.$record->status)</td>
                                <td class="px-4 py-3">@lang('attendance::app.approval.'.$record->approval_status)</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-4 text-center">@lang($label.'empty')</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t dark:border-gray-800 md:hidden">
                @forelse ($monthAttendances as $record)
                    <article class="border-b p-4 dark:border-gray-800">
                        <h3 class="mb-3 text-sm font-semibold text-gray-800 dark:text-white">
                            {{ $record->date->translatedFormat('j M Y') }}
                        </h3>

                        <dl class="grid grid-cols-2 gap-3 text-sm">
                            @foreach ([
                                'check-in' => $record->check_in_time?->format('h:i A'),
                                'check-out' => $record->check_out_time?->format('h:i A'),
                                'status' => trans('attendance::app.status.'.$record->status),
                                'approval' => trans('attendance::app.approval.'.$record->approval_status),
                            ] as $field => $value)
                                <div>
                                    <dt class="text-gray-600 dark:text-gray-300">@lang($label.$field)</dt>
                                    <dd class="font-medium text-gray-800 dark:text-white">{{ $value ?? '—' }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </article>
                @empty
                    <p class="p-4 text-center text-sm text-gray-600 dark:text-gray-300">@lang($label.'empty')</p>
                @endforelse
            </div>
        </section>
    </div>
</x-admin::layouts>
