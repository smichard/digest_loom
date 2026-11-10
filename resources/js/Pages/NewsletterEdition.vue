<template>
    <div class="md:flex h-full min-h-0">
        <div class="md:w-1/3 xl:w-1/4 md:flex md:justify-end md:border-r dark:border-black px-6 bg-gray-50 dark:bg-dark-surface md:px-12 md:overflow-auto py-3">
            <div class="md:max-w-xs w-full">
                <div class="mb-6 md:mb-8">
                    <Link href="newsletter" class="font-bold text-black dark:text-gray-400">&laquo; Newsletter</Link>
                </div>

                <div class="mb-3 md:mb-8">
                    <h2 class="font-bold mb-2 dark:text-gray-400">Delivery</h2>
                    <dl class="grid grid-cols-2 gap-x-4 gap-y-1 text-sm text-gray-700 dark:text-gray-400" aria-live="polite">
                        <dt>Sent</dt><dd class="font-bold text-right">{{ counts.sent }}</dd>
                        <dt>Pending</dt><dd class="font-bold text-right">{{ counts.pending }}</dd>
                        <dt>Failed</dt><dd class="font-bold text-right" :class="{'text-red-600 dark:text-red-400': counts.failed > 0}">{{ counts.failed }}</dd>
                    </dl>
                    <p v-if="counts.failed > 0" class="mt-2 text-sm text-gray-600 dark:text-gray-500">Failed messages are not sent again. You can forward the edition to those recipients yourself.</p>
                </div>
            </div>
        </div>

        <div class="md:w-2/3 xl:w-3/4 px-6 md:px-12 md:overflow-auto md:h-full py-2">
            <h2 class="font-bold text-black dark:text-gray-400 mb-1">Edition {{ edition.number }}: {{ edition.subject }}</h2>
            <p class="mb-4 text-sm text-gray-600 dark:text-gray-500">Sent {{ date(edition.sent_at) }}<template v-if="edition.template"> with the template {{ edition.template }}</template>. Sent editions can't be changed.</p>

            <div class="max-w-2xl space-y-6 pb-8">
                <p v-if="edition.free_text" class="whitespace-pre-line text-gray-800 dark:text-gray-300">{{ edition.free_text }}</p>
                <ol class="divide-y divide-gray-200 dark:divide-dark-raised border-y border-gray-200 dark:border-dark-raised">
                    <li v-for="item in edition.items" :key="item.url" class="py-3">
                        <a :href="item.url" target="_blank" rel="noopener noreferrer" class="font-bold text-black dark:text-gray-300 hover:underline break-words">{{ item.title }}</a>
                        <p class="text-sm text-gray-600 dark:text-gray-500">{{ item.feed_name }}</p>
                    </li>
                </ol>
                <div class="flex flex-wrap items-center gap-4">
                    <a :href="`newsletter/editions/${edition.number}/view`" target="_blank" rel="noopener"
                       class="rounded-sm border-2 px-3 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised">View as sent</a>
                    <a :href="`newsletter/editions/${edition.number}/view?format=text`" target="_blank" rel="noopener" class="text-sm font-bold underline hover:no-underline text-gray-700 dark:text-gray-400">Plain text</a>
                </div>
            </div>
        </div>
    </div>
</template>
<script>
    import {router} from "@inertiajs/vue3";

    const POLL_INTERVAL_MS = 3000;

    export default {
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
