<template>
    <!-- The user's own links on the post, below its description; read-only where post actions are off -->
    <div v-if="links.length" class="mt-1 flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1 text-sm" role="group" aria-label="Custom links">
        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true" class="shrink-0 text-gray-500 dark:text-gray-500">
            <path d="M4.715 6.542 3.343 7.914a3 3 0 1 0 4.243 4.243l1.828-1.829A3 3 0 0 0 8.586 5.5L8 6.086a1 1 0 0 0-.154.199 2 2 0 0 1 .861 3.337L6.88 11.45a2 2 0 1 1-2.83-2.83l.793-.792a4 4 0 0 1-.128-1.287z"/>
            <path d="M6.586 4.672A3 3 0 0 0 7.414 9.5l.775-.776a2 2 0 0 1-.896-3.346L9.12 3.55a2 2 0 1 1 2.83 2.83l-.793.792c.112.42.155.855.128 1.287l1.372-1.372a3 3 0 1 0-4.243-4.243z"/>
        </svg>
        <a v-for="link in links" :key="link.id" :href="link.url" target="_blank" rel="noopener noreferrer"
           :title="link.url"
           class="max-w-full truncate text-gray-700 underline decoration-gray-400 hover:text-black dark:text-gray-400 dark:hover:text-gray-200">{{ labelOf(link) }}</a>
    </div>
</template>
<script>
import {customLinks, displayLabel} from '../customLinks';

export default {
    props: {
        post: Object,
    },
    computed: {
        links() {
            return customLinks.forPost(this.post.url);
        },
    },
    methods: {
        labelOf(link) {
            return displayLabel(link);
        },
    },
};
</script>
