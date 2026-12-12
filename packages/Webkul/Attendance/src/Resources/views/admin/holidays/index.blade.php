<x-admin::layouts>
    <x-slot:title>
        @lang('attendance::app.admin.holidays.index.title')
    </x-slot>

    <div class="flex flex-col gap-4">
        <!-- Header section -->
        <div class="box-shadow flex flex-wrap items-center justify-between gap-4 rounded-lg border border-gray-300 bg-white p-4 text-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <div class="flex flex-col gap-2">
                <h1 class="text-xl font-bold text-gray-800 dark:text-white">
                    @lang('attendance::app.admin.holidays.index.title')
                </h1>
            </div>

            <div class="flex items-center gap-x-2.5">
                @if (bouncer()->hasPermission('attendance.holidays.create'))
                    <button
                        type="button"
                        class="primary-button"
                        @click="$refs.holidaySettings.openModal()"
                    >
                        @lang('attendance::app.admin.holidays.index.create-btn')
                    </button>
                @endif
            </div>
        </div>

        <v-attendance-holidays ref="holidaySettings">
            <x-admin::shimmer.datagrid />
        </v-attendance-holidays>
    </div>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="attendance-holidays-template"
        >
            <x-admin::datagrid
                :src="route('admin.attendance.holidays.index')"
                ref="datagrid"
            >
                <template #body="{ isLoading, available, performAction }">
                    @include('attendance::partials.datagrid-body', ['actionsView' => 'attendance::admin.holidays.actions'])
                </template>
            </x-admin::datagrid>

            <x-admin::form
                v-slot="{ meta, errors, handleSubmit }"
                as="div"
                ref="modalForm"
            >
                <form @submit="handleSubmit($event, updateOrCreate)">
                    <x-admin::modal ref="holidayUpdateAndCreateModal">
                        <x-slot:header>
                            <p class="text-lg font-bold text-gray-800 dark:text-white">
                                @{{
                                    holidayId
                                    ? "@lang('attendance::app.admin.holidays.index.edit-title')"
                                    : "@lang('attendance::app.admin.holidays.index.create-title')"
                                }}
                            </p>
                        </x-slot>

                        <x-slot:content>
                            <x-admin::form.control-group>
                                <x-admin::form.control-group.label for="date" class="required">
                                    @lang('attendance::app.admin.holidays.index.create.date')
                                </x-admin::form.control-group.label>

                                <x-admin::form.control-group.control
                                    type="date"
                                    id="date"
                                    name="date"
                                    rules="required"
                                    :label="trans('attendance::app.admin.holidays.index.create.date')"
                                />

                                <x-admin::form.control-group.error control-name="date" />
                            </x-admin::form.control-group>

                            <x-admin::form.control-group>
                                <x-admin::form.control-group.label for="title" class="required">
                                    @lang('attendance::app.admin.holidays.index.create.title')
                                </x-admin::form.control-group.label>

                                <x-admin::form.control-group.control
                                    type="text"
                                    id="title"
                                    name="title"
                                    rules="required"
                                    :label="trans('attendance::app.admin.holidays.index.create.title')"
                                    :placeholder="trans('attendance::app.admin.holidays.index.create.title')"
                                />

                                <x-admin::form.control-group.error control-name="title" />
                            </x-admin::form.control-group>

                            <x-admin::form.control-group>
                                <x-admin::form.control-group.label for="is_recurring_yearly">
                                    @lang('attendance::app.admin.holidays.index.create.recurring')
                                </x-admin::form.control-group.label>

                                <x-admin::form.control-group.control type="select" id="is_recurring_yearly" name="is_recurring_yearly">
                                    <option value="0">@lang('attendance::app.admin.holidays.index.no')</option>
                                    <option value="1">@lang('attendance::app.admin.holidays.index.yes')</option>
                                </x-admin::form.control-group.control>

                                <x-admin::form.control-group.error control-name="is_recurring_yearly" />
                            </x-admin::form.control-group>
                        </x-slot>

                        <x-slot:footer>
                            <x-admin::button
                                button-type="submit"
                                class="primary-button justify-center"
                                :title="trans('attendance::app.admin.holidays.index.create.save-btn')"
                                ::loading="isProcessing"
                                ::disabled="isProcessing"
                            />
                        </x-slot>
                    </x-admin::modal>
                </form>
            </x-admin::form>
        </script>

        <script type="module">
            app.component('v-attendance-holidays', {
                template: '#attendance-holidays-template',

                data() {
                    return {
                        isProcessing: false,
                        holidayId: null,
                    };
                },

                methods: {
                    openModal() {
                        this.holidayId = null;
                        this.$refs.modalForm.resetForm({ values: { is_recurring_yearly: '0' } });
                        this.$refs.holidayUpdateAndCreateModal.open();
                    },

                    async updateOrCreate(params, { setErrors }) {
                        this.isProcessing = true;

                        try {
                            const { data } = this.holidayId
                                ? await this.$axios.put(@js(route('admin.attendance.holidays.update', ':id')).replace(':id', this.holidayId), params)
                                : await this.$axios.post(@js(route('admin.attendance.holidays.store')), params);

                            this.$refs.holidayUpdateAndCreateModal.close();
                            this.$emitter.emit('add-flash', { type: 'success', message: data.message });
                            this.$refs.datagrid.get();
                        } catch (error) {
                            if (error.response?.status === 422) {
                                setErrors(error.response.data.errors);
                            } else {
                                this.$emitter.emit('add-flash', { type: 'error', message: @js(trans('attendance::app.request-failed')) });
                            }
                        } finally {
                            this.isProcessing = false;
                        }
                    },

                    async editModal(url) {
                        try {
                            const { data: { data: holiday } } = await this.$axios.get(url);
                            this.holidayId = holiday.id;

                            this.$refs.modalForm.resetForm({ values: {
                                date: holiday.date,
                                title: holiday.title,
                                is_recurring_yearly: holiday.is_recurring_yearly ? '1' : '0',
                            } });

                            this.$refs.holidayUpdateAndCreateModal.open();
                        } catch {
                            this.$emitter.emit('add-flash', { type: 'error', message: @js(trans('attendance::app.request-failed')) });
                        }
                    },
                },
            });
        </script>
    @endPushOnce
</x-admin::layouts>
