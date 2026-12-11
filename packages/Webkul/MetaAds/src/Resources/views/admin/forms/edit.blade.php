<x-admin::layouts>
    <x-slot:title>
        @lang('meta_ads::app.admin.forms.edit-title')
    </x-slot>

    <div class="flex flex-col gap-5">
        <div class="flex items-center justify-between rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm shadow-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <div>
                <p class="text-xl font-bold text-gray-800 dark:text-white">{{ $form->name }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Form ID: {{ $form->meta_form_id }}</p>
            </div>

            <a href="{{ route('admin.settings.meta_ads.index') }}" class="rounded border px-3 py-1.5 text-sm dark:border-gray-700 dark:text-white">
                @lang('admin::app.layouts.back')
            </a>
        </div>

        <form method="POST" action="{{ route('admin.settings.meta_ads.forms.update', $form->id) }}" class="flex flex-col gap-5">
            @csrf
            @method('PUT')

            <div class="rounded-lg border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
                <p class="mb-4 text-base font-semibold text-gray-800 dark:text-white">
                    @lang('meta_ads::app.admin.forms.routing-section')
                </p>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300 required">
                            @lang('meta_ads::app.admin.forms.pipeline')
                        </label>
                        <select name="lead_pipeline_id" class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            @foreach ($pipelines as $pipeline)
                                <option value="{{ $pipeline->id }}" @selected($form->lead_pipeline_id == $pipeline->id)>
                                    {{ $pipeline->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300 required">
                            @lang('meta_ads::app.admin.forms.stage')
                        </label>
                        <select name="lead_pipeline_stage_id" class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            @foreach ($pipelines as $pipeline)
                                @foreach ($pipeline->stages as $stage)
                                    <option value="{{ $stage->id }}" @selected($form->lead_pipeline_stage_id == $stage->id)>
                                        {{ $pipeline->name }} — {{ $stage->name }}
                                    </option>
                                @endforeach
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                            @lang('meta_ads::app.admin.forms.lead-type')
                        </label>
                        <select name="lead_type_id" class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="">Default</option>
                            @foreach ($leadTypes as $type)
                                <option value="{{ $type->id }}" @selected($form->lead_type_id == $type->id)>
                                    {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                            @lang('meta_ads::app.admin.forms.group')
                        </label>
                        <select name="routing_group_id" class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="">All Active Checked-in Reps</option>
                            @foreach ($groups as $group)
                                <option value="{{ $group->id }}" @selected($form->routing_group_id == $group->id)>
                                    {{ $group->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300 required">
                            @lang('meta_ads::app.admin.forms.window-start')
                        </label>
                        <input type="time" name="assignment_start_time" required value="{{ substr((string) $form->assignment_start_time, 0, 5) }}" class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300 required">
                            @lang('meta_ads::app.admin.forms.window-end')
                        </label>
                        <input type="time" name="assignment_end_time" required value="{{ substr((string) $form->assignment_end_time, 0, 5) }}" class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>

                <div class="mt-4">
                    <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                        @lang('meta_ads::app.admin.forms.eligible-reps')
                    </label>
                    <select name="eligible_user_ids[]" multiple class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" size="4">
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected(in_array($user->id, $form->eligible_user_ids ?? []))>
                                {{ $user->name }} ({{ $user->email }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mt-4 flex items-center gap-2">
                    <input type="checkbox" id="is_active" name="is_active" value="1" @checked($form->is_active) />
                    <label for="is_active" class="text-sm text-gray-700 dark:text-gray-300">
                        @lang('meta_ads::app.admin.forms.active-label')
                    </label>
                </div>
            </div>

            <div class="rounded-lg border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
                <p class="mb-4 text-base font-semibold text-gray-800 dark:text-white">
                    @lang('meta_ads::app.admin.forms.mapping-section')
                </p>

                @php
                    $questions = $form->questions ?: [
                        ['key' => 'full_name', 'label' => 'Full Name'],
                        ['key' => 'email', 'label' => 'Email'],
                        ['key' => 'phone_number', 'label' => 'Phone Number'],
                        ['key' => 'company_name', 'label' => 'Company Name'],
                        ['key' => 'job_title', 'label' => 'Job Title'],
                    ];
                @endphp

                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    @foreach ($questions as $question)
                        @php
                            $metaKey = $question['key'] ?? $question['name'] ?? '';
                            $metaLabel = $question['label'] ?? $metaKey;
                            $selectedTarget = $form->field_mapping[$metaKey] ?? '';
                        @endphp

                        @if ($metaKey)
                            <div class="rounded border border-gray-200 p-3 dark:border-gray-800">
                                <p class="mb-1 text-xs font-semibold text-gray-700 dark:text-gray-300">
                                    {{ $metaLabel }} <span class="text-gray-400">({{ $metaKey }})</span>
                                </p>
                                <select name="field_mapping[{{ $metaKey }}]" class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                    <option value="">Default / Store in Description</option>
                                    @foreach ($crmFields as $fieldKey => $fieldLabel)
                                        <option value="{{ $fieldKey }}" @selected($selectedTarget === $fieldKey)>
                                            {{ $fieldLabel }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>

            <div>
                <button type="submit" class="primary-button">
                    @lang('meta_ads::app.admin.forms.save-btn')
                </button>
            </div>
        </form>
    </div>
</x-admin::layouts>
