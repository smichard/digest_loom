<template>
    <li ref="element" :data-url="item.url" class="flex gap-3 py-3" :class="{'relative z-10 rounded-sm bg-white shadow-lg ring-2 ring-gray-300 dark:bg-dark-surface dark:ring-dark-line': isDragging}">
        <!-- Only the handle drags, so text selection, links and the Remove button keep working -->
        <button ref="handle" type="button" class="mt-0.5 h-6 shrink-0 cursor-grab touch-none rounded-sm px-1 text-gray-500 hover:bg-gray-100 hover:text-gray-900 active:cursor-grabbing dark:text-gray-500 dark:hover:bg-dark-raised dark:hover:text-gray-300"
                :aria-label="`Drag ${item.title} to another place`" title="Drag to reorder"
                :disabled="disabled">
            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                <path d="M7 2a2 2 0 1 1 .001 4.001A2 2 0 0 1 7 2zm0 6a2 2 0 1 1 .001 4.001A2 2 0 0 1 7 8zm0 6a2 2 0 1 1 .001 4.001A2 2 0 0 1 7 14zm6-8a2 2 0 1 1-.001-4.001A2 2 0 0 1 13 6zm0 2a2 2 0 1 1 .001 4.001A2 2 0 0 1 13 8zm0 6a2 2 0 1 1 .001 4.001A2 2 0 0 1 13 14z"/>
            </svg>
        </button>

        <div class="min-w-0 flex-1">
            <a :href="item.url" target="_blank" rel="noopener noreferrer" class="font-bold text-black dark:text-gray-300 hover:underline break-words">{{ item.title }}</a>
            <p class="text-sm text-gray-600 dark:text-gray-500">{{ item.feed_name }}</p>
            <p v-if="item.description" class="mt-1 text-sm text-gray-700 dark:text-gray-400 break-words">{{ item.description }}</p>
        </div>

        <!-- Reordering without a pointer -->
        <div class="flex shrink-0 items-start gap-0.5">
            <button type="button" class="rounded-sm p-1 text-gray-500 hover:bg-gray-100 hover:text-gray-900 disabled:opacity-30 dark:text-gray-500 dark:hover:bg-dark-raised dark:hover:text-gray-300"
                    :disabled="disabled || index === 0" :aria-label="`Move ${item.title} up`" title="Move up"
                    @click="$emit('move', -1)">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                    <path fill-rule="evenodd" d="M7.646 4.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1-.708.708L8 5.707l-5.646 5.647a.5.5 0 0 1-.708-.708z"/>
                </svg>
            </button>
            <button type="button" class="rounded-sm p-1 text-gray-500 hover:bg-gray-100 hover:text-gray-900 disabled:opacity-30 dark:text-gray-500 dark:hover:bg-dark-raised dark:hover:text-gray-300"
                    :disabled="disabled || index === total - 1" :aria-label="`Move ${item.title} down`" title="Move down"
                    @click="$emit('move', 1)">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                    <path fill-rule="evenodd" d="M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z"/>
                </svg>
            </button>
        </div>

        <button type="button" :disabled="removing" data-remove
                class="self-start rounded-sm border-2 px-3 py-1 text-sm font-bold text-gray-700 border-gray-300 hover:bg-gray-100 disabled:opacity-50 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised"
                @click="$emit('remove', item)">Remove</button>
    </li>
</template>
<script>
import {ref} from "vue";
import {useSortable} from "@dnd-kit/vue/sortable";

export default {
    name: "SortableItem",
    props: {
        // The post shown in this row, with its URL as the row's identity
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
