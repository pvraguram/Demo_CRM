<x-admin::layouts>
    <x-slot:title>
        @lang('attendance::app.admin.approvals.index.title')
    </x-slot>

    <div class="flex flex-col gap-4">
        <div class="flex items-center justify-between rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm shadow-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <div class="text-xl font-bold dark:text-white">
                @lang('attendance::app.admin.approvals.index.title')
            </div>
        </div>

        <v-attendance-approvals ref="approvalSettings">
            <x-admin::shimmer.datagrid />
        </v-attendance-approvals>
    </div>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="attendance-approvals-template"
        >
            <x-admin::datagrid
                :src="route('admin.attendance.approvals.index')"
                ref="datagrid"
            >
                <template #body="{
                    isLoading,
                    available,
                    applied,
                    selectAll,
                    sort,
                    performAction
                }">
                    <template v-if="isLoading">
                        <x-admin::shimmer.datagrid.table.body />
                    </template>

                    <template v-else>
                        <div
                            v-for="record in available.records"
                            class="row grid items-center gap-2.5 border-b px-4 py-4 text-gray-600 transition-all hover:bg-gray-50 dark:border-gray-800 dark:text-gray-300 dark:hover:bg-gray-950 max-lg:hidden"
                            :style="`grid-template-columns: repeat(${gridsCount}, minmax(0, 1fr))`"
                        >
                            <p class="break-words">@{{ record.employee_name }}</p>
                            <p>@{{ record.date }}</p>
                            <p>@{{ record.check_in_time }}</p>
                            <p>@{{ record.check_out_time }}</p>
                            <p>@{{ record.status }}</p>

                            <div class="flex justify-end gap-1">
                                <a @click="performAction(record.actions.find(action => action.index === 'approve'))">
                                    <span
                                        :class="record.actions.find(action => action.index === 'approve')?.icon"
                                        class="cursor-pointer rounded-md p-1.5 text-2xl transition-all hover:bg-gray-200 dark:hover:bg-gray-800 max-sm:place-self-center"
                                        title="@lang('attendance::app.admin.approvals.index.datagrid.approve')"
                                    >
                                    </span>
                                </a>

                                <a @click="openRejectModal(record.id)">
                                    <span
                                        class="icon-cancel cursor-pointer rounded-md p-1.5 text-2xl transition-all hover:bg-gray-200 dark:hover:bg-gray-800 max-sm:place-self-center"
                                        title="@lang('attendance::app.admin.approvals.index.datagrid.reject')"
                                    >
                                    </span>
                                </a>
                            </div>
                        </div>

                        <!-- Mobile Card View -->
                        <div
                            class="hidden border-b px-4 py-4 text-black dark:border-gray-800 dark:text-gray-300 max-lg:block"
                            v-for="record in available.records"
                        >
                            <div class="mb-2 flex items-center justify-between">
                                <div class="flex w-full items-center justify-end">
                                    <a @click="performAction(record.actions.find(action => action.index === 'approve'))">
                                        <span
                                            :class="record.actions.find(action => action.index === 'approve')?.icon"
                                            class="cursor-pointer rounded-md p-1.5 text-2xl transition-all hover:bg-gray-200 dark:hover:bg-gray-800 max-sm:place-self-center"
                                        >
                                        </span>
                                    </a>

                                    <a @click="openRejectModal(record.id)">
                                        <span
                                            class="icon-cancel cursor-pointer rounded-md p-1.5 text-2xl transition-all hover:bg-gray-200 dark:hover:bg-gray-800 max-sm:place-self-center"
                                        >
                                        </span>
                                    </a>
                                </div>
                            </div>

                            <div class="grid gap-2">
                                <template v-for="column in available.columns">
                                    <div class="flex flex-wrap items-baseline gap-x-2">
                                        <span class="text-slate-600 dark:text-gray-300" v-html="column.label + ':'"></span>
                                        <span class="break-words font-medium text-slate-900 dark:text-white" v-html="record[column.index]"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </template>
            </x-admin::datagrid>

            <!--
                Reject needs a mandatory reason, which a plain DataGrid row
                action can't collect — so unlike Approve (fired directly via
                performAction), Reject opens this dedicated small modal.
            -->
            <x-admin::form
                v-slot="{ handleSubmit }"
                as="div"
                ref="rejectModalForm"
            >
                <form @submit="handleSubmit($event, submitReject)">
                    <x-admin::modal ref="rejectModal">
                        <x-slot:header>
                            <p class="text-lg font-bold text-gray-800 dark:text-white">
                                @lang('attendance::app.admin.approvals.index.reject-title')
                            </p>
                        </x-slot>

                        <x-slot:content>
                            <x-admin::form.control-group>
                                <x-admin::form.control-group.label class="required">
                                    @lang('attendance::app.admin.approvals.index.reject-reason-label')
                                </x-admin::form.control-group.label>

                                <x-admin::form.control-group.control
                                    type="textarea"
                                    id="reason"
                                    name="reason"
                                    rules="required"
                                    :label="trans('attendance::app.admin.approvals.index.reject-reason-label')"
                                />

                                <x-admin::form.control-group.error control-name="reason" />
                            </x-admin::form.control-group>
                        </x-slot>

                        <x-slot:footer>
                            <x-admin::button
                                button-type="submit"
                                class="primary-button justify-center"
                                :title="trans('attendance::app.admin.approvals.index.datagrid.reject')"
                                ::loading="isProcessing"
                                ::disabled="isProcessing"
                            />
                        </x-slot>
                    </x-admin::modal>
                </form>
            </x-admin::form>
        </script>

        <script type="module">
            app.component('v-attendance-approvals', {
                template: '#attendance-approvals-template',

                data() {
                    return {
                        isProcessing: false,
                        selectedId: null,
                    };
                },

                computed: {
                    gridsCount() {
                        let count = this.$refs.datagrid.available.columns.length;

                        if (this.$refs.datagrid.available.actions.length) {
                            ++count;
                        }

                        return count;
                    },
                },

                methods: {
                    openRejectModal(id) {
                        this.selectedId = id;

                        this.$refs.rejectModal.toggle();
                    },

                    submitReject(params, { resetForm, setErrors }) {
                        this.isProcessing = true;

                        this.$axios.post(
                            "{{ route('admin.attendance.approvals.reject', ':id') }}".replace(':id', this.selectedId),
                            { reason: params.reason }
                        ).then(response => {
                            this.isProcessing = false;

                            this.$refs.rejectModal.toggle();

                            this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });

                            this.$refs.datagrid.get();

                            resetForm();
                        }).catch(error => {
                            this.isProcessing = false;

                            if (error.response.status === 422) {
                                setErrors(error.response.data.errors);
                            }
                        });
                    },
                },
            });
        </script>
    @endPushOnce
</x-admin::layouts>
