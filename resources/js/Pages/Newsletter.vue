<template>
    <TwoColumnPage>
        <template #sidebar>
            <div class="md:max-w-xs w-full">
                <div class="mb-6 md:mb-8">
                    <Link href="share" class="font-bold text-black dark:text-gray-400">&laquo; Share List</Link>
                </div>

                <div class="mb-3 md:mb-8">
                    <h2 class="font-bold mb-2 dark:text-gray-400">Newsletter</h2>
                    <p class="text-sm text-gray-600 dark:text-gray-500">Add posts with <strong>Add to newsletter</strong> in the share list, write a few words and send the edition to your confirmed recipients.</p>
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-500">Templates and recipients are in <Link href="settings/newsletter" class="underline hover:text-black dark:hover:text-gray-300">Settings → Newsletter</Link>.</p>
                </div>

                <div class="mb-8">
                    <h2 class="font-bold mb-2 dark:text-gray-400">Past editions</h2>
                    <p v-if="past.length === 0" class="text-sm text-gray-600 dark:text-gray-500">No edition sent yet.</p>
                    <ul v-else class="space-y-2">
                        <li v-for="edition in past" :key="edition.number" class="flex items-start gap-2">
                            <Link :href="`newsletter/editions/${edition.number}`" class="block min-w-0 flex-1 hover:text-black dark:hover:text-gray-300">
                                <span class="font-bold text-gray-700 dark:text-gray-400">#{{ edition.number }} {{ edition.subject }}</span>
                                <span class="block text-sm text-gray-600 dark:text-gray-500">{{ date(edition.sent_at) }} · {{ edition.recipients }} {{ edition.recipients === 1 ? 'recipient' : 'recipients' }}</span>
                            </Link>
                            <button v-if="archive_public" type="button" :disabled="publishing === edition.number"
                                    :aria-label="`${edition.published ? 'Hide' : 'Publish'} edition ${edition.number} in the online archive`"
                                    class="rounded-sm border-2 px-2 text-sm font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50"
                                    @click="togglePublished(edition)">{{ edition.published ? 'Hide' : 'Publish' }}</button>
                        </li>
                    </ul>
                    <p v-if="publishError" class="mt-2 text-sm text-red-600 dark:text-red-400" role="status">{{ publishError }}</p>
                </div>
            </div>
        </template>

        <h2 class="font-bold text-black dark:text-gray-400 mb-4">Edition {{ edition.number }}</h2>

            <div class="max-w-2xl space-y-6 pb-8">
                <div class="grid gap-4 sm:grid-cols-3">
                    <label class="block sm:col-span-2">
                        <span class="block font-bold mb-1 dark:text-gray-400">Subject</span>
                        <input type="text" v-model="form.subject" maxlength="200" @input="changed" @blur="saveNow"
                               class="w-full border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page">
                    </label>
                    <label class="block">
                        <span class="block font-bold mb-1 dark:text-gray-400">Template</span>
                        <select v-model="form.template_id" @change="changed(); saveNow()"
                                class="w-full border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page">
                            <option v-if="templates.length === 0" :value="null">Default</option>
                            <option v-for="template in templates" :key="template.id" :value="template.id">{{ template.name }}</option>
                        </select>
                    </label>
                </div>

                <div>
                    <label for="newsletter-free-text" class="block font-bold mb-1 dark:text-gray-400">Your text <span class="font-normal text-sm text-gray-600 dark:text-gray-500">(optional, shown above the links)</span></label>
                    <textarea id="newsletter-free-text" v-model="form.free_text" rows="7" maxlength="5000" :disabled="enhancing"
                              class="w-full border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page text-sm disabled:opacity-60"
                              @input="undo.edited(); undoAvailable = false; changed()" @blur="saveNow"></textarea>
                    <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-2">
                        <button type="button" :disabled="enhancing || !form.free_text.trim()"
                                class="rounded-sm border-2 px-3 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50"
                                @click="enhance">{{ enhancing ? 'Enhancing…' : 'Enhance with AI' }}</button>
                        <button v-if="undoAvailable" type="button" :disabled="enhancing"
                                class="font-bold underline hover:no-underline disabled:opacity-50" @click="undoEnhance">Undo</button>
                        <p class="text-sm" :class="enhanceError ? 'text-red-600 dark:text-red-400' : 'text-gray-600 dark:text-gray-500'" role="status">{{ enhanceStatus }}</p>
                    </div>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-500">Enhancing counts as one AI generation.</p>
                </div>

                <section aria-labelledby="newsletter-links">
                    <h3 id="newsletter-links" class="font-bold mb-2 dark:text-gray-400">Links</h3>
                    <p v-if="edition.items.length === 0" class="text-sm text-gray-600 dark:text-gray-500">No links yet. Use <strong>Add to newsletter</strong> in the <Link href="share" class="underline">share list</Link>.</p>
                    <SortableItems v-else :items="edition.items" class="divide-y divide-gray-200 dark:divide-dark-raised border-y border-gray-200 dark:border-dark-raised" @reorder="setOrder">
                        <template #item="{item}">
                                <a :href="item.url" target="_blank" rel="noopener noreferrer" class="font-bold text-black dark:text-gray-300 hover:underline break-words">{{ item.title }}</a>
                                <p class="text-sm text-gray-600 dark:text-gray-500">{{ item.feed_name }}</p>
                                <p v-if="item.description" class="mt-1 text-sm text-gray-700 dark:text-gray-400 break-words">{{ item.description }}</p>
                        </template>
                        <template #actions="{item}">
                            <button type="button" :disabled="removing === item.url"
                                    class="self-start rounded-sm border-2 px-3 py-1 text-sm font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50"
                                    @click="remove(item)">Remove</button>
                        </template>
                    </SortableItems>
                </section>

                <div class="space-y-3">
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                        <a href="newsletter/preview" target="_blank" rel="noopener"
                           class="rounded-sm border-2 px-3 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised"
                           @click="saveNow">Preview</a>
                        <button type="button" :disabled="blockers.length > 0 || sending || confirmingSend"
                                class="rounded-sm border-2 px-3 py-1 font-bold text-gray-700 border-gray-800 hover:bg-gray-100 dark:text-gray-300 dark:border-gray-300 dark:hover:bg-dark-raised disabled:opacity-50"
                                @click="confirmingSend = true">Send</button>
                        <p class="text-sm" :class="error ? 'text-red-600 dark:text-red-400' : 'text-gray-600 dark:text-gray-500'" role="status">{{ status }}</p>
                    </div>
                    <InlineConfirm v-if="confirmingSend" :text="sendQuestion(edition.number, send.recipients)" :busy="sending"
                                   @confirm="sendEdition" @cancel="confirmingSend = false"/>
                    <ul v-if="blockers.length" class="text-sm text-gray-600 dark:text-gray-500 list-disc ml-5">
                        <li v-for="blocker in blockers" :key="blocker">{{ blocker }}</li>
                    </ul>
                </div>
            </div>
    </TwoColumnPage>
