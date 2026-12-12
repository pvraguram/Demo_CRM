<x-admin::layouts>
    <x-slot:title>@lang('business::app.company.title')</x-slot>

    <section class="box-shadow rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
        <h1 class="mb-4 text-xl font-bold">@lang('business::app.company.title')</h1>

        <form v-pre method="POST" action="{{ route('admin.settings.company.update') }}" class="grid gap-4">
            @csrf
            @method('PUT')

            @include('business::workspace.field', ['field' => 'name', 'label' => trans('business::app.company.name'), 'value' => $profile->name, 'required' => true, 'limit' => 120])
            @include('business::workspace.field', ['field' => 'timezone', 'label' => trans('business::app.company.timezone'), 'value' => $profile->timezone ?? config('app.timezone'), 'required' => true, 'limit' => 64])

            @if ($needsBusiness)
                @include('business::workspace.field', ['field' => 'first_business', 'label' => trans('business::app.company.first-business'), 'value' => null, 'required' => true, 'limit' => 120])
            @endif

            <div><button class="primary-button" type="submit">@lang('business::app.save')</button></div>
        </form>
    </section>
</x-admin::layouts>
