<template>
    <!-- An inline confirmation instead of a browser dialog -->
    <div class="mt-2 flex flex-wrap items-center gap-2 text-sm" role="group" :aria-label="text">
        <span class="text-gray-900 dark:text-gray-300">{{ text }}</span>
        <button type="button" :disabled="busy"
                class="rounded-sm border-2 px-3 py-0.5 font-bold text-gray-700 border-gray-800 hover:bg-gray-100 dark:text-gray-300 dark:border-gray-300 dark:hover:bg-dark-raised disabled:opacity-50"
                @click="$emit('confirm')">Confirm</button>
        <button type="button" :disabled="busy" class="font-bold text-gray-600 dark:text-gray-500 hover:text-black dark:hover:text-gray-300" @click="$emit('cancel')">Cancel</button>
    </div>
</template>
<script>
    export default {
        props: {
            text: String,
            busy: Boolean,
        },
        emits: ['confirm', 'cancel'],
    }
</script>
