<template>
    <div class="min-h-full flex items-center justify-center px-6 py-12 bg-page ">
        <div class="w-full max-w-sm">
            <p class="mb-4 text-ink " role="alert">{{ message }}</p>
            <a href="./" class="font-bold text-ink hover:underline">Back to the posts</a>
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
