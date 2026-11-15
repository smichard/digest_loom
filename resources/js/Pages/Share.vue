<template>
    <AppShell current="share" title="Share List">
        <template #sidebar>
            <div class="md:max-w-xs w-full">
                <div class="mb-3 md:mb-8">
                    <div class="mb-2 flex items-center justify-between gap-3">
                        <h2 class="font-bold ">Share List</h2>
                        <button v-if="!plan_required" type="button" class="ui-button" @click="showAddLink">
                            <Plus class="size-4 shrink-0" />
                            Add link
                        </button>
                    </div>

                    <form v-if="addingLink" class="mb-3" @submit.prevent="addLink">
                        <label for="share-link-url" class="sr-only">Link URL</label>
                        <input id="share-link-url" ref="linkUrl" v-model="linkUrl" type="text" inputmode="url"
                               autocomplete="url" placeholder="https://…" :disabled="linkBusy"
                               class="ui-input w-full text-sm"
                               :aria-invalid="linkError ? 'true' : null"
                               :aria-describedby="linkError ? 'share-link-error' : null">
                        <p v-if="linkError" id="share-link-error" class="mt-1 text-sm text-danger " role="alert">{{ linkError }}</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <button type="submit" class="ui-button" :disabled="linkBusy">{{ linkBusy ? 'Adding…' : 'Add' }}</button>
                            <button type="button" class="ui-button" :disabled="linkBusy" @click="cancelAddLink">Cancel</button>
                        </div>
                    </form>

                    <p class="text-sm text-muted ">Each post gets a text for each network selected in <Link href="settings/social" class="underline hover:text-ink ">Settings → Social Networks</Link>.<br>Adjust it, then share it.</p>
                    <p v-if="generations.limit > 0" class="mt-3 text-sm text-muted ">{{ generations.left }} of {{ generations.limit }} generations left today</p>
                    <p v-if="generations.next_in" class="text-sm text-muted ">Next generation available in {{ waitTime(generations.next_in) }}</p>
                </div>
            </div>
        </template>

            <p v-if="plan_required" class="my-4 rounded-sm border border-control px-3 py-2 text-sm text-ink ">
                {{ plan_required }} <Link href="settings/plan" class="font-bold underline">See plans</Link>
            </p>
            <StateMessage v-else-if="posts.length === 0">No posts to share yet. Use the share button next to the star of a starred post to add it here.</StateMessage>

            <div v-for="post in posts" :key="post.url"
                 class="grid gap-3 lg:grid-cols-2 lg:gap-6 py-4 border-b last:border-0 border-line ">
                <div class="-mx-4">
                    <Post :post="post" format="list" :actions="false" />
                </div>

                <div class="min-w-0">
                    <div role="tablist" :aria-label="`Texts for ${post.title}`" class="flex flex-wrap gap-4 mb-2 border-b border-line ">
                        <button v-for="network in networks" :key="network.value" type="button" role="tab"
                                :id="tabId(post, network)" :aria-controls="panelId(post, network)"
                                :aria-selected="network.value === openTab(post) ? 'true' : 'false'"
                                class="-mb-px border-b-2 pb-1 text-sm font-bold hover:text-ink "
                                :class="network.value === openTab(post) ? 'border-ink text-ink ' : 'border-transparent text-muted '"
                                @click="entry(post).tab = network.value">{{ network.label }}</button>
                    </div>

                    <div v-for="network in networks" v-show="network.value === openTab(post)" :key="network.value"
                         role="tabpanel" :id="panelId(post, network)" :aria-labelledby="tabId(post, network)">
                        <label :for="textId(post, network)" class="sr-only">{{ network.label }} text for {{ post.title }}</label>

                        <div v-if="textStatus(post, network) === 'failed'"
                             class="rounded-sm border border-danger-line bg-danger-soft px-3 py-2 text-sm text-danger ">
                            <p>{{ post.texts[network.value].error || 'The text could not be generated.' }}
                                <Link v-if="upgrade && post.texts[network.value].error === upgrade" href="settings/plan" class="font-bold underline">See plans</Link></p>
                            <button type="button" class="mt-2 font-bold underline hover:no-underline disabled:opacity-50"
                                    :disabled="entry(post).busy" @click="generate(post, network)">Retry</button>
                        </div>
                        <textarea v-else :id="textId(post, network)" rows="9"
                                  :value="textStatus(post, network) === 'ready' ? text(post, network).text : ''"
                                  :disabled="textStatus(post, network) !== 'ready'"
                                  :placeholder="textPlaceholder(post, network)"
                                  class="ui-input w-full text-sm disabled:opacity-60"
                                  @input="edit(post, network, $event.target.value)"
                                  @blur="saveNow(post, network)"></textarea>
                    </div>

                    <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-2">
                        <button v-for="network in networks" :key="network.value" type="button"
                                :disabled="networkButton(post, network).disabled"
                                class="ui-button ui-button-fixed"
                                @click="networkButton(post, network).generate ? generate(post, network) : shareOn(post, network)"><span class="truncate">{{ networkButton(post, network).label }}</span></button>
                        <button v-if="newsletterButton(post)" type="button" :disabled="entry(post).busy || newsletterButton(post).disabled"
                                class="ui-button ui-button-fixed"
                                @click="addToNewsletter(post)"><span class="truncate">{{ newsletterButton(post).label }}</span></button>
                        <button type="button" :disabled="entry(post).busy"
                                class="ui-button ui-button-fixed gap-1.5"
                                @click="remove(post)">
                            <Trash2 class="size-4 shrink-0" />
                            <span class="truncate">Remove</span>
                        </button>
                        <p class="text-sm" :class="entry(post).error ? 'text-danger ' : 'text-muted '" role="status">{{ entry(post).status }}</p>
                    </div>
                </div>
            </div>
    </AppShell>
