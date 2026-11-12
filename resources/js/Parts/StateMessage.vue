<script setup>
import {CircleAlert, Inbox, LoaderCircle} from 'lucide-vue-next';

// The shared empty, loading and error states: a message and, in the slot, the action that resolves it.
const props = defineProps({
    kind: {type: String, default: 'empty', validator: value => ['empty', 'loading', 'error'].includes(value)},
});
const icons = {empty: Inbox, loading: LoaderCircle, error: CircleAlert};
</script>

<template>
    <div :role="props.kind === 'error' ? 'alert' : 'status'"
         class="flex flex-col items-center gap-3 rounded-card border border-dashed px-6 py-10 text-center"
         :class="props.kind === 'error' ? 'border-danger-line bg-danger-soft text-danger' : 'border-line text-muted'">
        <component :is="icons[props.kind]" class="size-8" :class="{'animate-spin motion-reduce:animate-none': props.kind === 'loading'}" />
        <p class="max-w-prose"><slot /></p>
    </div>
</template>
