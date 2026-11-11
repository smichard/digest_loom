<template>
    <button ref="button" type="button"
            class="relative inline-flex items-center justify-center rounded-full"
            :aria-label="label"
            :aria-expanded="expanded ? 'true' : 'false'"
            :title="label"
            @click.stop.prevent="$emit('open')">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
            <path d="M4.715 6.542 3.343 7.914a3 3 0 1 0 4.243 4.243l1.828-1.829A3 3 0 0 0 8.586 5.5L8 6.086a1 1 0 0 0-.154.199 2 2 0 0 1 .861 3.337L6.88 11.45a2 2 0 1 1-2.83-2.83l.793-.792a4 4 0 0 1-.128-1.287z"/>
            <path d="M6.586 4.672A3 3 0 0 0 7.414 9.5l.775-.776a2 2 0 0 1-.896-3.346L9.12 3.55a2 2 0 1 1 2.83 2.83l-.793.792c.112.42.155.855.128 1.287l1.372-1.372a3 3 0 1 0-4.243-4.243z"/>
        </svg>
        <span v-if="count"
              class="absolute -top-1 -right-1.5 min-w-4 rounded-full bg-gray-700 px-1 text-center text-[10px] font-bold leading-4 text-white dark:bg-gray-300 dark:text-gray-900"
              aria-hidden="true">{{ count }}</span>
    </button>
</template>
<script>
import {customLinks} from '../customLinks';

export default {
    props: {
        post: Object,
        // Whether the form this opens is showing; the button stays in place while it does
        expanded: {
            type: Boolean,
            default: false,
        },
    },
    emits: ['open'],
    computed: {
        count() {
            return customLinks.count(this.post.url);
        },
        label() {
            const count = this.count;
            return count === 0 ? 'Add a link to this post' : `Links on this post (${count})`;
        },
    },
    methods: {
        focus() {
            this.$refs.button?.focus();
        },
    },
};
</script>
