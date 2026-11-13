<template>
    <section aria-labelledby="newsletter-design">
        <h3 id="newsletter-design" class="font-bold mb-1 ">Design</h3>
        <p class="mb-3 text-sm text-muted ">How every edition mail looks: a template for the links, then the blocks an edition shows and their order. The current edition and every later one use it; sent editions keep the design they were sent with. Put your imprint in the footer if the law where you live asks for one.</p>
        <p v-if="!named" class="text-sm text-muted ">Save a title first, then change the design.</p>

        <form v-else class="space-y-6" novalidate @submit.prevent="save">
            <fieldset>
                <legend class="font-bold mb-2 ">Template</legend>
                <div class="grid max-w-md grid-cols-3 gap-3">
                    <label v-for="template in templates" :key="template.key" class="flex-col cursor-pointer">
                        <input type="radio" name="newsletter-design-template" :value="template.key" v-model="form.template" class="peer sr-only">
                        <span class="block w-full rounded-sm border-2 border-control bg-surface p-2 text-muted peer-checked:border-accent peer-checked:text-accent-text peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-ring hover:bg-hover " aria-hidden="true">
                            <svg viewBox="0 0 48 36" class="block h-auto w-full" fill="currentColor">
                                <template v-if="template.key === 'list'">
                                    <rect v-for="row in 4" :key="row" x="4" :y="row * 8 - 4" width="3" height="4" rx="1"/>
                                    <rect v-for="row in 4" :key="'line' + row" x="10" :y="row * 8 - 3" width="34" height="2" rx="1" opacity="0.6"/>
                                </template>
                                <template v-else-if="template.key === 'cards'">
                                    <rect v-for="row in 2" :key="row" x="8" :y="row * 17 - 14" width="32" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="1.5"/>
                                    <rect v-for="row in 2" :key="'image' + row" x="8" :y="row * 17 - 14" width="32" height="7" rx="2" opacity="0.6"/>
                                </template>
                                <template v-else>
                                    <template v-for="cell in 4" :key="cell">
                                        <rect :x="cell % 2 ? 4 : 26" :y="cell <= 2 ? 3 : 20" width="18" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="1.5"/>
                                        <rect :x="cell % 2 ? 4 : 26" :y="cell <= 2 ? 3 : 20" width="18" height="7" rx="2" opacity="0.6"/>
                                    </template>
                                </template>
                            </svg>
                        </span>
                        <span class="mt-1 block text-center text-sm text-ink ">{{ template.name }}</span>
                    </label>
                </div>
            </fieldset>

            <label class="flex items-center gap-2">
                <span class="font-bold ">Accent colour</span>
                <input type="color" v-model="form.accent" class="h-8 w-12 border border-control rounded-sm bg-surface ">
            </label>

            <label class="block">
                <span class="block font-bold mb-1 ">Tagline <span class="font-normal text-sm text-muted ">(optional, below the title)</span></span>
                <textarea v-model="form.tagline" rows="2" :maxlength="limits.max_text" class="ui-input w-full text-sm"></textarea>
            </label>

            <div v-if="form.blocks.includes('header_image')" data-design-image>
                <h4 class="font-bold mb-1 ">Header Image</h4>
                <p class="mb-3 text-sm text-muted ">Shown at the top of edition mails, separate from the image of your public page. JPEG, PNG or WebP, at least {{ limits.image_min_width }} pixels wide, up to {{ limits.image_max_bytes / 1024 / 1024 }} MB. The recommended size is 1200 × 400 pixels. Photo metadata is removed. It is saved as soon as you upload it.</p>
                <img v-if="design.image" :src="design.image" alt="Header image of edition mails" class="mb-3 max-h-48 w-auto max-w-full rounded-sm border border-control ">
                <div class="flex flex-wrap items-center gap-3">
                    <label class="ui-button border-ink cursor-pointer focus-within:outline focus-within:outline-2" :class="{'opacity-50 pointer-events-none': busy}">
                        {{ design.image ? 'Replace' : 'Upload image' }}
                        <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" :disabled="busy" @change="uploadImage">
                    </label>
                    <button v-if="design.image" type="button" :disabled="busy" class="ui-button" @click="changeImage('DELETE', undefined, 'Image removed.')">Remove</button>
                    <p class="text-sm" :class="imageError ? 'text-danger ' : 'text-muted '" role="status">{{ imageError || imageStatus }}</p>
                </div>
            </div>

            <div>
                <h4 class="font-bold mb-1 ">Blocks</h4>
                <p class="text-sm text-muted ">In the order of the mail. Drag a block by its handle or use the arrows to move it. Links are always shown.</p>
                <SortableItems :items="rows" group="newsletter-design-blocks" class="divide-y divide-line border-y border-line mt-2" @reorder="reorder">
                    <!-- The name on the row's first line, then its explanation or text field across the whole width -->
                    <template #default="{item}">
                        <p class="min-w-0 flex-1 font-bold text-ink ">{{ item.title }}</p>
                        <div class="order-last basis-full pl-9 text-sm text-muted ">
                            <p v-if="item.url === 'title'">Your newsletter's title, your name and the tagline.</p>
                            <p v-else-if="item.url === 'body'">The edition's text, written on the newsletter page.</p>
                            <p v-else-if="item.url === 'links'">The edition's links, shown as the template sets.</p>
                            <p v-else-if="item.url === 'header_image'">The image above, when one is uploaded.</p>
                            <label v-else class="block">
                                <span class="sr-only">{{ item.title }} text</span>
                                <textarea v-model="form[item.url]" rows="2" :maxlength="limits.max_text" class="ui-input w-full text-sm"
                                          :placeholder="item.url === 'closing' ? 'A few words after the links' : 'A sign-off and your imprint'"></textarea>
                            </label>
                        </div>
                    </template>
                    <!-- Links can't be switched off; an empty slot would bring back the row's Remove button -->
                    <template #actions="{item}">
                        <span v-if="item.url === 'links'" class="w-9 shrink-0" aria-hidden="true"></span>
                        <input v-else type="checkbox" class="ui-switch mt-0.5 shrink-0" checked :aria-label="`Show ${item.title}`" @change="toggle(item.url, false)">
                    </template>
                </SortableItems>

                <template v-if="off.length">
                    <h5 class="mt-4 text-sm font-bold text-muted ">Switched off</h5>
                    <ul class="divide-y divide-line border-y border-line mt-1">
                        <li v-for="key in off" :key="key" class="flex items-center gap-3 py-2" :data-off="key">
                            <span class="flex-1 text-ink ">{{ blockNames[key] }}</span>
                            <input type="checkbox" class="ui-switch" :aria-label="`Show ${blockNames[key]}`" @change="toggle(key, true)">
                        </li>
                    </ul>
                </template>
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <button type="submit" :disabled="busy" class="ui-button-primary border-ink">Save design</button>
                <p class="text-sm" :class="error ? 'text-danger ' : 'text-muted '" role="status">{{ error || status }}</p>
            </div>
        </form>
    </section>
