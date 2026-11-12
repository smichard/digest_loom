<script setup>
import horizontalLight from '../../images/brand/logos/digest-loom-horizontal-light.svg';
import horizontalDark from '../../images/brand/logos/digest-loom-horizontal-dark.svg';
import lockupLight from '../../images/brand/logos/digest-loom-lockup-light.svg';
import lockupDark from '../../images/brand/logos/digest-loom-lockup-dark.svg';
import iconLight from '../../images/brand/logos/digest-loom-icon-light.svg';
import iconDark from '../../images/brand/logos/digest-loom-icon-dark.svg';

const variants = {
    horizontal: [horizontalLight, horizontalDark],
    lockup: [lockupLight, lockupDark],
    icon: [iconLight, iconDark],
};

// Both images are in the markup; the dark: variant (data-theme, system preference) shows one, so the
// first paint and a forced theme are right without a script.
defineProps({
    variant: {type: String, default: 'horizontal'},
});
</script>

<template>
    <span class="inline-flex shrink-0">
        <img :src="variants[variant][0]" alt="Digest Loom" class="h-full w-auto dark:hidden">
        <img :src="variants[variant][1]" alt="" aria-hidden="true" class="hidden h-full w-auto dark:block">
    </span>
</template>
