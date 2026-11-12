<template>
    <!-- An inline confirmation instead of a browser dialog -->
    <div class="mt-2 flex flex-wrap items-center gap-2 text-sm" role="group" :aria-label="text">
        <span class="text-ink ">{{ text }}</span>
        <button type="button" :disabled="busy"
                class="rounded-sm border-2 px-3 py-0.5 font-bold text-ink border-ink hover:bg-hover disabled:opacity-50"
                @click="$emit('confirm')">Confirm</button>
        <button type="button" :disabled="busy" class="font-bold text-muted hover:text-ink " @click="$emit('cancel')">Cancel</button>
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
