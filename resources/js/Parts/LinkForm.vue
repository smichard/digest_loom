<template>
    <Teleport to="body">
        <div class="fixed inset-0 z-50 overflow-y-auto bg-black/40 p-4" @click.self="$emit('close')">
            <div ref="dialog" role="dialog" aria-modal="true" :aria-label="`Custom links for ${post.title}`"
                 class="mx-auto mt-10 w-full max-w-lg rounded-sm border border-gray-300 bg-white p-4 shadow-xl dark:border-dark-line dark:bg-dark-surface sm:mt-24">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="font-bold text-black dark:text-gray-300">Custom links</h3>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-500">
                            Shown with this post wherever it appears for you, and in the digests and newsletters you send.
                        </p>
                    </div>
                    <button ref="closeButton" type="button" aria-label="Close"
                            class="-mt-1 rounded-sm p-1 text-gray-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-dark-raised"
                            @click="$emit('close')">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"><path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z"/></svg>
                    </button>
                </div>

                <form v-if="editing || !full" class="mt-4" @submit.prevent="save">
                    <label :for="`${uid}-url`" class="block text-sm font-bold text-gray-900 dark:text-gray-300">Link address</label>
                    <input :id="`${uid}-url`" ref="urlInput" v-model="url" type="text" inputmode="url" autocomplete="off"
                           :aria-invalid="fieldErrors.url ? 'true' : 'false'"
                           placeholder="https://…"
                           class="mt-1 w-full rounded-sm border border-gray-300 bg-white px-2 py-1 text-sm dark:border-dark-line dark:bg-dark-page">
                    <p v-if="fieldErrors.url" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ fieldErrors.url }}</p>

                    <label :for="`${uid}-label`" class="mt-3 block text-sm font-bold text-gray-900 dark:text-gray-300">Label <span class="font-normal text-gray-600 dark:text-gray-500">(optional, up to 50 characters)</span></label>
                    <input :id="`${uid}-label`" ref="labelInput" v-model="label" type="text" maxlength="50" autocomplete="off"
                           :aria-invalid="fieldErrors.label ? 'true' : 'false'"
                           placeholder="Archive, my take, related reading…"
                           class="mt-1 w-full rounded-sm border border-gray-300 bg-white px-2 py-1 text-sm dark:border-dark-line dark:bg-dark-page">
                    <p v-if="fieldErrors.label" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ fieldErrors.label }}</p>

                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <button type="submit" :disabled="busy"
                                class="rounded-sm border-2 border-gray-800 px-3 py-1 font-bold text-gray-700 hover:bg-gray-100 disabled:opacity-50 dark:border-gray-300 dark:text-gray-300 dark:hover:bg-dark-raised">
                            {{ editing ? 'Save' : 'Add link' }}
                        </button>
                        <button v-if="editing" type="button" :disabled="busy" class="font-bold text-gray-600 hover:text-black disabled:opacity-50 dark:text-gray-500 dark:hover:text-gray-300"
                                @click="cancelEdit">Cancel</button>
                        <p v-if="count" class="ml-auto text-sm text-gray-600 dark:text-gray-500">{{ count }} of {{ max }} links</p>
                    </div>
                </form>
                <p v-else class="mt-4 rounded-sm border border-gray-300 px-3 py-2 text-sm text-gray-700 dark:border-dark-line dark:text-gray-400">
                    Ten links is the maximum. Delete one to add another.
                </p>

                <p v-if="message" role="status" class="mt-3 text-sm text-red-600 dark:text-red-400">{{ message }}</p>

                <ul v-if="links.length" class="mt-4 divide-y divide-gray-200 border-t border-gray-200 dark:divide-dark-raised dark:border-dark-raised">
                    <li v-for="link in links" :key="link.id" class="py-2">
                        <div class="flex items-center gap-3">
                            <a :href="link.url" target="_blank" rel="noopener noreferrer" :title="link.url"
                               class="min-w-0 flex-1 truncate text-sm text-gray-900 underline decoration-gray-400 hover:text-black dark:text-gray-300 dark:hover:text-gray-100">{{ labelOf(link) }}</a>
                            <button type="button" :disabled="busy" :aria-label="`Edit link ${labelOf(link)}`"
                                    class="text-sm font-bold text-gray-600 hover:text-black disabled:opacity-50 dark:text-gray-500 dark:hover:text-gray-300"
                                    @click="startEdit(link)">Edit</button>
                            <button type="button" :disabled="busy" :aria-label="`Delete link ${labelOf(link)}`"
                                    class="text-sm font-bold text-gray-600 hover:text-black disabled:opacity-50 dark:text-gray-500 dark:hover:text-gray-300"
                                    @click="askDelete(link)">Delete</button>
                        </div>
                        <InlineConfirm v-if="confirming === link.id" :text="`Delete “${labelOf(link)}”?`" :busy="busy"
                                       @confirm="remove(link)" @cancel="confirming = null" />
                    </li>
                </ul>
                <p v-else class="mt-4 text-sm text-gray-600 dark:text-gray-500">No links yet.</p>
            </div>
        </div>
    </Teleport>
