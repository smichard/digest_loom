<template>
    <span class="group relative inline-flex">
        <button type="button" :aria-describedby="id" aria-label="About tags"
                class="rounded-full text-muted hover:text-ink focus-visible:outline-2 focus-visible:outline-ring">
            <CircleHelp class="size-3.5" />
        </button>
        <span :id="id" role="tooltip"
              class="invisible group-hover:visible group-focus-within:visible absolute -left-8 top-full z-10 mt-1 w-56 rounded-sm bg-ink px-2 py-1 text-xs font-normal text-page shadow-lg">
            Separate several tags with commas, for example <code>tag_1, tag_2</code>. Spaces after the commas are optional.
        </span>
    </span>
</template>
<script>
import {CircleHelp} from 'lucide-vue-next';
    export default {
    components: {CircleHelp},
        props: {
            id: String,
        },
    }
</script>
