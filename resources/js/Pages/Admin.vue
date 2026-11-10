<template>
    <div class="md:flex h-full min-h-0">
        <div class="md:w-1/3 xl:w-1/4 md:flex md:justify-end md:border-r dark:border-black px-6 bg-gray-50 dark:bg-dark-surface md:px-12 md:overflow-auto py-3">
            <div class="md:max-w-xs w-full">
                <div class="mb-6 md:mb-8">
                    <Link href="settings" class="font-bold text-black dark:text-gray-400">&laquo; Settings</Link>
                </div>

                <nav class="mb-3 md:mb-8" aria-label="Admin menu">
                    <h2 class="font-bold mb-2 dark:text-gray-400">Admin</h2>
                    <ul class="flex gap-4 md:block md:space-y-1">
                        <li v-for="item in menu" :key="item.tab">
                            <Link :href="item.href"
                                  class="font-bold text-gray-600 dark:text-gray-500 hover:text-black dark:hover:text-gray-300"
                                  :class="{'text-black! dark:text-gray-300!': item.tab === tab}"
                                  :aria-current="item.tab === tab ? 'page' : null">{{ item.label }}</Link>
                        </li>
                    </ul>
                </nav>
            </div>
        </div>

        <div class="relative md:w-2/3 xl:w-3/4 px-6 md:px-12 md:overflow-auto md:h-full py-2">
            <h2 class="font-bold text-black dark:text-gray-400 mb-4">Admin / {{ currentLabel }}</h2>

            <div v-if="tab === 'accounts' && accounts" class="pb-8 space-y-4">
                <form class="flex gap-2 max-w-lg" role="search" @submit.prevent="runSearch">
                    <label for="account-search" class="sr-only">Search by name or email</label>
                    <input id="account-search" type="search" v-model="searchInput" placeholder="Name or email"
                           class="min-w-0 flex-1 border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page">
                    <button type="submit" :class="buttonClass">Search</button>
                </form>
                <p class="text-sm text-gray-600 dark:text-gray-500">{{ accounts.total }} {{ accounts.total === 1 ? 'account' : 'accounts' }}<template v-if="search"> matching “{{ search }}”</template></p>
                <p v-if="notice" class="text-sm text-gray-600 dark:text-gray-400" role="status">{{ notice }}</p>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-3xl text-sm text-left">
                        <thead class="text-gray-700 dark:text-gray-400">
                            <tr class="border-b border-gray-200 dark:border-dark-raised">
                                <th class="py-1 pr-4">Name</th>
                                <th class="py-1 pr-4">Email</th>
                                <th class="py-1 pr-4">Sign-in</th>
                                <th v-if="billing" class="py-1 pr-4">Plan</th>
                                <th class="py-1 pr-4">Created</th>
                                <th class="py-1 pr-4">Last sign-in</th>
                                <th class="py-1 pr-4 text-right">Feeds</th>
                                <th class="py-1 pr-4 text-right">Stars</th>
                                <th class="py-1">Status</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-900 dark:text-gray-300">
                            <tr v-if="rows.length === 0"><td colspan="9" class="py-3 text-gray-600 dark:text-gray-400">No accounts found.</td></tr>
                            <tr v-for="account in rows" :key="account.id" class="border-b border-gray-100 dark:border-dark-raised"
                                :class="{'bg-gray-100 dark:bg-dark-raised': selected?.id === account.id}">
                                <td class="py-1 pr-4">
                                    <button type="button" class="font-bold underline break-all text-left" :aria-expanded="selected?.id === account.id ? 'true' : 'false'"
                                            @click="select(account)">{{ account.name }}</button>
                                </td>
                                <td class="py-1 pr-4 break-all">
                                    <template v-if="account.email">{{ account.email }} <span class="text-gray-600 dark:text-gray-500">({{ account.email_verified ? 'verified' : 'not verified' }})</span></template>
                                    <span v-else class="text-gray-600 dark:text-gray-500">None</span>
                                </td>
                                <td class="py-1 pr-4">{{ signInLabel(account.sign_in) }}</td>
                                <td v-if="billing" class="py-1 pr-4">{{ account.plan }}</td>
                                <td class="py-1 pr-4 whitespace-nowrap">{{ dateText(account.created_at) }}</td>
                                <td class="py-1 pr-4 whitespace-nowrap">{{ dateText(account.last_login_at) }}</td>
                                <td class="py-1 pr-4 text-right">{{ account.feeds }}</td>
                                <td class="py-1 pr-4 text-right">{{ account.stars }}</td>
                                <td class="py-1" :class="{'text-red-700 dark:text-red-400 font-bold': accountStatus(account) === 'suspended'}">{{ accountStatus(account) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pager :page="accounts.page" :last-page="accounts.last_page" :href="page => consoleHref('accounts', {search, page})" />

                <section v-if="selected" class="max-w-2xl border-t border-gray-200 dark:border-dark-raised pt-6 space-y-6" aria-labelledby="entry-title">
                    <div class="flex items-center justify-between">
                        <h3 id="entry-title" class="font-bold dark:text-gray-300 break-all">{{ selected.name }}</h3>
                        <button type="button" class="text-sm font-bold text-gray-600 dark:text-gray-500 hover:text-black dark:hover:text-gray-300" @click="select(null)">Close</button>
                    </div>
                    <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-1 text-sm">
                        <dt class="font-bold dark:text-gray-400">ID</dt><dd class="dark:text-gray-300">{{ selected.id }}</dd>
                        <dt class="font-bold dark:text-gray-400">Status</dt>
                        <dd class="dark:text-gray-300">{{ accountStatus(selected) }}<template v-if="selected.suspended_at"> since {{ dateText(selected.suspended_at) }}: {{ selected.suspension_reason }}</template></dd>
                        <dt class="font-bold dark:text-gray-400">Feeds</dt><dd class="dark:text-gray-300">{{ selected.feeds }}</dd>
                        <dt class="font-bold dark:text-gray-400">Stars</dt><dd class="dark:text-gray-300">{{ selected.stars }}</dd>
                        <template v-if="billing">
                            <dt class="font-bold dark:text-gray-400">Plan</dt><dd class="dark:text-gray-300">{{ selected.plan }}</dd>
                        </template>
                    </dl>

                    <p v-if="selected.self" class="text-sm text-gray-600 dark:text-gray-500">This is your own account. Admin actions don't apply to it.</p>
                    <template v-else>
                        <p v-if="action.error" class="text-sm text-red-600 dark:text-red-400" role="alert">{{ action.error }}</p>

                        <!-- Suspension -->
                        <form v-if="!selected.suspended_at" novalidate @submit.prevent="ask('suspend')">
                            <label for="suspend-reason" class="block font-bold mb-1 dark:text-gray-400">Suspend</label>
                            <p class="text-sm text-gray-600 dark:text-gray-500 mb-2">Signs the account out everywhere and refuses every sign-in. Its data is kept.</p>
                            <div class="flex gap-2">
                                <input id="suspend-reason" type="text" v-model="forms.reason" maxlength="500" placeholder="Reason"
                                       class="min-w-0 flex-1 border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page">
                                <button type="submit" :disabled="action.busy || forms.reason.trim() === ''" :class="dangerClass">Suspend</button>
                            </div>
                            <InlineConfirm v-if="action.confirming === 'suspend'" :busy="action.busy" :text="`Suspend ${selected.name}?`" @confirm="suspend" @cancel="ask('')" />
                        </form>
                        <div v-else>
                            <h4 class="font-bold mb-1 dark:text-gray-400">Unsuspend</h4>
                            <button type="button" :disabled="action.busy" :class="buttonClass" @click="ask('unsuspend')">Unsuspend</button>
                            <InlineConfirm v-if="action.confirming === 'unsuspend'" :busy="action.busy" :text="`Unsuspend ${selected.name}?`" @confirm="unsuspend" @cancel="ask('')" />
                        </div>

                        <!-- Complimentary plan, only while billing is active -->
                        <div v-if="billing">
                            <h4 class="font-bold mb-1 dark:text-gray-400">Complimentary plan</h4>
                            <p class="text-sm text-gray-600 dark:text-gray-500 mb-2">
                                {{ selected.comp_plan ? `Has a complimentary ${planName(selected.comp_plan)} plan.` : 'None.' }} A subscription to a higher plan wins.
                            </p>
                            <div class="flex flex-wrap gap-2">
                                <label for="comp-plan" class="sr-only">Plan</label>
                                <select id="comp-plan" v-model="forms.compPlan" class="border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page">
                                    <option value="pro">Pro</option>
                                    <option value="premium">Publisher</option>
                                </select>
                                <button type="button" :disabled="action.busy || forms.compPlan === selected.comp_plan" :class="buttonClass" @click="ask('comp')">Grant</button>
                                <button v-if="selected.comp_plan" type="button" :disabled="action.busy" :class="buttonClass" @click="ask('uncomp')">Remove</button>
                            </div>
                            <InlineConfirm v-if="action.confirming === 'comp'" :busy="action.busy" :text="`Grant ${selected.name} a complimentary ${planName(forms.compPlan)} plan?`" @confirm="grantComp" @cancel="ask('')" />
                            <InlineConfirm v-if="action.confirming === 'uncomp'" :busy="action.busy" :text="`Remove the complimentary plan of ${selected.name}?`" @confirm="removeComp" @cancel="ask('')" />
                        </div>

                        <!-- Limit overrides -->
                        <div>
                            <h4 class="font-bold mb-1 dark:text-gray-400">Limits</h4>
                            <p class="text-sm text-gray-600 dark:text-gray-500 mb-2">An override replaces this limit of the plan; 0 is unlimited. Clearing it never removes anything.</p>
                            <div v-for="limit in limits" :key="limit.key" class="flex flex-wrap items-center gap-2 py-1">
                                <label :for="`limit-${limit.key}`" class="w-48 text-sm text-gray-900 dark:text-gray-400">{{ limit.label }} <span class="text-gray-600 dark:text-gray-500">({{ limitText(selected.limits[limit.key]) }})</span></label>
                                <input :id="`limit-${limit.key}`" type="number" min="0" v-model="forms.limits[limit.key]"
                                       class="w-28 border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page">
                                <button type="button" :disabled="action.busy || forms.limits[limit.key] === ''" :class="buttonClass" @click="ask(`limit:${limit.key}`)">Set</button>
                                <button v-if="selected.limits[limit.key] !== null" type="button" :disabled="action.busy" :class="buttonClass" @click="ask(`clear:${limit.key}`)">Clear</button>
                                <InlineConfirm v-if="action.confirming === `limit:${limit.key}`" class="basis-full" :busy="action.busy"
                                         :text="`Set ${limit.label.toLowerCase()} of ${selected.name} to ${limitText(Number(forms.limits[limit.key]))}?`" @confirm="setLimit(limit.key)" @cancel="ask('')" />
                                <InlineConfirm v-if="action.confirming === `clear:${limit.key}`" class="basis-full" :busy="action.busy"
                                         :text="`Use the plan's ${limit.label.toLowerCase()} limit for ${selected.name} again?`" @confirm="clearLimit(limit.key)" @cancel="ask('')" />
                            </div>
                        </div>

                        <!-- Confirmed by typing the name, like self-deletion -->
                        <form class="border-t border-gray-200 dark:border-dark-raised pt-6" novalidate @submit.prevent="removeAccount">
                            <h4 class="font-bold mb-1 dark:text-gray-400">Delete account</h4>
                            <p class="text-sm text-gray-600 dark:text-gray-500 mb-2">Deletes the account and its data as on self-deletion. This can't be undone.<template v-if="billing"> A subscription is cancelled immediately.</template> A verified address is notified.</p>
                            <label for="admin-delete-confirm" class="block text-sm text-gray-900 dark:text-gray-400 mb-1">Type the account name <strong class="break-all">{{ selected.name }}</strong> to confirm</label>
                            <div class="flex gap-2">
                                <input id="admin-delete-confirm" type="text" v-model="forms.confirm" autocomplete="off" spellcheck="false"
                                       class="min-w-0 flex-1 border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page">
                                <button type="submit" :disabled="action.busy || forms.confirm === ''" :class="dangerClass">Delete account</button>
                            </div>
                        </form>
                    </template>
                </section>
            </div>

            <div v-if="tab === 'audit' && audit" class="pb-8 space-y-4">
                <p class="text-sm text-gray-600 dark:text-gray-500">Every admin action, newest first. Entries can't be changed or deleted here.</p>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-3xl text-sm text-left">
                        <thead class="text-gray-700 dark:text-gray-400">
                            <tr class="border-b border-gray-200 dark:border-dark-raised">
                                <th class="py-1 pr-4">Time</th>
                                <th class="py-1 pr-4">Admin</th>
                                <th class="py-1 pr-4">Action</th>
                                <th class="py-1 pr-4">Account</th>
                                <th class="py-1 pr-4">Details</th>
                                <th class="py-1">IP</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-900 dark:text-gray-300">
                            <tr v-if="audit.data.length === 0"><td colspan="6" class="py-3 text-gray-600 dark:text-gray-400">No admin actions yet.</td></tr>
                            <tr v-for="entry in audit.data" :key="entry.id" class="border-b border-gray-100 dark:border-dark-raised align-top">
                                <td class="py-1 pr-4 whitespace-nowrap">{{ dateText(entry.created_at) }}</td>
                                <td class="py-1 pr-4 break-all">{{ entry.admin_name }}<span v-if="entry.admin_email" class="block text-gray-600 dark:text-gray-500">{{ entry.admin_email }}</span></td>
                                <td class="py-1 pr-4">{{ entry.action }}</td>
                                <td class="py-1 pr-4 break-all">
                                    <template v-if="entry.target_user_id !== null">{{ entry.target_name }} <span class="text-gray-600 dark:text-gray-500">#{{ entry.target_user_id }}</span><span v-if="entry.target_email" class="block text-gray-600 dark:text-gray-500">{{ entry.target_email }}</span></template>
                                    <span v-else class="text-gray-600 dark:text-gray-500">None</span>
                                </td>
                                <td class="py-1 pr-4 break-all">{{ auditDetails(entry) }}</td>
                                <td class="py-1 whitespace-nowrap">{{ entry.ip }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <Pager :page="audit.page" :last-page="audit.last_page" :href="page => consoleHref('audit', {page})" />
            </div>

            <div v-if="tab === 'backups' && backupState" class="pb-8 space-y-8">
                <div>
                    <div class="flex flex-wrap items-center gap-4">
                        <button type="button" :disabled="backupBusy" :class="buttonClass" @click="requestBackup">Back up now</button>
                        <p v-if="backupMessage.text" class="text-sm" :class="backupMessage.error ? 'text-red-600 dark:text-red-400' : 'text-gray-600 dark:text-gray-400'" role="status">{{ backupMessage.text }}</p>
                    </div>
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-500">
                        Daily backups run on their own. A requested backup starts within a minute.
                    </p>
                </div>

                <section aria-labelledby="runs-title">
                    <h3 id="runs-title" class="font-bold mb-2 dark:text-gray-400">Recent runs</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-3xl text-sm text-left">
                            <thead class="text-gray-700 dark:text-gray-400">
                                <tr class="border-b border-gray-200 dark:border-dark-raised">
                                    <th class="py-1 pr-4">Kind</th>
                                    <th class="py-1 pr-4">Status</th>
                                    <th class="py-1 pr-4">Started</th>
                                    <th class="py-1 pr-4">Duration</th>
                                    <th class="py-1 pr-4 text-right">Size</th>
                                    <th class="py-1 pr-4">Backup</th>
                                    <th class="py-1">Error</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-900 dark:text-gray-300">
                                <tr v-if="backupState.runs.length === 0"><td colspan="7" class="py-3 text-gray-600 dark:text-gray-400">No runs yet.</td></tr>
                                <tr v-for="run in backupState.runs" :key="run.id" class="border-b border-gray-100 dark:border-dark-raised align-top">
                                    <td class="py-1 pr-4">{{ run.kind }}</td>
                                    <td class="py-1 pr-4" :class="{'text-red-700 dark:text-red-400 font-bold': run.status === 'failed'}">{{ run.status }}</td>
                                    <td class="py-1 pr-4 whitespace-nowrap">{{ dateText(run.started_at) }}</td>
                                    <td class="py-1 pr-4 whitespace-nowrap">{{ durationText(run.started_at, run.finished_at) }}</td>
                                    <td class="py-1 pr-4 text-right whitespace-nowrap">{{ sizeText(run.size_bytes) }}</td>
                                    <td class="py-1 pr-4 break-all">{{ run.object_name }}</td>
                                    <td class="py-1 break-all">{{ run.error }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section aria-labelledby="stored-title">
                    <h3 id="stored-title" class="font-bold mb-2 dark:text-gray-400">Stored backups</h3>
                    <p v-if="stored.loading" class="text-sm text-gray-600 dark:text-gray-500">Loading…</p>
                    <p v-else-if="stored.error" class="text-sm text-red-600 dark:text-red-400" role="alert">{{ stored.error }}</p>
                    <p v-else-if="stored.backups.length === 0" class="text-sm text-gray-600 dark:text-gray-500">No backups stored yet.</p>
                    <ul v-else class="text-sm text-gray-900 dark:text-gray-300 space-y-1">
                        <li v-for="backup in stored.backups" :key="backup.name" class="flex flex-wrap gap-x-4">
                            <span class="break-all">{{ backup.name }}</span>
                            <span class="text-gray-600 dark:text-gray-500">{{ sizeText(backup.size) }}, {{ dateText(backup.created_at) }}</span>
                        </li>
                    </ul>
                </section>

                <section aria-labelledby="restore-title" class="max-w-2xl">
                    <h3 id="restore-title" class="font-bold mb-1 dark:text-gray-400">Restoring</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-500 mb-2">
                        A restore replaces the whole installation and needs a container restart, so it runs on the command line:
                    </p>
                    <code class="block rounded-sm bg-gray-100 dark:bg-dark-surface px-2 py-1 text-sm break-all">docker exec -u www &lt;container&gt; php85 artisan rss:backup:restore latest</code>
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-500">
                        Try it first with the <a :href="restoreDrillUrl" target="_blank" rel="noopener" class="font-bold underline">restore drill in the README</a>.
                    </p>
                </section>
            </div>
        </div>
    </div>
</template>
<script>
    import {router} from "@inertiajs/vue3";
    import InlineConfirm from "../Parts/InlineConfirm.vue";
    import Pager from "../Parts/Pager.vue";
    import {requestJson} from "../http";
    import {pollUntil} from "../plan";
    import {accountAction, accountStatus, auditDetails, BACKUP_REQUESTED, consoleHref, dateText, durationText, limitText, LIMITS, loadStoredBackups, RESTORE_DRILL_URL, SIGN_IN_METHODS, sizeText} from "../admin";

    const BUTTON = 'rounded-sm border-2 px-4 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50';
    const DANGER = 'rounded-sm border-2 px-4 py-1 font-bold text-red-700 border-red-300 hover:bg-red-50 dark:text-red-400 dark:border-red-900 dark:hover:bg-dark-raised disabled:opacity-50';

    function emptyForms(account) {
        return {
            reason: '',
            compPlan: account?.comp_plan || 'pro',
            limits: Object.fromEntries(LIMITS.map(limit => [limit.key, account?.limits[limit.key] ?? ''])),
            confirm: '',
        };
    }

    export default {
        components: {InlineConfirm, Pager},
        props: {
            tab: String,
            billing: Boolean,
            // Whether backups are configured, which shows the Backups tab
            backups: Boolean,
            search: {type: String, default: ''},
            accounts: {type: Object, default: null},
            audit: {type: Object, default: null},
            // The Backups tab: the newest runs and whether a backup is requested or running
            backupState: {type: Object, default: null},
        },
        data() {
            return {
                limits: LIMITS,
                buttonClass: BUTTON,
                dangerClass: DANGER,
                searchInput: this.search,
                rows: this.accounts ? [...this.accounts.data] : [],
                selected: null,
                forms: emptyForms(null),
                action: {busy: false, error: '', confirming: ''},
                notice: '',
                stored: {loading: true, backups: [], error: ''},
                backupMessage: {text: '', error: false},
                polling: false,
                restoreDrillUrl: RESTORE_DRILL_URL,
            };
        },
        computed: {
            menu() {
                return [
                    {tab: 'accounts', label: 'Accounts', href: consoleHref('accounts')},
                    {tab: 'audit', label: 'Audit log', href: consoleHref('audit')},
                    ...(this.backups ? [{tab: 'backups', label: 'Backups', href: consoleHref('backups')}] : []),
                ];
            },
            backupBusy() {
                return this.backupState.requested || this.backupState.running;
            },
            currentLabel() {
                return this.menu.find(item => item.tab === this.tab)?.label || '';
            },
        },
        mounted() {
            if (this.tab === 'backups' && this.backupState) {
                loadStoredBackups().then(stored => this.stored = {loading: false, ...stored});
                if (this.backupBusy) {
                    this.pollBackups();
                }
            }
        },
        watch: {
            accounts(accounts) {
                this.rows = accounts ? [...accounts.data] : [];
                this.select(null);
            },
        },
        methods: {
            accountStatus,
            auditDetails,
            consoleHref,
            dateText,
            limitText,
            durationText,
            sizeText,
            signInLabel(method) {
                return SIGN_IN_METHODS[method] || method;
            },
            planName(plan) {
                return plan === 'premium' ? 'Publisher' : 'Pro';
            },
            runSearch() {
                router.get(consoleHref('accounts', {search: this.searchInput.trim()}));
            },
            select(account) {
                this.selected = account;
                this.forms = emptyForms(account);
                this.action = {busy: false, error: '', confirming: ''};
                this.notice = '';
            },
            ask(confirming) {
                this.action = {busy: false, error: '', confirming};
            },
            async run(method, path, body, done) {
                this.action = {...this.action, busy: true, error: ''};
                const result = await accountAction(method, this.selected.id, path, body);
                if (!result.ok) {
                    this.action = {busy: false, error: result.error, confirming: ''};
                    return;
                }
                if (result.account) {
                    const index = this.rows.findIndex(row => row.id === result.account.id);
                    this.rows.splice(index, 1, result.account);
                    this.select(result.account);
                }
                this.notice = done;
            },
            suspend() {
                return this.run('POST', '/suspend', {reason: this.forms.reason.trim()}, 'Suspended.');
            },
            unsuspend() {
                return this.run('POST', '/unsuspend', {}, 'Unsuspended.');
            },
            grantComp() {
                return this.run('PUT', '/comp', {plan: this.forms.compPlan}, 'Complimentary plan granted.');
            },
            removeComp() {
                return this.run('DELETE', '/comp', {}, 'Complimentary plan removed.');
            },
            setLimit(key) {
                return this.run('PUT', `/limits/${key}`, {value: Number(this.forms.limits[key])}, 'Limit set.');
            },
            clearLimit(key) {
                return this.run('DELETE', `/limits/${key}`, {}, 'Override cleared.');
            },
            async requestBackup() {
                const result = await requestJson('POST', 'admin/backups');
                if (!result.ok) {
                    this.backupMessage = {text: result.data?.errors?.backup?.[0] || result.data?.message || 'The backup could not be requested. Try again.', error: true};
                    return;
                }
                this.backupMessage = {text: BACKUP_REQUESTED, error: false};
                router.reload({only: ['backupState'], onFinish: () => this.pollBackups()});
            },
            // Reload the runs while a backup is requested or running, so its outcome appears without a reload
            async pollBackups() {
                if (this.polling) {
                    return;
                }
                this.polling = true;
                await pollUntil(() => new Promise(resolve => router.reload({only: ['backupState'], onFinish: resolve})), () => !this.backupBusy);
                this.polling = false;
                if (!this.backupBusy) {
                    this.backupMessage = {text: '', error: false};
                    loadStoredBackups().then(stored => this.stored = {loading: false, ...stored});
                }
            },
            async removeAccount() {
                const account = this.selected;
                this.action = {busy: true, error: '', confirming: ''};
                const result = await accountAction('DELETE', account.id, '', {confirm: this.forms.confirm});
                if (!result.ok) {
                    this.action = {busy: false, error: result.error, confirming: ''};
                    return;
                }
                this.rows = this.rows.filter(row => row.id !== account.id);
                this.select(null);
                this.notice = `${account.name} was deleted.`;
            },
        },
    }
</script>
