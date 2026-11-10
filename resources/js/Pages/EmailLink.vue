<template>
    <div class="min-h-full flex items-center justify-center px-6 py-12 bg-gray-50 dark:bg-dark-surface">
        <div class="w-full max-w-sm">
            <h1 class="text-xl font-bold text-black dark:text-gray-300 mb-6">{{ text.title }}</h1>

            <!-- Done: a digest unsubscribe, a newsletter confirmation or a newsletter unsubscribe ends on this page -->
            <template v-if="done">
                <p class="mb-4 text-gray-700 dark:text-gray-400" role="status">{{ done }}</p>
                <a v-if="text.back" :href="text.back" class="font-bold text-black dark:text-gray-300 hover:underline">{{ text.backLabel }}</a>
            </template>

            <!-- Expired or used link, address not allowed, a link of another account, or a tampered unsubscribe link -->
            <template v-else-if="failure">
                <p class="mb-4 text-sm text-red-600 dark:text-red-400" role="alert">{{ failure }}</p>
                <a v-if="text.back" :href="text.back" class="font-bold text-black dark:text-gray-300 hover:underline">{{ text.backLabel }}</a>
            </template>

            <!-- Only this form uses up the link, so mail scanners that open it don't -->
            <form v-else class="space-y-4" novalidate @submit.prevent="submit">
                <p class="text-gray-700 dark:text-gray-400">
                    {{ text.question }} <strong v-if="email" class="break-all text-black dark:text-gray-300">{{ email }}</strong>
                </p>
                <label v-if="signIn" class="flex items-center gap-2 text-gray-900 dark:text-gray-400 cursor-pointer">
                    <input type="checkbox" v-model="remember"> Stay signed in
                </label>
                <button type="submit" :disabled="busy"
                        class="w-full rounded-sm border-2 px-4 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50">
                    {{ text.button }}
                </button>
            </form>
        </div>
    </div>
</template>
<script>
    import {requestJson} from "../http";

    const TEXTS = {
        sign_in: {title: 'Sign in', question: 'Sign in as', button: 'Sign in', back: 'login', backLabel: 'Back to sign in'},
        email_change: {title: 'Confirm your email', question: 'Use this email for your account:', button: 'Confirm', back: 'settings/account', backLabel: 'Back to the settings'},
        digest_unsubscribe: {title: 'Unsubscribe', question: 'Turn off your email digest?', button: 'Turn off digest', back: 'settings/digest', backLabel: 'Go to the digest settings'},
        // Newsletter recipients have no account here, so there is nowhere to go back to
        newsletter_confirm: {title: 'Confirm subscription', question: 'Receive this newsletter at', button: 'Confirm subscription', back: null},
        newsletter_unsubscribe: {title: 'Unsubscribe', question: 'Stop receiving this newsletter?', button: 'Unsubscribe', back: null},
    };

    export default {
        props: {
            // "sign_in" for a sign-in link, "email_change" for the confirmation of a new address, "digest_unsubscribe"
            // for a digest's unsubscribe link, "newsletter_confirm" and "newsletter_unsubscribe" for a newsletter
            // recipient's links
            purpose: {
                type: String,
                default: 'sign_in',
            },
            email: {
                type: String,
                default: null,
            },
            // The path the confirmation is posted to
            action: String,
            // Set when the link can't be used
            error: {
                type: String,
                default: null,
            },
        },
        data() {
            return {
                remember: false,
                message: '',
                done: '',
                busy: false,
            };
        },
        computed: {
            signIn() {
                return this.purpose === 'sign_in';
            },
            text() {
                return TEXTS[this.purpose] || TEXTS.sign_in;
            },
            failure() {
                return this.message || this.error;
            },
        },
        methods: {
            async submit() {
                this.busy = true;
                const result = await requestJson('POST', this.action, {remember: this.remember});
                this.busy = false;
                if (result.ok && result.data?.redirect) {
                    // A full load, so the page renders with the signed-in user from the server
                    window.location.href = result.data.redirect;
                    return;
                }
                if (result.ok) {
                    this.done = result.data?.message || 'Done.';
                    return;
                }
                this.message = result.data?.message || 'That did not work. Please try again.';
            },
        },
    }
</script>
