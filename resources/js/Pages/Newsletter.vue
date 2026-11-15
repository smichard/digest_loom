<template>
    <AppShell current="newsletter" title="Newsletter">
        <template #sidebar>
            <div class="md:max-w-xs w-full">
                <div class="mt-6 mb-3 md:mb-8">
                    <h2 class="font-bold mb-2 ">Newsletter</h2>
                    <p class="text-sm text-muted ">Add posts with <strong>Add to newsletter</strong> in the share list, write a few words and send the edition to your confirmed recipients.</p>
                    <p class="mt-2 text-sm text-muted ">The design and recipients are in <Link href="settings/newsletter" class="underline hover:text-ink ">Settings → Newsletter</Link>.</p>
                </div>

                <div class="mb-8">
                    <a v-if="public_url" :href="public_url" target="_blank" rel="noopener"
                       class="mb-2 block font-bold text-ink hover:underline">View Newsletter Online</a>
                    <h2 class="font-bold mb-2 ">Past editions</h2>
                    <p v-if="past.length === 0" class="text-sm text-muted ">No edition sent yet.</p>
                    <ul v-else class="space-y-2">
                        <li v-for="edition in past" :key="edition.number" class="flex items-start gap-2">
                            <Link :href="`newsletter/editions/${edition.number}`" class="block min-w-0 flex-1 hover:text-ink ">
                                <span class="font-bold text-ink ">#{{ edition.number }} {{ edition.subject }}</span>
                                <span class="block text-sm text-muted ">{{ date(edition.sent_at) }} · {{ edition.recipients }} {{ edition.recipients === 1 ? 'recipient' : 'recipients' }}</span>
                            </Link>
                            <button v-if="archive_public" type="button" :disabled="publishing === edition.number"
                                    :aria-label="`${edition.published ? 'Hide' : 'Publish'} edition ${edition.number} in the online archive`"
                                    class="ui-button"
                                    @click="togglePublished(edition)">{{ edition.published ? 'Hide' : 'Publish' }}</button>
                        </li>
                    </ul>
                    <p v-if="publishError" class="mt-2 text-sm text-danger " role="status">{{ publishError }}</p>
                </div>
            </div>
        </template>

        <h2 class="font-bold text-ink mb-4">Edition {{ edition.number }}</h2>

            <div class="max-w-2xl space-y-6 pb-8">
                <label class="block">
                    <span class="block font-bold mb-1 ">Subject</span>
                    <input type="text" v-model="form.subject" maxlength="200" @input="changed" @blur="saveNow"
                           class="ui-input w-full">
                </label>

                <div>
                    <label for="newsletter-free-text" class="block font-bold mb-1 ">Primary text <span class="font-normal text-sm text-muted ">(optional, above the links)</span></label>
                    <MarkdownField id="newsletter-free-text" v-model="form.free_text" field="primary" label="Primary text"
                                   :rows="7" :maxlength="5000" :disabled="enhancing"
                                   @input="undo.edited(); undoAvailable = false; changed()" @blur="saveNow"/>
                    <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-2">
                        <button type="button" :disabled="enhancing || !form.free_text.trim()"
                                class="ui-button"
                                @click="enhance">{{ enhancing ? 'Enhancing…' : 'Enhance with AI' }}</button>
                        <button v-if="undoAvailable" type="button" :disabled="enhancing"
                                class="font-bold underline hover:no-underline disabled:opacity-50" @click="undoEnhance">Undo</button>
                        <p class="text-sm" :class="enhanceError ? 'text-danger ' : 'text-muted '" role="status">{{ enhanceStatus }}</p>
                    </div>
                    <p class="mt-1 text-sm text-muted ">Enhancing counts as one AI generation.</p>
                    <p v-if="!body_shown" data-body-off class="mt-1 text-sm text-ink ">The primary text is switched off in the design, so this text is not part of the mail. Switch it on in <Link href="settings/newsletter" class="underline hover:text-ink ">Settings → Newsletter</Link>.</p>
                </div>

                <section v-if="image_shown" aria-labelledby="newsletter-image" data-edition-image>
                    <h3 id="newsletter-image" class="font-bold mb-1 ">Header Image</h3>
                    <p class="mb-3 text-sm text-muted ">Shown at the top of this edition's mail, separate from the image of your public page. JPEG, PNG or WebP, at least {{ image_limits.min_width }} pixels wide, up to {{ image_limits.max_bytes / 1024 / 1024 }} MB. The recommended size is 1200 × 400 pixels. Photo metadata is removed. It is saved as soon as you upload it.</p>
                    <img v-if="edition.image" :src="edition.image" alt="Header image of this edition" class="mb-3 max-h-48 w-auto max-w-full rounded-sm border border-control ">
                    <div class="flex flex-wrap items-center gap-3">
                        <label class="ui-button border-ink cursor-pointer focus-within:outline focus-within:outline-2" :class="{'opacity-50 pointer-events-none': imageBusy}">
                            {{ edition.image ? 'Replace' : 'Upload image' }}
                            <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" :disabled="imageBusy" @change="uploadImage">
                        </label>
                        <button v-if="edition.image" type="button" :disabled="imageBusy" class="ui-button" @click="removeImage">Remove</button>
                        <p class="text-sm" :class="imageError ? 'text-danger ' : 'text-muted '" role="status">{{ imageError || imageStatus }}</p>
                    </div>
                </section>

                <div v-if="secondary_shown" data-secondary-text>
                    <label for="newsletter-secondary-text" class="block font-bold mb-1 ">Secondary text <span class="font-normal text-sm text-muted ">(optional, below the links)</span></label>
                    <MarkdownField id="newsletter-secondary-text" v-model="form.secondary_text" field="secondary" label="Secondary text"
                                   :rows="3" :maxlength="secondary_max" @input="changed" @blur="saveNow"/>
                </div>

                <section aria-labelledby="newsletter-links">
                    <h3 id="newsletter-links" class="font-bold mb-2 ">Links</h3>
                    <p v-if="edition.items.length === 0" class="text-sm text-muted ">No links yet. Use <strong>Add to newsletter</strong> in the <Link href="share" class="underline">share list</Link>.</p>
                    <SortableItems v-else :items="edition.items" :save="saveOrder" :removing="removing" class="divide-y divide-line border-y border-line "
                                   @reorder="setOrder" @remove="remove" />
                </section>

                <div class="space-y-3">
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                        <a href="newsletter/preview" target="_blank" rel="noopener"
                           class="ui-button"
                           @click="saveNow">Preview</a>
                        <button type="button" :disabled="blockers.length > 0 || sending || confirmingSend"
                                class="ui-button border-ink"
                                @click="confirmingSend = true">Send</button>
                        <p class="text-sm" :class="error ? 'text-danger ' : 'text-muted '" role="status">{{ status }}</p>
                    </div>
                    <InlineConfirm v-if="confirmingSend" :text="sendQuestion(edition.number, send.recipients)" :busy="sending"
                                   @confirm="sendEdition" @cancel="confirmingSend = false"/>
                    <ul v-if="blockers.length" class="text-sm text-muted list-disc ml-5">
                        <li v-for="blocker in blockers" :key="blocker">{{ blocker }}</li>
                    </ul>
                </div>
            </div>
    </AppShell>
