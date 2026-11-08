<template>
    <!-- Above every view, flip view and its drawer included -->
    <div class="fixed inset-x-0 bottom-6 z-50 flex justify-center px-4 pointer-events-none" role="status" aria-live="polite">
        <p v-if="notice.state.message"
           class="max-w-md rounded-sm px-4 py-2 text-sm font-bold shadow-lg bg-gray-900 text-white dark:bg-gray-200 dark:text-black">
            {{ notice.state.message }}
        </p>
    </div>
</template>
<script>
import {notice} from "../notice";

export default {
    data() {
        return {notice};
    },
};
</script>
