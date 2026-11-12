<template>
    <div
        :class="{'py-2': formatCompact}"
        class="rss-post p-4 block border border-transparent hover:border-line hover:bg-hover
 rounded-card hover:relative hover:z-20 -my-px">

        <div class="flex text-sm text-muted items-center flex-wrap">
            <FeedNames :post="post" class="font-semibold text-xs block min-w-0" link-class="touch" />
            <span v-if="post.source" class="ml-1.5 text-xs">via {{ post.source }}</span>
            <div class="px-2">&bull;</div>
            <div class="italic" :title="isoTime">About {{ relatedPublishedTime }} ago</div>
            <div class="px-2 hidden md:block">&bull;</div>
            <div class="flex gap-2 basis-full md:basis-auto">
                <Tag v-for="tag in post.feed.tags" :tag="tag"/>
            </div>
            <div v-if="actions" class="ml-auto flex -my-1">
                <ShareButton v-if="$page.props.sharing" :post="post" class="size-11 md:size-7 text-muted hover:text-ink" />
                <StarButton :post="post" class="size-11 md:size-7 text-muted hover:text-ink" />
            </div>
        </div>

        <div :class="{'flex items-center gap-5': formatList && post.thumbnail}">
            <div v-if="post.thumbnail && !formatCompact" :class="{'w-32': formatList}">
                <a :href="post.url" target="_blank" class="block overflow-hidden rounded-button my-2 border border-line aspect-video bg-raised">
                    <img :src="storedFileUrl($page.props.storageUrl, post.thumbnail)"
                         :loading="eager ? 'eager' : 'lazy'"
                         class="size-full object-cover saturate-50"
                         :alt="post.title">
                </a>
            </div>
            <div v-if="formatGrid && !post.thumbnail">
              <a :href="post.url" target="_blank"
                 :title="post.title"
                 class="relative block overflow-hidden rounded-button my-2 border border-line aspect-video">
                <div :style="{backgroundColor: post.feed.color}"
                    class="size-full saturate-80 text-on-scrim/50 flex items-center p-5 opacity-60 text-5xl font-bold font-heading">
                  <template v-if="!showFavicon">{{ post.title }}</template>
                </div>
                <div v-if="showFavicon" class="absolute inset-0 flex items-center justify-center">
                  <img :src="storedFileUrl($page.props.storageUrl, post.feed.favicon)"
                       loading="lazy"
                       alt=""
                       class="size-27 max-h-[75%] w-auto aspect-square object-contain rounded-xl bg-surface/90 p-2 shadow"
                       @error="faviconFailed = true">
                </div>
              </a>
            </div>

            <div :class="{'whitespace-nowrap text-ellipsis overflow-hidden': formatCompact, 'flex-1': formatList}">
                <h3 class="font-heading font-semibold text-ink" :class="{'text-xl': formatCard, 'text-lg': formatList, 'inline': formatCompact}">
                    <a :href="post.url" target="_blank" class="hover:underline">{{ post.title }}</a>
                </h3>

                <p class="text-muted" :class="{'inline ml-2 text-sm': formatCompact}">
                    {{ post.description}}
                </p>
            </div>
        </div>
    </div>
</template>
<script>
import Tag from "./Tag.vue";
import FeedNames from "./FeedNames.vue";
import StarButton from "./StarButton.vue";
import ShareButton from "./ShareButton.vue";
import {storedFileUrl, timestampToRelativeTime} from "../util";

export default {
    components: {FeedNames, ShareButton, StarButton, Tag},
    props: {
        post: Object,
        format: {
            type: String,
            default: 'list',
        },
        // Load the thumbnail at once (the first screen) instead of lazily
        eager: {
            type: Boolean,
            default: false,
        },
        // Show the share and star buttons
        actions: {
            type: Boolean,
            default: true,
        },
    },
    data() {
        return {
            faviconFailed: false,
        };
    },
    methods: {storedFileUrl},
    computed: {
        showFavicon() {
            return !!this.post.feed.favicon && !this.faviconFailed;
        },
        isoTime() {
            return (new Date(this.post.published_at * 1000)).toISOString();
        },
        relatedPublishedTime() {
            return timestampToRelativeTime(this.post.published_at);
        },
        formatCard() {
            return this.format === 'card' || this.format === 'grid';
        },
        formatGrid() {
          return this.format === 'grid';
        },
        formatList() {
            return this.format === 'list';
        },
        formatCompact() {
            return this.format === 'compact';
        }
    }
}
</script>
