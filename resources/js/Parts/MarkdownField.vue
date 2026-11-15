<template>
    <div>
        <div class="mb-1 flex items-center gap-1" role="tablist" :aria-label="`${label} view`" @keydown="onKeydown">
            <button v-for="tab in tabs" :key="tab.key" :id="`${id}-${tab.key}-tab`" :ref="el => (tabButtons[tab.key] = el)"
                    type="button" role="tab" :aria-selected="tab.key === active ? 'true' : 'false'"
                    :aria-controls="`${id}-${tab.key}-panel`" :tabindex="tab.key === active ? 0 : -1"
                    class="rounded-sm px-2 py-1 text-sm font-bold"
                    :class="tab.key === active ? 'bg-accent-soft text-accent-text' : 'text-muted hover:bg-hover '"
                    @click="select(tab.key)">{{ tab.label }}</button>
        </div>

        <div v-show="active === 'write'" :id="`${id}-write-panel`" role="tabpanel" :aria-labelledby="`${id}-write-tab`">
            <textarea :id="id" :value="modelValue" :maxlength="maxlength" :rows="rows" :disabled="disabled"
                      :placeholder="placeholder" :aria-describedby="describedby"
                      class="ui-input w-full text-sm disabled:opacity-60"
                      @input="$emit('update:modelValue', $event.target.value); $emit('input', $event)"
                      @blur="$emit('blur', $event)"></textarea>
        </div>

        <div v-show="active === 'preview'" :id="`${id}-preview-panel`" role="tabpanel" :aria-labelledby="`${id}-preview-tab`"
             tabindex="0" class="min-h-11 rounded-sm border border-control bg-surface px-3 py-2">
            <p v-if="!modelValue.trim()" class="text-sm text-muted ">Nothing to preview yet.</p>
            <p v-else-if="error" class="text-sm text-danger " role="status">{{ error }}</p>
            <p v-else-if="loading" class="text-sm text-muted " role="status">Rendering…</p>
            <div v-else class="text-sm" v-html="html"></div>
        </div>

        <p class="mt-1 text-sm text-muted ">Markdown: <code>**bold**</code>, <code>*italic*</code>, <code>[link](https://…)</code>, lists and quotes. No images or HTML.</p>
    </div>
</template>
<script>
    import {requestJson} from "../http";

    /**
     * A prose field with a Write and a Preview tab. The Write tab is the plain textarea, so autosave, the character
     * counter and the Enhance button keep working; the Preview tab shows the field as the mail or the public page will
     * render it, from the server, so the two cannot drift apart.
     */
    export default {
        props: {
            modelValue: String,
            // The textarea's id, which the tabs' ids and the label's `for` build on
            id: {type: String, required: true},
            // The field's name, which the preview endpoint maps to the mail or the web context
            field: {type: String, required: true},
            // The field's name for the tab list's accessible name
            label: {type: String, required: true},
            maxlength: Number,
            rows: {type: Number, default: 4},
            disabled: Boolean,
            placeholder: {type: String, default: ''},
            describedby: {type: String, default: null},
        },
        emits: ['update:modelValue', 'input', 'blur'],
        data() {
            return {
                tabs: [{key: 'write', label: 'Write'}, {key: 'preview', label: 'Preview'}],
                active: 'write',
                html: '',
                error: '',
                loading: false,
                tabButtons: {},
                // Only the newest request may fill the panel
                request: 0,
            };
        },
        methods: {
            select(key) {
                this.active = key;
                if (key === 'preview') {
                    this.render();
                }
            },
            async render() {
                this.error = '';
                this.html = '';
                if (!this.modelValue.trim()) {
                    return;
                }
                const request = ++this.request;
                this.loading = true;
                const {ok, data} = await requestJson('POST', 'newsletter/markdown-preview', {text: this.modelValue, field: this.field});
                if (request !== this.request) {
                    return;
                }
                this.loading = false;
                if (ok && data && typeof data.html === 'string') {
                    this.html = data.html;
                } else {
                    this.error = (data && data.message) || "Couldn't render the preview. Try again.";
                }
            },
            onKeydown(event) {
                const index = this.tabs.findIndex(tab => tab.key === this.active);
                const next = {ArrowRight: index + 1, ArrowLeft: index - 1, Home: 0, End: this.tabs.length - 1}[event.key];
                if (next === undefined) {
                    return;
                }
                event.preventDefault();
                const tab = this.tabs[(next + this.tabs.length) % this.tabs.length];
                this.select(tab.key);
                this.tabButtons[tab.key]?.focus();
            },
        },
    };
</script>
