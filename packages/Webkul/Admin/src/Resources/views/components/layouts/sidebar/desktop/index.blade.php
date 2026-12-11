@php
    $sidebarBadges = app(\Webkul\Admin\Helpers\SidebarMenu::class)->badges();
@endphp

<div
    id="admin-sidebar"
    ref="sidebar"
    class="duration-80 fixed top-[60px] z-[10002] h-full w-[200px] border-gray-300 bg-white pt-4 transition-all group-[.sidebar-collapsed]/container:w-[70px] dark:border-gray-800 dark:bg-gray-900 max-lg:hidden ltr:border-r rtl:border-l"
>
    <div class="journal-scroll h-[calc(100vh-100px)] overflow-y-auto overflow-x-hidden group-[.sidebar-collapsed]/container:overflow-visible">
        <nav class="sidebar-rounded grid w-full gap-1.5">
            <!-- Navigation Menu -->
            @foreach (menu()->getItems('admin') as $menuItem)
                @php
                    $menuKey = $menuItem->getKey();
                    $hasSubmenu = ! in_array($menuKey, ['settings', 'configuration']) && $menuItem->haveChildren();
                    $isActive = $menuItem->isActive();
                    $badgeCount = $sidebarBadges[$menuKey] ?? 0;
                @endphp

                <div
                    class="group/item px-3 {{ $isActive ? 'active' : 'inactive' }}"
                    @mouseenter="openSidebarMenu('{{ $menuKey }}', $event)"
                    @mouseleave="scheduleCloseSidebarMenu()"
                >
                    <a
                        class="relative flex cursor-pointer items-center gap-2 rounded-lg p-1.5 transition-colors {{ $isActive ? 'bg-brandColor text-white' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 hover:dark:bg-gray-950' }}"
                        :class="{ 'bg-gray-100 dark:bg-gray-950': hoveringMenu === '{{ $menuKey }}' && ! {{ $isActive ? 'true' : 'false' }} }"
                        href="{{ $menuItem->getUrl() }}"
                    >
                        <span class="{{ $menuItem->getIcon() }} text-2xl {{ $isActive ? '!text-white' : '' }}"></span>

                        @if ($badgeCount > 0)
                            <span class="hidden group-[.sidebar-collapsed]/container:block absolute right-1.5 top-1.5 h-2 w-2 rounded-full {{ $isActive ? 'bg-white' : 'bg-brandColor' }}"></span>
                        @endif

                        <div class="flex flex-1 items-center justify-between gap-1.5 font-medium whitespace-nowrap group-[.sidebar-collapsed]/container:hidden {{ $isActive ? '!text-white' : '' }}">
                            <p class="truncate">{{ $menuItem->getName() }}</p>

                            <div class="flex items-center gap-1">
                                @if ($badgeCount > 0)
                                    <span class="rounded-full px-1.5 py-0.5 text-[11px] font-semibold leading-none {{ $isActive ? 'bg-white/20 text-white' : 'bg-blue-50 text-brandColor dark:bg-gray-800 dark:text-blue-400' }}">
                                        {{ $badgeCount }}
                                    </span>
                                @endif

                                @if ($hasSubmenu)
                                    <span
                                        role="button"
                                        tabindex="0"
                                        aria-label="{{ $menuItem->getName() }}"
                                        class="icon-right-arrow rtl:icon-left-arrow text-xl opacity-60 transition-all duration-150 group-hover/item:opacity-100 {{ $isActive ? '!text-white' : '' }}"
                                        :class="{ 'ltr:translate-x-0.5 rtl:-translate-x-0.5 opacity-100': hoveringMenu === '{{ $menuKey }}' }"
                                        @click.prevent.stop="toggleSidebarMenu('{{ $menuKey }}', $event)"
                                        @keydown.enter.prevent.stop="toggleSidebarMenu('{{ $menuKey }}', $event)"
                                    ></span>
                                @endif
                            </div>
                        </div>
                    </a>

                    @if ($hasSubmenu)
                        <!-- Floating Hover Submenu -->
                        <div
                            data-sidebar-flyout
                            data-flyout-key="{{ $menuKey }}"
                            class="fixed z-[10003] hidden flex-col ltr:pl-2 rtl:pr-2"
                            :class="[hoveringMenu === '{{ $menuKey }}' ? '!flex' : 'hidden']"
                            :style="{ top: flyoutTop + 'px', [flyoutSide]: flyoutLeft + 'px' }"
                            @mouseenter="cancelCloseSidebarMenu()"
                            @mouseleave="scheduleCloseSidebarMenu()"
                        >
                            <div class="w-[240px] rounded-xl border border-gray-200 bg-white p-2 shadow-xl dark:border-gray-800 dark:bg-gray-900">
                                <!-- Module Header -->
                                <a
                                    href="{{ $menuItem->getUrl() }}"
                                    class="flex items-center justify-between gap-2 rounded-lg px-2.5 py-2 transition-colors hover:bg-gray-50 dark:hover:bg-gray-800/70"
                                >
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-gray-800 dark:text-white">
                                            {{ $menuItem->getName() }}
                                        </p>

                                        @if ($menuItem->getInfo())
                                            <p class="truncate text-[11px] text-gray-500 dark:text-gray-400">
                                                {{ $menuItem->getInfo() }}
                                            </p>
                                        @endif
                                    </div>

                                    <span class="icon-right-arrow rtl:icon-left-arrow shrink-0 text-base text-gray-400"></span>
                                </a>

                                <div class="my-1.5 border-t border-gray-100 dark:border-gray-800"></div>

                                <!-- Submenu Links -->
                                <nav class="grid w-full gap-1">
                                    @foreach ($menuItem->getChildren() as $subMenuItem)
                                        @php
                                            $subActive = $subMenuItem->isActive();
                                            $subBadge = $sidebarBadges[$subMenuItem->getKey()] ?? 0;
                                        @endphp

                                        <a
                                            href="{{ $subMenuItem->getUrl() }}"
                                            class="flex items-center justify-between gap-2.5 rounded-lg px-2.5 py-2 text-sm font-medium transition-colors {{ $subActive ? 'bg-brandColor !text-white' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-800' }}"
                                        >
                                            <span class="flex min-w-0 items-center gap-2.5">
                                                <span class="{{ $subMenuItem->getIcon() ?: 'icon-list' }} shrink-0 text-lg {{ $subActive ? '!text-white' : 'text-gray-500 dark:text-gray-400' }}"></span>

                                                <span class="truncate">
                                                    {{ $subMenuItem->getName() }}
                                                </span>
                                            </span>

                                            @if ($subBadge > 0)
                                                <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold leading-none {{ $subActive ? 'bg-white/20 text-white' : 'bg-blue-50 text-brandColor dark:bg-gray-800 dark:text-blue-400' }}">
                                                    {{ $subBadge }}
                                                </span>
                                            @endif
                                        </a>
                                    @endforeach
                                </nav>
                            </div>
                        </div>
                    @else
                        <!-- Collapsed Sidebar Label Tooltip -->
                        <div
                            data-sidebar-flyout
                            data-flyout-key="{{ $menuKey }}"
                            class="pointer-events-none fixed z-[10003] hidden ltr:pl-2 rtl:pr-2"
                            :class="[hoveringMenu === '{{ $menuKey }}' ? 'group-[.sidebar-collapsed]/container:!flex' : 'hidden']"
                            :style="{ top: flyoutTop + 'px', [flyoutSide]: flyoutLeft + 'px' }"
                        >
                            <div class="whitespace-nowrap rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm font-medium text-gray-800 shadow-lg dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                                {{ $menuItem->getName() }}
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </nav>
    </div>

    {!! view_render_event('admin.layout.sidebar.toggle.before') !!}

    <!-- Collapse menu -->
    <v-sidebar-collapse></v-sidebar-collapse>

    {!! view_render_event('admin.layout.sidebar.toggle.after') !!}
