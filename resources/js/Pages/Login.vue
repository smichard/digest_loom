<template>
    <div class="min-h-full flex items-center justify-center px-6 py-12 bg-gray-50 dark:bg-dark-surface">
        <div class="w-full max-w-sm">
            <h1 class="text-xl font-bold text-black dark:text-gray-300 mb-6">Sign in</h1>

            <div v-if="!local && !oidc && !email" class="rounded-sm border border-gray-300 dark:border-dark-line bg-white dark:bg-dark-page p-4 text-sm text-gray-700 dark:text-gray-400 space-y-2" role="alert">
                <p class="font-bold text-black dark:text-gray-300">No sign-in method is configured.</p>
                <p>Set <code>AUTH_USERNAME</code> and <code>AUTH_PASSWORD</code> (or <code>AUTH_PASSWORD_HASH</code>) for a local account, or <code>OIDC_ISSUER</code>, <code>OIDC_CLIENT_ID</code> and <code>OIDC_CLIENT_SECRET</code> for single sign-on, or <code>AUTH_EMAIL_ENABLED</code> with a mailer for sign-in by email link, then restart the container.</p>
                <p>See the "Authentication" section of the README.</p>
            </div>

            <p v-if="error || message" class="mb-4 text-sm text-red-600 dark:text-red-400" role="alert">{{ error || message }}</p>

            <form v-if="local" class="space-y-4" novalidate @submit.prevent="submit">
                <label class="block">
                    <span class="block font-bold mb-1 dark:text-gray-400">Username</span>
                    <input type="text" v-model="form.username" autocomplete="username" autofocus required
                           class="w-full border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page">
                </label>
                <label class="block">
                    <span class="block font-bold mb-1 dark:text-gray-400">Password</span>
                    <input type="password" v-model="form.password" autocomplete="current-password" required
                           class="w-full border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page">
                </label>
                <!-- Applies to the local form and the OIDC button -->
                <label class="flex items-center gap-2 text-gray-900 dark:text-gray-400 cursor-pointer">
                    <input type="checkbox" v-model="form.remember"> Stay signed in
                </label>
                <button type="submit" :disabled="busy"
                        class="w-full rounded-sm border-2 px-4 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50">
                    Sign in
                </button>
            </form>

            <div v-if="local && email" class="my-6 flex items-center gap-3 text-sm text-gray-500" aria-hidden="true">
                <span class="flex-1 border-t border-gray-300 dark:border-dark-line"></span>or<span class="flex-1 border-t border-gray-300 dark:border-dark-line"></span>
            </div>

            <!-- "Stay signed in" for email links is on the link's own page, in the browser that gets signed in -->
            <form v-if="email" class="space-y-4" novalidate @submit.prevent="sendLink">
                <label class="block">
                    <span class="block font-bold mb-1 dark:text-gray-400">Email address</span>
                    <input type="email" v-model="emailForm.email" autocomplete="email" :autofocus="!local" required
                           class="w-full border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page">
                </label>
                <p v-if="emailError" class="text-sm text-red-600 dark:text-red-400" role="alert">{{ emailError }}</p>
                <button type="submit" :disabled="emailBusy"
                        class="w-full rounded-sm border-2 px-4 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50">
                    Send sign-in link
                </button>
                <p v-if="emailSent" class="text-sm text-gray-700 dark:text-gray-400" role="status">{{ emailSent }}</p>
            </form>

            <div v-if="(local || email) && oidc" class="my-6 flex items-center gap-3 text-sm text-gray-500" aria-hidden="true">
                <span class="flex-1 border-t border-gray-300 dark:border-dark-line"></span>or<span class="flex-1 border-t border-gray-300 dark:border-dark-line"></span>
            </div>

            <!-- Without a local form the checkbox sits above the provider button -->
            <label v-if="oidc && !local" class="mb-4 flex items-center gap-2 text-gray-900 dark:text-gray-400 cursor-pointer">
                <input type="checkbox" v-model="form.remember"> Stay signed in
            </label>

            <!-- A link, not a form: the provider redirect must work with the CSP form-action 'self' -->
            <a v-if="oidc" :href="form.remember ? 'auth/oidc/redirect?remember=1' : 'auth/oidc/redirect'"
               class="block w-full text-center rounded-sm border-2 px-4 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised">
                {{ oidc.label }}
            </a>
        </div>
    </div>
</template>
<script>
    import {requestJson} from "../http";

    export default {
        props: {
            local: Boolean,
            email: Boolean,
            oidc: {
                type: Object,
                default: null,
            },
            error: {
                type: String,
                default: null,
            },
        },
        data() {
            return {
                form: {username: '', password: '', remember: false},
                message: '',
                busy: false,
                emailForm: {email: ''},
                emailError: '',
                emailSent: '',
                emailBusy: false,
            };
        },
        methods: {
            async submit() {
                this.busy = true;
                this.message = '';
                const result = await requestJson('POST', 'login', this.form);
                this.busy = false;
                if (result.ok) {
                    // A full load, so the page renders with the signed-in user from the server
                    window.location.href = result.data.redirect;
                    return;
                }
                this.message = result.data?.errors?.username?.[0] || result.data?.message || 'Signing in failed. Please try again.';
            },
            async sendLink() {
                this.emailBusy = true;
                this.emailError = '';
                this.emailSent = '';
                const result = await requestJson('POST', 'auth/email', this.emailForm);
                this.emailBusy = false;
                if (result.ok) {
                    this.emailSent = result.data.message;
                    return;
                }
                this.emailError = result.data?.errors?.email?.[0] || result.data?.message || 'Sending the link failed. Please try again.';
            },
        },
    }
</script>