</template>
<script>
import InlineConfirm from './InlineConfirm.vue';
import {MAX_LINKS, customLinks, displayLabel} from '../customLinks';

let instances = 0;

export default {
    components: {InlineConfirm},
    props: {
        post: Object,
    },
    emits: ['close'],
    data() {
        return {
            uid: `custom-link-${++instances}`,
            url: '',
            label: '',
            // The link being edited, or null when adding
            editing: null,
            confirming: null,
            fieldErrors: {},
            message: '',
            busy: false,
            max: MAX_LINKS,
        };
    },
    computed: {
        links() {
            return customLinks.forPost(this.post.url);
        },
        count() {
            return this.links.length;
        },
        full() {
            return !this.editing && this.count >= MAX_LINKS;
        },
    },
    mounted() {
        // Into the form when there is one to fill in, otherwise onto the button that closes
        this.$nextTick(() => (this.full ? this.$refs.closeButton : this.$refs.urlInput)?.focus());
        document.addEventListener('keydown', this.onDocumentKeydown);
    },
    beforeUnmount() {
        document.removeEventListener('keydown', this.onDocumentKeydown);
    },
    methods: {
        onDocumentKeydown(event) {
            if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                this.escape();
            }
        },
        labelOf(link) {
            return displayLabel(link);
        },
        startEdit(link) {
            this.editing = link;
            this.url = link.url;
            this.label = link.label || '';
            this.confirming = null;
            this.fieldErrors = {};
            this.message = '';
            this.$nextTick(() => this.$refs.urlInput?.focus());
        },
        cancelEdit() {
            this.editing = null;
            this.resetForm();
            this.$nextTick(() => this.$refs.urlInput?.focus());
        },
        resetForm() {
            this.url = '';
            this.label = '';
            this.editing = null;
            this.fieldErrors = {};
            this.message = '';
        },
        async save() {
            if (this.busy) {
                return;
            }
            this.busy = true;
            this.message = '';
            this.fieldErrors = {};

            const editing = this.editing;
            const result = editing
                ? await customLinks.update(editing, this.url, this.label)
                : await customLinks.add(this.post.url, this.url, this.label);
            this.busy = false;

            if (!result.ok) {
                this.fieldErrors = result.fieldErrors;
                this.message = result.fieldErrors.post_url || (result.fieldErrors.url || result.fieldErrors.label ? '' : result.message);
                this.$nextTick(() => (result.fieldErrors.label ? this.$refs.labelInput : this.$refs.urlInput)?.focus());
                return;
            }

            this.resetForm();
            this.$nextTick(() => this.$refs.urlInput?.focus());
        },
        askDelete(link) {
            this.confirming = link.id;
            this.editing = null;
            this.message = '';
        },
        async remove(link) {
            this.busy = true;
            const result = await customLinks.remove(link);
            this.busy = false;
            this.confirming = null;
            if (!result.ok) {
                this.message = result.message;
                return;
            }
            if (this.editing?.id === link.id) {
                this.resetForm();
            }
            // The confirmation button is gone with the link, so focus goes back to something usable
            this.$nextTick(() => (this.full ? this.$refs.closeButton : this.$refs.urlInput)?.focus());
        },
        escape() {
            if (this.confirming !== null) {
                this.confirming = null;
                return;
            }
            this.$emit('close');
        },
    },
};
</script>
