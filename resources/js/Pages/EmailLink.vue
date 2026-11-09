<template>
    <div class="min-h-full flex items-center justify-center px-6 py-12 bg-gray-50 dark:bg-dark-surface">
        <div class="w-full max-w-sm">
            <h1 class="text-xl font-bold text-black dark:text-gray-300 mb-6">{{ signIn ? 'Sign in' : 'Confirm your email' }}</h1>

            <!-- Expired or used link, address not allowed, or a link of another account -->
            <template v-if="failure">
                <p class="mb-4 text-sm text-red-600 dark:text-red-400" role="alert">{{ failure }}</p>
                <a :href="signIn ? 'login' : 'settings/account'" class="font-bold text-black dark:text-gray-300 hover:underline">
                    {{ signIn ? 'Back to sign in' : 'Back to the settings' }}
                </a>
            </template>

            <!-- Only this form uses up the link, so mail scanners that open it don't -->
            <form v-else class="space-y-4" novalidate @submit.prevent="submit">
                <p class="text-gray-700 dark:text-gray-400">
                    {{ signIn ? 'Sign in as' : 'Use this email for your account:' }} <strong class="break-all text-black dark:text-gray-300">{{ email }}</strong>
                </p>
                <label v-if="signIn" class="flex items-center gap-2 text-gray-900 dark:text-gray-400 cursor-pointer">
                    <input type="checkbox" v-model="remember"> Stay signed in
                </label>
                <button type="submit" :disabled="busy"
                        class="w-full rounded-sm border-2 px-4 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50">
                    {{ signIn ? 'Sign in' : 'Confirm' }}
                </button>
            </form>
        </div>
    </div>
</template>
<script>
    import {requestJson} from "../http";

    export default {
        props: {
            // "sign_in" for a sign-in link, "email_change" for the confirmation of a new address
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
                busy: false,
            };
        },
        computed: {
            signIn() {
                return this.purpose === 'sign_in';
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
                if (result.ok) {
                    // A full load, so the page renders with the signed-in user from the server
                    window.location.href = result.data.redirect;
                    return;
                }
                this.message = result.data?.message || 'That did not work. Please try again.';
            },
        },
    }
</script>
