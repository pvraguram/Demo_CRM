<div v-if="record.actions.length" class="flex flex-wrap justify-end gap-1 {{ empty($mobile) ? '' : 'mt-3' }}">
    <button
        v-for="action in record.actions"
        :key="action.index"
        type="button"
        class="cursor-pointer rounded-md p-1.5 text-2xl text-gray-600 transition-all hover:bg-gray-200 dark:text-gray-300 dark:hover:bg-gray-800"
        :class="action.icon"
        :aria-label="action.title"
        :title="action.title"
        @click="action.index === 'approve' ? performAction(action) : openReview(action)"
    ></button>
</div>
