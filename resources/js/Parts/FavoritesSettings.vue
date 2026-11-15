<template>
    <div class="max-w-2xl space-y-8 pb-8">
        <section aria-labelledby="favorites-page">
            <h3 id="favorites-page" class="font-bold mb-1 ">Favorites page</h3>
            <p class="mb-3 text-sm text-muted ">Publish your starred articles on a public web page, in the style of your newsletter's page, and as a public RSS feed for feed readers. Each is off until you turn it on, and each works without the other. Anyone with the address can read it and the articles you star appear on it, so star with that in mind.</p>

            <p v-if="!favorites.available" class="max-w-xl rounded-sm border border-control px-3 py-2 text-sm text-ink " data-favorites-upgrade>
                {{ favorites.upgrade }} <Link href="settings/plan" class="font-bold underline">See plans</Link>
            </p>

            <form v-else class="space-y-6" novalidate @submit.prevent="save">
                <div>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" class="ui-switch" v-model="form.is_public">
                        <span class="font-bold ">Publish the favorites page</span>
                    </label>
                    <div v-if="pageUrl" class="mt-3">
                        <label for="favorites-page-url" class="block text-sm font-bold mb-1 ">Address of the page</label>
                        <div class="flex gap-2">
                            <input id="favorites-page-url" type="text" :value="pageUrl" readonly
                                   class="min-w-0 flex-1 border border-control rounded-sm px-2 py-1 bg-hover text-ink font-mono text-sm"
                                   @focus="$event.target.select()">
                            <button type="button" class="ui-button" @click="copy(pageUrl, 'page')">Copy</button>
                            <a :href="pageUrl" target="_blank" rel="noopener" class="ui-button" data-open-page>Open page</a>
                        </div>
                        <p v-if="copied === 'page'" class="mt-1 text-sm text-muted " role="status">{{ copyStatus }}</p>
                    </div>
                </div>

                <LayoutPicker v-model="form.layout" :options="layouts" legend="Layout" name="favorites-layout"/>

                <div>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" class="ui-switch" v-model="form.feed_public">
                        <span class="font-bold ">Publish the public RSS feed</span>
                    </label>
                    <p class="mt-1 text-sm text-muted ">An RSS feed of your starred articles for feed readers, with or without the page. It has no token, so anyone can subscribe. While the page is on too, the page shows an RSS icon linking to it.</p>
                    <div v-if="feedUrl" class="mt-3">
                        <label for="favorites-feed-url" class="block text-sm font-bold mb-1 ">Address of the public RSS feed</label>
                        <div class="flex gap-2">
                            <input id="favorites-feed-url" type="text" :value="feedUrl" readonly
                                   class="min-w-0 flex-1 border border-control rounded-sm px-2 py-1 bg-hover text-ink font-mono text-sm"
                                   @focus="$event.target.select()">
                            <button type="button" class="ui-button" @click="copy(feedUrl, 'feed')">Copy</button>
                        </div>
                        <p v-if="copied === 'feed'" class="mt-1 text-sm text-muted " role="status">{{ copyStatus }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" :disabled="busy" class="ui-button-primary">Save</button>
                    <p v-if="error || status" class="text-sm" :class="error ? 'text-danger ' : 'text-muted '" role="status">{{ error || status }}</p>
                </div>
            </form>
        </section>

        <section aria-labelledby="favorites-personal-feed">
            <h3 id="favorites-personal-feed" class="font-bold mb-1 ">Personal starred posts RSS feed</h3>
            <label for="feed-url" class="sr-only">Personal feed URL</label>
            <p class="text-sm text-muted mb-2">Your private RSS feed of the starred posts, for feed readers; it is not a web page. It works without signing in, so treat it like a password. It works on every plan, whether or not the page is public.</p>
            <div class="flex gap-2">
                <input id="feed-url" type="text" :value="personalFeedUrl" readonly
                       class="min-w-0 flex-1 border border-control rounded-sm px-2 py-1 bg-hover text-ink font-mono text-sm"
                       @focus="$event.target.select()">
                <button type="button" class="ui-button" @click="copy(personalFeedUrl, 'personal')">Copy</button>
            </div>
            <div class="mt-3 flex items-center gap-4">
                <button type="button" :disabled="regenerating" class="ui-button" @click="regenerate">Regenerate feed URL</button>
                <p v-if="personalMessage" class="text-sm" :class="personalError ? 'text-danger ' : 'text-muted '" role="status">{{ personalMessage }}</p>
            </div>
        </section>
    </div>
</template>
<script>
    import LayoutPicker from "./LayoutPicker.vue";
    import {requestJson} from "../http";
    import {copyText} from "../newsletter";

    const LAYOUT_NAMES = {list: 'List', cards: 'Cards', 'two-column': 'Two-column cards', grid: 'Grid'};

    /**
     * The Favorites menu: the independent switches that publish the favorites page and its public feed, the page's layout and
     * the personal token feed with copy and regenerate. On a plan without the page the page controls are replaced by the
     * upgrade note; the personal feed stays.
     */
    export default {
        components: {LayoutPicker},
        props: {
            // The menu's values: available, upgrade, is_public, feed_public, layout, layouts, personal_feed_url, and page_url and
            // feed_url, each set only while its switch is saved on
            favorites: Object,
        },
        data() {
            return {
                form: {is_public: this.favorites.is_public, feed_public: this.favorites.feed_public, layout: this.favorites.layout},
                layouts: this.favorites.layouts.map(key => ({key, name: LAYOUT_NAMES[key] ?? key, icon: key === 'grid' ? 'four-column' : key})),
                pageUrl: this.favorites.page_url,
                feedUrl: this.favorites.feed_url,
                personalFeedUrl: this.favorites.personal_feed_url,
                status: '',
                error: '',
                busy: false,
                copied: '',
                copyStatus: '',
                personalMessage: '',
                personalError: false,
                regenerating: false,
            };
        },
        methods: {
            async save() {
                this.busy = true;
                this.status = '';
                this.error = '';
                const result = await requestJson('PUT', 'settings/favorites', this.form);
                this.busy = false;
                if (result.ok) {
                    this.pageUrl = result.data.page_url;
                    this.feedUrl = result.data.feed_url;
                    this.status = 'Saved.';
                } else {
                    const errors = result.data?.errors;
                    this.error = (errors && Object.values(errors)[0]?.[0]) || result.data?.message || 'Saving failed. Please try again.';
                }
            },
            async copy(text, which) {
                this.copied = which;
                this.copyStatus = (await copyText(text)) ? 'Copied.' : 'Copy failed, select the address instead.';
            },
            async regenerate() {
                this.regenerating = true;
                this.personalMessage = '';
                const result = await requestJson('POST', 'settings/account/feed-token');
                this.regenerating = false;
                this.personalError = !result.ok;
                if (result.ok) {
                    this.personalFeedUrl = result.data.feed_url;
                    this.personalMessage = 'New feed URL created. The old one no longer works.';
                } else {
                    this.personalMessage = result.data?.message || 'Creating a new feed URL failed. Please try again.';
                }
            },
        },
    }
</script>
