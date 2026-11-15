<template>
    <div class="max-w-3xl space-y-10 pb-8">
        <section aria-labelledby="newsletter-profile">
            <h3 id="newsletter-profile" class="font-bold mb-1 ">Newsletter</h3>
            <p class="mb-3 text-sm text-muted ">Your newsletter's title is free text and appears as the sender name and in the online archive. Its permanent ID, made when you first save, gives the sender address and the archive link, so renaming never breaks them. Sending needs a title.</p>
            <p v-if="!menu.profile.public_id" class="mb-3 text-sm font-bold text-ink ">Choose a newsletter title first.</p>

            <form class="space-y-4" novalidate @submit.prevent="saveProfile">
                <div>
                    <label for="newsletter-name" class="block font-bold mb-1 ">Newsletter Title</label>
                    <input id="newsletter-name" type="text" v-model="profileForm.name" maxlength="60" placeholder="Running On Clouds" aria-describedby="newsletter-name-addresses"
                           class="ui-input w-full">
                    <div id="newsletter-name-addresses" class="mt-1 text-sm text-muted ">
                        <dl v-if="preview.sender">
                            <div><dt class="inline">Sender:</dt> <dd class="inline break-all">{{ preview.sender }}</dd></div>
                        </dl>
                        <p v-else-if="profileForm.name.trim()">The sender address appears after you save.</p>
                    </div>
                </div>
                <label class="block">
                    <span class="block font-bold mb-1 ">Description <span class="font-normal text-sm text-muted ">(optional, shown on your public page and in link previews)</span></span>
                    <MarkdownField id="newsletter-description" v-model="profileForm.introduction" field="description" label="Description"
                                   :rows="4" :maxlength="1000" describedby="newsletter-description-count"/>
                    <span id="newsletter-description-count" class="block text-sm" :class="counter.over ? 'text-danger ' : 'text-muted '">{{ counter.label }}</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" class="ui-switch" v-model="profileForm.archive_public">
                    <span class="font-bold ">Publish public page</span>
                </label>
                <fieldset class="space-y-1">
                    <legend class="font-bold mb-1 ">Editions layout</legend>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" value="list" v-model="profileForm.archive_layout">
                        <span>List</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" value="gallery" v-model="profileForm.archive_layout">
                        <span>Gallery <span class="text-sm text-muted ">(an image and the title of each edition)</span></span>
                    </label>
                </fieldset>
                <div v-if="menu.profile.archive_public && menu.profile.public_id" class="text-sm text-muted ">
                    <label for="newsletter-archive-url" class="block font-bold text-ink mb-1 ">Your public address:</label>
                    <div class="flex gap-2">
                        <input id="newsletter-archive-url" type="text" :value="archiveUrl" readonly
                               class="min-w-0 flex-1 border border-control rounded-sm px-2 py-1 bg-hover text-ink font-mono text-sm"
                               @focus="$event.target.select()">
                        <button type="button" class="ui-button" @click="copyAddress">Copy</button>
                        <a :href="archiveUrl" target="_blank" rel="noopener" class="ui-button">Open page</a>
                    </div>
                    <p v-if="copyStatus" class="mt-1" role="status">{{ copyStatus }}</p>
                    <p class="mt-1">Hide single editions with <strong>Hide</strong> on the newsletter page.</p>
                </div>
                <div class="flex flex-wrap items-center gap-4">
                    <button type="submit" :disabled="busy || !profileForm.name.trim()"
                            class="ui-button-primary border-ink">Save</button>
                    <p class="text-sm" :class="profileError ? 'text-danger ' : 'text-muted '" role="status">{{ profileError || profileStatus }}</p>
                </div>
            </form>

            <div class="mt-6">
                <h4 id="newsletter-header-image" class="font-bold mb-1 ">Header image</h4>
                <p class="mb-3 text-sm text-muted ">Shown at the top of your public page and used in link previews. JPEG, PNG or WebP, at least 400 pixels wide, up to 2 MB. The recommended size is 1200 × 400 pixels. Photo metadata is removed.</p>
                <p v-if="!menu.profile.public_id" class="text-sm text-muted ">Save a name first, then add an image.</p>
                <template v-else>
                    <img v-if="menu.profile.header_image" :src="menu.profile.header_image" :alt="'Header image of ' + menu.profile.name" class="mb-3 max-h-48 w-auto max-w-full rounded-sm border border-control ">
                    <div class="flex flex-wrap items-center gap-3">
                        <label class="ui-button border-ink cursor-pointer focus-within:outline focus-within:outline-2" :class="{'opacity-50 pointer-events-none': busy}">
                            {{ menu.profile.header_image ? 'Replace' : 'Upload image' }}
                            <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" :disabled="busy" @change="uploadImage">
                        </label>
                        <button v-if="menu.profile.header_image" type="button" :disabled="busy" @click="removeImage"
                                class="ui-button">Remove</button>
                        <p class="text-sm" :class="imageError ? 'text-danger ' : 'text-muted '" role="status">{{ imageError || imageStatus }}</p>
                    </div>
                </template>
            </div>
        </section>

        <NewsletterDesign :design="menu.design" :limits="menu.design_limits" :named="Boolean(menu.profile.public_id)" @changed="reload"/>

        <section aria-labelledby="newsletter-recipients">
            <h3 id="newsletter-recipients" class="font-bold mb-1 ">Recipients</h3>
            <p class="mb-3 text-sm text-muted ">Each new address gets a confirmation mail and only receives editions once it confirmed. Addresses that unsubscribed can't be invited again. Up to {{ menu.max_recipients }} recipients.</p>

            <form class="space-y-2" novalidate @submit.prevent="addRecipients">
                <label for="newsletter-addresses" class="block font-bold ">Add addresses <span class="font-normal text-sm text-muted ">(one per line, or separated by commas)</span></label>
                <textarea id="newsletter-addresses" v-model="addresses" rows="3" class="ui-input w-full text-sm"></textarea>
                <button type="submit" :disabled="busy || !addresses.trim()"
                        class="ui-button-primary">Add and invite</button>
            </form>
            <ul v-if="results.length" class="mt-3 text-sm space-y-0.5" role="status">
                <li v-for="result in results" :key="result.email" :class="result.result === 'invited' ? 'text-ink ' : 'text-danger '">
                    <span class="font-bold break-all">{{ result.email }}</span>: {{ result.message }}
                </li>
            </ul>
            <p v-if="recipientError" class="mt-2 text-sm text-danger " role="alert">{{ recipientError }}</p>

            <p v-if="menu.recipients.length === 0" class="mt-4 text-sm text-muted ">No recipients yet.</p>
            <table v-else class="mt-4 w-full text-sm">
                <thead>
                    <tr class="text-left text-muted ">
                        <th class="py-1 pr-3 font-bold">Address</th>
                        <th class="py-1 pr-3 font-bold">Status</th>
                        <th class="py-1 pr-3 font-bold">Since</th>
                        <th class="py-1"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line ">
                    <tr v-for="recipient in menu.recipients" :key="recipient.id">
                        <td class="py-1.5 pr-3 break-all text-ink ">{{ recipient.email }}
                            <span v-if="origin(recipient)" class="block text-xs text-muted ">{{ origin(recipient) }}, {{ dateTime(recipient.consented_at) }}</span>
                        </td>
                        <td class="py-1.5 pr-3">{{ statusLabel(recipient.status) }}</td>
                        <td class="py-1.5 pr-3 text-muted ">{{ date(recipient.unsubscribed_at || recipient.confirmed_at || recipient.invited_at) }}</td>
                        <td class="py-1.5 text-right whitespace-nowrap">
                            <button v-if="recipient.status === 'pending'" type="button" :disabled="busy || Boolean(recipient.resend_at)"
                                    :title="recipient.resend_at ? `Possible again ${dateTime(recipient.resend_at)}` : null"
                                    class="mr-3 font-bold underline hover:no-underline disabled:opacity-50 disabled:no-underline" @click="resend(recipient)">Resend</button>
                            <button type="button" :disabled="busy" class="font-bold underline hover:no-underline disabled:opacity-50" @click="removeRecipient(recipient)">Remove</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>
    </div>
