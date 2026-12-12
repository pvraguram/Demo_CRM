<x-admin::layouts>
    <x-slot:title>{{ trans('business::app.edit') }}</x-slot>

    <div class="flex max-w-2xl flex-col gap-4">
        <a class="text-brandColor" href="{{ route('admin.settings.businesses.index') }}">
            {{ trans('business::app.back') }}
        </a>

        <h1 class="text-xl font-bold text-gray-800 dark:text-white">{{ trans('business::app.edit') }}</h1>

        <form v-pre method="POST" action="{{ route('admin.settings.businesses.update', $business->id) }}">
            @csrf
            @method('PUT')

            <div class="mb-4">
                <label for="business-name" class="block text-sm font-medium">{{ trans('business::app.name') }}</label>
                <input id="business-name" name="name" value="{{ is_string(old('name')) ? old('name') : $business->name }}" required maxlength="120" class="w-full rounded border border-gray-200 px-3 py-2 text-sm dark:border-gray-800 dark:bg-gray-900">
                @error('name')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            @php
                $selected = old('membership_form') ? old('user_ids', []) : $members;
                $selected = is_array($selected) ? array_filter($selected, 'is_scalar') : [];
            @endphp

            <fieldset class="mb-4">
                <legend class="mb-2 font-semibold text-gray-800 dark:text-gray-200">{{ trans('business::app.members') }}</legend>

                @forelse ($users as $user)
                    <label class="mb-2 flex items-center gap-2 text-sm text-gray-800 dark:text-gray-200">
                        <input type="checkbox" name="user_ids[]" value="{{ $user->id }}" @checked(in_array($user->id, $selected))>
                        <span>{{ $user->name }} ({{ $user->email }})</span>
                    </label>
                @empty
                    <p class="text-sm text-gray-600 dark:text-gray-300">{{ trans('business::app.no-users') }}</p>
                @endforelse

                @foreach ($errors->get('user_ids') as $message)
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @endforeach

                @foreach ($errors->get('user_ids.*') as $messages)
                    @foreach ($messages as $message)
                        <p class="text-sm text-red-600">{{ $message }}</p>
                    @endforeach
                @endforeach
            </fieldset>

            @error('membership_form')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror

            <input type="hidden" name="membership_form" value="1">
            <button type="submit" class="primary-button">{{ trans('business::app.save') }}</button>
        </form>
    </div>
</x-admin::layouts>