</template>
<script>
    import {router} from "@inertiajs/vue3";
    import InlineConfirm from "../Parts/InlineConfirm.vue";
    import MarkdownField from "../Parts/MarkdownField.vue";
    import SortableItems from "../Parts/SortableItems.vue";
    import {requestForm, requestJson} from "../http";
    import {createUndo, sendBlockers, sendQuestion} from "../newsletter";
    import AppShell from "../Parts/AppShell.vue";

    const SAVE_DELAY_MS = 800;

    export default {
        components: {InlineConfirm, MarkdownField, SortableItems, AppShell},
        props: {
            // The current edition: number, subject, free_text, secondary_text, the header image's address or null, and items
            edition: Object,
            // Whether the design shows the header image, which is set per edition
            image_shown: {
                type: Boolean,
                default: false,
            },
            // Whether the design shows the secondary text, which the owner then writes here
            secondary_shown: {
                type: Boolean,
                default: false,
            },
            // The secondary text's length limit
            secondary_max: {
                type: Number,
                default: 2000,
            },
            // The image limits the server accepts
            image_limits: {
                type: Object,
                default: () => ({max_bytes: 2 * 1024 * 1024, min_width: 400}),
            },
            // Whether the design shows the primary text, which is the edition's free text
            body_shown: {
                type: Boolean,
                default: true,
            },
            // The sent editions, newest first
            past: Array,
            // Whether the newsletter has a name, the confirmed recipients and whether the account's email is verified
            send: Object,
            // Whether the newsletter's archive is online, which offers Publish and Hide on the past editions
            archive_public: Boolean,
            // The public page's address while it is on, to link to it; null while it is off
            public_url: String,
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
                imageBusy: false,
                imageStatus: '',
                imageError: '',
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
                return {subject: edition.subject, free_text: edition.free_text, secondary_text: edition.secondary_text ?? ''};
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
                // The secondary text goes along only while its field is shown, so a hidden block keeps its text
                const {secondary_text, ...form} = this.form;
                const body = {number: this.edition.number, ...form, ...(this.secondary_shown ? {secondary_text} : {})};
                const result = await requestJson('PUT', 'newsletter', body);
                if (result.ok) {
                    this.setStatus('Saved.');
                } else {
                    this.setStatus(result.data?.message || 'Saving failed. Please try again.', true);
                }
                return result.ok;
            },
            async uploadImage(event) {
                const input = event.target;
                const file = input.files[0];
                input.value = '';
                if (!file) {
                    return;
                }
                const body = new FormData();
                body.append('image', file);
                body.append('number', this.edition.number);
                await this.changeImage(() => requestForm('POST', 'newsletter/image', body), 'Image saved.');
            },
            async removeImage() {
                // A DELETE has no form body for PHP to read, so the number goes as JSON
                await this.changeImage(() => requestJson('DELETE', 'newsletter/image', {number: this.edition.number}), 'Image removed.');
            },
            async changeImage(request, saved) {
                this.imageBusy = true;
                this.imageStatus = '';
                this.imageError = '';
                const result = await request();
                this.imageBusy = false;
                if (result.ok) {
                    this.imageStatus = saved;
                    router.reload({only: ['edition']});
                } else {
                    this.imageError = result.data?.errors?.image?.[0] || result.data?.errors?.number?.[0] || result.data?.message || 'The image could not be saved. Please try again.';
                }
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
            // The rows emit their new order after a drop; the page keeps it and the list saves it itself
            setOrder(items) {
                this.edition.items = items;
            },
            // Called by the list after a pause, with the whole new order
            async saveOrder(urls) {
                const result = await requestJson('PUT', 'newsletter/items/order', {urls});

                return {ok: result.ok, message: result.data?.message || 'The order could not be saved. Please try again.'};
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
