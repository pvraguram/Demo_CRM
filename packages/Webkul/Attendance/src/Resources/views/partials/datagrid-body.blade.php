<template v-if="isLoading">
    <x-admin::shimmer.datagrid.table.body />
</template>

<template v-else-if="available.records.length">
    <template v-for="record in available.records" :key="record.id">
        <div
            class="row grid items-center gap-2.5 border-b px-4 py-4 text-gray-800 hover:bg-gray-50 dark:border-gray-800 dark:text-gray-300 dark:hover:bg-gray-950 max-lg:hidden"
            :style="{ gridTemplateColumns: 'repeat(' + (available.columns.filter(column => column.visibility).length + Number(available.actions.length > 0)) + ', minmax(0, 1fr))' }"
        >
            <p
                v-for="column in available.columns.filter(column => column.visibility)"
                :key="column.index"
                class="break-words"
                v-text="record[column.index] ?? '—'"
            ></p>

            @include($actionsView)
        </div>

        <div class="hidden border-b px-4 py-4 dark:border-gray-800 max-lg:block">
            <dl class="grid gap-2 text-sm">
                <div
                    v-for="column in available.columns.filter(column => column.visibility)"
                    :key="column.index"
                    class="flex flex-wrap items-baseline justify-between gap-2"
                >
                    <dt class="text-gray-600 dark:text-gray-300" v-text="column.label"></dt>
                    <dd class="break-words font-medium text-gray-800 dark:text-white" v-text="record[column.index] ?? '—'"></dd>
                </div>
            </dl>

            @include($actionsView, ['mobile' => true])
        </div>
    </template>
</template>

<div v-else class="px-4 py-4 text-center text-sm text-gray-600 dark:text-gray-300">
    @lang('admin::app.components.datagrid.table.no-records-available')
</div>
