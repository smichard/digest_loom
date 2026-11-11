<template>
    <div class="md:flex h-full min-h-0 md:[contain:layout_paint]">
        <slot name="overlay" />

        <div v-show="columnsVisible"
             class="md:w-1/3 xl:w-1/4 md:flex md:justify-end md:border-r dark:border-black px-6 bg-gray-50 dark:bg-dark-surface md:px-12 md:overflow-auto py-3">
            <slot name="sidebar" />
        </div>

        <div v-show="columnsVisible"
             class="md:w-2/3 xl:w-3/4 px-6 md:px-12 md:overflow-auto md:h-full py-2"
             :class="{'relative': contentRelative}">
            <slot />
        </div>
    </div>
</template>

<script>
    export default {
        props: {
            columnsVisible: {
                type: Boolean,
                default: true,
            },
            contentRelative: {
                type: Boolean,
                default: false,
            },
        },
    };
</script>
