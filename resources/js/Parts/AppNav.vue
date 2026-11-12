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
});

const page = usePage();

// A count is shown once a page has sent the list; a page that does not (settings, opened directly) shows the plain name.
const withCount = (label, store) => (store.known() ? `${label} - ${store.count()}` : label);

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
        <ul class="space-y-1">
            <li v-for="item in items" :key="item.key">
                <Link :href="item.href" data-flip-keep-drawer
                      class="flex items-center gap-3 rounded-button px-3 py-2 font-medium text-muted hover:bg-hover hover:text-ink focus-visible:outline-2 focus-visible:outline-ring"
                      :class="{'bg-accent-soft! text-accent-text! font-semibold': item.key === current}"
                      :aria-current="item.key === current ? 'page' : null">
                    <component :is="item.icon" />
                    {{ item.label }}
                </Link>
            </li>
        </ul>
    </nav>
</template>