</template>
<script>
    import {router} from "@inertiajs/vue3";
    import NewsletterDesign from "./NewsletterDesign.vue";
    import {requestForm, requestJson} from "../http";
    import MarkdownField from "./MarkdownField.vue";
    import {RECIPIENT_STATUS, copyText, descriptionCounter, newsletterAddresses, newsletterUrlName, recipientOrigin, sortedResults} from "../newsletter";

    export default {
        components: {MarkdownField, NewsletterDesign},
        props: {
            // The Newsletter menu's values: the name and archive, the design, recipients and the limits
            menu: Object,
        },
        data() {
            return {
                profileForm: {
                    name: this.menu.profile.name,
                    introduction: this.menu.profile.introduction,
                    archive_public: this.menu.profile.archive_public,
                    archive_layout: this.menu.profile.archive_layout,
                },
                profileStatus: '',
                profileError: '',
                imageStatus: '',
                imageError: '',
                copyStatus: '',
                addresses: '',
                results: [],
                recipientError: '',
                busy: false,
            };
        },
        computed: {
            preview() {
                return newsletterAddresses(this.profileForm.name, this.menu.profile.public_id, this.menu.addresses);
            },
            counter() {
                return descriptionCounter(this.profileForm.introduction);
            },
            archiveUrl() {
                return this.menu.addresses.archive_base + this.menu.profile.public_id + '/' + newsletterUrlName(this.menu.profile.name);
            },
        },
        methods: {
            async saveProfile() {
                this.busy = true;
                this.profileStatus = '';
                this.profileError = '';
                const result = await requestJson('PUT', 'settings/newsletter/profile', this.profileForm);
                this.busy = false;
                if (result.ok) {
                    this.profileStatus = 'Saved.';
                    this.reload();
                } else {
                    this.profileError = result.data?.message || 'Saving failed. Please try again.';
                }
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
                await this.changeImage('POST', body, 'Image saved.');
            },
            async removeImage() {
                await this.changeImage('DELETE', undefined, 'Image removed.');
            },
            async changeImage(method, body, saved) {
                this.busy = true;
                this.imageStatus = '';
                this.imageError = '';
                const result = await requestForm(method, 'settings/newsletter/header-image', body);
                this.busy = false;
                if (result.ok) {
                    this.imageStatus = saved;
                    this.reload();
                } else {
                    this.imageError = result.data?.errors?.image?.[0] || result.data?.message || 'The image could not be saved. Please try again.';
                }
            },
            async copyAddress() {
                this.copyStatus = (await copyText(this.archiveUrl)) ? 'Copied.' : 'Copy failed, select the address instead.';
            },
            origin(recipient) {
                return recipient.consented_at ? recipientOrigin(recipient) : '';
            },
            statusLabel(status) {
                return RECIPIENT_STATUS[status] || status;
            },
            date(iso) {
                return iso ? new Date(iso).toLocaleDateString() : '';
            },
            dateTime(iso) {
                return new Date(iso).toLocaleString();
            },
            reload() {
                router.reload({only: ['newsletter_menu']});
            },
            async addRecipients() {
                this.busy = true;
                this.recipientError = '';
                const result = await requestJson('POST', 'settings/newsletter/recipients', {addresses: this.addresses});
                this.busy = false;
                if (result.ok) {
                    this.results = sortedResults(result.data.results);
                    this.addresses = '';
                    this.reload();
                } else {
                    this.recipientError = result.data?.message || 'Adding failed. Please try again.';
                }
            },
            async resend(recipient) {
                this.busy = true;
                const result = await requestJson('POST', `settings/newsletter/recipients/${recipient.id}/resend`);
                this.busy = false;
                this.recipientError = result.ok ? '' : (result.data?.message || 'Resending failed. Please try again.');
                this.reload();
            },
            async removeRecipient(recipient) {
                this.busy = true;
                const result = await requestJson('DELETE', `settings/newsletter/recipients/${recipient.id}`);
                this.busy = false;
                if (result.ok) {
                    this.reload();
                } else {
                    this.recipientError = result.data?.message || 'Removing failed. Please try again.';
                }
            },
        },
    }
</script>
