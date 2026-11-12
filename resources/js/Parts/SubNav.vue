<script setup>
// The menu of a screen with sections (settings, admin), shown inside the content: a column next to the
// page at desktop width and a horizontally scrollable row on a phone.
defineProps({
    label: {type: String, required: true},
    // [{key, label, href}]
    items: {type: Array, required: true},
    current: {type: String, default: null},
});
</script>

<template>
    <nav :aria-label="label" class="md:w-48 md:shrink-0">
        <ul class="-mx-6 flex gap-1 overflow-x-auto px-6 pb-2 md:mx-0 md:block md:space-y-1 md:overflow-visible md:px-0 md:pb-0">
            <li v-for="item in items" :key="item.key" class="shrink-0">
                <Link :href="item.href"
                      class="flex min-h-11 min-w-11 items-center justify-center md:justify-start whitespace-nowrap rounded-button px-3 py-2 font-medium text-muted hover:bg-hover hover:text-ink focus-visible:outline-2 focus-visible:outline-ring"
                      :class="{'bg-accent-soft! text-accent-text! font-semibold': item.key === current}"
                      :aria-current="item.key === current ? 'page' : null">{{ item.label }}</Link>
            </li>
        </ul>
    </nav>
</template>
