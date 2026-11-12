<template>
    <div class="py-1 my-2">
        <h4 class="font-bold text-ink " :style="{color: feed.color}">
            <Link :href="`f/${encodeURIComponent(encodeURIComponent(feed.url))}`">{{ feed.name }}</Link>
            <span v-if="feed.hidden" title="Posts hidden by default" class="text-xs ml-2 text-muted">
                <EyeOff class="inline size-4" />
                <span class="sr-only">Posts hidden by default</span>
            </span>
        </h4>
        <div class="font-mono text-muted text-xs my-1 text-ellipsis whitespace-nowrap w-full overflow-hidden">{{ feed.url }}</div>
        <p v-if="feed.fetch_error" class="my-1 flex items-start gap-1 text-xs text-danger">
            <TriangleAlert class="size-4 shrink-0" />
            <span>{{ fetchErrorLabel }}</span>
        </p>
        <div class="flex gap-1 text-muted text-sm flex-wrap">
            <Tag v-for="tag in feed.tags" :tag="tag" class="inline-block">{{ tag }}</Tag>
        </div>
        <div v-if="feed.reloading || pendingRefresh" class="flex gap-2 items-center text-muted text-sm mt-1">
            <RefreshCw class="size-4" :class="{'animate-spin motion-reduce:animate-none': feed.reloading, 'text-success': pendingRefresh}" />
            <p v-if="feed.reloading">
                Reloading feed...
            </p>
            <p v-if="pendingRefresh" class="text-success">
                <a target="#" @click="reload" class="cursor-pointer">Reloaded, refresh to show changes</a>
            </p>
        </div>
    </div>
</template>
<script>
import {EyeOff, RefreshCw, TriangleAlert} from "lucide-vue-next";
import Tag from "./Tag.vue";
import {feedFetchErrorLabel} from "../util";

export default {
    components: {EyeOff, RefreshCw, Tag, TriangleAlert},
    props: {
        feed: Object
    },
    data() {
        return {
            pendingRefresh: false,
            reloadingPoll: null,
        }
    },
    computed: {
        fetchErrorLabel() {
            return feedFetchErrorLabel(this.feed.fetch_error, this.feed.fetch_succeeded_at);
        },
    },
    methods: {
        reload() {
            window.location.reload();
        },
        async pollFeedStatus() {
            const feedUrlEncoded = encodeURIComponent(this.feed.url);
            const resp = await fetch(`feed?url=${feedUrlEncoded}`);
            const data = await resp.json();

            if (data?.outdated) {
                this.reloadingPoll = setTimeout(this.pollFeedStatus.bind(this), 3000);
            } else {
                this.feed.reloading = false;
                this.pendingRefresh = true;
            }
        }
    },
    mounted() {
        if (this.feed.reloading) {
            this.reloadingPoll = setTimeout(this.pollFeedStatus.bind(this), 3000);
        }
    },
    unmounted() {
        if (this.reloadingPoll) {
            window.clearTimeout(this.reloadingPoll);
        }
    }
}
</script>
