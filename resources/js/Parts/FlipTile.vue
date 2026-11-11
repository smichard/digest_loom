<template>
    <div class="group relative overflow-hidden bg-gray-200 dark:bg-dark-surface">
        <template v-if="post.thumbnail">
            <img :src="storedFileUrl($page.props.storageUrl, post.thumbnail)"
                 loading="lazy"
                 decoding="async"
                 alt=""
                 class="absolute inset-0 size-full object-cover saturate-50 transition [@media(hover:hover)]:group-hover:brightness-110">
            <div class="absolute inset-0 bg-linear-to-t from-black/85 via-black/40 via-45% to-transparent"></div>
        </template>
        <div v-else class="absolute inset-0" :class="{'bg-gray-500 dark:bg-dark-raised': !post.feed.color}" :style="{backgroundColor: post.feed.color || null}">
            <div class="absolute inset-0 bg-black/25"></div>
        </div>

        <div class="absolute z-10 top-2 right-2 flex gap-1">
            <ShareButton v-if="$page.props.sharing" :post="post" class="size-8 bg-black/40 text-white/90 hover:bg-black/60 backdrop-blur-sm" />
            <StarButton :post="post" class="size-8 bg-black/40 text-white/90 hover:bg-black/60 backdrop-blur-sm" />
            <LinkButton ref="linkButton" :post="post" :expanded="linkFormOpen" class="size-8 bg-black/40 text-white/90 hover:bg-black/60 backdrop-blur-sm" @open="linkFormOpen = true" />
        </div>

        <div class="absolute inset-0 flex flex-col p-3 gap-1 text-white" :class="post.thumbnail ? 'justify-end' : 'justify-between'">
            <h3 class="font-bold leading-tight" :class="[titleClass, titlePadding]">
                <a :href="post.url" target="_blank" :title="post.title"
                   class="after:absolute after:inset-0 focus-visible:outline-none focus-visible:after:ring-4 focus-visible:after:ring-inset focus-visible:after:ring-white/80">{{ post.title }}</a>
            </h3>

            <div v-if="showFavicon" class="flex-1 min-h-0 flex items-center justify-center">
                <img :src="storedFileUrl($page.props.storageUrl, post.feed.favicon)"
                     loading="lazy"
                     alt=""
                     class="h-full aspect-square object-contain rounded-xl bg-white/90 p-2 shadow"
                     :class="faviconClass"
                     @error="faviconFailed = true">
            </div>

            <div class="flex flex-col gap-1">
                <p v-if="size === 'xl' && post.description" class="text-sm text-white/80 line-clamp-2">{{ post.description }}</p>
                <div class="flex items-center gap-2 text-xs min-w-0">
                    <FeedNames :post="post"
                               class="relative z-10 shrink min-w-0 max-w-full font-bold text-white/60 bg-black/70 rounded-sm px-1.5 py-0.5"
                               link-class="hover:underline" />
                    <span v-if="post.source" class="min-w-0 shrink-[4] truncate text-white/80" :title="`via ${post.source}`">via {{ post.source }}</span>
                    <span v-if="size === 'l' || size === 'xl'" class="italic text-white/80 whitespace-nowrap shrink-0" :title="isoTime">About {{ relativeTime }} ago</span>
                </div>
            </div>
        </div>

        <LinkForm v-if="linkFormOpen" :post="post" @close="closeLinkForm" />
    </div>
</template>
<script>
import {storedFileUrl, timestampToRelativeTime} from "../util";
import FeedNames from "./FeedNames.vue";
import StarButton from "./StarButton.vue";
import ShareButton from "./ShareButton.vue";
import LinkButton from "./LinkButton.vue";
import LinkForm from "./LinkForm.vue";
import {starred} from "../starred";

const thumbnailTitle = {
    xl: 'text-2xl sm:text-3xl line-clamp-4',
    l: 'text-xl line-clamp-3',
    m: 'text-base line-clamp-3',
    s: 'text-sm line-clamp-3',
};

const faviconSize = {
    xl: 'max-h-27',
    l: 'max-h-27',
    m: 'max-h-18',
    s: 'max-h-13.5',
};

const placeholderTitle = {
    xl: 'text-3xl sm:text-4xl line-clamp-6 text-white/90',
    l: 'text-2xl line-clamp-5 text-white/90',
    m: 'text-lg line-clamp-4 text-white/90',
    s: 'text-base line-clamp-3 text-white/90',
};

export default {
    components: {FeedNames, ShareButton, StarButton, LinkButton, LinkForm},
    props: {
        post: Object,
        size: {
            type: String,
            default: 'm',
        },
    },
    data() {
        return {
            faviconFailed: false,
            linkFormOpen: false,
        };
    },
    methods: {
        storedFileUrl,
        closeLinkForm() {
            this.linkFormOpen = false;
            this.$nextTick(() => this.$refs.linkButton?.focus());
        },
    },
    computed: {
        showFavicon() {
            return !this.post.thumbnail && !!this.post.feed.favicon && !this.faviconFailed;
        },
        faviconClass() {
            return faviconSize[this.size];
        },
        titleClass() {
            return (this.post.thumbnail ? thumbnailTitle : placeholderTitle)[this.size];
        },
        // The title leaves room for the action buttons in its top right corner
        titlePadding() {
            const buttons = 1 + (this.isStarred ? 1 : 0) + (this.$page.props.sharing ? 1 : 0);
            return {1: 'pr-8', 2: 'pr-17', 3: 'pr-27'}[buttons];
        },
        isoTime() {
            return (new Date(this.post.published_at * 1000)).toISOString();
        },
        relativeTime() {
            return timestampToRelativeTime(this.post.published_at);
        },
        // Starred posts show the share button too, so the title leaves room for both
        isStarred() {
            return starred.isStarred(this.post.url);
        },
    },
}
</script>
