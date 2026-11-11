<template>
    <div>
        <DragDropProvider @dragEnd="onDragEnd">
            <ol :key="listKey" ref="list" v-bind="$attrs">
                <SortableItem v-for="(item, index) in order" :key="item.url" :item="item" :index="index" :total="order.length" :group="group" :disabled="disabled"
                              @move="move(index, $event)">
                    <slot name="item" :item="item" />

                    <template #actions>
                        <slot name="actions" :item="item" />
                    </template>
                </SortableItem>
            </ol>
        </DragDropProvider>

        <!-- Every move, drop and cancel is announced here -->
        <p class="sr-only" role="status" aria-live="polite">{{ announcement }}</p>
    </div>
</template>
<script>
import {DragDropProvider} from "@dnd-kit/vue";
import {isSortable} from "@dnd-kit/vue/sortable";
import SortableItem from "./SortableItem.vue";
import {moveItem} from "../sortable";

/**
 * A list whose rows can be dragged by their handle. It keeps its own copy of the order, reorders at once
 * on a drop and emits the new list, so the page decides what to do with it (and saves it).
 */
export default {
    components: {DragDropProvider, SortableItem},
    // The class and other attributes belong to the <ol>
    inheritAttrs: false,
    props: {
        // The posts, each identified by its url
        items: {
            type: Array,
            default: () => [],
        },
        // Rows only sort within their own group
        group: {
            type: String,
            default: "items",
        },
        disabled: Boolean,
    },
    emits: ["reorder", "cancel"],
    data() {
        return {
            order: [...this.items],
            // Bumped after a drag: the library moves DOM nodes itself, so the list is rebuilt from the model
            listKey: 0,
            // The last change, read out by the live region
            announcement: "",
        };
    },
    watch: {
        items(items) {
            // The page may hand back the order this list just emitted
            if (items !== this.order) {
                this.order = [...items];
            }
        },
    },
    methods: {
        // The move buttons, the same path as a drop
        move(index, delta) {
            const to = index + delta;
            if (to < 0 || to >= this.order.length) {
                return;
            }
            const [item] = this.order.slice(index, index + 1);
            this.order = moveItem(this.order, index, to);
            this.$emit("reorder", this.order);
            this.announcement = `'${item.title}' moved to position ${to + 1} of ${this.order.length}`;
        },
        onDragEnd(event) {
            // The library reorders the DOM as it goes, so the list is rebuilt from this list's own order
            this.listKey += 1;

            const source = event.operation?.source;
            const initialIndex = source && typeof source.initialIndex === "number" ? source.initialIndex : null;
            const moved = initialIndex !== null ? this.order[initialIndex] : null;
            const title = moved?.title ?? null;

            if (event.canceled) {
                if (title !== null) {
                    this.announcement = `'${title}' returned to its place`;
                }
                this.focusRow(moved?.url);
                this.$emit("cancel");
                return;
            }
            if (!source || !isSortable(source)) {
                return;
            }
            const {index} = source;
            if (initialIndex === null || typeof index !== "number" || initialIndex === index) {
                return;
            }
            this.order = moveItem(this.order, initialIndex, index);
            this.$emit("reorder", this.order);
            this.announcement = `'${title}' moved to position ${index + 1} of ${this.order.length}`;
            this.focusRow(moved?.url);
        },
        // The list is rebuilt after a drag, so focus goes back to the row that moved
        focusRow(url) {
            if (!url) {
                return;
            }
            this.$nextTick(() => {
                const row = Array.from(this.$el.querySelectorAll("[data-url]")).find(element => element.dataset.url === url);
                row?.querySelector('button[aria-label^="Drag "]')?.focus();
            });
        },
    },
};
</script>
