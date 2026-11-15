<template>
    <section aria-labelledby="newsletter-design">
        <h3 id="newsletter-design" class="font-bold mb-1 ">Design</h3>
        <p class="mb-3 text-sm text-muted ">How every edition mail looks: a template for the links, then the blocks an edition shows and their order. The current edition and every later one use it; sent editions keep the design they were sent with. Put your imprint in the footer if the law where you live asks for one.</p>
        <p v-if="!named" class="text-sm text-muted ">Save a title first, then change the design.</p>

        <form v-else class="space-y-6" novalidate @submit.prevent="save">
            <LayoutPicker v-model="form.template" :options="templates" legend="Template" name="newsletter-design-template"/>

            <label class="flex items-center gap-2">
                <span class="font-bold ">Accent colour</span>
                <input type="color" v-model="form.accent" class="h-8 w-12 border border-control rounded-sm bg-surface ">
            </label>

            <div>
                <label for="newsletter-tagline" class="block font-bold mb-1 ">Tagline <span class="font-normal text-sm text-muted ">(optional, below the title)</span></label>
                <MarkdownField id="newsletter-tagline" v-model="form.tagline" field="tagline" label="Tagline" :rows="2" :maxlength="limits.max_text"/>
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
                            <p v-else-if="item.url === 'body'">The edition's primary text, written on the newsletter page.</p>
                            <p v-else-if="item.url === 'links'">The edition's links, shown as the template sets.</p>
                            <p v-else-if="item.url === 'header_image'">Set on the newsletter page for each edition.</p>
                            <p v-else-if="item.url === 'closing'">The edition's secondary text, written on the newsletter page.</p>
                            <div v-else>
                                <MarkdownField :id="`newsletter-block-${item.url}`" v-model="form[item.url]" field="footer" :label="`${item.title} text`"
                                               :rows="2" :maxlength="limits.max_text" placeholder="A sign-off and your imprint"/>
                            </div>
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
    import LayoutPicker from "./LayoutPicker.vue";
    import MarkdownField from "./MarkdownField.vue";
    import SortableItems from "./SortableItems.vue";
    import {requestJson} from "../http";
    import {DESIGN_BLOCKS, DESIGN_TEMPLATES, blockRows, designFormFrom, offBlocks, switchBlock} from "../newsletter";

    /**
     * The design editor of the Newsletter menu: the template, the accent colour and tagline and the blocks with
     * their order. The design is saved with Save design. The header image belongs to each edition.
     */
    export default {
        components: {LayoutPicker, MarkdownField, SortableItems},
        props: {
            // The saved design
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
        },
    }
</script>
