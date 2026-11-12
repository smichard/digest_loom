<template>
    <AppShell :columns-visible="postFormat !== 'flip'" collapsible :current="starred ? 'starred' : 'posts'" :share-href="starred ? 'share?from=starred' : 'share'">
        <template #overlay>
            <Notice/>
            <FlipView v-if="postFormat === 'flip'" :posts="shownPosts" :has-more="hasMore" :page="page" :feeds="feeds" :tag="tag" :feed="feed" :search="search" :since="since" :starred="starred" :autoplay-seconds="autoplaySeconds" :saved-autoplay-seconds="autoplay"
                      :empty-text="starred ? 'No starred posts' : 'No posts'">
                <template v-if="noFeeds" #empty>
                    <p class="text-xl font-bold">No feeds yet.</p>
                    <Link href="settings/feeds" class="font-bold underline hover:text-ink ">Add feeds in Settings</Link>
                </template>
            </FlipView>
            <!-- In flip view the filters, navigation and lists move into the flip drawer; the target only exists while FlipView is mounted -->
            <Teleport v-if="postFormat === 'flip'" defer to="#flip-drawer-body">
                <PostsToolbar layout="drawer" :format="postFormat" :search="search" :since="since" :tag="tag" :feed="feed" :starred="starred" :page="page" @change-format="updateFormat($event)" />
                <div class="mt-8">
                    <AppNav :current="starred ? 'starred' : 'posts'" :share-href="starred ? 'share?from=starred' : 'share'" />
                </div>
                <SidebarLists :tags="tags" :feeds="feeds" />
            </Teleport>
        </template>
        <template #toolbar>
            <PostsToolbar :format="postFormat" :search="search" :since="since" :tag="tag" :feed="feed" :starred="starred" :page="page" @change-format="updateFormat($event)" />
        </template>
        <template #sidebar>
            <SidebarLists :tags="tags" :feeds="feeds" />
        </template>
        <div class="mb-2">
                <h1 class="font-heading text-xl font-semibold text-ink">
                    <Link href="./" class="touch">Posts</Link>
                    <span v-if="tag"> / #{{ tag }}</span>
                    <span v-if="feed && feeds.length === 1"> / <span :style="{ color: feeds[0].color}">{{ feeds[0].name }}</span></span>
                    <span v-if="starred"> / Starred</span>
                    <span v-if="search"> ?= {{ search }}</span>
                    <span v-if="since"> · {{ sinceLabel(since) }}</span>
                </h1>
            </div>

            <div :class="{'max-w-lg': postFormat === 'card', 'max-w-2xl': postFormat === 'list', 'w-full': postFormat === 'compact' || postFormat === 'grid'}">

                <div class="-mx-4" :class="{ 'flex flex-wrap': postFormat === 'grid' }">
                    <div v-if="starred && shownPosts.length === 0" class="px-4 py-6">
                        <StateMessage>No starred posts yet. Use the star on a post to keep it here.</StateMessage>
                    </div>
                    <div v-if="noFeeds" class="px-4 py-6">
                        <StateMessage>No feeds yet. <Link href="settings/feeds" class="font-semibold underline hover:text-ink">Add feeds in Settings</Link></StateMessage>
                    </div>
                    <div v-if="noPosts" class="px-4 py-6">
                        <StateMessage v-if="search">No posts match &ldquo;{{ search }}&rdquo;.</StateMessage>
                        <StateMessage v-else>No posts.</StateMessage>
                    </div>
                    <template v-for="(post, index) in shownPosts" :key="post.url">
                        <Post :post="post" :format="postFormat" :eager="index < 3" :class="{'flex-1 basis-full sm:basis-0 min-w-0 sm:min-w-sm sm:w-md max-w-lg': postFormat === 'grid'}"/>
                        <div v-if="postFormat !== 'grid'" class="px-4">
                            <hr>
                        </div>
                    </template>
                </div>

                <div class="py-2 flex">
                    <Link v-if="page > 1" :href="pagePath" :data="pageData(page - 1)" class="cursor-pointer text-muted font-bold py-2 hover:text-ink">&laquo; Previous Page</Link>
                    <Link v-if="hasMore" :href="pagePath" :data="pageData(page + 1)" class="ml-auto cursor-pointer text-muted font-bold py-2 hover:text-ink">Next Page &raquo;</Link>
                </div>

            </div>
    </AppShell>
</template>
<script>
    import Post from "../Parts/Post.vue";
    import AppNav from "../Parts/AppNav.vue";
    import AppShell from "../Parts/AppShell.vue";
    import PostsToolbar from "../Parts/PostsToolbar.vue";
    import StateMessage from "../Parts/StateMessage.vue";
    import SidebarLists from "../Parts/SidebarLists.vue";
    import FlipView from "../Parts/FlipView.vue";
    import Notice from "../Parts/Notice.vue";
    import {listingData, sinceLabel} from "../listing";
    import {starred as starredStore} from "../starred";
    import {shared as sharedStore} from "../shared";
    import {parseAutoplayParam} from "../flip/autoplay";
    
    export default {
        components: {AppNav, AppShell, FlipView, PostsToolbar, SidebarLists, StateMessage, Post, Notice},
        props: {
            page: Number,
            feeds: Array,
            posts: Array,
            hasMore: Boolean,
            tag: {
                type: String,
                default: null,
            },
            feed: {
                type: String,
                default: null,
            },
            search: {
                type: String,
                default: null,
            },
            since: {
                type: String,
                default: '',
            },
            starred: {
                type: Boolean,
                default: false,
            },
            starredUrls: {
                type: Array,
                default: () => [],
            },
            sharedUrls: {
                type: Array,
                default: () => [],
            },
            // Auto-advance interval saved in the settings, or null when it is off
            autoplay: {
                type: Number,
                default: null,
            },
        },
        computed: {
            // A user without feeds sees a pointer to the Feeds menu instead of an empty list
            noFeeds() {
                return !this.starred && this.feeds.length === 0;
            },
            // Feeds exist, but the filters or the search leave no posts
            noPosts() {
                return !this.starred && !this.noFeeds && this.shownPosts.length === 0;
            },
            tags() {
                const tags = {};

                for (let i = 0; i < this.feeds.length; i++) {
                    const feed = this.feeds[i];
                    for (const tag of feed.tags) {
                        tags[tag] = true;
                    }
                }

                return Object.keys(tags).sort();
            },
            pagePath() {
                return window.location.pathname;
            },
            shownPosts() {
                // Hide posts unstarred on this page without waiting for a reload
                return this.starred ? this.posts.filter(post => starredStore.isStarred(post.url)) : this.posts;
            },
        },
        data() {
            return {
                autoplaySeconds: parseAutoplayParam(window.location.search),
                postFormat: 'card',
            }
        },
        watch: {
            starredUrls(urls) {
                starredStore.load(urls);
            },
            sharedUrls(urls) {
                sharedStore.load(urls);
            },
        },
        created() {
            starredStore.load(this.starredUrls);
            sharedStore.load(this.sharedUrls);
        },
        methods: {
            listingData,
            sinceLabel,
            pageData(page) {
                return listingData({page, query: this.search, since: this.since});
            },
            updateFormat(postFormat) {
                this.postFormat = postFormat;
                window.localStorage.setItem('post-format', postFormat);
            }
        },
        mounted() {
            const format = window.localStorage.getItem('post-format');
            if (format) {
                this.postFormat = format;
            }
            // A kiosk URL with ?autoplay shows the flip view without changing the saved layout
            if (this.autoplaySeconds !== null) {
                this.postFormat = 'flip';
            }
        }
    }
</script>
