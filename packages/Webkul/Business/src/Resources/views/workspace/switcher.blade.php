<nav v-pre aria-label="@lang('business::app.workspace.choose')" class="flex flex-wrap items-center gap-2">
    @foreach ($businesses as $option)
        <a
            href="{{ route('admin.business_workspace.board', $option->id) }}"
            class="{{ isset($business) && $option->id === $business->id ? 'primary-button' : 'secondary-button' }}"
            @if (isset($business) && $option->id === $business->id) aria-current="page" @endif
        >{{ $option->name }}</a>
    @endforeach
</nav>
