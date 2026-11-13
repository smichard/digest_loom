<script setup>
import {ref, watch} from 'vue';
import {router} from '@inertiajs/vue3';
import {Search} from 'lucide-vue-next';
import FormatSelector from './FormatSelector.vue';
import {SINCE_OPTIONS, listingData} from '../listing';

// Search, time filter and view selector of the posts views, as one row above the posts or, with
// layout="drawer", stacked in the flip drawer. The starred view lists all starred posts, so search and
// the time filter don't apply to it. Addresses and query strings are the ones the sidebar always built.
const props = defineProps({
    search: {type: String, default: null},
    since: {type: String, default: ''},
    tag: {type: String, default: null},
    feed: {type: String, default: null},
    starred: {type: Boolean, default: false},
    page: {type: Number, default: 1},
    format: {type: String, required: true},
    layout: {type: String, default: 'bar'},
});
const emit = defineEmits(['change-format']);

const pagePath = () => window.location.pathname;
const query = ref(props.search);
watch(() => props.search, value => { query.value = value; });

function submitSearch() {
    router.visit(pagePath(), {data: listingData({query: query.value, since: props.since})});
}

// The main navigation leaves a tag page or a search result, so only a feed page or a later page keeps the
// « Back link; a feed page that is searched keeps it too, since the feed alone sets it.
const filtered = () => props.feed || props.page !== 1;
</script>

<template>
    <div :class="layout === 'drawer' ? 'space-y-6' : 'flex flex-col gap-3 md:flex-row md:flex-wrap md:items-center md:gap-x-4 md:gap-y-2'">
        <div v-if="layout === 'drawer'">
            <FormatSelector :format="format" block @change="emit('change-format', $event)" />
        </div>

        <Link v-if="filtered()" href="./" data-flip-keep-drawer class="touch font-semibold text-muted hover:text-ink max-md:self-start">&laquo; Back</Link>

        <form v-if="!starred" role="search" class="relative min-w-48 md:max-w-sm" :class="layout === 'drawer' ? 'w-full' : 'md:flex-1'" @submit.prevent="submitSearch">
            <Search class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted" />
            <input type="text" v-model="query" aria-label="Search" placeholder="Post name or description"
                   class="md:min-h-[2.375rem] w-full rounded-button border border-control bg-surface py-1.5 pl-10 pr-3 text-ink placeholder:text-muted focus-visible:outline-2 focus-visible:outline-ring">
            <button type="submit" class="hidden"></button>
        </form>

        <div v-if="!starred" role="group" aria-label="Time filter"
             class="flex min-h-11 md:min-h-[2.375rem] shrink-0 divide-x divide-line overflow-hidden rounded-button border border-control text-base text-muted"
             :class="{'w-full': layout === 'drawer'}">
            <Link v-for="option in SINCE_OPTIONS" :key="option.value"
                  :href="pagePath()"
                  :data="listingData({query: search, since: option.value})"
                  data-flip-keep-drawer
                  class="flex-1 whitespace-nowrap py-1.5 text-center hover:bg-hover hover:text-ink"
                  :class="[layout === 'drawer' ? 'px-1' : 'px-3', {'bg-accent-soft! font-semibold text-accent-text!': option.value === since}]"
                  :aria-current="option.value === since ? 'true' : null">{{ option.label }}</Link>
        </div>

        <div v-if="layout === 'bar'" class="md:ml-auto">
            <FormatSelector :format="format" @change="emit('change-format', $event)" />
        </div>
    </div>
</template>
