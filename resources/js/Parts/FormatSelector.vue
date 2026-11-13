<script setup>
import {AlignJustify, GalleryHorizontal, LayoutGrid, PanelTop, Rows3} from 'lucide-vue-next';

// The view selector of the posts: card, grid, list, compact and flip. In `block` mode its icons share the
// full width in equal parts, for the flip drawer.
defineProps({
    format: String,
    block: Boolean,
});
const emit = defineEmits(['change']);

const formats = [
    {value: 'card', label: 'Card View', icon: PanelTop},
    {value: 'grid', label: 'Grid View', icon: LayoutGrid},
    {value: 'list', label: 'List View', icon: Rows3},
    {value: 'compact', label: 'Compact View', icon: AlignJustify},
    {value: 'flip', label: 'Flip View', icon: GalleryHorizontal},
];
</script>

<template>
    <div role="group" aria-label="View"
         class="flex min-h-11 md:min-h-[2.375rem] divide-x divide-line overflow-hidden rounded-button border border-control text-muted"
         :class="{'w-full': block}">
        <button v-for="option in formats" :key="option.value" type="button"
                :title="option.label" :aria-label="option.label" :aria-pressed="format === option.value ? 'true' : 'false'"
                class="px-2.5 py-1.5 max-md:min-h-0 max-md:flex max-md:flex-1 max-md:items-center max-md:justify-center hover:bg-hover hover:text-ink focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring"
                :class="[{'flex flex-1 items-center justify-center': block}, {'bg-accent-soft! text-accent-text!': format === option.value}]"
                @click="emit('change', option.value)">
            <component :is="option.icon" />
        </button>
    </div>
</template>
