<template>
    <div class="min-h-full flex items-center justify-center px-6 py-12 bg-gray-50 dark:bg-dark-surface">
        <div class="w-full max-w-sm">
            <h1 class="text-xl font-bold text-black dark:text-gray-300 mb-6">Confirm email address</h1>

            <p v-if="error || message" class="mb-4 text-sm text-red-600 dark:text-red-400" role="alert">{{ error || message }}</p>

            <!-- Confirming is a button, not the link itself, so mail scanners that open the link change nothing -->
            <form v-if="email && !error" class="space-y-4" @submit.prevent="confirm">
                <p class="text-gray-700 dark:text-gray-400">Use <strong class="break-all text-black dark:text-gray-300">{{ email }}</strong> as the email address of your account.</p>
                <button type="submit" :disabled="busy"
                        class="w-full rounded-sm border-2 px-4 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50">
                    Confirm
                </button>
            </form>

            <a href="settings/account" class="mt-6 inline-block font-bold text-black dark:text-gray-300 hover:underline">Back to the Account menu</a>
        </div>
    </div>
</template>
<script>
    import {requestJson} from "../http";

    export default {
        props: {
            email: {
                type: String,
                default: null,
            },
            error: {
                type: String,
                default: null,
            },
            action: String,
        },
        data() {
            return {
                message: '',
                busy: false,
            };
        },
        methods: {
            async confirm() {
                this.busy = true;
                this.message = '';
                const result = await requestJson('POST', this.action);
                this.busy = false;
                if (result.ok) {
                    window.location.href = result.data.redirect;
                    return;
                }
                this.message = result.data?.message || 'Confirming failed. Please try again.';
            },
        },
    }
</script>
