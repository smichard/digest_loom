<template>
    <div class="max-w-3xl space-y-10 pb-8">
        <section aria-labelledby="newsletter-profile">
            <h3 id="newsletter-profile" class="font-bold mb-1 dark:text-gray-400">Newsletter</h3>
            <p class="mb-3 text-sm text-gray-600 dark:text-gray-500">Your newsletter's name is free text and appears as the sender name and in the online archive. Its permanent ID, made when you first save, gives the sender address and the archive link, so renaming never breaks them. Sending needs a name.</p>
            <p v-if="!menu.profile.public_id" class="mb-3 text-sm font-bold text-gray-700 dark:text-gray-400">Choose a newsletter name first.</p>

            <form class="space-y-4" novalidate @submit.prevent="saveProfile">
                <div>
                    <label for="newsletter-name" class="block font-bold mb-1 dark:text-gray-400">Name</label>
                    <input id="newsletter-name" type="text" v-model="profileForm.name" maxlength="60" placeholder="Running On Clouds" aria-describedby="newsletter-name-addresses"
                           class="w-full border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page">
                    <div id="newsletter-name-addresses" class="mt-1 text-sm text-gray-600 dark:text-gray-500">
                        <dl v-if="preview.archiveUrl">
                            <div><dt class="inline">Sender:</dt> <dd class="inline break-all">{{ preview.sender }}</dd></div>
                            <div><dt class="inline">Archive:</dt> <dd class="inline break-all">{{ preview.archiveUrl }}</dd></div>
                        </dl>
                        <p v-else-if="profileForm.name.trim()">The sender address and archive link appear after you save.</p>
                    </div>
                </div>
                <label class="block">
                    <span class="block font-bold mb-1 dark:text-gray-400">Description <span class="font-normal text-sm text-gray-600 dark:text-gray-500">(optional, shown on your public page and in link previews)</span></span>
                    <textarea v-model="profileForm.introduction" rows="4" maxlength="1000" aria-describedby="newsletter-description-count" class="w-full border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page text-sm"></textarea>
                    <span id="newsletter-description-count" class="block text-sm" :class="counter.over ? 'text-red-600 dark:text-red-400' : 'text-gray-600 dark:text-gray-500'">{{ counter.label }}</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" v-model="profileForm.archive_public">
                    <span class="font-bold dark:text-gray-400">Publish public page</span>
                </label>
                <div v-if="menu.profile.archive_public && menu.profile.public_id" class="text-sm text-gray-600 dark:text-gray-500">
                    <p>Your public address:</p>
                    <p class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <a :href="archiveUrl" target="_blank" rel="noopener" class="font-bold underline hover:no-underline break-all">{{ archiveUrl }}</a>
                        <button type="button" @click="copyAddress" class="rounded-sm border px-2 py-0.5 font-bold text-gray-700 border-gray-400 hover:bg-gray-100 dark:text-gray-300 dark:border-gray-500 dark:hover:bg-dark-raised">Copy</button>
                        <span role="status">{{ copyStatus }}</span>
                    </p>
                    <p class="mt-1">Hide single editions with <strong>Hide</strong> on the newsletter page.</p>
                </div>
                <div class="flex flex-wrap items-center gap-4">
                    <button type="submit" :disabled="busy || !profileForm.name.trim()"
                            class="rounded-sm border-2 px-3 py-1 font-bold text-gray-700 border-gray-800 hover:bg-gray-100 dark:text-gray-300 dark:border-gray-300 dark:hover:bg-dark-raised disabled:opacity-50">Save</button>
                    <p class="text-sm" :class="profileError ? 'text-red-600 dark:text-red-400' : 'text-gray-600 dark:text-gray-500'" role="status">{{ profileError || profileStatus }}</p>
                </div>
            </form>

            <div class="mt-6">
                <h4 id="newsletter-header-image" class="font-bold mb-1 dark:text-gray-400">Header image</h4>
                <p class="mb-3 text-sm text-gray-600 dark:text-gray-500">Shown at the top of your public page and used in link previews. JPEG, PNG or WebP, at least 400 pixels wide, up to 2 MB. The recommended size is 1200 × 400 pixels. Photo metadata is removed.</p>
                <p v-if="!menu.profile.public_id" class="text-sm text-gray-600 dark:text-gray-500">Save a name first, then add an image.</p>
                <template v-else>
                    <img v-if="menu.profile.header_image" :src="menu.profile.header_image" :alt="'Header image of ' + menu.profile.name" class="mb-3 max-h-48 w-auto max-w-full rounded-sm border border-gray-300 dark:border-dark-line">
                    <div class="flex flex-wrap items-center gap-3">
                        <label class="rounded-sm border-2 px-3 py-1 font-bold text-gray-700 border-gray-800 hover:bg-gray-100 dark:text-gray-300 dark:border-gray-300 dark:hover:bg-dark-raised cursor-pointer focus-within:outline focus-within:outline-2" :class="{'opacity-50 pointer-events-none': busy}">
                            {{ menu.profile.header_image ? 'Replace' : 'Upload image' }}
                            <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" :disabled="busy" @change="uploadImage">
                        </label>
                        <button v-if="menu.profile.header_image" type="button" :disabled="busy" @click="removeImage"
                                class="rounded-sm border-2 px-3 py-1 font-bold text-gray-700 border-gray-400 hover:bg-gray-100 dark:text-gray-300 dark:border-gray-500 dark:hover:bg-dark-raised disabled:opacity-50">Remove</button>
                        <p class="text-sm" :class="imageError ? 'text-red-600 dark:text-red-400' : 'text-gray-600 dark:text-gray-500'" role="status">{{ imageError || imageStatus }}</p>
                    </div>
                </template>
            </div>
        </section>

        <section aria-labelledby="newsletter-templates">
            <h3 id="newsletter-templates" class="font-bold mb-1 dark:text-gray-400">Templates</h3>
            <p class="mb-3 text-sm text-gray-600 dark:text-gray-500">Up to {{ menu.max_templates }} templates. Until you save one, editions use the built-in Default. Every edition is headed with your newsletter's name. Put your imprint in the footer if the law where you live asks for one.</p>

            <ul v-if="menu.templates.length" class="mb-3 divide-y divide-gray-200 dark:divide-dark-raised border-y border-gray-200 dark:border-dark-raised">
                <li v-for="template in menu.templates" :key="template.id" class="flex items-center gap-3 py-2">
                    <span class="inline-block h-4 w-4 rounded-sm" :style="{backgroundColor: template.accent_color}" aria-hidden="true"></span>
                    <span class="flex-1 font-bold text-gray-700 dark:text-gray-400">{{ template.name }} <span class="font-normal text-sm text-gray-600 dark:text-gray-500">· {{ template.layout === 'cards' ? 'Cards' : 'List' }}</span></span>
                    <button type="button" class="text-sm font-bold underline hover:no-underline" @click="editTemplate(template)">Edit</button>
                    <button type="button" class="text-sm font-bold underline hover:no-underline" @click="deleting = template.id">Delete</button>
                    <InlineConfirm v-if="deleting === template.id" :text="`Delete ${template.name}?`" :busy="busy"
                                   @confirm="deleteTemplate(template)" @cancel="deleting = null"/>
                </li>
            </ul>

            <button v-if="!templateForm" type="button" :disabled="menu.templates.length >= menu.max_templates"
                    class="rounded-sm border-2 px-3 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50"
                    @click="editTemplate(null)">New template</button>

            <form v-if="templateForm" class="space-y-4 rounded-sm border border-gray-300 dark:border-dark-line p-4" novalidate @submit.prevent="saveTemplate">
                <label class="block">
                    <span class="block font-bold mb-1 dark:text-gray-400">Template name <span class="font-normal text-sm text-gray-600 dark:text-gray-500">(only for you, to pick it on the newsletter page)</span></span>
                    <input type="text" v-model="templateForm.name" maxlength="100" class="w-full border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page">
                </label>
                <label class="block">
                    <span class="block font-bold mb-1 dark:text-gray-400">Header text</span>
                    <textarea v-model="templateForm.header" rows="3" maxlength="2000" placeholder="A greeting above the text and links" class="w-full border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page text-sm"></textarea>
                </label>
                <label class="block">
                    <span class="block font-bold mb-1 dark:text-gray-400">Footer text</span>
                    <textarea v-model="templateForm.footer" rows="3" maxlength="2000" placeholder="A sign-off and your imprint" class="w-full border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page text-sm"></textarea>
                </label>
                <div class="flex flex-wrap gap-6">
                    <label class="flex items-center gap-2">
                        <span class="font-bold dark:text-gray-400">Accent colour</span>
                        <input type="color" v-model="templateForm.accent_color" class="h-8 w-12 border border-gray-300 dark:border-dark-line rounded-sm bg-white dark:bg-dark-page">
                    </label>
                    <fieldset class="flex items-center gap-4">
                        <legend class="sr-only">Link layout</legend>
                        <span class="font-bold dark:text-gray-400" aria-hidden="true">Links as</span>
                        <label class="flex items-center gap-1.5 cursor-pointer"><input type="radio" value="list" v-model="templateForm.layout"> List</label>
                        <label class="flex items-center gap-1.5 cursor-pointer"><input type="radio" value="cards" v-model="templateForm.layout"> Cards with pictures</label>
                    </fieldset>
                </div>
                <div class="flex flex-wrap items-center gap-4">
                    <button type="submit" :disabled="busy"
                            class="rounded-sm border-2 px-3 py-1 font-bold text-gray-700 border-gray-800 hover:bg-gray-100 dark:text-gray-300 dark:border-gray-300 dark:hover:bg-dark-raised disabled:opacity-50">Save template</button>
                    <button type="button" class="font-bold text-gray-600 dark:text-gray-500 hover:text-black dark:hover:text-gray-300" @click="templateForm = null; templateError = ''">Cancel</button>
                </div>
            </form>
            <p v-if="templateError" class="mt-2 text-sm text-red-600 dark:text-red-400" role="alert">{{ templateError }}</p>
        </section>

        <section aria-labelledby="newsletter-recipients">
            <h3 id="newsletter-recipients" class="font-bold mb-1 dark:text-gray-400">Recipients</h3>
            <p class="mb-3 text-sm text-gray-600 dark:text-gray-500">Each new address gets a confirmation mail and only receives editions once it confirmed. Addresses that unsubscribed can't be invited again. Up to {{ menu.max_recipients }} recipients.</p>

            <form class="space-y-2" novalidate @submit.prevent="addRecipients">
                <label for="newsletter-addresses" class="block font-bold dark:text-gray-400">Add addresses <span class="font-normal text-sm text-gray-600 dark:text-gray-500">(one per line, or separated by commas)</span></label>
                <textarea id="newsletter-addresses" v-model="addresses" rows="3" class="w-full border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page text-sm"></textarea>
                <button type="submit" :disabled="busy || !addresses.trim()"
                        class="rounded-sm border-2 px-3 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50">Add and invite</button>
            </form>
            <ul v-if="results.length" class="mt-3 text-sm space-y-0.5" role="status">
                <li v-for="result in results" :key="result.email" :class="result.result === 'invited' ? 'text-gray-700 dark:text-gray-400' : 'text-red-600 dark:text-red-400'">
                    <span class="font-bold break-all">{{ result.email }}</span>: {{ result.message }}
                </li>
            </ul>
            <p v-if="recipientError" class="mt-2 text-sm text-red-600 dark:text-red-400" role="alert">{{ recipientError }}</p>

            <p v-if="menu.recipients.length === 0" class="mt-4 text-sm text-gray-600 dark:text-gray-500">No recipients yet.</p>
            <table v-else class="mt-4 w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-600 dark:text-gray-500">
                        <th class="py-1 pr-3 font-bold">Address</th>
                        <th class="py-1 pr-3 font-bold">Status</th>
                        <th class="py-1 pr-3 font-bold">Since</th>
                        <th class="py-1"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-dark-raised">
                    <tr v-for="recipient in menu.recipients" :key="recipient.id">
                        <td class="py-1.5 pr-3 break-all text-gray-900 dark:text-gray-300">{{ recipient.email }}
                            <span v-if="origin(recipient)" class="block text-xs text-gray-600 dark:text-gray-500">{{ origin(recipient) }}, {{ dateTime(recipient.consented_at) }}</span>
                        </td>
                        <td class="py-1.5 pr-3">{{ statusLabel(recipient.status) }}</td>
                        <td class="py-1.5 pr-3 text-gray-600 dark:text-gray-500">{{ date(recipient.unsubscribed_at || recipient.confirmed_at || recipient.invited_at) }}</td>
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
    import InlineConfirm from "./InlineConfirm.vue";
    import {requestForm, requestJson} from "../http";
    import {RECIPIENT_STATUS, copyText, descriptionCounter, newsletterAddresses, newsletterUrlName, recipientOrigin, sortedResults, templateFormFrom} from "../newsletter";

    export default {
        components: {InlineConfirm},
        props: {
            // The Newsletter menu's values: the name and archive, templates, recipients and the limits
            menu: Object,
        },
        data() {
            return {
                profileForm: {
                    name: this.menu.profile.name,
                    introduction: this.menu.profile.introduction,
                    archive_public: this.menu.profile.archive_public,
                },
                profileStatus: '',
                profileError: '',
                imageStatus: '',
                imageError: '',
                copyStatus: '',
                templateForm: null,
                templateError: '',
                deleting: null,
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
            editTemplate(template) {
                this.templateError = '';
                this.templateForm = templateFormFrom(template, this.menu.default_template);
            },
            async saveTemplate() {
                const {id, ...body} = this.templateForm;
                this.busy = true;
                const result = await requestJson('PUT', id ? `settings/newsletter/templates/${id}` : 'settings/newsletter/templates', body);
                this.busy = false;
                if (result.ok) {
                    this.templateForm = null;
                    this.templateError = '';
                    this.reload();
                } else {
                    this.templateError = result.data?.message || 'Saving failed. Please try again.';
                }
            },
            async deleteTemplate(template) {
                this.busy = true;
                const result = await requestJson('DELETE', `settings/newsletter/templates/${template.id}`);
                this.busy = false;
                this.deleting = null;
                if (result.ok) {
                    this.reload();
                } else {
                    this.templateError = result.data?.message || 'Deleting failed. Please try again.';
                }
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
