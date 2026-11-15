<template>
    <div class="pb-8 space-y-4">
        <p class="text-sm text-muted ">
            Identities whose account was deleted here and that signed in through the identity provider. Delete the user at the provider, then mark it removed here.
        </p>
        <ul class="text-sm text-muted list-disc pl-5 space-y-1">
            <li>Identities that never signed in here are not listed: the app cannot see them.</li>
            <li>One provider user may serve other applications.</li>
            <li>Deleting a user at the provider marks it as deleted rather than removing the record, so check the seat count in the billing view.</li>
        </ul>
        <p class="text-sm text-muted ">{{ signInCountText(signIns.total) }}<template v-if="signIns.total > 0"> Oldest first.</template></p>
        <p v-if="message.text" class="text-sm" :class="message.error ? 'text-danger ' : 'text-muted '" role="status">{{ message.text }}</p>

        <div class="flex flex-wrap items-center gap-4">
            <a :href="exportUrl" class="font-bold underline">Download CSV</a>
            <button v-if="signIns.total > 0" type="button" :disabled="busy" :class="dangerClass" @click="confirm('all')">Mark all listed as removed</button>
        </div>
        <InlineConfirm v-if="confirming === 'all'" :busy="busy"
                       text="Mark every listed sign-in as removed? Their names and emails are deleted; the provider user IDs stay in the audit log."
                       @confirm="mark(null)" @cancel="confirm('')" />

        <div class="overflow-x-auto">
            <table class="w-full min-w-3xl text-sm text-left">
                <thead class="text-ink ">
                    <tr class="border-b border-line ">
                        <th class="py-1 pr-4">Name</th>
                        <th class="py-1 pr-4">Email</th>
                        <th class="py-1 pr-4">Provider user ID</th>
                        <th class="py-1 pr-4">Last sign-in</th>
                        <th class="py-1 pr-4">Account deleted</th>
                        <th class="py-1 pr-4">Deleted by</th>
                        <th class="py-1 pr-4">Waiting</th>
                        <th class="py-1">Action</th>
                    </tr>
                </thead>
                <tbody class="text-ink ">
                    <tr v-if="signIns.data.length === 0"><td colspan="8" class="py-3 text-muted ">Nothing to remove.</td></tr>
                    <tr v-for="entry in signIns.data" :key="entry.id" class="border-b border-line align-top">
                        <td class="py-1 pr-4 break-all">{{ entry.name || 'None' }}</td>
                        <td class="py-1 pr-4 break-all">{{ entry.email || 'None' }}</td>
                        <td class="py-1 pr-4 break-all">{{ entry.provider_user_id }}</td>
                        <td class="py-1 pr-4 whitespace-nowrap">{{ dateText(entry.last_signed_in_at) }}</td>
                        <td class="py-1 pr-4 whitespace-nowrap">{{ dateText(entry.created_at) }}</td>
                        <td class="py-1 pr-4">{{ entry.deleted_by }}</td>
                        <td class="py-1 pr-4 whitespace-nowrap">{{ waitingText(entry.created_at) }}</td>
                        <td class="py-1">
                            <button type="button" :disabled="busy" :class="buttonClass" @click="confirm(entry.id)">Mark removed</button>
                            <InlineConfirm v-if="confirming === entry.id" :busy="busy"
                                           :text="`Mark ${entry.provider_user_id} as removed?`"
                                           @confirm="mark(entry.id)" @cancel="confirm('')" />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>

<script>
    import {router} from '@inertiajs/vue3';
    import InlineConfirm from './InlineConfirm.vue';
    import {dateText, markSignInsRemoved, SIGN_INS_EXPORT, signInCountText, waitingText} from '../admin';

    // The same console buttons as the admin page's other actions
    const BUTTON = 'rounded-sm border-2 px-4 py-1 font-bold text-ink border-control hover:bg-hover    disabled:opacity-50';
    const DANGER = 'rounded-sm border-2 px-4 py-1 font-bold text-danger border-danger-line hover:bg-danger-soft    disabled:opacity-50';

    /**
     * The Sign-ins tab: who was deleted here and still has a seat at the identity provider. Marking an entry as
     * removed reloads the tab from the server's remaining count.
     */
    export default {
        components: {InlineConfirm},
        props: {
            signIns: {type: Object, required: true},
        },
        data() {
            return {
                exportUrl: SIGN_INS_EXPORT,
                buttonClass: BUTTON,
                dangerClass: DANGER,
                busy: false,
                confirming: '',
                message: {text: '', error: false},
            };
        },
        methods: {
            dateText,
            waitingText,
            signInCountText,
            confirm(confirming) {
                this.confirming = confirming;
                this.message = {text: '', error: false};
            },
            async mark(id) {
                this.busy = true;
                this.message = {text: '', error: false};
                const result = await markSignInsRemoved(id);
                this.busy = false;
                this.confirming = '';
                if (!result.ok) {
                    this.message = {text: result.error, error: true};
                    return;
                }
                this.message = {
                    text: result.remaining === 0 ? 'Every listed sign-in is marked as removed.' : `${result.remaining} still to remove.`,
                    error: false,
                };
                router.reload({only: ['signIns']});
            },
        },
    }
</script>
