<template>
    <div class="min-h-full flex items-center justify-center px-6 py-12 bg-page ">
        <div class="w-full max-w-sm">
            <p class="mb-4 text-ink " role="status">
                {{ message }} <Link href="settings/plan" class="font-bold underline">See plans</Link>
            </p>
            <Link href="./" class="font-bold text-ink hover:underline">Back to the posts</Link>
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
