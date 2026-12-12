<x-admin::layouts>
    <x-slot:title>
        @lang('attendance::app.admin.approvals.index.title')
    </x-slot>

    <div class="flex flex-col gap-4">
        <div class="box-shadow flex flex-wrap items-center justify-between gap-4 rounded-lg border border-gray-300 bg-white p-4 text-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <h1 class="text-xl font-bold text-gray-800 dark:text-white">
                @lang('attendance::app.admin.approvals.index.title')
            </h1>
        </div>

        <v-attendance-approvals>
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
                <template #body="{ isLoading, available, performAction }">
                    @include('attendance::partials.datagrid-body', ['actionsView' => 'attendance::admin.approvals.actions'])
                </template>
            </x-admin::datagrid>

            @if (bouncer()->hasPermission('attendance.approvals.edit'))
                <x-admin::form
                    v-slot="{ handleSubmit }"
                    as="div"
                    ref="reviewForm"
                >
                    <form @submit="handleSubmit($event, submitReview)">
                        <x-admin::modal ref="reviewModal">
                            <x-slot:header>
                                <p class="text-lg font-bold text-gray-800 dark:text-white">
                                    @{{ reviewAction?.title }}
                                </p>
                            </x-slot>

                            <x-slot:content>
                                <x-admin::form.control-group v-if="reviewAction?.index === 'override'">
                                    <x-admin::form.control-group.label for="review-status" class="required">
                                        @lang('attendance::app.employee.index.status')
                                    </x-admin::form.control-group.label>

                                    <x-admin::form.control-group.control type="select" id="review-status" name="status" rules="required">
                                        <option value="">@lang('attendance::app.admin.approvals.index.select-status')</option>

                                        @foreach (['present', 'absent', 'half_day', 'late'] as $status)
                                            <option value="{{ $status }}">@lang('attendance::app.status.'.$status)</option>
                                        @endforeach
                                    </x-admin::form.control-group.control>

                                    <x-admin::form.control-group.error control-name="status" />
                                </x-admin::form.control-group>

                                <x-admin::form.control-group>
                                    <x-admin::form.control-group.label for="reason" class="required">
                                        @lang('attendance::app.admin.approvals.index.review-reason-label')
                                    </x-admin::form.control-group.label>

                                    <x-admin::form.control-group.control
                                        type="textarea"
                                        id="reason"
                                        name="reason"
                                        rules="required|max:500"
                                        maxlength="500"
                                        :label="trans('attendance::app.admin.approvals.index.review-reason-label')"
                                    />

                                    <x-admin::form.control-group.error control-name="reason" />
                                </x-admin::form.control-group>
                            </x-slot>

                            <x-slot:footer>
                                <x-admin::button
                                    button-type="submit"
                                    class="primary-button justify-center"
                                    ::title="reviewAction?.title"
                                    ::loading="isProcessing"
                                    ::disabled="isProcessing"
                                />
                            </x-slot>
                        </x-admin::modal>
                    </form>
                </x-admin::form>
            @endif
        </script>

        <script type="module">
            app.component('v-attendance-approvals', {
                template: '#attendance-approvals-template',

                data() {
                    return {
                        isProcessing: false,
                        reviewAction: null,
                    };
                },

                methods: {
                    openReview(action) {
                        this.reviewAction = action;
                        this.$refs.reviewForm.resetForm();
                        this.$refs.reviewModal.open();
                    },

                    async submitReview(params, { setErrors }) {
                        this.isProcessing = true;

                        try {
                            const { data } = await this.$axios.post(this.reviewAction.url, params);
                            this.$refs.reviewModal.close();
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
                },
            });
        </script>
    @endPushOnce
</x-admin::layouts>
