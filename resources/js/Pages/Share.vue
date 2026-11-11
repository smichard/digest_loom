<template>
    <TwoColumnPage>
        <template #sidebar>
            <div class="md:max-w-xs w-full">
                <div class="mb-6 md:mb-8">
                    <Link :href="backHref" class="font-bold text-black dark:text-gray-400">&laquo; Back</Link>
                </div>

                <div class="mb-3 md:mb-8">
                    <h2 class="font-bold mb-2 dark:text-gray-400">Share List</h2>
                    <p class="text-sm text-gray-600 dark:text-gray-500">Each post gets a text for each network selected in <Link href="settings/social" class="underline hover:text-black dark:hover:text-gray-300">Settings → Social Media</Link>.<br>Adjust it, then share it.</p>
                    <p v-if="generations.limit > 0" class="mt-3 text-sm text-gray-600 dark:text-gray-500">{{ generations.left }} of {{ generations.limit }} generations left today</p>
                    <p v-if="generations.next_in" class="text-sm text-gray-600 dark:text-gray-500">Next generation available in {{ waitTime(generations.next_in) }}</p>
                </div>
            </div>
        </template>

        <h2 class="font-bold text-black dark:text-gray-400 mb-2">Share List</h2>

            <p v-if="plan_required" class="my-4 rounded-sm border border-gray-300 dark:border-dark-line px-3 py-2 text-sm text-gray-700 dark:text-gray-400">
                {{ plan_required }} <Link href="settings/plan" class="font-bold underline">See plans</Link>
            </p>
            <p v-else-if="posts.length === 0" class="py-6 text-gray-600 dark:text-gray-400">No posts to share yet. Use the share button next to the star of a starred post to add it here.</p>

            <div v-for="post in posts" :key="post.url"
                 class="grid gap-3 lg:grid-cols-2 lg:gap-6 py-4 border-b last:border-0 border-gray-200 dark:border-dark-raised">
                <div class="-mx-4">
                    <Post :post="post" format="list" :actions="false" />
                </div>

                <div class="min-w-0">
                    <div role="tablist" :aria-label="`Texts for ${post.title}`" class="flex flex-wrap gap-4 mb-2 border-b border-gray-200 dark:border-dark-raised">
                        <button v-for="network in networks" :key="network.value" type="button" role="tab"
                                :id="tabId(post, network)" :aria-controls="panelId(post, network)"
                                :aria-selected="network.value === openTab(post) ? 'true' : 'false'"
                                class="-mb-px border-b-2 pb-1 text-sm font-bold hover:text-black dark:hover:text-gray-300"
                                :class="network.value === openTab(post) ? 'border-gray-800 text-black dark:border-gray-300 dark:text-gray-300' : 'border-transparent text-gray-600 dark:text-gray-500'"
                                @click="entry(post).tab = network.value">{{ network.label }}</button>
                    </div>

                    <div v-for="network in networks" v-show="network.value === openTab(post)" :key="network.value"
                         role="tabpanel" :id="panelId(post, network)" :aria-labelledby="tabId(post, network)">
                        <label :for="textId(post, network)" class="sr-only">{{ network.label }} text for {{ post.title }}</label>

                        <div v-if="textStatus(post, network) === 'failed'"
                             class="rounded-sm border border-red-300 dark:border-red-900 bg-red-50 dark:bg-dark-surface px-3 py-2 text-sm text-red-700 dark:text-red-400">
                            <p>{{ post.texts[network.value].error || 'The text could not be generated.' }}
                                <Link v-if="upgrade && post.texts[network.value].error === upgrade" href="settings/plan" class="font-bold underline">See plans</Link></p>
                            <button type="button" class="mt-2 font-bold underline hover:no-underline disabled:opacity-50"
                                    :disabled="entry(post).busy" @click="generate(post, network)">Retry</button>
                        </div>
                        <div v-else-if="textStatus(post, network) === 'missing'"
                             class="rounded-sm border border-gray-300 dark:border-dark-line px-3 py-2 text-sm text-gray-600 dark:text-gray-500">
                            <p>No {{ network.label }} text yet. Generating one counts as one generation.</p>
                            <button type="button" class="mt-2 font-bold underline hover:no-underline disabled:opacity-50"
                                    :disabled="entry(post).busy" @click="generate(post, network)">Generate</button>
                        </div>
                        <textarea v-else :id="textId(post, network)" rows="9"
                                  :value="textStatus(post, network) === 'ready' ? text(post, network).text : ''"
                                  :disabled="textStatus(post, network) !== 'ready'"
                                  :placeholder="textStatus(post, network) === 'ready' ? '' : 'Generating…'"
                                  class="w-full border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page text-sm disabled:opacity-60"
                                  @input="edit(post, network, $event.target.value)"
                                  @blur="saveNow(post, network)"></textarea>
                    </div>

                    <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-2">
                        <button v-for="network in networks" :key="network.value" type="button"
                                :disabled="textStatus(post, network) !== 'ready' || !text(post, network).text.trim()"
                                class="rounded-sm border-2 px-3 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50"
                                @click="shareOn(post, network)">Share on {{ network.label }}</button>
                        <button v-if="newsletterButton(post)" type="button" :disabled="entry(post).busy || newsletterButton(post).disabled"
                                class="rounded-sm border-2 px-3 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50"
                                @click="addToNewsletter(post)">{{ newsletterButton(post).label }}</button>
                        <button type="button" :disabled="entry(post).busy"
                                class="flex items-center gap-1.5 rounded-sm border-2 px-3 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50"
                                @click="remove(post)">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"><path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0z"/><path d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4zM2.5 3h11V2h-11z"/></svg>
                            Remove
                        </button>
                        <p class="text-sm" :class="entry(post).error ? 'text-red-600 dark:text-red-400' : 'text-gray-600 dark:text-gray-500'" role="status">{{ entry(post).status }}</p>
                    </div>
                </div>
            </div>
    </TwoColumnPage>
