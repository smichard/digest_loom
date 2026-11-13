<template>
    <li ref="element" :data-url="item.url" class="flex gap-3 py-3" :class="{'relative z-10 rounded-sm bg-surface shadow-lg ring-2 ring-line ': isDragging}">
        <!-- Only the handle drags, so text selection, links and the Remove button keep working -->
        <button ref="handle" type="button" class="mt-0.5 h-6 shrink-0 cursor-grab touch-none rounded-sm px-1 text-muted hover:bg-hover hover:text-ink active:cursor-grabbing "
                :aria-label="`Drag ${item.title} to another place`" title="Drag to reorder"
                :disabled="disabled">
            <GripVertical class="size-4" />
        </button>

        <!-- The row's content and its last action, a post with Remove unless the list gives its own -->
        <slot :item="item">
            <div class="min-w-0 flex-1">
                <a :href="item.url" target="_blank" rel="noopener noreferrer" class="font-bold text-ink hover:underline break-words">{{ item.title }}</a>
                <p class="text-sm text-muted ">{{ item.feed_name }}</p>
                <p v-if="item.description" class="mt-1 text-sm text-ink break-words">{{ item.description }}</p>
            </div>
        </slot>

        <!-- Reordering without a pointer -->
        <div class="flex shrink-0 items-start gap-0.5">
            <button type="button" class="rounded-sm p-1 text-muted hover:bg-hover hover:text-ink disabled:opacity-30 "
                    :disabled="disabled || index === 0" :aria-label="`Move ${item.title} up`" title="Move up"
                    @click="$emit('move', -1)">
                <ChevronUp class="size-4" />
            </button>
            <button type="button" class="rounded-sm p-1 text-muted hover:bg-hover hover:text-ink disabled:opacity-30 "
                    :disabled="disabled || index === total - 1" :aria-label="`Move ${item.title} down`" title="Move down"
                    @click="$emit('move', 1)">
                <ChevronDown class="size-4" />
            </button>
        </div>

        <slot name="actions" :item="item">
            <button type="button" :disabled="removing" data-remove
                    class="ui-button self-start"
                    @click="$emit('remove', item)">Remove</button>
        </slot>
    </li>
</template>
<script>
import {ChevronDown, ChevronUp, GripVertical} from 'lucide-vue-next';
import {ref} from "vue";
import {useSortable} from "@dnd-kit/vue/sortable";

export default {
    components: {ChevronDown, ChevronUp, GripVertical},
    name: "SortableItem",
    props: {
        // The post shown in this row, with its URL as the row's identity and its title in labels and announcements
        item: Object,
        index: Number,
        total: Number,
        group: String,
        disabled: Boolean,
        // This row is being removed right now
        removing: Boolean,
    },
    emits: ["move", "remove"],
    setup(props) {
        const element = ref(null);
        const handle = ref(null);
        const {isDragging} = useSortable({
            id: () => props.item.url,
            index: () => props.index,
            element,
            handle,
            group: () => props.group,
        });

        return {element, handle, isDragging};
    },
};
</script>
