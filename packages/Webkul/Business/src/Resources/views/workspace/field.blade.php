<div>
    <label for="{{ $field }}" class="mb-1 block text-sm font-medium">{{ $label }}</label>
    <input
        id="{{ $field }}"
        name="{{ $field }}"
        type="{{ $type ?? 'text' }}"
        value="{{ is_string(old($field)) ? old($field) : $value }}"
        maxlength="{{ $limit }}"
        @required($required ?? false)
        class="w-full rounded border border-gray-300 px-2.5 py-2 text-sm dark:border-gray-800 dark:bg-gray-900"
    >
    @error($field)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
