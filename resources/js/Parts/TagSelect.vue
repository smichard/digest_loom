<template>
    <div ref="root" class="min-w-40" @keydown="onKeydown">
        <ul v-if="chips.length" class="mb-1 flex flex-wrap gap-1" aria-label="Chosen tags">
            <li v-for="tag in chips" :key="tag" class="inline-flex items-center gap-1 rounded-sm border border-gray-300 dark:border-dark-line bg-gray-100 dark:bg-dark-surface pl-1.5 text-sm text-gray-900 dark:text-gray-300">
                #{{ tag }}
                <button type="button" class="px-1 text-gray-600 hover:text-black dark:text-gray-400 dark:hover:text-gray-200" :aria-label="`Remove #${tag}`" @click="toggle(tag)">&times;</button>
            </li>
        </ul>
        <p v-else class="mb-1 text-sm text-gray-600 dark:text-gray-500">All home page feeds</p>
        <button type="button" ref="button" :id="id" :disabled="!options.length" :aria-expanded="open ? 'true' : 'false'" :aria-controls="`${id}-list`"
                class="rounded-sm border border-gray-300 dark:border-dark-line px-2 py-0.5 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-dark-raised disabled:opacity-50"
                @click="togglePanel">
            {{ options.length ? 'Choose tags' : 'No tags yet' }}
        </button>
        <!-- Out of the table cell: a panel in the flow would be clipped by the table's overflow-x-auto and move the rows. -->
        <Teleport to="body">
            <fieldset v-if="open" ref="panel" :id="`${id}-list`" :style="panelStyle"
                      class="fixed z-50 max-w-[calc(100vw-1rem)] overflow-y-auto rounded-sm border border-gray-300 bg-white p-2 shadow-lg dark:border-dark-line dark:bg-dark-surface"
                      @keydown="onKeydown">
                <legend class="sr-only">Tags of this digest</legend>
                <label v-for="tag in options" :key="tag" class="flex cursor-pointer items-center gap-2 text-gray-900 dark:text-gray-400">
                    <input type="checkbox" :checked="modelValue.includes(tag)" @change="toggle(tag)"> #{{ tag }}
                </label>
            </fieldset>
        </Teleport>
    </div>
</template>

<script>
    import {chosenTags, dropdownPlacement, tagSelectKeyAction, toggleTag} from "../digest";

    // The tags of a digest as chips with a checkbox list to choose them; empty means all feeds on the home page
    export default {
        props: {
            modelValue: {
                type: Array,
                required: true,
            },
            // The tags of the user's feeds
            options: {
                type: Array,
                required: true,
            },
            id: {
                type: String,
                required: true,
            },
        },
        emits: ['update:modelValue'],
        data() {
            return {open: false, placement: null, minWidth: 0};
        },
        computed: {
            chips() {
                return chosenTags(this.modelValue, this.options);
            },
            // Hidden until it has been measured and placed, so it never shows at the top left for a frame
            panelStyle() {
                if (!this.placement) {
                    return {visibility: 'hidden', top: '0', left: '0'};
                }

                return {
                    top: `${this.placement.top}px`,
                    left: `${this.placement.left}px`,
                    minWidth: `${this.minWidth}px`,
                    maxHeight: `${this.placement.maxHeight}px`,
                };
            },
        },
        beforeUnmount() {
            this.stopListening();
        },
        methods: {
            toggle(tag) {
                this.$emit('update:modelValue', toggleTag(this.modelValue, tag, this.options));
                // A chip may wrap to a second line and push the button down; the panel follows it
                this.$nextTick(() => {
                    if (this.open) {
                        this.place();
                    }
                });
            },
            togglePanel() {
                if (this.open) {
                    this.closePanel();
                } else {
                    this.openPanel();
                }
            },
            openPanel() {
                this.placement = null;
                this.open = true;
                this.$nextTick(() => {
                    if (!this.open) {
                        return;
                    }
                    this.place();
                    document.addEventListener('click', this.closeOutside);
                    window.addEventListener('scroll', this.closeOnScroll, true);
                    window.addEventListener('resize', this.closeOnScroll);
                });
            },
            closePanel(focusButton = false) {
                this.open = false;
                this.placement = null;
                this.stopListening();
                if (focusButton) {
                    this.$refs.button.focus();
                }
            },
            stopListening() {
                document.removeEventListener('click', this.closeOutside);
                window.removeEventListener('scroll', this.closeOnScroll, true);
                window.removeEventListener('resize', this.closeOnScroll);
            },
            place() {
                const button = this.$refs.button;
                const panel = this.$refs.panel;
                if (!button || !panel) {
                    return;
                }
                this.minWidth = button.offsetWidth;
                this.placement = dropdownPlacement(button.getBoundingClientRect(), panel.scrollHeight, {width: window.innerWidth, height: window.innerHeight});
            },
            onKeydown(event) {
                if (tagSelectKeyAction(event.key, this.open) === 'close') {
                    event.stopPropagation();
                    this.closePanel(true);
                }
            },
            // A scroll would leave the panel behind; closing it is simpler than following the button
            closeOnScroll(event) {
                // Scrolling the list itself must not close it; its events would otherwise bubble up to the window
                if (event.type === 'scroll' && event.target instanceof Node && this.$refs.panel?.contains(event.target)) {
                    return;
                }
                this.closePanel();
            },
            closeOutside(event) {
                // The panel is teleported out of the root, so it counts as inside on its own
                const outside = !this.$refs.root.contains(event.target) && !this.$refs.panel?.contains(event.target);
                if (this.open && outside) {
                    this.closePanel();
                }
            },
        },
    }
</script>
