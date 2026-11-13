<template>
    <div>
        <DragDropProvider :plugins="plugins" @dragEnd="onDragEnd">
            <ol :key="listKey" ref="list" v-bind="$attrs">
                <!-- Rows with the content and actions the list was given. Passed-on slots re-render every row on a move,
                     so the posts list, which can be long, keeps the rows' own content -->
                <template v-if="hasSlots">
                    <SortableItem v-for="(item, index) in order" :key="item.url" :item="item" :index="index" :total="order.length" :group="group" :disabled="disabled"
                                  class="flex-wrap" @move="move(index, $event)">
                        <template v-for="(_, name) in $slots" #[name]="slotProps"><slot :name="name" v-bind="slotProps" /></template>
                    </SortableItem>
                </template>
                <template v-else>
                    <SortableItem v-for="(item, index) in order" :key="item.url" :item="item" :index="index" :total="order.length" :group="group" :disabled="disabled"
                                  :removing="removing === item.url" @move="move(index, $event)" @remove="$emit('remove', $event)" />
                </template>
            </ol>
        </DragDropProvider>

        <!-- Every move, drop and cancel is announced here -->
        <p class="sr-only" role="status" aria-live="polite">{{ announcement }}</p>

        <div v-if="save" class="mt-2 flex min-h-6 flex-wrap items-center gap-3 text-sm">
            <p v-if="status" data-save-status class="m-0" :class="statusError ? 'text-danger ' : 'text-muted '" role="status">{{ status }}</p>
            <button v-if="canUndo" type="button" class="font-bold underline hover:no-underline" @click="undo">Undo</button>
        </div>
    </div>
</template>
<script>
import {DragDropProvider} from "@dnd-kit/vue";
import {defaultPreset, Feedback} from "@dnd-kit/dom";
import {isSortable} from "@dnd-kit/vue/sortable";
import SortableItem from "./SortableItem.vue";
import {moveItem} from "../sortable";

// Several quick moves are saved together, after the last one
const SAVE_DELAY_MS = 500;
// How long "Order saved" stays, and how long the order can be undone
const STATUS_VISIBLE_MS = 4000;
const UNDO_VISIBLE_MS = 8000;
const NOT_SAVED = "The order could not be saved. Please try again.";

// The default plugins, but a dropped row lands at once: the drop animation flies a copy of the row, with its
// buttons, to a place that the rebuild of the list has already replaced
const plugins = defaultPreset.plugins.map(plugin => (plugin === Feedback ? Feedback.configure({dropAnimation: null}) : plugin));

const urlsOf = items => items.map(item => item.url);

/**
 * A list whose rows can be dragged by their handle. It keeps its own copy of the order, reorders at once
 * on a drop, and saves the new order through the given `save` function after a short pause, with one
 * request in flight. A failed save puts the last saved order back.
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
        // (urls) => Promise<{ok, message}>. Without it the list only reorders locally.
        save: {
            type: Function,
            default: null,
        },
        // The url of the row being removed right now, if any
        removing: {
            type: String,
            default: null,
        },
        disabled: Boolean,
    },
    emits: ["reorder", "cancel", "remove"],
    data() {
        return {
            plugins,
            order: [...this.items],
            // The order the server last confirmed, restored when a save fails
            savedOrder: [...this.items],
            // The order before the last change, for Undo
            undoOrder: null,
            // Bumped after a drag: the library moves DOM nodes itself, so the list is rebuilt from the model
            listKey: 0,
            // The last change, read out by the live region
            announcement: "",
            status: "",
            statusError: false,
            saving: false,
            // A change arrived while a save was in flight
            queued: false,
            saveTimer: null,
            statusTimer: null,
            undoTimer: null,
        };
    },
    computed: {
        hasSlots() {
            return Boolean(this.$slots.default || this.$slots.actions);
        },
        canUndo() {
            return this.undoOrder !== null;
        },
    },
    watch: {
        items(items) {
            // The page may hand back the order this list just emitted
            if (items !== this.order) {
                this.order = [...items];
                this.savedOrder = [...items];
            }
        },
    },
    beforeUnmount() {
        clearTimeout(this.saveTimer);
        clearTimeout(this.statusTimer);
        clearTimeout(this.undoTimer);
    },
    methods: {
        // The move buttons, the same path as a drop
        move(index, delta) {
            const to = index + delta;
            if (to < 0 || to >= this.order.length) {
                return;
            }
            const before = [...this.order];
            const [item] = this.order.slice(index, index + 1);
            this.applyChange(moveItem(this.order, index, to), before);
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
            const before = [...this.order];
            this.applyChange(moveItem(this.order, initialIndex, index), before);
            this.announcement = `'${title}' moved to position ${index + 1} of ${this.order.length}`;
            this.focusRow(moved?.url);
        },
        /**
         * Show the new order at once, remember the one before it for Undo and save it after the pause.
         */
        applyChange(next, before) {
            this.order = next;
            this.undoOrder = before;
            clearTimeout(this.undoTimer);
            this.undoTimer = setTimeout(() => {
                this.undoOrder = null;
            }, UNDO_VISIBLE_MS);
            this.$emit("reorder", this.order);
            this.scheduleSave();
        },
        scheduleSave() {
            clearTimeout(this.saveTimer);
            this.saveTimer = null;
            if (!this.save) {
                return;
            }
            if (this.saving) {
                // The order changed while a save is in flight: save again when it is done
                this.queued = true;
                return;
            }
            this.saveTimer = setTimeout(this.flush, SAVE_DELAY_MS);
        },
        async flush() {
            clearTimeout(this.saveTimer);
            this.saveTimer = null;
            if (!this.save) {
                return;
            }
            const sent = [...this.order];
            if (urlsOf(sent).join("\n") === urlsOf(this.savedOrder).join("\n")) {
                this.queued = false;
                return;
            }
            if (this.saving) {
                this.queued = true;
                return;
            }

            this.saving = true;
            this.setStatus("Saving…", false, 0);
            let result;
            try {
                result = await this.save(urlsOf(sent));
            } catch {
                result = {ok: false};
            }
            this.saving = false;

            if (result?.ok) {
                this.savedOrder = sent;
                this.setStatus("Order saved", false, STATUS_VISIBLE_MS);
                if (this.queued) {
                    this.queued = false;
                    this.scheduleSave();
                }
                return;
            }

            // Back to the last order the server confirmed
            this.queued = false;
            this.order = [...this.savedOrder];
            this.undoOrder = null;
            clearTimeout(this.undoTimer);
            this.undoTimer = null;
            this.listKey += 1;
            this.setStatus(result?.message || NOT_SAVED, true, 0);
            this.$emit("reorder", this.order);
        },
        undo() {
            if (this.undoOrder === null) {
                return;
            }
            const target = this.undoOrder;
            this.undoOrder = null;
            clearTimeout(this.undoTimer);
            this.undoTimer = null;

            this.order = [...target];
            this.$emit("reorder", this.order);
            this.scheduleSave();
        },
        setStatus(text, error, clearAfterMs) {
            clearTimeout(this.statusTimer);
            this.statusTimer = null;
            this.status = text;
            this.statusError = error;
            if (clearAfterMs > 0) {
                this.statusTimer = setTimeout(() => {
                    this.status = "";
                }, clearAfterMs);
            }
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