</template>
<script>
    import {reactive} from "vue";
    import {router} from "@inertiajs/vue3";
    import Post from "../Parts/Post.vue";
    import {requestJson} from "../http";
    import {shareUrl} from "../shareTargets";
    import {newsletterButton} from "../newsletter";
    import {customLinks as customLinksStore} from "../customLinks";
    import TwoColumnPage from "../Parts/TwoColumnPage.vue";

    const SAVE_DELAY_MS = 800;
    const POLL_INTERVAL_MS = 3000;

    function textKey(post, network) {
        return post.url + '\n' + network.value;
    }

    export default {
        components: {Post, TwoColumnPage},
        props: {
            posts: Array,
            // The user's custom links, keyed by post URL
            customLinks: {
                type: Object,
                default: () => ({}),
            },
            // The selected networks, in display order
            networks: Array,
            mastodon_instance: {
                type: String,
                default: null,
            },
            generations: {
                type: Object,
                default: () => ({limit: 0, left: null, next_in: null}),
            },
            // The refusal of a plan without AI share texts, or null
            upgrade: {
                type: String,
                default: null,
            },
            // The note of a plan without the share list, shown instead of the entries, or null
            plan_required: {
                type: String,
                default: null,
            },
        },
        data() {
            return {
                // Local state per post URL: the open tab and the status line
                entries: reactive({}),
                // Local state per post URL and network: the text being edited and its save timer
                texts: reactive({}),
                pollTimer: null,
            };
        },
        computed: {
            // Back to the view the share list was opened from: the starred view or the home page
            backHref() {
                return new URLSearchParams(window.location.search).get('from') === 'starred' ? 'starred' : './';
            },
            hasPending() {
                return this.posts.some(post => Object.values(post.texts || {}).some(text => text.status === 'pending'));
            },
        },
        created() {
            customLinksStore.load(this.customLinks);
        },
        watch: {
            customLinks(links) {
                customLinksStore.load(links);
            },
            posts: {
                handler(posts) {
                    for (const post of posts) {
                        this.entries[post.url] ??= {tab: null, status: '', error: false, busy: false};
                        for (const network of this.networks) {
                            const key = textKey(post, network);
                            const local = this.texts[key];
                            const server = post.texts?.[network.value];
                            // Keep a text that is being edited; fill in texts that were generated meanwhile
                            if (!local || !local.ready) {
                                this.texts[key] = {
                                    text: server?.text || '',
                                    ready: server?.status === 'ready',
                                    timer: null,
                                };
                            }
                        }
                    }
                },
                immediate: true,
            },
            hasPending: {
                handler(pending) {
                    clearInterval(this.pollTimer);
                    this.pollTimer = pending ? setInterval(() => router.reload({only: ['posts']}), POLL_INTERVAL_MS) : null;
                },
                immediate: true,
            },
        },
        beforeUnmount() {
            clearInterval(this.pollTimer);
            for (const text of Object.values(this.texts)) {
                clearTimeout(text.timer);
            }
        },        methods: {
            entry(post) {
                return this.entries[post.url];
            },
            text(post, network) {
                return this.texts[textKey(post, network)];
            },
            // 'ready', 'pending', 'failed', or 'missing' when the network's text was never generated
            textStatus(post, network) {
                return post.texts?.[network.value]?.status || 'missing';
            },
            // The chosen tab, or the first selected network
            openTab(post) {
                const tab = this.entry(post).tab;
                return this.networks.some(network => network.value === tab) ? tab : this.networks[0]?.value;
            },
            textId(post, network) {
                return `share-text-${this.posts.indexOf(post)}-${network.value}`;
            },
            tabId(post, network) {
                return `share-tab-${this.posts.indexOf(post)}-${network.value}`;
            },
            panelId(post, network) {
                return `share-panel-${this.posts.indexOf(post)}-${network.value}`;
            },
            setStatus(entry, status, error = false) {
                entry.status = status;
                entry.error = error;
            },
            edit(post, network, value) {
                const text = this.text(post, network);
                text.text = value;
                this.setStatus(this.entry(post), '');
                clearTimeout(text.timer);
                text.timer = setTimeout(() => this.saveNow(post, network), SAVE_DELAY_MS);
            },
            async saveNow(post, network) {
                const text = this.text(post, network);
                const entry = this.entry(post);
                if (!text.timer) {
                    return;
                }
                clearTimeout(text.timer);
                text.timer = null;

                if (!text.text.trim()) {
                    this.setStatus(entry, 'The text cannot be empty.', true);
                    return;
                }
                this.setStatus(entry, 'Saving…');
                const result = await requestJson('PUT', 'share', {url: post.url, network: network.value, text: text.text});
                if (result.ok) {
                    this.setStatus(entry, 'Saved.');
                } else {
                    this.setStatus(entry, result.data?.message || 'Saving failed. Please try again.', true);
                }
            },
            shareOn(post, network) {
                const text = this.text(post, network).text;
                this.saveNow(post, network);
                // Start copying before the new tab takes the focus, the clipboard needs a focused page
                navigator.clipboard?.writeText(text).catch(() => {});
                window.open(shareUrl(network.value, text, this.mastodon_instance), '_blank', 'noopener');
                this.setStatus(this.entry(post), `Copied. Paste it in ${network.label} if the text is missing.`);
            },
            waitTime(seconds) {
                return seconds >= 3600 ? `${Math.ceil(seconds / 3600)} h` : `${Math.max(1, Math.ceil(seconds / 60))} min`;
            },
            // Retry a failed text, or generate the text of a network selected after the post was added
            async generate(post, network) {
                const entry = this.entry(post);
                entry.busy = true;
                const result = await requestJson('POST', 'share/retry', {url: post.url, network: network.value});
                entry.busy = false;
                if (result.ok) {
                    this.setStatus(entry, '');
                    router.reload({only: ['posts', 'generations']});
                } else {
                    this.setStatus(entry, result.data?.message || 'Generating failed. Please try again.', true);
                }
            },
            // Null when the installation has no newsletters
            newsletterButton(post) {
                return this.$page.props.newsletter ? newsletterButton(post.newsletter) : null;
            },
            async addToNewsletter(post) {
                const entry = this.entry(post);
                entry.busy = true;
                const result = await requestJson('POST', 'newsletter/items', {url: post.url});
                entry.busy = false;
                if (result.ok) {
                    this.setStatus(entry, '');
                    router.reload({only: ['posts']});
                } else {
                    this.setStatus(entry, result.data?.message || 'Adding failed. Please try again.', true);
                }
            },
            async remove(post) {
                const entry = this.entry(post);
                for (const network of this.networks) {
                    const text = this.text(post, network);
                    clearTimeout(text.timer);
                    text.timer = null;
                }
                entry.busy = true;
                const result = await requestJson('DELETE', 'share', {url: post.url});
                entry.busy = false;
                if (result.ok) {
                    router.reload({only: ['posts']});
                } else {
                    this.setStatus(entry, 'Removing failed. Please try again.', true);
                }
            },
        },
    }
</script>
