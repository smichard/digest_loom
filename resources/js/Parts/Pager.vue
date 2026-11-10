<template>
    <nav v-if="lastPage > 1" class="flex items-center gap-4 text-sm" aria-label="Pages">
        <Link v-if="page > 1" :href="href(page - 1)" class="font-bold text-gray-600 dark:text-gray-500 hover:text-black dark:hover:text-gray-300">&laquo; Previous</Link>
        <span class="text-gray-600 dark:text-gray-500">Page {{ page }} of {{ lastPage }}</span>
        <Link v-if="page < lastPage" :href="href(page + 1)" class="font-bold text-gray-600 dark:text-gray-500 hover:text-black dark:hover:text-gray-300">Next &raquo;</Link>
    </nav>
</template>
<script>
    export default {
        props: {
            page: Number,
            lastPage: Number,
            // (page) => the page's URL
            href: Function,
        },
    }
</script>