</div>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-sidebar-collapse-template"
    >
        <div
            class="fixed bottom-0 w-full max-w-[200px] cursor-pointer border-t border-gray-200 bg-white px-4 transition-all duration-300 hover:bg-gray-100 dark:border-gray-800 dark:bg-gray-900 dark:hover:bg-gray-950 max-lg:hidden"
            :class="{'max-w-[70px]': isCollapsed}"
            :title="isCollapsed
                ? '@lang('admin::app.layouts.sidebar.expand')'
                : '@lang('admin::app.layouts.sidebar.collapse')'"
            @click="toggle"
        >
            <div class="flex items-center gap-2.5 p-1.5">
                <span
                    class="icon-left-arrow text-2xl transition-all"
                    :class="[isCollapsed ? 'ltr:rotate-[180deg] rtl:rotate-[0]' : 'ltr:rotate-[0] rtl:rotate-[180deg]']"
                ></span>
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-sidebar-collapse', {
            template: '#v-sidebar-collapse-template',

            data() {
                return {
                    isCollapsed: {{ request()->cookie('sidebar_collapsed') ?? 0 }},
                }
            },

            methods: {
                toggle() {
                    this.isCollapsed = parseInt(this.isCollapsedCookie()) ? 0 : 1;

                    var expiryDate = new Date();

                    expiryDate.setMonth(expiryDate.getMonth() + 1);

                    document.cookie = 'sidebar_collapsed=' + this.isCollapsed + '; path=/; expires=' + expiryDate.toGMTString();

                    this.$root.$refs.appLayout.classList.toggle('sidebar-collapsed');

                    this.$root.$refs.appLayout.classList.toggle('sidebar-not-collapsed');

                    this.$root.closeSidebarMenu?.();
                },

                isCollapsedCookie() {
                    const cookies = document.cookie.split(';');

                    for (const cookie of cookies) {
                        const [name, value] = cookie.trim().split('=');

                        if (name === 'sidebar_collapsed') {
                            return value;
                        }
                    }

                    return 0;
                },
            },
        });
    </script>
@endPushOnce
