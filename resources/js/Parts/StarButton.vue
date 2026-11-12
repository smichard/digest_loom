<template>
    <button type="button"
            class="inline-flex items-center justify-center rounded-full"
            :aria-label="isStarred ? 'Unstar post' : 'Star post'"
            :aria-pressed="isStarred ? 'true' : 'false'"
            :title="isStarred ? 'Unstar post' : 'Star post'"
            @click.stop.prevent="starred.toggle(post)">
        <Star :class="{'fill-current text-star': isStarred}" />
    </button>
</template>
<script>
import {Star} from "lucide-vue-next";
import {starred} from "../starred";

export default {
    components: {Star},
    props: {
        post: Object,
    },
    data() {
        return {starred};
    },
    computed: {
        isStarred() {
            return this.starred.isStarred(this.post.url);
        },
    },
};
</script>
