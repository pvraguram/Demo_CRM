<x-admin::layouts>
    <x-slot:title>@lang($lead ? 'business::app.workspace.edit' : 'business::app.workspace.add')</x-slot>

    <div class="flex flex-col gap-4">
        @include('business::workspace.switcher')

        <section class="box-shadow rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
            <a class="text-brandColor" href="{{ route('admin.business_workspace.board', $business->id) }}">@lang('business::app.workspace.board')</a>
            <p v-pre class="mt-2 text-sm">{{ $business->name }}</p>
            <h1 class="mb-4 text-xl font-bold">@lang($lead ? 'business::app.workspace.edit' : 'business::app.workspace.add')</h1>

            <form v-pre method="POST" action="{{ $lead ? route('admin.business_workspace.leads.update', [$business->id, $lead->id]) : route('admin.business_workspace.leads.store', $business->id) }}" class="grid gap-4">
                @csrf
                @if ($lead)
                    @method('PUT')
                @endif

                <div class="grid gap-4 md:grid-cols-2">
                    @include('business::workspace.field', ['field' => 'title', 'label' => trans('business::app.workspace.lead-title'), 'value' => $lead?->title, 'required' => true, 'limit' => 160])
                    @include('business::workspace.field', ['field' => 'contact_name', 'label' => trans('business::app.workspace.contact-name'), 'value' => $lead?->contact_name, 'limit' => 120])
                    @include('business::workspace.field', ['field' => 'contact_email', 'label' => trans('business::app.workspace.contact-email'), 'value' => $lead?->contact_email, 'type' => 'email', 'limit' => 255])

                    <div>
                        <label for="lead-stage" class="mb-1 block text-sm font-medium">@lang('business::app.workspace.stage')</label>
                        <select id="lead-stage" name="stage" class="w-full rounded border border-gray-300 px-2.5 py-2 text-sm dark:border-gray-800 dark:bg-gray-900" required>
                            @foreach ($stages as $stage)
                                <option value="{{ $stage }}" @selected(old('stage', $lead?->stage ?? 'new') === $stage)>@lang('business::app.workspace.stages.'.$stage)</option>
                            @endforeach
                        </select>

                        @error('stage')
                            <p class="text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="lead-notes" class="mb-1 block text-sm font-medium">@lang('business::app.workspace.notes')</label>
                    <textarea id="lead-notes" name="notes" rows="5" maxlength="5000" class="w-full rounded border border-gray-300 px-2.5 py-2 text-sm dark:border-gray-800 dark:bg-gray-900">{{ is_string(old('notes')) ? old('notes') : $lead?->notes }}</textarea>
                    @error('notes')
                        <p class="text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div><button class="primary-button" type="submit">@lang('business::app.workspace.save')</button></div>
            </form>
        </section>
    </div>
</x-admin::layouts>