</template>
<script>
import {Plus, Trash2} from 'lucide-vue-next';
    import {reactive} from "vue";
    import {router} from "@inertiajs/vue3";
    import Post from "../Parts/Post.vue";
    import {requestJson} from "../http";
    import {shareButton, shareUrl} from "../shareTargets";
    import {newsletterButton} from "../newsletter";
    import AppShell from "../Parts/AppShell.vue";
    import StateMessage from "../Parts/StateMessage.vue";

    const SAVE_DELAY_MS = 800;
    const POLL_INTERVAL_MS = 3000;

    function textKey(post, network) {
        return post.url + '\n' + network.value;
    }

    export default {
        components: {Plus, Trash2, Post, AppShell},
        props: {
            posts: Array,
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
                // The Add link form under the heading: whether it is shown, the URL, busy state and error
                addingLink: false,
                linkUrl: '',
                linkBusy: false,
                linkError: '',
            };
        },
        computed: {
            hasPending() {
                return this.posts.some(post => Object.values(post.texts || {}).some(text => text.status === 'pending'));
            },
        },
        watch: {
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
        },
        methods: {
            showAddLink() {
                this.addingLink = true;
                this.linkError = '';
                this.$nextTick(() => this.$refs.linkUrl?.focus());
            },
            cancelAddLink() {
                this.addingLink = false;
                this.linkUrl = '';
                this.linkError = '';
            },
            // Add a link whose title, description and image the server fetches from the page
            async addLink() {
                if (this.linkBusy) {
                    return;
                }
                this.linkBusy = true;
                this.linkError = '';
                const result = await requestJson('POST', 'share/links', {url: this.linkUrl});
                this.linkBusy = false;
                if (result.ok) {
                    this.addingLink = false;
                    this.linkUrl = '';
                    router.reload({only: ['posts', 'generations']});
                    return;
                }
                this.linkError = result.data?.errors?.url?.[0] || result.data?.message || 'Adding the link failed. Please try again.';
            },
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
            // The button below the text box: generates a missing text, otherwise shares the ready one
            networkButton(post, network) {
                const text = this.text(post, network);
                return shareButton(this.textStatus(post, network), network.label, this.entry(post).busy, !!text?.text.trim());
            },
            textPlaceholder(post, network) {
                const status = this.textStatus(post, network);
                if (status === 'missing') {
                    return `Use Generate for ${network.label} to write this text. It counts as one generation.`;
                }
                return status === 'ready' ? '' : 'Generating…';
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
