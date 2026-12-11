<x-admin::layouts>
    <x-slot:title>
        @lang('meta_ads::app.admin.index.title')
    </x-slot>

    <div class="flex flex-col gap-5">
        <!-- Header -->
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm shadow-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <div>
                <p class="text-xl font-bold text-gray-800 dark:text-white">
                    @lang('meta_ads::app.admin.index.title')
                </p>

                <p class="text-xs text-gray-500 dark:text-gray-400">
                    @lang('meta_ads::app.admin.index.subtitle')
                </p>
            </div>

            <form method="POST" action="{{ route('admin.settings.meta_ads.leads.assign_queued') }}">
                @csrf
                <button type="submit" class="primary-button">
                    @lang('meta_ads::app.admin.index.assign-queued-btn', ['count' => $queuedCount])
                </button>
            </form>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                    @lang('meta_ads::app.admin.index.stats.synced')
                </p>
                <p class="mt-1 text-2xl font-bold text-gray-800 dark:text-white">{{ $syncedCount }}</p>
            </div>

            <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                    @lang('meta_ads::app.admin.index.stats.queued')
                </p>
                <p class="mt-1 text-2xl font-bold text-amber-600 dark:text-amber-400">{{ $queuedCount }}</p>
            </div>

            <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                    @lang('meta_ads::app.admin.index.stats.failed')
                </p>
                <p class="mt-1 text-2xl font-bold text-red-600 dark:text-red-400">{{ $failedCount }}</p>
            </div>
        </div>

        <!-- Webhook Endpoint Info -->
        <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <p class="text-sm font-semibold text-gray-800 dark:text-white">
                @lang('meta_ads::app.admin.index.webhook-title')
            </p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                @lang('meta_ads::app.admin.index.webhook-help')
            </p>
            <code class="mt-2 block rounded bg-gray-100 px-3 py-2 text-xs text-gray-800 dark:bg-gray-800 dark:text-gray-200">
                {{ $webhookUrl }}
            </code>
        </div>

        <!-- Connect Page Form & Accounts Table -->
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
            <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <p class="mb-3 text-base font-semibold text-gray-800 dark:text-white">
                    @lang('meta_ads::app.admin.accounts.add-title')
                </p>

                <form method="POST" action="{{ route('admin.settings.meta_ads.accounts.store') }}" class="flex flex-col gap-3">
                    @csrf

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300 required">
                            @lang('meta_ads::app.admin.accounts.name')
                        </label>
                        <input type="text" name="name" required value="{{ old('name') }}" class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" placeholder="Main Brand Page" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300 required">
                            @lang('meta_ads::app.admin.accounts.page-id')
                        </label>
                        <input type="text" name="page_id" required value="{{ old('page_id') }}" class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300 required">
                            @lang('meta_ads::app.admin.accounts.app-id')
                        </label>
                        <input type="text" name="app_id" required value="{{ old('app_id') }}" class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300 required">
                            @lang('meta_ads::app.admin.accounts.app-secret')
                        </label>
                        <input type="password" name="app_secret" required class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300 required">
                            @lang('meta_ads::app.admin.accounts.access-token')
                        </label>
                        <textarea name="access_token" rows="3" required class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                            @lang('meta_ads::app.admin.accounts.verify-token')
                        </label>
                        <input type="text" name="verify_token" value="{{ old('verify_token') }}" class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" placeholder="Auto-generated if blank" />
                    </div>

                    <button type="submit" class="primary-button mt-1">
                        @lang('meta_ads::app.admin.accounts.save-btn')
                    </button>
                </form>
            </div>

            <div class="lg:col-span-2 rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <p class="mb-3 text-base font-semibold text-gray-800 dark:text-white">
                    @lang('meta_ads::app.admin.accounts.list-title')
                </p>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="border-b bg-gray-50 text-left text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800 dark:text-gray-300">
                            <tr>
                                <th class="px-3 py-2">@lang('meta_ads::app.admin.accounts.name')</th>
                                <th class="px-3 py-2">@lang('meta_ads::app.admin.accounts.page-id')</th>
                                <th class="px-3 py-2">@lang('meta_ads::app.admin.accounts.verify-token')</th>
                                <th class="px-3 py-2">@lang('meta_ads::app.admin.accounts.actions')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($accounts as $account)
                                <tr class="border-b dark:border-gray-800">
                                    <td class="px-3 py-2.5 dark:text-white">
                                        <p class="font-medium">{{ $account->name }}</p>
                                        @if ($account->page_name)
                                            <p class="text-xs text-gray-500">{{ $account->page_name }}</p>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 text-gray-600 dark:text-gray-300">{{ $account->page_id }}</td>
                                    <td class="px-3 py-2.5">
                                        <code class="rounded bg-gray-100 px-2 py-0.5 text-xs dark:bg-gray-800 dark:text-gray-200">{{ $account->verify_token }}</code>
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <div class="flex flex-wrap gap-2">
                                            <form method="POST" action="{{ route('admin.settings.meta_ads.accounts.test', $account->id) }}">
                                                @csrf
                                                <button type="submit" class="rounded border px-2.5 py-1 text-xs hover:bg-gray-50 dark:border-gray-700 dark:text-white dark:hover:bg-gray-800">
                                                    @lang('meta_ads::app.admin.accounts.test-btn')
                                                </button>
                                            </form>

                                            <form method="POST" action="{{ route('admin.settings.meta_ads.accounts.subscribe', $account->id) }}">
                                                @csrf
                                                <button type="submit" class="rounded border px-2.5 py-1 text-xs hover:bg-gray-50 dark:border-gray-700 dark:text-white dark:hover:bg-gray-800">
                                                    @lang('meta_ads::app.admin.accounts.subscribe-btn')
                                                </button>
                                            </form>

                                            <form method="POST" action="{{ route('admin.settings.meta_ads.accounts.sync_forms', $account->id) }}">
                                                @csrf
                                                <button type="submit" class="rounded border border-brandColor px-2.5 py-1 text-xs text-brandColor hover:bg-blue-50 dark:hover:bg-gray-800">
                                                    @lang('meta_ads::app.admin.accounts.sync-forms-btn')
                                                </button>
                                            </form>

                                            <form method="POST" action="{{ route('admin.settings.meta_ads.accounts.destroy', $account->id) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded border border-red-300 px-2.5 py-1 text-xs text-red-600 hover:bg-red-50 dark:border-red-800 dark:text-red-400">
                                                    @lang('meta_ads::app.admin.accounts.delete-btn')
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-3 py-4 text-center text-gray-500 dark:text-gray-400">
                                        @lang('meta_ads::app.admin.accounts.empty')
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Imported Lead Forms -->
        <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <p class="mb-3 text-base font-semibold text-gray-800 dark:text-white">
                @lang('meta_ads::app.admin.forms.list-title')
            </p>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="border-b bg-gray-50 text-left text-xs uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800 dark:text-gray-300">
                        <tr>
                            <th class="px-3 py-2">@lang('meta_ads::app.admin.forms.name')</th>
                            <th class="px-3 py-2">@lang('meta_ads::app.admin.forms.pipeline')</th>
                            <th class="px-3 py-2">@lang('meta_ads::app.admin.forms.window')</th>
                            <th class="px-3 py-2">@lang('meta_ads::app.admin.forms.group')</th>
                            <th class="px-3 py-2">@lang('meta_ads::app.admin.forms.actions')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($forms as $form)
                            <tr class="border-b dark:border-gray-800">
                                <td class="px-3 py-2.5 dark:text-white">
                                    <p class="font-medium">{{ $form->name }}</p>
                                    <p class="text-xs text-gray-500">{{ $form->meta_form_id }}</p>
                                </td>
                                <td class="px-3 py-2.5 text-gray-600 dark:text-gray-300">
                                    {{ $form->pipeline?->name ?? '-' }} / {{ $form->stage?->name ?? '-' }}
                                </td>
                                <td class="px-3 py-2.5 text-gray-600 dark:text-gray-300">
                                    {{ substr((string) $form->assignment_start_time, 0, 5) }} - {{ substr((string) $form->assignment_end_time, 0, 5) }}
                                </td>
                                <td class="px-3 py-2.5 text-gray-600 dark:text-gray-300">
                                    {{ $form->routingGroup?->name ?? 'All Active Checked-in Reps' }}
                                </td>
                                <td class="px-3 py-2.5">
                                    <div class="flex gap-2">
                                        <a href="{{ route('admin.settings.meta_ads.forms.edit', $form->id) }}" class="rounded border px-2.5 py-1 text-xs hover:bg-gray-50 dark:border-gray-700 dark:text-white dark:hover:bg-gray-800">
                                            @lang('meta_ads::app.admin.forms.configure-btn')
                                        </a>

                                        <form method="POST" action="{{ route('admin.settings.meta_ads.forms.sync_leads', $form->id) }}">
                                            @csrf
                                            <button type="submit" class="rounded border border-brandColor px-2.5 py-1 text-xs text-brandColor hover:bg-blue-50 dark:hover:bg-gray-800">
                                                @lang('meta_ads::app.admin.forms.sync-leads-btn')
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-3 py-4 text-center text-gray-500 dark:text-gray-400">
                                    @lang('meta_ads::app.admin.forms.empty')
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Captured Meta Leads DataGrid -->
        <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <p class="mb-3 text-base font-semibold text-gray-800 dark:text-white">
                @lang('meta_ads::app.admin.leads.list-title')
            </p>

            <x-admin::datagrid :src="route('admin.settings.meta_ads.index')" />
        </div>
    </div>
</x-admin::layouts>