</template>
<script>
    import SortableItems from "./SortableItems.vue";
    import {requestForm, requestJson} from "../http";
    import {DESIGN_BLOCKS, DESIGN_TEMPLATES, blockRows, designFormFrom, offBlocks, switchBlock} from "../newsletter";

    /**
     * The design editor of the Newsletter menu: the template, the accent colour and tagline, the design's header image
     * and the blocks with their order. The design is saved with Save design; the image as soon as it is uploaded.
     */
    export default {
        components: {SortableItems},
        props: {
            // The saved design, with the header image's address or null
            design: Object,
            // The templates, blocks and limits the server accepts
            limits: Object,
            // Whether the newsletter has a title, without which there is no design to save
            named: Boolean,
        },
        emits: ['changed'],
        data() {
            return {
                form: designFormFrom(this.design),
                templates: DESIGN_TEMPLATES,
                blockNames: DESIGN_BLOCKS,
                status: '',
                error: '',
                imageStatus: '',
                imageError: '',
                busy: false,
            };
        },
        computed: {
            rows() {
                return blockRows(this.form.blocks);
            },
            off() {
                return offBlocks(this.form.blocks);
            },
        },
        methods: {
            reorder(rows) {
                this.form.blocks = rows.map(row => row.url);
            },
            toggle(key, on) {
                this.form.blocks = switchBlock(this.form.blocks, key, on);
            },
            async save() {
                this.busy = true;
                this.status = '';
                this.error = '';
                const result = await requestJson('PUT', 'settings/newsletter/design', this.form);
                this.busy = false;
                if (result.ok) {
                    this.status = 'Saved.';
                    this.$emit('changed');
                } else {
                    const errors = result.data?.errors;
                    this.error = (errors && Object.values(errors)[0]?.[0]) || result.data?.message || 'Saving failed. Please try again.';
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
            async changeImage(method, body, saved) {
                this.busy = true;
                this.imageStatus = '';
                this.imageError = '';
                const result = await requestForm(method, 'settings/newsletter/design/image', body);
                this.busy = false;
                if (result.ok) {
                    this.imageStatus = saved;
                    this.$emit('changed');
                } else {
                    this.imageError = result.data?.errors?.image?.[0] || result.data?.message || 'The image could not be saved. Please try again.';
                }
            },
        },
    }
</script>
