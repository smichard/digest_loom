<template>
    <!-- Only starred posts can be shared, so the button comes and goes with the star -->
    <button v-if="isStarred" type="button"
            class="inline-flex items-center justify-center rounded-full"
            :aria-label="isShared ? 'Remove from share list' : 'Add to share list'"
            :aria-pressed="isShared ? 'true' : 'false'"
            :title="isShared ? 'Remove from share list' : 'Add to share list'"
            @click.stop.prevent="shared.toggle(post)">
        <Share2 :class="{'text-accent-text': isShared}" />
    </button>
</template>
<script>
import {Share2} from "lucide-vue-next";
import {starred} from "../starred";
import {shared} from "../shared";

export default {
    components: {Share2},
    props: {
        post: Object,
    },
    data() {
        return {starred, shared};
    },
    computed: {
        isStarred() {
            return this.starred.isStarred(this.post.url);
        },
        isShared() {
            return this.shared.isShared(this.post.url);
        },
    },
};
</script>
