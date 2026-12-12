<x-admin::layouts>
    <x-slot:title>@lang('business::app.workspace.board')</x-slot>

    <div class="flex flex-col gap-4">
        @include('business::workspace.switcher')

        <section class="box-shadow flex flex-wrap items-center justify-between gap-3 rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <div>
                <p v-pre class="text-sm">{{ $business->name }}</p>
                <h1 class="text-xl font-bold">@lang('business::app.workspace.board')</h1>
            </div>
            <a class="primary-button" href="{{ route('admin.business_workspace.leads.create', $business->id) }}">@lang('business::app.workspace.add')</a>
        </section>

        <form v-pre method="GET" action="{{ route('admin.business_workspace.board', $business->id) }}" class="flex flex-wrap items-end gap-2">
            @include('business::workspace.field', ['field' => 'q', 'label' => trans('business::app.workspace.search'), 'value' => $search, 'limit' => 120])
            <button type="submit" class="secondary-button">@lang('business::app.workspace.search')</button>
        </form>

        <div class="grid gap-3 md:grid-cols-2">
            @foreach ($stages as $stage)
                <section v-pre class="box-shadow rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                    <h2 class="mb-3 text-base font-semibold">@lang('business::app.workspace.stages.'.$stage)</h2>
                    <ul class="grid gap-2">
                        @forelse ($leads->where('stage', $stage) as $lead)
                            <li class="rounded border border-gray-300 px-3 py-2 dark:border-gray-800">
                                <a class="font-semibold text-brandColor" href="{{ route('admin.business_workspace.leads.show', [$business->id, $lead->id]) }}">{{ $lead->title }}</a>
                                @if ($lead->contact_name)
                                    <p class="text-sm">{{ $lead->contact_name }}</p>
                                @endif
                            </li>
                        @empty
                            <li class="text-sm text-gray-600 dark:text-gray-300">@lang('business::app.workspace.empty')</li>
                        @endforelse
                    </ul>
                </section>
            @endforeach
        </div>

        {{ $leads->links() }}
    </div>
</x-admin::layouts>
