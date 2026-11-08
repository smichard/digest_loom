<template>
    <div class="min-h-full flex items-center justify-center px-6 py-12 bg-gray-50 dark:bg-dark-surface">
        <div class="w-full max-w-sm">
            <p class="mb-4 text-gray-700 dark:text-gray-400" role="alert">{{ message }}</p>
            <a href="./" class="font-bold text-black dark:text-gray-300 hover:underline">Back to the posts</a>
        </div>
    </div>
</template>
<script>
    export default {
        props: {
            message: String,
        },
    }
</script>
