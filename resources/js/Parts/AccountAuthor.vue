<template>
    <section aria-labelledby="account-author" data-account-author>
        <h3 id="account-author" class="font-bold mb-1 ">Author</h3>
        <p class="text-sm text-muted mb-3">Shown as the byline of your newsletter, in the mail and on your public page.</p>
        <form class="space-y-4" novalidate @submit.prevent="save">
            <label class="block">
                <span class="block font-bold mb-1 ">Your name <span class="font-normal text-sm text-muted ">(optional, shown as the author)</span></span>
                <input type="text" v-model="form.author_name" maxlength="60" autocomplete="name" class="ui-input w-full">
            </label>

            <div>
                <h4 id="account-author-picture" class="font-bold mb-1 ">Profile picture <span class="font-normal text-sm text-muted ">(optional)</span></h4>
                <p class="mb-2 text-sm text-muted ">Shown next to your name, cropped to a square. JPEG, PNG or WebP, at least 200 × 200 pixels, up to 4 MB. Photo metadata is removed. It is saved as soon as you upload it.</p>
                <img v-if="picture" :src="picture" :alt="'Profile picture of ' + (form.author_name || 'you')" class="mb-3 h-24 w-24 rounded-full border border-control object-cover ">
                <div class="flex flex-wrap items-center gap-3">
                    <label class="ui-button border-ink cursor-pointer focus-within:outline focus-within:outline-2" :class="{'opacity-50 pointer-events-none': busy}">
                        {{ picture ? 'Replace' : 'Upload picture' }}
                        <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" :disabled="busy" @change="uploadPicture">
                    </label>
                    <button v-if="picture" type="button" :disabled="busy" class="ui-button" @click="removePicture">Remove</button>
                    <p class="text-sm" :class="pictureError ? 'text-danger ' : 'text-muted '" role="status">{{ pictureError || pictureStatus }}</p>
                </div>
            </div>

            <label class="block">
                <span class="block font-bold mb-1 ">LinkedIn profile <span class="font-normal text-sm text-muted ">(optional)</span></span>
                <input type="url" v-model="form.author_linkedin" maxlength="200" placeholder="https://www.linkedin.com/in/your-name"
                       :aria-invalid="error ? 'true' : null" class="ui-input w-full">
            </label>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" :disabled="busy" class="ui-button-primary">Save</button>
                <p v-if="error || status" class="text-sm" :class="error ? 'text-danger ' : 'text-muted '" role="status">{{ error || status }}</p>
            </div>
        </form>
    </section>
</template>
<script>
    import {requestForm, requestJson} from "../http";

    const NOT_SAVED = 'Saving failed. Please try again.';

    /**
     * The author details of the Account menu: the byline's name and LinkedIn profile, saved with Save, and the profile
     * picture, saved as soon as it is uploaded or removed. Shown only for accounts that have newsletters.
     */
    export default {
        props: {
            // The saved details: author_name, author_linkedin and author_picture (an address or null)
            author: Object,
        },
        data() {
            return {
                form: {author_name: this.author.author_name, author_linkedin: this.author.author_linkedin},
                picture: this.author.author_picture,
                status: '',
                error: '',
                pictureStatus: '',
                pictureError: '',
                busy: false,
            };
        },
        methods: {
            async save() {
                this.busy = true;
                this.status = '';
                this.error = '';
                const result = await requestJson('PUT', 'settings/account/author', this.form);
                this.busy = false;
                if (result.ok) {
                    this.form = {author_name: result.data.author_name, author_linkedin: result.data.author_linkedin};
                    this.status = 'Saved.';
                } else {
                    const errors = result.data?.errors;
                    this.error = (errors && Object.values(errors)[0]?.[0]) || result.data?.message || NOT_SAVED;
                }
            },
            async uploadPicture(event) {
                const input = event.target;
                const file = input.files[0];
                input.value = '';
                if (!file) {
                    return;
                }
                const body = new FormData();
                body.append('picture', file);
                await this.changePicture(() => requestForm('POST', 'settings/account/author-picture', body), 'Picture saved.');
            },
            async removePicture() {
                await this.changePicture(() => requestJson('DELETE', 'settings/account/author-picture'), 'Picture removed.');
            },
            async changePicture(request, saved) {
                this.busy = true;
                this.pictureStatus = '';
                this.pictureError = '';
                const result = await request();
                this.busy = false;
                if (result.ok) {
                    this.picture = result.data.author_picture;
                    this.pictureStatus = saved;
                } else {
                    this.pictureError = result.data?.errors?.picture?.[0] || result.data?.message || 'The picture could not be saved. Please try again.';
                }
            },
        },
    }
</script>