</template>
<script>
    import {router} from "@inertiajs/vue3";
    import InlineConfirm from "../Parts/InlineConfirm.vue";
    import SortableItems from "../Parts/SortableItems.vue";
    import {requestJson} from "../http";
    import {createUndo, sendBlockers, sendQuestion} from "../newsletter";
    import TwoColumnPage from "../Parts/TwoColumnPage.vue";

    const SAVE_DELAY_MS = 800;

    export default {
        components: {InlineConfirm, SortableItems, TwoColumnPage},
        props: {
            // The current edition: number, subject, free_text, template_id (null for Default) and items
            edition: Object,
            // The user's templates, [{id, name}]; empty while the built-in Default is used
            templates: Array,
            // The sent editions, newest first
            past: Array,
            // Whether the newsletter has a name, the confirmed recipients and whether the account's email is verified
            send: Object,
            // Whether the newsletter's archive is online, which offers Publish and Hide on the past editions
            archive_public: Boolean,
        },
        data() {
            return {
                form: this.formFrom(this.edition),
                timer: null,
                status: '',
                error: false,
                removing: null,
                enhancing: false,
                enhanceStatus: '',
                enhanceError: false,
                undo: createUndo(),
                undoAvailable: false,
                confirmingSend: false,
                sending: false,
                publishing: null,
                publishError: '',
            };
        },
        computed: {
            blockers() {
                return sendBlockers({named: this.send.named, items: this.edition.items, recipients: this.send.recipients, emailVerified: this.send.email_verified});
            },
        },
        watch: {
            // A new edition after sending, or the server's values after a reload
            edition(edition, previous) {
                if (edition.number !== previous.number) {
                    clearTimeout(this.timer);
                    this.timer = null;
                    this.form = this.formFrom(edition);
                    this.undo.edited();
                    this.undoAvailable = false;
                }
            },
        },
        beforeUnmount() {
            clearTimeout(this.timer);
        },
        methods: {
            sendQuestion,
            formFrom(edition) {
                return {subject: edition.subject, free_text: edition.free_text, template_id: edition.template_id};
            },
            date(iso) {
                return iso ? new Date(iso).toLocaleDateString() : '';
            },
            setStatus(status, error = false) {
                this.status = status;
                this.error = error;
            },
            changed() {
                this.setStatus('');
                clearTimeout(this.timer);
                this.timer = setTimeout(() => this.saveNow(), SAVE_DELAY_MS);
            },
            async saveNow() {
                if (!this.timer) {
                    return true;
                }
                clearTimeout(this.timer);
                this.timer = null;
                return this.save();
            },
            async save() {
                if (!this.form.subject.trim()) {
                    this.setStatus('The subject cannot be empty.', true);
                    return false;
                }
                this.setStatus('Saving…');
                const result = await requestJson('PUT', 'newsletter', {number: this.edition.number, ...this.form});
                if (result.ok) {
                    this.setStatus('Saved.');
                } else {
                    this.setStatus(result.data?.message || 'Saving failed. Please try again.', true);
                }
                return result.ok;
            },
            async enhance() {
                await this.saveNow();
                const before = this.form.free_text;
                this.enhancing = true;
                this.enhanceStatus = 'Asking your AI provider…';
                this.enhanceError = false;
                const result = await requestJson('POST', 'newsletter/enhance', {number: this.edition.number, text: before});
                this.enhancing = false;
                if (result.ok) {
                    this.form.free_text = result.data.free_text;
                    this.undo.enhanced(before);
                    this.undoAvailable = true;
                    this.enhanceStatus = 'Enhanced and saved.';
                } else {
                    this.enhanceStatus = result.data?.message || 'Enhancing failed. Please try again.';
                    this.enhanceError = true;
                }
            },
            async undoEnhance() {
                this.form.free_text = this.undo.take();
                this.undoAvailable = false;
                this.enhanceStatus = '';
                await this.save();
            },
            // The rows emit their new order after a drop; the page keeps it and, from the next task, saves it
            setOrder(items) {
                this.edition.items = items;
            },
            async remove(item) {
                this.removing = item.url;
                const result = await requestJson('DELETE', 'newsletter/items', {url: item.url});
                this.removing = null;
                if (result.ok) {
                    router.reload({only: ['edition']});
                } else {
                    this.setStatus(result.data?.message || 'Removing failed. Please try again.', true);
                }
            },
            async togglePublished(edition) {
                this.publishing = edition.number;
                this.publishError = '';
                const result = await requestJson('PUT', `newsletter/editions/${edition.number}/published`, {published: !edition.published});
                this.publishing = null;
                if (result.ok) {
                    router.reload({only: ['past']});
                } else {
                    this.publishError = result.data?.message || 'Changing the archive failed. Please try again.';
                }
            },
            async sendEdition() {
                if (!await this.saveNow()) {
                    this.confirmingSend = false;
                    return;
                }
                this.sending = true;
                const result = await requestJson('POST', 'newsletter/send', {edition_number: this.edition.number});
                this.sending = false;
                this.confirmingSend = false;
                if (result.ok) {
                    router.visit(`newsletter/editions/${result.data.number}`);
                } else {
                    this.setStatus(result.data?.message || 'Sending failed. Please try again.', true);
                }
            },
        },
    }
</script>
