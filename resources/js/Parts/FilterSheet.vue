<script setup>
import {nextTick, onBeforeUnmount, ref, watch} from 'vue';
import {X} from 'lucide-vue-next';

// A sheet with the search, filters, tags and feeds at phone width. Focus moves into it when it opens,
// Escape closes it, focus returns to the control that opened it, and choosing anything applies it and closes the sheet.
const props = defineProps({open: Boolean});
const emit = defineEmits(['close']);

const closeButton = ref(null);
const sheet = ref(null);
let opener = null;

function onKeydown(event) {
    if (event.key === 'Escape') {
        emit('close');
    } else if (event.key === 'Tab' && sheet.value) {
        // Keep Tab inside the sheet
        const focusable = [...sheet.value.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select, textarea')];
        const first = focusable[0], last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }
}

watch(() => props.open, async open => {
    if (open) {
        opener = document.activeElement;
        document.addEventListener('keydown', onKeydown);
        await nextTick();
        closeButton.value?.focus();
    } else {
        document.removeEventListener('keydown', onKeydown);
        opener?.focus?.();
        opener = null;
    }
});
onBeforeUnmount(() => document.removeEventListener('keydown', onKeydown));

// A link or a submitted search inside the sheet applies a choice: close it
function onChoice(event) {
    if (event.type === 'submit' || event.target.closest('a[href]')) {
        emit('close');
    }
}
</script>

<template>
    <div v-if="open" class="fixed inset-0 z-40 md:hidden">
        <div class="absolute inset-0 bg-scrim/40" @click="emit('close')"></div>
        <div ref="sheet" role="dialog" aria-modal="true" aria-label="Filters and options"
             class="absolute inset-x-0 bottom-0 max-h-[85dvh] overflow-y-auto overscroll-contain rounded-t-card bg-surface px-6 pb-6 shadow-xl"
             :style="{paddingBottom: 'calc(env(safe-area-inset-bottom) + 1.5rem)'}"
             @click="onChoice" @submit="onChoice">
            <div class="sticky top-0 flex justify-end bg-surface py-2">
                <button ref="closeButton" type="button" aria-label="Close" class="rounded-button p-2 text-muted hover:bg-hover hover:text-ink" @click="emit('close')">
                    <X />
                </button>
            </div>
            <div class="space-y-6"><slot /></div>
        </div>
    </div>
</template>
