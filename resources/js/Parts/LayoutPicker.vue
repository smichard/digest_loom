<template>
    <fieldset>
        <legend class="font-bold mb-2 ">{{ legend }}</legend>
        <div class="flex flex-wrap gap-3">
            <label v-for="option in options" :key="option.key" class="flex w-32 shrink-0 flex-col cursor-pointer">
                <input type="radio" :name="name" :value="option.key" :checked="modelValue === option.key" class="peer sr-only" @change="$emit('update:modelValue', option.key)">
                <span class="block w-full rounded-sm border-2 border-control bg-surface p-2 text-muted peer-checked:border-accent peer-checked:text-accent-text peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-ring hover:bg-hover " aria-hidden="true">
                    <svg viewBox="0 0 48 36" class="block h-auto w-full" fill="currentColor">
                        <template v-if="option.key === 'list'">
                            <rect v-for="row in 4" :key="row" x="4" :y="row * 8 - 4" width="3" height="4" rx="1"/>
                            <rect v-for="row in 4" :key="'line' + row" x="10" :y="row * 8 - 3" width="34" height="2" rx="1" opacity="0.6"/>
                        </template>
                        <template v-else-if="option.key === 'cards'">
                            <rect v-for="row in 2" :key="row" x="8" :y="row * 17 - 14" width="32" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="1.5"/>
                            <rect v-for="row in 2" :key="'image' + row" x="8" :y="row * 17 - 14" width="32" height="7" rx="2" opacity="0.6"/>
                        </template>
                        <template v-else-if="option.icon === 'four-column'">
                            <template v-for="cell in 8" :key="cell">
                                <rect :x="((cell - 1) % 4) * 11 + 3" :y="cell <= 4 ? 4 : 20" width="9" height="12" rx="1.5" fill="none" stroke="currentColor" stroke-width="1.2"/>
                                <rect :x="((cell - 1) % 4) * 11 + 3" :y="cell <= 4 ? 4 : 20" width="9" height="6" rx="1.5" opacity="0.6"/>
                            </template>
                        </template>
                        <template v-else>
                            <template v-for="cell in 4" :key="cell">
                                <rect :x="cell % 2 ? 4 : 26" :y="cell <= 2 ? 3 : 20" width="18" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="1.5"/>
                                <rect :x="cell % 2 ? 4 : 26" :y="cell <= 2 ? 3 : 20" width="18" height="7" rx="2" opacity="0.6"/>
                            </template>
                        </template>
                    </svg>
                </span>
                <span class="mt-1 block text-center text-sm text-ink ">{{ option.name }}</span>
            </label>
        </div>
    </fieldset>
</template>
<script>
    /**
     * The layout choice of the newsletter design and the favorites page: an icon and a visible name per option, native
     * radio buttons in one group, so the arrow keys move between them and each is named by its label. The key `list`
     * draws rows, `cards` one column of cards, an option with `icon: 'four-column'` a wide grid of small cards, anything else cards in two columns.
     */
    export default {
        props: {
            // The options: {key, name, icon (optional)}
            options: Array,
            // The chosen key
            modelValue: String,
            legend: {type: String, default: 'Layout'},
            // The radio group's name
            name: String,
        },
        emits: ['update:modelValue'],
    }
</script>
