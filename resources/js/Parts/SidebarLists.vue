<script setup>
import Feed from './Feed.vue';
import Tag from './Tag.vue';

// The tags and the feeds of the posts views, below the navigation in the sidebar and in the flip drawer.
defineProps({
    tags: {type: Array, required: true},
    feeds: {type: Array, required: true},
});
</script>

<template>
    <div>
        <div v-if="tags.length > 0" class="mt-8">
            <h2 class="mb-2 font-semibold text-ink">Tags</h2>
            <Tag v-for="tag in tags" :key="tag" :tag="tag" class="mr-3 font-semibold text-muted hover:text-ink"/>
        </div>

        <div class="mt-8">
            <h2 class="font-semibold text-ink">Feeds</h2>
            <template v-for="feed in feeds" :key="feed.url">
                <Feed :feed="feed"/>
                <hr class="border-line last:hidden">
            </template>
        </div>
    </div>
</template>
