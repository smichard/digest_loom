<script setup>
import { computed } from 'vue'
const props = defineProps({ theme: { type: String, default: 'light' }, tagline: { type: Boolean, default: false } })
const src = computed(() => `/brand/logos/digest-loom-${props.tagline ? 'lockup' : 'horizontal'}-${props.theme}.svg`)
</script>
<template>
  <img :src="src" alt="Digest Loom" width="276" :height="tagline ? 71 : 64" />
</template>
