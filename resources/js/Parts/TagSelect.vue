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
                @click="open = !open">
            {{ options.length ? 'Choose tags' : 'No tags yet' }}
        </button>
        <fieldset v-if="open" :id="`${id}-list`" class="mt-1 rounded-sm border border-gray-300 dark:border-dark-line p-2">
            <legend class="sr-only">Tags of this digest</legend>
            <label v-for="tag in options" :key="tag" class="flex items-center gap-2 text-gray-900 dark:text-gray-400 cursor-pointer">
                <input type="checkbox" :checked="modelValue.includes(tag)" @change="toggle(tag)"> #{{ tag }}
            </label>
        </fieldset>
    </div>
</template>

<script>
    import {chosenTags, tagSelectKeyAction, toggleTag} from "../digest";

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
            return {open: false};
        },
        computed: {
            chips() {
                return chosenTags(this.modelValue, this.options);
            },
        },
        mounted() {
            document.addEventListener('click', this.closeOutside);
        },
        beforeUnmount() {
            document.removeEventListener('click', this.closeOutside);
        },
        methods: {
            toggle(tag) {
                this.$emit('update:modelValue', toggleTag(this.modelValue, tag, this.options));
            },
            onKeydown(event) {
                if (tagSelectKeyAction(event.key, this.open) === 'close') {
                    event.stopPropagation();
                    this.open = false;
                    this.$refs.button.focus();
                }
            },
            closeOutside(event) {
                if (this.open && !this.$refs.root.contains(event.target)) {
                    this.open = false;
                }
            },
        },
    }
</script>
