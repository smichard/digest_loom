<template>
    <section class="max-w-2xl space-y-4 pb-8" aria-labelledby="mcp-heading">
        <div>
            <h2 id="mcp-heading" class="font-bold dark:text-gray-400">Connect an AI assistant (MCP)</h2>
            <p class="text-sm text-gray-600 dark:text-gray-500">
                Ask Claude, Cursor or another MCP client about your feeds: what is new, search, star posts, fill the share list.
                The assistant sees only your own feeds and uses your plan's limits.
            </p>
        </div>

        <label class="flex items-center gap-2 text-gray-900 dark:text-gray-400 cursor-pointer">
            <input type="checkbox" :checked="mcp.enabled" :disabled="busy" @change="setEnabled($event.target.checked)"> Allow MCP access
        </label>
        <p v-if="!mcp.enabled" class="text-sm text-gray-600 dark:text-gray-500">MCP access is off. Your token is kept but refused until you switch this on.</p>

        <div>
            <label for="mcp-url" class="block font-bold mb-1 dark:text-gray-400">Server URL</label>
            <div class="flex gap-2">
                <input id="mcp-url" type="text" :value="mcp.url" readonly class="min-w-0 flex-1 border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-gray-100 text-gray-700 dark:bg-dark-surface dark:text-gray-400 font-mono text-sm" @focus="$event.target.select()">
                <button type="button" :class="buttonClass" @click="copy(mcp.url, 'URL')">Copy</button>
            </div>
        </div>

        <div>
            <label for="mcp-token" class="block font-bold mb-1 dark:text-gray-400">Your token</label>
            <div class="flex gap-2">
                <input id="mcp-token" type="text" :value="revealed || masked" readonly class="min-w-0 flex-1 border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-gray-100 text-gray-700 dark:bg-dark-surface dark:text-gray-400 font-mono text-sm" @focus="$event.target.select()">
                <button type="button" :disabled="!revealed" :class="buttonClass" @click="copy(revealed, 'Token')">Copy</button>
            </div>
            <p v-if="revealed" class="mt-1 text-sm text-gray-900 dark:text-gray-300" role="status">Copy this token now. It is shown in full only this once; afterwards you can only create a new one.</p>
            <p v-else class="mt-1 text-sm text-gray-600 dark:text-gray-500">The token is stored as a hash and can't be shown again. Create a new one if you lost it.</p>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-500">Created {{ time(mcp.issued_at) }}. Last used {{ mcp.last_used_at ? time(mcp.last_used_at) : 'never' }}. Up to {{ mcp.rate_per_minute || 'unlimited' }} requests a minute.</p>
            <div class="mt-2">
                <button v-if="!confirming" type="button" :disabled="busy" :class="buttonClass" @click="confirming = true">Regenerate token</button>
                <InlineConfirm v-else text="Create a new token? The current one stops working at once." :busy="busy" @confirm="regenerate" @cancel="confirming = false" />
            </div>
        </div>

        <p v-if="note" class="rounded-sm border border-gray-300 dark:border-dark-line px-3 py-2 text-sm text-gray-700 dark:text-gray-400">
            {{ note }} <Link href="settings/plan" class="font-bold underline">See plans</Link>
        </p>

        <div>
            <h3 class="font-bold mb-1 dark:text-gray-400">Set up your client</h3>
            <p class="text-sm text-gray-600 dark:text-gray-500 mb-2">Add this to the client's configuration and restart it.<span v-if="!revealed"> Replace <code>&lt;your token&gt;</code> with your token.</span></p>
            <div v-for="snippet in snippets" :key="snippet.label" class="mb-3">
                <div class="flex items-center justify-between mb-1">
                    <span class="text-sm font-bold text-gray-700 dark:text-gray-400">{{ snippet.label }}</span>
                    <button type="button" class="text-sm font-bold text-gray-600 dark:text-gray-500 hover:text-black dark:hover:text-gray-300" @click="copy(snippet.text, snippet.label)">Copy</button>
                </div>
                <pre class="overflow-x-auto border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-gray-100 dark:bg-dark-surface text-xs"><code>{{ snippet.text }}</code></pre>
            </div>
        </div>

        <div>
            <h3 class="font-bold mb-1 dark:text-gray-400">Try asking</h3>
            <ul class="list-disc pl-5 text-sm text-gray-700 dark:text-gray-400 space-y-0.5">
                <li v-for="prompt in prompts" :key="prompt">{{ prompt }}</li>
            </ul>
        </div>

        <p v-if="message" class="text-sm" :class="isError ? 'text-red-600 dark:text-red-400' : 'text-gray-600 dark:text-gray-400'" role="status">{{ message }}</p>
    </section>
</template>
<script>
    import {Link, router} from '@inertiajs/vue3';
    import {NOT_SAVED, requestJson} from '../http.js';
    import {claudeDesktopSnippet, cursorSnippet, EXAMPLE_PROMPTS, maskedToken, planNote} from '../mcp.js';
    import InlineConfirm from './InlineConfirm.vue';

    export default {
        components: {InlineConfirm, Link},
        props: {
            mcp: Object,
        },
        data() {
            return {
                // The full token: from the visit that created it or from a regeneration, never from storage
                revealed: this.mcp.token || '',
                confirming: false,
                busy: false,
                message: '',
                isError: false,
                prompts: EXAMPLE_PROMPTS,
                buttonClass: 'rounded-sm border-2 px-4 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50',
            };
        },
        computed: {
            masked() {
                return maskedToken(this.mcp.hint);
            },
            note() {
                return planNote(this.mcp.plan);
            },
            snippets() {
                return [
                    {label: 'Claude Desktop', text: claudeDesktopSnippet(this.mcp.url, this.revealed)},
                    {label: 'Cursor', text: cursorSnippet(this.mcp.url, this.revealed)},
                ];
            },
        },
        watch: {
            'mcp.token'(token) {
                if (token) {
                    this.revealed = token;
                }
            },
        },
        methods: {
            time(iso) {
                return new Date(iso).toLocaleString();
            },
            say(message, isError = false) {
                this.message = message;
                this.isError = isError;
            },
            async copy(text, what) {
                try {
                    await navigator.clipboard.writeText(text);
                    this.say(`${what} copied.`);
                } catch {
                    this.say('Copying failed. Select the text and copy it.', true);
                }
            },
            async setEnabled(enabled) {
                this.busy = true;
                const result = await requestJson('POST', 'settings/ai/mcp-enabled', {enabled});
                this.busy = false;
                this.say(result.ok ? (enabled ? 'MCP access is on.' : 'MCP access is off.') : NOT_SAVED, !result.ok);
                router.reload({only: ['mcp']});
            },
            async regenerate() {
                this.busy = true;
                const result = await requestJson('POST', 'settings/ai/mcp-token');
                this.busy = false;
                this.confirming = false;
                if (result.ok) {
                    this.revealed = result.data.token;
                    this.say('New token created. The old one no longer works.');
                    router.reload({only: ['mcp']});
                } else {
                    this.say(result.data?.message || NOT_SAVED, true);
                }
            },
        },
    }
</script>
