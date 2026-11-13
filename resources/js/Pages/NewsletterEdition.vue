<template>
    <div class="md:flex h-full min-h-0">
        <div class="md:w-1/3 xl:w-1/4 md:flex md:justify-end md:border-r px-6 bg-page md:px-12 md:overflow-auto py-3">
            <div class="md:max-w-xs w-full">
                <div class="mb-6 md:mb-8">
                    <Link href="newsletter"
                          class="flex min-h-11 items-center gap-3 rounded-button px-3 py-2 font-medium text-muted hover:bg-hover hover:text-ink focus-visible:outline-2 focus-visible:outline-ring">
                        <Mail />
                        Newsletter
                    </Link>
                </div>

                <div class="mb-3 md:mb-8">
                    <h2 class="font-bold mb-2 ">Delivery</h2>
                    <dl class="grid grid-cols-2 gap-x-4 gap-y-1 text-sm text-ink " aria-live="polite">
                        <dt>Sent</dt><dd class="font-bold text-right">{{ counts.sent }}</dd>
                        <dt>Pending</dt><dd class="font-bold text-right">{{ counts.pending }}</dd>
                        <dt>Failed</dt><dd class="font-bold text-right" :class="{'text-danger ': counts.failed > 0}">{{ counts.failed }}</dd>
                    </dl>
                    <p v-if="counts.failed > 0" class="mt-2 text-sm text-muted ">Failed messages are not sent again. You can forward the edition to those recipients yourself.</p>
                </div>
            </div>
        </div>

        <div class="md:w-2/3 xl:w-3/4 px-6 md:px-12 md:overflow-auto md:h-full py-2">
            <h2 class="font-bold text-ink mb-1">Edition {{ edition.number }}: {{ edition.subject }}</h2>
            <p class="mb-4 text-sm text-muted ">Sent {{ date(edition.sent_at) }}<template v-if="edition.template"> with the template {{ edition.template }}</template>. Sent editions can't be changed.</p>

            <div class="max-w-2xl space-y-6 pb-8">
                <p v-if="edition.free_text" class="whitespace-pre-line text-ink ">{{ edition.free_text }}</p>
                <ol class="divide-y divide-line border-y border-line ">
                    <li v-for="item in edition.items" :key="item.url" class="py-3">
                        <a :href="item.url" target="_blank" rel="noopener noreferrer" class="font-bold text-ink hover:underline break-words">{{ item.title }}</a>
                        <p class="text-sm text-muted ">{{ item.feed_name }}</p>
                    </li>
                </ol>
                <div class="flex flex-wrap items-center gap-4">
                    <a :href="`newsletter/editions/${edition.number}/view`" target="_blank" rel="noopener"
                       class="ui-button">View Online</a>
                </div>
            </div>
        </div>
    </div>
</template>
<script>
    import {Mail} from 'lucide-vue-next';
    import {router} from "@inertiajs/vue3";

    const POLL_INTERVAL_MS = 3000;

    export default {
        components: {Mail},
        props: {
            // The frozen edition: number, subject, sent_at, template, free_text and items
            edition: Object,
            // Messages sent, pending and failed
            counts: Object,
        },
        data() {
            return {pollTimer: null};
        },
        watch: {
            'counts.pending': {
                handler(pending) {
                    clearInterval(this.pollTimer);
                    this.pollTimer = pending > 0 ? setInterval(() => router.reload({only: ['counts']}), POLL_INTERVAL_MS) : null;
                },
                immediate: true,
            },
        },
        beforeUnmount() {
            clearInterval(this.pollTimer);
        },
        methods: {
            date(iso) {
                return iso ? new Date(iso).toLocaleString() : '';
            },
        },
    }
</script>
