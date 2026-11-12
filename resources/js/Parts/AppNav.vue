<script setup>
import {computed} from 'vue';
import {usePage} from '@inertiajs/vue3';
import {Newspaper, Star, Share2, Mail, Settings} from 'lucide-vue-next';
import {starred} from '../starred';
import {shared} from '../shared';

// The destinations of the application, the same wherever they are shown (sidebar, flip drawer).
// `current` is the destination of the page; `shareHref` lets the share list's back link return to the starred view.
const props = defineProps({
    current: {type: String, default: null},
    shareHref: {type: String, default: 'share'},
    // 'list' is the sidebar and drawer list; 'bar' is the phone's bottom bar, with the count as a badge
    layout: {type: String, default: 'list'},
});

const page = usePage();

// A count is shown once a page has sent the list; a page that does not (settings, opened directly) shows the plain name.
const withCount = (label, store) => (store.known() ? `${label} - ${store.count()}` : label);
const short = label => label.replace(/ - \d+$/, '');
const badge = label => label.match(/ - (\d+)$/)?.[1] ?? null;

const items = computed(() => [
    {key: 'posts', label: 'Posts', href: './', icon: Newspaper},
    {key: 'starred', label: withCount('Starred', starred), href: 'starred', icon: Star},
    ...(page.props.sharing ? [{key: 'share', label: withCount('Share List', shared), href: props.shareHref, icon: Share2}] : []),
    ...(page.props.newsletter ? [{key: 'newsletter', label: 'Newsletter', href: 'newsletter', icon: Mail}] : []),
    {key: 'settings', label: 'Settings', href: 'settings', icon: Settings},
]);
</script>

<template>
    <nav aria-label="Main">
        <ul v-if="layout === 'list'" class="space-y-1">
            <li v-for="item in items" :key="item.key">
                <Link :href="item.href" data-flip-keep-drawer
                      class="flex min-h-11 items-center gap-3 rounded-button px-3 py-2 font-medium text-muted hover:bg-hover hover:text-ink focus-visible:outline-2 focus-visible:outline-ring"
                      :class="{'bg-accent-soft! text-accent-text! font-semibold': item.key === current}"
                      :aria-current="item.key === current ? 'page' : null">
                    <component :is="item.icon" />
                    {{ item.label }}
                </Link>
            </li>
        </ul>
        <ul v-else class="flex justify-around">
            <li v-for="item in items" :key="item.key" class="flex-1">
                <Link :href="item.href" :aria-label="item.label"
                      class="relative flex min-h-14 min-w-11 flex-col items-center justify-center gap-0.5 px-1 text-xs font-medium text-muted hover:text-ink focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring"
                      :class="{'text-accent-text! font-semibold': item.key === current}"
                      :aria-current="item.key === current ? 'page' : null">
                    <component :is="item.icon" />
                    <span aria-hidden="true">{{ short(item.label) }}</span>
                    <span v-if="badge(item.label)" aria-hidden="true"
                          class="absolute right-1/2 top-1 translate-x-5 rounded-full bg-accent px-1.5 text-[0.625rem] font-semibold leading-4 text-accent-contrast">{{ badge(item.label) }}</span>
                </Link>
            </li>
        </ul>
    </nav>
</template>
