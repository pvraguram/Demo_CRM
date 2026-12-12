<x-admin::layouts>
    <x-slot:title>@lang('business::app.workspace.title')</x-slot>

    <section class="box-shadow flex flex-col gap-4 rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
        <h1 class="text-xl font-bold">@lang('business::app.workspace.title')</h1>

        @if ($profile->name)
            <p v-pre>{{ $profile->name }}</p>
        @endif

        @if ($isCompanyAdmin)
            <div class="flex flex-wrap gap-2">
                <a class="secondary-button" href="{{ route('admin.settings.company.edit') }}">@lang('business::app.company.title')</a>
                <a class="secondary-button" href="{{ route('admin.settings.businesses.index') }}">@lang('business::app.title')</a>
            </div>
        @endif

        @if ($businesses->isNotEmpty())
            <h2 class="font-semibold">@lang('business::app.workspace.choose')</h2>
            @include('business::workspace.switcher')
        @else
            <p class="text-sm">@lang('business::app.workspace.no-business')</p>
        @endif
    </section>
</x-admin::layouts>
