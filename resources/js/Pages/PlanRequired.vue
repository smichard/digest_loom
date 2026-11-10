<template>
    <div class="min-h-full flex items-center justify-center px-6 py-12 bg-gray-50 dark:bg-dark-surface">
        <div class="w-full max-w-sm">
            <p class="mb-4 text-gray-700 dark:text-gray-400" role="status">
                {{ message }} <Link href="settings/plan" class="font-bold underline">See plans</Link>
            </p>
            <Link href="./" class="font-bold text-black dark:text-gray-300 hover:underline">Back to the posts</Link>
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
