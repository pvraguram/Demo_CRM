<x-admin::layouts>
    <x-slot:title>{{ trans('business::app.title') }}</x-slot>

    <div class="flex flex-col gap-4">
        <h1 class="text-xl font-bold text-gray-800 dark:text-white">{{ trans('business::app.title') }}</h1>

        <p class="text-sm text-gray-700 dark:text-gray-300">{{ trans('business::app.setup-note') }}</p>

        @if (auth()->guard('user')->user()->role->permission_type === 'all')
            <div class="flex flex-wrap gap-2">
                <a class="secondary-button" href="{{ route('admin.settings.company.edit') }}">@lang('business::app.company.title')</a>
                <a class="secondary-button" href="{{ route('admin.business_workspace.index') }}">@lang('business::app.workspace.title')</a>
            </div>
        @endif

        <form v-pre method="POST" action="{{ route('admin.settings.businesses.store') }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <div>
                <label for="business-name" class="block text-sm font-medium">{{ trans('business::app.name') }}</label>
                <input id="business-name" name="name" value="{{ is_string(old('name')) ? old('name') : '' }}" required maxlength="120" class="w-full rounded border border-gray-200 px-3 py-2 text-sm dark:border-gray-800 dark:bg-gray-900">
                @error('name')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="primary-button">{{ trans('business::app.add') }}</button>
        </form>

        <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
            <table class="w-full text-start text-sm text-gray-800 dark:text-gray-200">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-800">
                        <th scope="col" class="p-4 text-start">{{ trans('business::app.name') }}</th>
                        <th scope="col" class="p-4 text-start">{{ trans('business::app.members') }}</th>
                        <th scope="col" class="p-4 text-start">{{ trans('business::app.status') }}</th>
                        <th scope="col" class="p-4"><span class="sr-only">{{ trans('business::app.actions') }}</span></th>
                    </tr>
                </thead>

                <tbody v-pre>
                    @forelse ($businesses as $business)
                        <tr class="border-b border-gray-200 last:border-b-0 dark:border-gray-800">
                            <th scope="row" class="p-4 text-start">{{ $business->name }}</th>
                            <td class="p-4">{{ $business->users_count }}</td>
                            <td class="p-4">{{ trans($business->archived_at ? 'business::app.archived' : 'business::app.active') }}</td>
                            <td class="p-4">
                                <div class="flex flex-wrap justify-end gap-2">
                                    <a class="secondary-button" href="{{ route('admin.settings.businesses.edit', $business->id) }}">
                                        {{ trans('business::app.edit') }}
                                    </a>

                                    <form method="POST" action="{{ route($business->archived_at ? 'admin.settings.businesses.restore' : 'admin.settings.businesses.archive', $business->id) }}">
                                        @csrf

                                        <button type="submit" class="secondary-button">
                                            {{ trans($business->archived_at ? 'business::app.restore' : 'business::app.archive') }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-4">{{ trans('business::app.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $businesses->links() }}
    </div>
</x-admin::layouts>
