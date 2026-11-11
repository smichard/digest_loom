<template>
    <TwoColumnPage content-relative>
        <template #sidebar>
            <div class="md:max-w-xs w-full">
                <div class="mb-6 md:mb-8">
                    <Link href="./" class="font-bold text-black dark:text-gray-400">&laquo; Back</Link>
                </div>

                <nav class="mb-3 md:mb-8" aria-label="Settings menu">
                    <h2 class="font-bold mb-2 dark:text-gray-400">Settings</h2>
                    <ul class="flex flex-wrap gap-x-4 gap-y-1 md:block md:space-y-1">
                        <li v-for="item in menu" :key="item.section">
                            <Link :href="item.href"
                                  class="font-bold text-gray-600 dark:text-gray-500 hover:text-black dark:hover:text-gray-300"
                                  :class="{'text-black! dark:text-gray-300!': item.section === section}"
                                  :aria-current="item.section === section ? 'page' : null">{{ item.label }}</Link>
                        </li>
                    </ul>
                </nav>
            </div>
        </template>

        <!-- relative: the visually hidden row labels are absolutely positioned, so they must stay inside this scrolling pane instead of stretching the page -->
        <h2 class="font-bold text-black dark:text-gray-400 mb-4">Settings / {{ currentLabel }}</h2>

            <form v-if="section === 'general'" class="max-w-lg space-y-8 pb-8" @submit.prevent="saveGeneral">
                <fieldset>
                    <legend class="font-bold mb-2 dark:text-gray-400">Theme</legend>
                    <div class="flex border rounded-sm border-gray-300 dark:border-dark-line divide-x divide-gray-300 dark:divide-dark-line text-sm text-gray-600 dark:text-gray-400">
                        <label v-for="option in themeOptions" :key="option.value"
                               class="flex-1 text-center px-2 py-1 cursor-pointer hover:text-black dark:hover:text-gray-200 has-focus-visible:ring-2 has-focus-visible:ring-gray-500"
                               :class="{'bg-gray-200 text-gray-900 font-bold dark:bg-dark-raised dark:text-gray-200': option.value === form.theme}">
                            <input type="radio" name="theme" class="sr-only" :value="option.value" v-model="form.theme">
                            {{ option.label }}
                        </label>
                    </div>
                    <p v-if="errors.theme" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ errors.theme }}</p>
                </fieldset>

                <fieldset>
                    <legend class="font-bold mb-2 dark:text-gray-400">Dark background</legend>
                    <p class="text-sm text-gray-600 dark:text-gray-500 mb-2">Page background of the dark theme. Sidebar, buttons and dividers use matching shades.</p>
                    <div class="flex items-center gap-4">
                        <input type="color" aria-label="Dark background colour"
                               class="h-9 w-14 cursor-pointer rounded-sm border border-gray-300 dark:border-dark-line bg-white dark:bg-dark-page p-0.5 disabled:cursor-not-allowed disabled:opacity-50"
                               :value="pickerColor" :disabled="form.useDefaultBackground"
                               @input="form.darkBackground = $event.target.value">
                        <label class="flex items-center gap-2 text-gray-900 dark:text-gray-400 cursor-pointer">
                            <input type="checkbox" v-model="form.useDefaultBackground">
                            Use default <span class="text-sm text-gray-600 dark:text-gray-500">({{ general.default_dark_background }})</span>
                        </label>
                    </div>
                    <p v-if="errors.dark_background" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ errors.dark_background }}</p>
                </fieldset>

                <fieldset>
                    <legend class="font-bold mb-2 dark:text-gray-400">Auto-advance</legend>
                    <p class="text-sm text-gray-600 dark:text-gray-500 mb-3">Turns the pages of the flip view automatically, on every device.</p>
                    <label class="flex items-center justify-between gap-3 max-w-xs text-gray-900 dark:text-gray-400 cursor-pointer mb-4">
                        <span>Advance pages automatically</span>
                        <input type="checkbox" class="peer sr-only" v-model="form.autoplayEnabled">
                        <span class="relative inline-block w-9 h-5 shrink-0 rounded-full bg-gray-300 dark:bg-dark-line transition peer-checked:bg-gray-800 dark:peer-checked:bg-gray-300 peer-focus-visible:ring-2 peer-focus-visible:ring-gray-500
                                     after:absolute after:top-0.5 after:left-0.5 after:size-4 after:rounded-full after:bg-white dark:after:bg-dark-page after:transition peer-checked:after:translate-x-4"
                              aria-hidden="true"></span>
                    </label>
                    <label class="flex items-center justify-between gap-3 max-w-xs text-gray-900 dark:text-gray-400">
                        <span>Interval</span>
                        <select v-model.number="form.autoplaySeconds"
                                class="border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page">
                            <option v-for="seconds in autoplayIntervals" :key="seconds" :value="seconds">{{ intervalLabel(seconds) }}</option>
                        </select>
                    </label>
                    <p v-if="errors.autoplay_seconds" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ errors.autoplay_seconds }}</p>
                </fieldset>

                <div class="flex items-center gap-4">
                    <button type="submit" :disabled="saving"
                            class="rounded-sm border-2 px-4 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50">
                        Save
                    </button>
                    <p v-if="message" class="text-sm" :class="messageIsError ? 'text-red-600 dark:text-red-400' : 'text-gray-600 dark:text-gray-400'" role="status">{{ message }}</p>
                </div>
            </form>
            <form v-if="section === 'feeds'" class="pb-8" novalidate @submit.prevent="saveFeeds">
                <div class="hidden md:grid grid-cols-[minmax(8rem,1fr)_minmax(8rem,1fr)_minmax(12rem,2fr)_minmax(10rem,1.5fr)_minmax(8rem,1fr)_5rem_2rem] gap-3 mb-1 text-sm font-bold text-gray-700 dark:text-gray-400">
                    <span>Title *</span>
                    <span class="flex items-center gap-1">Tags * <TagsHint id="tags-hint-header" /></span>
                    <span>Feed URL *</span>
                    <span>Picture origin</span>
                    <span>Colour</span>
                    <span>Hidden</span>
                    <span></span>
                </div>

                <p v-if="feedLimit > 0" class="mb-2 text-sm text-gray-600 dark:text-gray-500">{{ rows.length }} of {{ feedLimit }} feeds</p>
                <p v-if="feedRows.length === 0" class="py-4 text-gray-600 dark:text-gray-400">No feeds yet. Add one below.</p>

                <div v-for="(row, i) in feedRows" :key="row.key"
                     class="grid gap-2 md:gap-3 md:grid-cols-[minmax(8rem,1fr)_minmax(8rem,1fr)_minmax(12rem,2fr)_minmax(10rem,1.5fr)_minmax(8rem,1fr)_5rem_2rem] items-start py-3 md:py-1.5 border-b md:border-0 border-gray-200 dark:border-dark-raised">
                    <div v-for="field in feedFields" :key="field.name">
                        <label :for="`row-${row.key}-${field.name}`"
                               class="md:sr-only flex items-center gap-1 text-sm font-bold text-gray-700 dark:text-gray-400 mb-0.5">
                            {{ field.label }}{{ field.required ? ' *' : '' }}
                            <TagsHint v-if="field.name === 'tags'" :id="`tags-hint-${row.key}`" class="md:hidden" />
                        </label>
                        <input :id="`row-${row.key}-${field.name}`" type="text" v-model="row[field.name]"
                               :placeholder="field.placeholder" :required="field.required" :aria-required="field.required ? 'true' : null"
                               :aria-invalid="errors[`rows.${i}.${field.name}`] ? 'true' : null"
                               class="w-full border rounded-sm px-2 py-1 bg-white dark:bg-dark-page"
                               :class="errors[`rows.${i}.${field.name}`] ? 'border-red-500 dark:border-red-500' : 'border-gray-300 dark:border-dark-line'">
                        <p v-if="errors[`rows.${i}.${field.name}`]" class="mt-0.5 text-sm text-red-600 dark:text-red-400">{{ errors[`rows.${i}.${field.name}`] }}</p>
                    </div>
                    <div>
                        <label :for="`row-${row.key}-color`" class="md:sr-only block text-sm font-bold text-gray-700 dark:text-gray-400 mb-0.5">Colour</label>
                        <div class="flex gap-1">
                            <input type="color" :value="feedPickerColor(row.color)" :aria-label="`Choose colour for ${row.title || 'feed'}`"
                                   class="shrink-0 h-8 w-9 rounded-sm border border-gray-300 dark:border-dark-line bg-white dark:bg-dark-page"
                                   @input="row.color = $event.target.value">
                            <input :id="`row-${row.key}-color`" type="text" v-model="row.color" placeholder="Default"
                                   :aria-invalid="errors[`rows.${i}.color`] ? 'true' : null"
                                   class="min-w-0 w-full border rounded-sm px-2 py-1 bg-white dark:bg-dark-page"
                                   :class="errors[`rows.${i}.color`] ? 'border-red-500 dark:border-red-500' : 'border-gray-300 dark:border-dark-line'">
                        </div>
                        <p v-if="errors[`rows.${i}.color`]" class="mt-0.5 text-sm text-red-600 dark:text-red-400">{{ errors[`rows.${i}.color`] }}</p>
                    </div>
                    <label class="flex items-center gap-2 md:justify-center md:mt-1.5 text-sm font-bold text-gray-700 dark:text-gray-400">
                        <input type="checkbox" v-model="row.hidden" class="rounded-sm border-gray-300 dark:border-dark-line">
                        <span class="md:sr-only">Hidden</span>
                    </label>
                    <button type="button" :aria-label="`Remove ${row.title || 'feed'}`" title="Remove feed"
                            class="justify-self-start md:justify-self-center md:mt-1 flex items-center gap-1 rounded-sm p-1 text-sm font-bold text-gray-600 hover:bg-gray-200 hover:text-black dark:text-gray-400 dark:hover:bg-dark-raised dark:hover:text-gray-200"
                            @click="removeRow(i)">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"><path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z"/></svg>
                        <span class="md:hidden" aria-hidden="true">Remove</span>
                    </button>
                </div>

                <div class="mt-3 flex flex-wrap items-center gap-x-6 gap-y-2">
                    <button type="button" class="font-bold text-gray-600 dark:text-gray-500 hover:text-black dark:hover:text-gray-300" @click="addRow">+ Add feed</button>
                    <button type="button" class="font-bold text-gray-600 dark:text-gray-500 hover:text-black dark:hover:text-gray-300" @click="$refs.opmlFile.click()">Import OPML</button>
                    <input ref="opmlFile" type="file" accept=".opml,.xml,text/x-opml,text/xml,application/xml" class="hidden" aria-label="OPML file to import" @change="importOpml">
                    <a href="settings/feeds/opml" class="font-bold text-gray-600 dark:text-gray-500 hover:text-black dark:hover:text-gray-300">Export OPML</a>
                </div>

                <div class="mt-3 flex items-center gap-4">
                    <button type="submit" :disabled="saving"
                            class="rounded-sm border-2 px-4 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50">
                        Save
                    </button>
                    <p v-if="message" class="text-sm" :class="messageIsError ? 'text-red-600 dark:text-red-400' : 'text-gray-600 dark:text-gray-400'" role="status">{{ message }}</p>
                </div>
            </form>
            <form v-if="section === 'social'" class="max-w-2xl space-y-8 pb-8" novalidate @submit.prevent="saveSocial">
                <p class="text-sm text-gray-600 dark:text-gray-500">The networks you share to. Each post in the share list gets a text for each selected network, written by the AI provider from the <Link href="settings/ai" class="underline hover:text-black dark:hover:text-gray-300">AI</Link> menu.</p>

                <div>
                    <fieldset>
                        <legend class="font-bold mb-2 dark:text-gray-400">Networks</legend>
                        <div class="space-y-1">
                            <label v-for="network in social.networks" :key="network.value" class="flex items-center gap-2 text-gray-900 dark:text-gray-400 cursor-pointer">
                                <input type="checkbox" :value="network.value" v-model="socialForm.networks"> {{ network.label }}
                            </label>
                        </div>
                        <p v-if="errors.networks" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ errors.networks }}</p>
                    </fieldset>

                    <label v-if="socialForm.networks.includes('mastodon')" class="mt-4 block">
                        <span class="block font-bold mb-1 dark:text-gray-400">Mastodon instance *</span>
                        <input type="url" v-model="socialForm.mastodonInstance" placeholder="https://mastodon.social" :aria-invalid="errors.mastodon_instance ? 'true' : null"
                               class="w-full border rounded-sm px-2 py-1 bg-white dark:bg-dark-page"
                               :class="errors.mastodon_instance ? 'border-red-500 dark:border-red-500' : 'border-gray-300 dark:border-dark-line'">
                        <span class="mt-1 block text-sm text-gray-600 dark:text-gray-500">Only the address of your instance is needed, the app adds the rest.</span>
                        <span v-if="errors.mastodon_instance" class="mt-1 block text-sm text-red-600 dark:text-red-400">{{ errors.mastodon_instance }}</span>
                    </label>
                </div>

                <div v-if="selectedNetworks.length">
                    <h3 id="ai-instructions" class="font-bold mb-1 dark:text-gray-400">Instructions</h3>
                    <div role="tablist" aria-labelledby="ai-instructions" class="flex flex-wrap gap-4 mb-2 border-b border-gray-200 dark:border-dark-raised">
                        <button v-for="network in selectedNetworks" :key="network.value" type="button" role="tab"
                                :id="`ai-prompt-tab-${network.value}`" :aria-controls="`ai-prompt-panel-${network.value}`"
                                :aria-selected="network.value === socialForm.promptTab ? 'true' : 'false'"
                                class="-mb-px border-b-2 pb-1 text-sm font-bold hover:text-black dark:hover:text-gray-300"
                                :class="network.value === socialForm.promptTab ? 'border-gray-800 text-black dark:border-gray-300 dark:text-gray-300' : 'border-transparent text-gray-600 dark:text-gray-500'"
                                @click="socialForm.promptTab = network.value">{{ network.label }}</button>
                    </div>
                    <div v-for="network in selectedNetworks" v-show="network.value === socialForm.promptTab" :key="network.value"
                         role="tabpanel" :id="`ai-prompt-panel-${network.value}`" :aria-labelledby="`ai-prompt-tab-${network.value}`">
                        <div class="flex items-center justify-between mb-1">
                            <label :for="`ai-system-prompt-${network.value}`" class="text-sm text-gray-600 dark:text-gray-500">{{ network.label }} instructions</label>
                            <button type="button" class="text-sm font-bold text-gray-600 dark:text-gray-500 hover:text-black dark:hover:text-gray-300 disabled:opacity-50"
                                    :disabled="socialForm.systemPrompts[network.value] === social.default_system_prompts[network.value]"
                                    @click="socialForm.systemPrompts[network.value] = social.default_system_prompts[network.value]">Use default</button>
                        </div>
                        <textarea :id="`ai-system-prompt-${network.value}`" v-model="socialForm.systemPrompts[network.value]" rows="20" spellcheck="false"
                                  class="w-full border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page font-mono text-xs leading-relaxed"></textarea>
                        <p v-if="errors[`system_prompts.${network.value}`]" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ errors[`system_prompts.${network.value}`] }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <button type="submit" :disabled="saving"
                            class="rounded-sm border-2 px-4 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50">
                        Save
                    </button>
                    <p v-if="message" class="text-sm" :class="messageIsError ? 'text-red-600 dark:text-red-400' : 'text-gray-600 dark:text-gray-400'" role="status">{{ message }}</p>
                </div>
            </form>
            <McpBlock v-if="section === 'ai' && mcp" :mcp="mcp"/>
            <form v-if="section === 'ai'" class="max-w-2xl space-y-8 pb-8" novalidate @submit.prevent="saveAi">
                <p class="text-sm text-gray-600 dark:text-gray-500">The provider, model and API key that write the share list texts and the digest summary.</p>
                <p v-if="ai.upgrade" class="rounded-sm border border-gray-300 dark:border-dark-line px-3 py-2 text-sm text-gray-700 dark:text-gray-400">
                    {{ ai.upgrade }} <Link href="settings/plan" class="font-bold underline">See plans</Link>
                </p>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="block font-bold mb-1 dark:text-gray-400">Provider</span>
                        <select v-model="aiForm.provider" @change="providerChanged"
                                class="w-full border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page">
                            <option v-for="option in providerOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                        </select>
                        <span v-if="errors.provider" class="mt-1 block text-sm text-red-600 dark:text-red-400">{{ errors.provider }}</span>
                    </label>
                    <label class="block">
                        <span class="block font-bold mb-1 dark:text-gray-400">Model *</span>
                        <input type="text" v-model="aiForm.model" placeholder="Model name" :aria-invalid="errors.model ? 'true' : null"
                               class="w-full border rounded-sm px-2 py-1 bg-white dark:bg-dark-page"
                               :class="errors.model ? 'border-red-500 dark:border-red-500' : 'border-gray-300 dark:border-dark-line'">
                        <span v-if="errors.model" class="mt-1 block text-sm text-red-600 dark:text-red-400">{{ errors.model }}</span>
                    </label>
                </div>

                <label class="block">
                    <span class="block font-bold mb-1 dark:text-gray-400">API endpoint{{ fixedEndpoint ? '' : ' *' }}</span>
                    <input v-if="fixedEndpoint" type="text" :value="fixedEndpoint" readonly
                           class="w-full border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-gray-100 text-gray-600 dark:bg-dark-surface dark:text-gray-500">
                    <input v-else type="url" v-model="aiForm.endpoint" placeholder="http://localhost:11434/v1" :aria-invalid="errors.endpoint ? 'true' : null"
                           class="w-full border rounded-sm px-2 py-1 bg-white dark:bg-dark-page"
                           :class="errors.endpoint ? 'border-red-500 dark:border-red-500' : 'border-gray-300 dark:border-dark-line'">
                    <span v-if="!fixedEndpoint" class="mt-1 block text-sm text-gray-600 dark:text-gray-500">Base URL of an API that speaks the OpenAI chat completions format.</span>
                    <span v-if="errors.endpoint" class="mt-1 block text-sm text-red-600 dark:text-red-400">{{ errors.endpoint }}</span>
                </label>

                <div>
                    <label for="ai-api-key" class="block font-bold mb-1 dark:text-gray-400">API key</label>
                    <input id="ai-api-key" type="password" v-model="aiForm.apiKey" autocomplete="off" :disabled="aiForm.forgetApiKey"
                           :placeholder="ai.has_api_key ? 'A key is saved. Enter a new one to replace it.' : 'No key saved'"
                           class="w-full border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page disabled:opacity-50">
                    <p v-if="ai.api_key_unreadable" class="mt-1 text-sm text-red-600 dark:text-red-400" role="alert">Your saved API key can't be read any more. Enter it again.</p>
                    <p v-if="keyWillBeRemoved" class="mt-1 text-sm text-gray-600 dark:text-gray-500">Changing the provider or endpoint removes the saved key. Enter the key again to keep using one.</p>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-500">
                        {{ ai.has_api_key ? 'Key saved.' : 'No key saved.' }} The key is stored encrypted on the server and never shown again.
                    </p>
                    <label v-if="ai.has_api_key || ai.api_key_unreadable" class="mt-2 flex items-center gap-2 text-gray-900 dark:text-gray-400 cursor-pointer">
                        <input type="checkbox" v-model="aiForm.forgetApiKey"> Remove saved key
                    </label>
                    <p v-if="errors.api_key" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ errors.api_key }}</p>
                </div>

                <div class="flex items-center gap-4">
                    <button type="submit" :disabled="saving"
                            class="rounded-sm border-2 px-4 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50">
                        Save
                    </button>
                    <p v-if="message" class="text-sm" :class="messageIsError ? 'text-red-600 dark:text-red-400' : 'text-gray-600 dark:text-gray-400'" role="status">{{ message }}</p>
                </div>
            </form>
            <form v-if="section === 'digest' && digest" class="max-w-5xl space-y-6 pb-8" novalidate @submit.prevent="saveDigest">
                <p class="text-sm text-gray-600 dark:text-gray-500">Regular emails of the new posts from your feeds, sent to your account email. Nothing is sent when there is nothing new.</p>
                <p v-if="digest.upgrade" class="rounded-sm border border-gray-300 dark:border-dark-line px-3 py-2 text-sm text-gray-700 dark:text-gray-400">
                    {{ digest.upgrade }} No digest is sent on your current plan. <Link href="settings/plan" class="font-bold underline">See plans</Link>
                </p>
                <p v-if="!digest.email_verified" class="text-sm text-gray-600 dark:text-gray-500">
                    Add and confirm an email address in <Link href="settings/account" class="font-bold underline">Account</Link> to receive digests.
                </p>

                <!-- relative, so the table's screen-reader-only header is clipped with it instead of widening the page -->
                <div class="relative overflow-x-auto">
                    <table class="w-full min-w-[44rem] text-left align-top">
                        <thead>
                            <tr class="text-sm text-gray-600 dark:text-gray-500">
                                <th scope="col" class="pb-1 pr-2 font-bold">Name</th>
                                <th scope="col" class="pb-1 pr-2 font-bold">When</th>
                                <th scope="col" class="pb-1 pr-2 font-bold">Tags</th>
                                <th scope="col" class="pb-1 pr-2 font-bold">AI summary</th>
                                <th scope="col" class="pb-1 pr-2 font-bold">On</th>
                                <th scope="col" class="pb-1 font-bold"><span class="sr-only">Delete</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(row, index) in digestRows" :key="row.key" class="border-t border-gray-200 dark:border-dark-raised">
                                <td class="py-2 pr-2">
                                    <input :id="`digest-${row.key}-name`" type="text" v-model="row.name" maxlength="50" autocomplete="off" aria-label="Name"
                                           :aria-invalid="rowError(index, 'name') ? 'true' : null"
                                           class="w-36 border rounded-sm px-2 py-1 bg-white dark:bg-dark-page"
                                           :class="rowError(index, 'name') ? 'border-red-500 dark:border-red-500' : 'border-gray-300 dark:border-dark-line'">
                                    <p v-if="rowError(index, 'name')" class="mt-1 max-w-36 text-sm text-red-600 dark:text-red-400">{{ rowError(index, 'name') }}</p>
                                </td>
                                <td class="py-2 pr-2">
                                    <div class="flex flex-wrap gap-2">
                                        <select v-model="row.frequency" aria-label="Frequency" class="border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page">
                                            <option value="daily">Daily</option>
                                            <option value="weekly">Weekly</option>
                                        </select>
                                        <select v-if="row.frequency === 'weekly'" v-model.number="row.weekday" aria-label="Weekday" class="border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page">
                                            <option v-for="day in weekdays" :key="day.value" :value="day.value">{{ day.label }}</option>
                                        </select>
                                        <select v-model.number="row.hour" aria-label="Hour" class="border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-white dark:bg-dark-page">
                                            <option v-for="hour in 24" :key="hour - 1" :value="hour - 1">{{ hourLabel(hour - 1) }}</option>
                                        </select>
                                    </div>
                                    <p v-for="field in ['frequency', 'weekday', 'hour']" :key="field" v-show="rowError(index, field)" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ rowError(index, field) }}</p>
                                </td>
                                <td class="py-2 pr-2">
                                    <TagSelect :id="`digest-${row.key}-tags`" v-model="row.tags" :options="digest.available_tags"/>
                                    <p v-if="rowError(index, 'tags')" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ rowError(index, 'tags') }}</p>
                                </td>
                                <td class="py-2 pr-2">
                                    <input type="checkbox" v-model="row.aiSummary" :disabled="!digest.ai_ready" aria-label="AI summary"
                                           :class="digest.ai_ready ? 'cursor-pointer' : 'opacity-50 cursor-not-allowed'">
                                    <p v-if="rowError(index, 'ai_summary')" class="mt-1 max-w-48 text-sm text-red-600 dark:text-red-400">{{ rowError(index, 'ai_summary') }}</p>
                                </td>
                                <td class="py-2 pr-2">
                                    <input type="checkbox" v-model="row.enabled" :disabled="digestSwitchLocked && !row.enabled" aria-label="On"
                                           :class="digestSwitchLocked && !row.enabled ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer'">
                                    <p v-if="rowError(index, 'enabled')" class="mt-1 max-w-48 text-sm text-red-600 dark:text-red-400">{{ rowError(index, 'enabled') }}</p>
                                </td>
                                <td class="py-2">
                                    <button type="button" class="rounded-sm border border-gray-300 dark:border-dark-line px-2 py-0.5 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-dark-raised"
                                            :aria-label="`Delete digest ${row.name || index + 1}`" @click="removeDigest(index)">Delete</button>
                                </td>
                            </tr>
                            <tr v-if="!digestRows.length">
                                <td colspan="6" class="py-3 text-gray-600 dark:text-gray-500 border-t border-gray-200 dark:border-dark-raised">No digests yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    <button type="button" :disabled="!canAddDigestRow"
                            class="rounded-sm border-2 px-4 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50"
                            @click="addDigest">Add digest</button>
                    <p v-if="!canAddDigestRow" class="text-sm text-gray-600 dark:text-gray-500">You can have at most {{ digest.max }} digests.</p>
                </div>

                <p class="text-sm text-gray-600 dark:text-gray-500">
                    A digest arrives within 15 minutes after its time. All times shown in {{ digest.timezone }}. Change the time zone in <Link href="settings/account" class="font-bold underline">Account</Link>.
                    The AI summary is written with your own provider and key from <Link href="settings/ai" class="font-bold underline">AI</Link> and uses one of your daily AI generations per digest sent.
                    <template v-if="!digest.ai_ready">Set up an AI provider there first.</template>
                    No tags means all feeds on your home page.
                </p>

                <div class="flex items-center gap-4">
                    <button type="submit" :disabled="saving"
                            class="rounded-sm border-2 px-4 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50">
                        Save
                    </button>
                    <p v-if="message" class="text-sm" :class="messageIsError ? 'text-red-600 dark:text-red-400' : 'text-gray-600 dark:text-gray-400'" role="status">{{ message }}</p>
                </div>
            </form>
            <NewsletterSettings v-if="section === 'newsletter' && newsletter_menu" :menu="newsletter_menu"/>
            <p v-if="section === 'newsletter' && newsletter_upgrade" class="max-w-xl rounded-sm border border-gray-300 dark:border-dark-line px-3 py-2 text-sm text-gray-700 dark:text-gray-400">
                {{ newsletter_upgrade }} <Link href="settings/plan" class="font-bold underline">See plans</Link>
            </p>

            <div v-if="section === 'plan' && plan" class="max-w-3xl space-y-8 pb-8">
                <div>
                    <p class="font-bold text-gray-900 dark:text-gray-300">{{ currentPlanText(plan) }}</p>
                    <ul class="mt-1 text-sm text-gray-600 dark:text-gray-500">
                        <li>{{ usageText(plan.usage.feeds.used, plan.usage.feeds.limit, 'feeds') }}</li>
                        <li>{{ usageText(plan.usage.starred.used, plan.usage.starred.limit, 'starred posts') }}</li>
                        <li>{{ usageText(plan.usage.shared.used, plan.usage.shared.limit, 'share list entries') }}</li>
                    </ul>
                    <p v-if="planNotice.message" class="mt-2 text-sm" :class="planNotice.error ? 'text-red-600 dark:text-red-400' : 'text-gray-600 dark:text-gray-400'" role="status">{{ planNotice.message }}</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <section v-for="option in plan.plans" :key="option.key" :aria-labelledby="`plan-${option.key}`"
                             class="rounded-sm border p-4" :class="option.key === plan.current ? 'border-gray-800 dark:border-gray-300' : 'border-gray-300 dark:border-dark-line'">
                        <h3 :id="`plan-${option.key}`" class="font-bold dark:text-gray-300">{{ option.label }}</h3>
                        <p class="text-sm text-gray-600 dark:text-gray-500">{{ feedLimitText(option.feeds) }}</p>
                        <ul class="text-sm text-gray-600 dark:text-gray-500">
                            <li v-for="feature in option.features" :key="feature">{{ feature }}</li>
                        </ul>
                        <p v-if="option.key === plan.current" class="mt-3 text-sm font-bold text-gray-900 dark:text-gray-300">Current plan</p>
                        <div v-else-if="option.prices && !plan.paid && plan.email_verified" class="mt-3 space-y-2">
                            <!-- Plain links: the browser goes to Paddle's checkout -->
                            <a v-for="interval in planIntervals" :key="interval" :href="`billing/checkout?plan=${option.key}&interval=${interval}`"
                               class="block text-center rounded-sm border-2 px-4 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50"><span class="block">Upgrade</span><span class="block">{{ priceText(option.prices[interval], interval) }}</span></a>
                        </div>
                        <div v-else-if="option.prices && plan.paid" class="mt-3 space-y-2">
                            <button v-for="interval in planIntervals" :key="interval" type="button" :disabled="planChange.busy"
                                    class="block w-full rounded-sm border-2 px-4 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50" @click="changePlan(option, interval)"><span class="block">Switch</span><span class="block">{{ priceText(option.prices[interval], interval) }}</span></button>
                        </div>
                    </section>
                </div>

                <p v-if="!plan.paid && !plan.email_verified" class="text-sm text-gray-600 dark:text-gray-500">
                    Confirm an email address in <Link href="settings/account" class="font-bold underline">Account</Link> first to upgrade.
                </p>
                <p v-if="planChange.message" class="text-sm" :class="planChange.error ? 'text-red-600 dark:text-red-400' : 'text-gray-600 dark:text-gray-400'" role="status">{{ planChange.message }}</p>

                <div v-if="plan.can_manage">
                    <a href="billing/portal" class="inline-block rounded-sm border-2 px-4 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50">Manage subscription</a>
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-500">Cancel, change your payment details or download invoices at Paddle. Payments, taxes and invoices are handled by Paddle, our reseller.</p>
                </div>
            </div>
            <div v-if="section === 'account' && account" class="max-w-2xl space-y-8 pb-8">
                <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2">
                    <dt class="font-bold dark:text-gray-400">Name</dt>
                    <dd class="text-gray-900 dark:text-gray-300 break-all">{{ account.name }}</dd>
                    <dt class="font-bold dark:text-gray-400">Signed in with</dt>
                    <dd class="text-gray-900 dark:text-gray-300">{{ account.method }}</dd>
                    <dt class="font-bold dark:text-gray-400">Email</dt>
                    <dd class="text-gray-900 dark:text-gray-300 break-all">
                        <template v-if="account.email">{{ account.email }} <span class="text-sm text-gray-600 dark:text-gray-500">({{ account.email_verified ? 'verified' : 'not verified' }})</span></template>
                        <span v-else class="text-gray-600 dark:text-gray-500">None</span>
                        <span v-if="account.email_managed_by" class="block text-sm text-gray-600 dark:text-gray-500">Managed by {{ account.email_managed_by }}</span>
                    </dd>
                </dl>

                <form v-if="account.email_editable" novalidate @submit.prevent="changeEmail">
                    <label for="contact-email" class="block font-bold mb-1 dark:text-gray-400">{{ account.email ? 'Change email' : 'Add email' }}</label>
                    <p class="text-sm text-gray-600 dark:text-gray-500 mb-2">We send a confirmation link to the new address. Your email changes once you open it while signed in.</p>
                    <div class="flex gap-2">
                        <input id="contact-email" type="email" v-model="emailForm.email" autocomplete="email" :aria-invalid="emailForm.error ? 'true' : null"
                               class="min-w-0 flex-1 border rounded-sm px-2 py-1 bg-white dark:bg-dark-page"
                               :class="emailForm.error ? 'border-red-500 dark:border-red-500' : 'border-gray-300 dark:border-dark-line'">
                        <button type="submit" :disabled="emailForm.busy" class="rounded-sm border-2 px-4 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50">Send confirmation link</button>
                    </div>
                    <p v-if="emailForm.error || emailForm.message" class="mt-1 text-sm" :class="emailForm.error ? 'text-red-600 dark:text-red-400' : 'text-gray-600 dark:text-gray-400'" role="status">{{ emailForm.error || emailForm.message }}</p>
                </form>

                <form novalidate @submit.prevent="saveTimezone">
                    <label for="account-timezone" class="block font-bold mb-1 dark:text-gray-400">Time zone</label>
                    <p class="text-sm text-gray-600 dark:text-gray-500 mb-2">Digest times are read in this time zone.</p>
                    <div class="flex gap-2">
                        <select id="account-timezone" v-model="timezoneForm.timezone" :aria-invalid="timezoneForm.error ? 'true' : null"
                                class="min-w-0 flex-1 border rounded-sm px-2 py-1 bg-white dark:bg-dark-page"
                                :class="timezoneForm.error ? 'border-red-500 dark:border-red-500' : 'border-gray-300 dark:border-dark-line'">
                            <option v-for="zone in account.timezones" :key="zone" :value="zone">{{ zone }}</option>
                        </select>
                        <button type="submit" :disabled="timezoneForm.busy" class="rounded-sm border-2 px-4 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50">Save</button>
                    </div>
                    <p v-if="timezoneForm.error || timezoneForm.message" class="mt-1 text-sm" :class="timezoneForm.error ? 'text-red-600 dark:text-red-400' : 'text-gray-600 dark:text-gray-400'" role="status">{{ timezoneForm.error || timezoneForm.message }}</p>
                </form>

                <div>
                    <label for="feed-url" class="block font-bold mb-1 dark:text-gray-400">Starred posts feed</label>
                    <p class="text-sm text-gray-600 dark:text-gray-500 mb-2">Your personal URL of the starred posts RSS feed. It works without signing in, so treat it like a password.</p>
                    <div class="flex gap-2">
                        <input id="feed-url" type="text" :value="feedUrl" readonly
                               class="min-w-0 flex-1 border border-gray-300 dark:border-dark-line rounded-sm px-2 py-1 bg-gray-100 text-gray-700 dark:bg-dark-surface dark:text-gray-400 font-mono text-sm"
                               @focus="$event.target.select()">
                        <button type="button" class="rounded-sm border-2 px-4 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50" @click="copyFeedUrl">Copy</button>
                    </div>
                    <div class="mt-3 flex items-center gap-4">
                        <button type="button" :disabled="saving" class="rounded-sm border-2 px-4 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50" @click="regenerateFeedUrl">Regenerate feed URL</button>
                        <p v-if="message" class="text-sm" :class="messageIsError ? 'text-red-600 dark:text-red-400' : 'text-gray-600 dark:text-gray-400'" role="status">{{ message }}</p>
                    </div>
                </div>

                <div>
                    <h3 class="font-bold mb-1 dark:text-gray-400">Your data</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-500 mb-2">A JSON file with your account, feeds, starred posts, share list and settings. Your AI API key and other secrets are left out.</p>
                    <!-- A plain link, so the browser downloads the file -->
                    <a href="settings/account/export" class="inline-block rounded-sm border-2 px-4 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised">Download my data</a>
                </div>

                <button type="button" class="rounded-sm border-2 px-4 py-1 font-bold text-gray-700 border-gray-300 hover:bg-gray-100 dark:text-gray-300 dark:border-dark-line dark:hover:bg-dark-raised disabled:opacity-50" @click="signOut">Sign out</button>

                <!-- Confirmed by typing the name in the form itself, not with a browser dialog -->
                <form class="border-t border-gray-200 dark:border-dark-raised pt-8" novalidate @submit.prevent="removeAccount">
                    <h3 class="font-bold mb-1 dark:text-gray-400">Delete account</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-500 mb-2">Permanently deletes your account with its feeds list, starred posts, share list and settings. This can't be undone. Download your data first if you want to keep a copy.<template v-if="billing"> A subscription is cancelled immediately.</template></p>
                    <label for="delete-confirm" class="block text-sm text-gray-900 dark:text-gray-400 mb-1">Type your account name <strong class="break-all">{{ account.name }}</strong> to confirm</label>
                    <div class="flex gap-2">
                        <input id="delete-confirm" type="text" v-model="deleteForm.confirm" autocomplete="off" spellcheck="false" :aria-invalid="deleteForm.error ? 'true' : null"
                               class="min-w-0 flex-1 border rounded-sm px-2 py-1 bg-white dark:bg-dark-page"
                               :class="deleteForm.error ? 'border-red-500 dark:border-red-500' : 'border-gray-300 dark:border-dark-line'">
                        <button type="submit" :disabled="deleteForm.busy || deleteForm.confirm === ''"
                                class="rounded-sm border-2 px-4 py-1 font-bold text-red-700 border-red-300 hover:bg-red-50 dark:text-red-400 dark:border-red-900 dark:hover:bg-dark-raised disabled:opacity-50">Delete account</button>
                    </div>
                    <p v-if="deleteForm.error" class="mt-1 text-sm text-red-600 dark:text-red-400" role="alert">{{ deleteForm.error }}</p>
                </form>
            </div>
    </TwoColumnPage>
</template>
<script>
    import {router} from "@inertiajs/vue3";
    import {NOT_SAVED, requestJson} from "../http";
    import TagsHint from "../Parts/TagsHint.vue";
    import TagSelect from "../Parts/TagSelect.vue";
    import McpBlock from "../Parts/McpBlock.vue";
    import NewsletterSettings from "../Parts/NewsletterSettings.vue";
    import {accountTimezone, deleteAccount, signOut} from "../account";
    import {importSummary, MAX_OPML_BYTES, parseOpml} from "../opml";
    import {browserTimeZone, canAddDigest, digestErrors, digestPayload, digestRowsFrom, hourLabel, newDigestRow, WEEKDAYS} from "../digest";
    import {currentPlanText, feedLimitText, pollUntil, priceText, returnNotice, STILL_ACTIVATING, usageText} from "../plan";
    import TwoColumnPage from "../Parts/TwoColumnPage.vue";

    const MENU = [
        {section: 'general', label: 'General', href: 'settings'},
        {section: 'feeds', label: 'Feeds', href: 'settings/feeds'},
        {section: 'social', label: 'Social Media', href: 'settings/social'},
        {section: 'ai', label: 'AI', href: 'settings/ai'},
        {section: 'digest', label: 'Digest', href: 'settings/digest'},
        {section: 'newsletter', label: 'Newsletter', href: 'settings/newsletter'},
        {section: 'plan', label: 'Plan', href: 'settings/plan'},
        {section: 'account', label: 'Account', href: 'settings/account'},
        // Not a settings menu: the admin console, for administrators only
        {section: 'admin', label: 'Admin', href: 'admin'},
    ];

    const PROVIDER_OPTIONS = [
        {value: 'openai', label: 'OpenAI'},
        {value: 'anthropic', label: 'Anthropic'},
        {value: 'openrouter', label: 'OpenRouter'},
        {value: 'openai_compatible', label: 'OpenAI compatible'},
    ];

    function trimTrailingSlashes(url) {
        return url.replace(/\/+$/, '');
    }

    /** Editable copy of the AI settings. The key field starts empty: the saved key never reaches the browser. */
    function aiFormFrom(ai) {
        return {
            provider: ai.provider,
            endpoint: ai.endpoint,
            model: ai.model,
            apiKey: '',
            forgetApiKey: false,
        };
    }

    /** Editable copy of the Social Media settings. */
    function socialFormFrom(social) {
        return {
            networks: [...social.share_networks],
            mastodonInstance: social.mastodon_instance,
            // Prompts of all networks, so edits survive unticking and ticking a network again
            systemPrompts: {...social.system_prompts},
            promptTab: social.share_networks[0] || null,
        };
    }

    /** Expand "#rgb" to "#rrggbb", the only form a colour input accepts. */
    function expandColor(color) {
        return /^#[0-9a-f]{3}$/i.test(color) ? '#' + color.slice(1).split('').map(c => c + c).join('') : color;
    }

    const FEED_FIELDS = [
        {name: 'title', label: 'Title', required: true, placeholder: 'Tech News'},
        {name: 'tags', label: 'Tags', required: true, placeholder: 'tech, news'},
        {name: 'url', label: 'Feed URL', required: true, placeholder: 'https://example.com/feed.xml'},
        {name: 'site', label: 'Picture origin', required: false, placeholder: 'https://www.example.com'},
    ];

    let nextRowKey = 1;

    /** Add client-only keys used to keep row identity stable while editing. */
    function editableRows(rows) {
        return (rows || []).map(row => ({...row, key: nextRowKey++}));
    }

    /** First error message per field from a 422 response body. */
    function firstErrors(data) {
        return Object.fromEntries(Object.entries(data?.errors || {}).map(([field, messages]) => [field, messages[0]]));
    }

    export default {
        components: {McpBlock, NewsletterSettings, TagSelect, TagsHint, TwoColumnPage},
        props: {
            section: String,
            general: Object,
            autoplayIntervals: Array,
            rows: Array,
            feedLimit: {
                type: Number,
                default: 0,
            },
            ai: Object,
            social: Object,
            // Null outside the AI menu and when the operator switched MCP off
            mcp: {
                type: Object,
                default: null,
            },
            account: {
                type: Object,
                default: null,
            },
            // Null when the installation has no digests
            digest: {
                type: Object,
                default: null,
            },
            // The Newsletter menu's values, only on that menu
            newsletter_menu: {
                type: Object,
                default: null,
            },
            // The upgrade note on the Newsletter menu when the user's plan has no newsletters
            newsletter_upgrade: {
                type: String,
                default: null,
            },
            // Whether the installation sells plans; the Plan menu's values only on that menu
            billing: {
                type: Boolean,
                default: false,
            },
            plan: {
                type: Object,
                default: null,
            },
            // Whether the user is an administrator, who gets a link to the admin console
            admin: {
                type: Boolean,
                default: false,
            },
        },
        data() {
            return {
                weekdays: WEEKDAYS,
                digestRows: this.digest ? digestRowsFrom(this.digest) : null,
                digestErrors: {rows: {}, table: ''},
                feedFields: FEED_FIELDS,
                feedRows: editableRows(this.rows),
                providerOptions: PROVIDER_OPTIONS,
                aiForm: aiFormFrom(this.ai),
                socialForm: socialFormFrom(this.social),
                feedUrl: this.account?.feed_url || '',
                emailForm: {email: '', message: '', error: '', busy: false},
                timezoneForm: {timezone: this.account ? accountTimezone(this.account, browserTimeZone()) : 'UTC', message: '', error: '', busy: false},
                deleteForm: {confirm: '', error: '', busy: false},
                planIntervals: ['monthly', 'yearly'],
                planNotice: this.plan ? returnNotice(window.location.search, this.plan) : {message: '', error: false, poll: false},
                planChange: {message: '', error: false, busy: false},
                themeOptions: [
                    {value: 'system', label: 'System'},
                    {value: 'light', label: 'Light'},
                    {value: 'dark', label: 'Dark'},
                ],
                form: {
                    theme: this.general.theme,
                    darkBackground: this.general.dark_background || this.general.default_dark_background,
                    useDefaultBackground: !this.general.dark_background,
                    autoplayEnabled: this.general.autoplay_enabled,
                    autoplaySeconds: this.general.autoplay_seconds,
                },
                errors: {},
                message: '',
                messageIsError: false,
                saving: false,
            };
        },
        computed: {
            menu() {
                return MENU.filter(item => (item.section !== 'digest' || this.digest) && (item.section !== 'newsletter' || this.$page.props.newsletter) && (item.section !== 'plan' || this.billing) && (item.section !== 'admin' || this.admin));
            },
            // An unverified email or a plan without the digest can't turn a digest on, but one that is on can still be turned off
            digestSwitchLocked() {
                return !this.digest.email_verified || Boolean(this.digest.upgrade);
            },
            canAddDigestRow() {
                return canAddDigest(this.digestRows, this.digest.max);
            },
            currentLabel() {
                return MENU.find(item => item.section === this.section)?.label || '';
            },
            fixedEndpoint() {
                return this.ai.fixed_endpoints[this.aiForm.provider] || null;
            },
            // The saved key belongs to this endpoint; the server drops it when a save changes the endpoint without a new key
            savedEffectiveEndpoint() {
                return trimTrailingSlashes(this.ai.fixed_endpoints[this.ai.provider] || this.ai.endpoint || '');
            },
            formEffectiveEndpoint() {
                return trimTrailingSlashes(this.fixedEndpoint || this.aiForm.endpoint || '');
            },
            keyWillBeRemoved() {
                return this.ai.has_api_key && !this.aiForm.apiKey.trim() && !this.aiForm.forgetApiKey
                    && this.savedEffectiveEndpoint !== this.formEffectiveEndpoint;
            },
            // Ticked networks in display order, whatever order they were ticked in
            selectedNetworks() {
                return this.social.networks.filter(network => this.socialForm.networks.includes(network.value));
            },
            pickerColor() {
                return expandColor(this.form.useDefaultBackground ? this.general.default_dark_background : this.form.darkBackground);
            },
        },
        watch: {
            rows(rows) {
                this.feedRows = editableRows(rows);
            },
            digest(digest) {
                this.digestRows = digest ? digestRowsFrom(digest) : null;
                this.digestErrors = {rows: {}, table: ''};
            },
            ai(ai) {
                this.aiForm = aiFormFrom(ai);
            },
            social(social) {
                const promptTab = this.socialForm.promptTab;
                this.socialForm = socialFormFrom(social);
                if (social.share_networks.includes(promptTab)) {
                    this.socialForm.promptTab = promptTab;
                }
            },
            // Open the first selected network's instructions once the open tab is unticked
            selectedNetworks(networks) {
                if (!networks.some(network => network.value === this.socialForm.promptTab)) {
                    this.socialForm.promptTab = networks[0]?.value || null;
                }
            },
        },
        mounted() {
            // Back from a paid checkout: wait for Paddle's webhook to activate the plan
            if (this.planNotice.poll) {
                this.waitForPlan(() => this.plan.paid).then(done => {
                    this.planNotice = {message: done ? '' : STILL_ACTIVATING, error: false, poll: false};
                });
            }
        },
        methods: {
            currentPlanText,
            feedLimitText,
            priceText,
            usageText,
            waitForPlan(done) {
                return pollUntil(() => new Promise(resolve => router.reload({only: ['plan'], onFinish: resolve})), done);
            },
            // Switch between the paid plans; the plan changes once Paddle's webhook confirms the new price
            async changePlan(option, interval) {
                this.planChange = {message: '', error: false, busy: true};
                const result = await requestJson('POST', 'billing/change', {plan: option.key, interval});
                if (!result.ok) {
                    this.planChange = {message: result.data?.errors?.plan?.[0] || result.data?.message || 'Your plan could not be changed. Try again in a moment.', error: true, busy: false};
                    return;
                }
                this.planChange = {message: `Changing to ${option.label}…`, error: false, busy: true};
                const done = await this.waitForPlan(() => this.plan.current === option.key);
                this.planChange = {
                    message: done ? `You are now on ${option.label}.` : 'The change is still being confirmed. Reload this page in a few minutes.',
                    error: false,
                    busy: false,
                };
            },
            intervalLabel(seconds) {
                return seconds < 60 ? `${seconds} s` : `${seconds / 60} min`;
            },
            feedPickerColor(color) {
                const expanded = expandColor(color);
                return /^#[0-9a-f]{6}$/i.test(expanded) ? expanded : '#000000';
            },
            showResult(result, successMessage) {
                this.errors = result.status === 422 ? firstErrors(result.data) : {};
                this.messageIsError = !result.ok;
                if (result.ok) {
                    this.message = successMessage;
                } else if (result.status === 422 && result.data?.errors) {
                    this.message = 'Please correct the marked fields.';
                } else {
                    this.message = result.data?.message || 'Saving failed. Please try again.';
                }
            },
            async saveGeneral() {
                this.saving = true;
                const result = await requestJson('PUT', 'settings', {
                    theme: this.form.theme,
                    dark_background: this.form.useDefaultBackground ? null : this.form.darkBackground,
                    autoplay_enabled: this.form.autoplayEnabled,
                    autoplay_seconds: this.form.autoplaySeconds,
                });
                this.saving = false;
                this.showResult(result, 'Saved.');
                if (result.ok) {
                    // Theme and background are set on the server-rendered <html>, so load the page again
                    window.location.reload();
                }
            },
            addRow() {
                this.feedRows.push({title: '', tags: '', url: '', site: '', color: '', hidden: false, key: nextRowKey++});
                this.$nextTick(() => document.getElementById(`row-${this.feedRows[this.feedRows.length - 1].key}-title`)?.focus());
            },
            // Append the feeds of an OPML file as unsaved rows; the file is read here and never uploaded
            async importOpml(event) {
                const file = event.target.files[0];
                event.target.value = '';
                if (!file) {
                    return;
                }
                if (file.size > MAX_OPML_BYTES) {
                    this.message = 'The OPML file is too large (at most 1 MB).';
                    this.messageIsError = true;
                    return;
                }

                const result = parseOpml(await file.text(), this.feedRows.map(row => row.url));
                if (!result.opml) {
                    this.message = 'This file is not an OPML feed list.';
                    this.messageIsError = true;
                    return;
                }
                this.feedRows.push(...editableRows(result.rows));
                this.message = importSummary(result);
                this.messageIsError = false;
            },
            removeRow(index) {
                this.feedRows.splice(index, 1);
                // Error keys are row positions, so they no longer match after a removal
                this.errors = {};
            },
            async saveFeeds() {
                this.saving = true;
                const result = await requestJson('PUT', 'settings/feeds', {
                    rows: this.feedRows.map(({title, tags, url, site, color, hidden}) => ({title, tags, url, site, color, hidden})),
                });
                this.saving = false;
                this.showResult(result, 'Saved.');
                if (result.ok) {
                    router.reload({only: ['rows']});
                }
            },
            providerChanged() {
                // Swap in the new provider's default model unless a model of its own was typed
                const defaults = Object.values(this.ai.default_models);
                if (this.aiForm.model === '' || defaults.includes(this.aiForm.model)) {
                    this.aiForm.model = this.ai.default_models[this.aiForm.provider] || '';
                }
            },
            async saveAi() {
                this.saving = true;
                const result = await requestJson('PUT', 'settings/ai', {
                    provider: this.aiForm.provider,
                    endpoint: this.fixedEndpoint ? null : this.aiForm.endpoint,
                    model: this.aiForm.model,
                    api_key: this.aiForm.forgetApiKey ? null : this.aiForm.apiKey,
                    forget_api_key: this.aiForm.forgetApiKey,
                });
                this.saving = false;
                this.showResult(result, 'Saved.');
                if (result.ok) {
                    router.reload({only: ['ai']});
                }
            },
            async saveSocial() {
                this.saving = true;
                const result = await requestJson('PUT', 'settings/social', {
                    networks: this.selectedNetworks.map(network => network.value),
                    mastodon_instance: this.socialForm.mastodonInstance,
                    system_prompts: Object.fromEntries(this.selectedNetworks.map(network => [network.value, this.socialForm.systemPrompts[network.value]])),
                });
                this.saving = false;
                this.showResult(result, 'Saved.');
                if (result.ok) {
                    router.reload({only: ['social']});
                }
            },
            hourLabel,
            rowError(index, field) {
                return this.digestErrors.rows[index]?.[field] || '';
            },
            addDigest() {
                const row = newDigestRow();
                this.digestRows.push(row);
                this.$nextTick(() => document.getElementById(`digest-${row.key}-name`)?.focus());
            },
            removeDigest(index) {
                this.digestRows.splice(index, 1);
                this.digestErrors = {rows: {}, table: ''};
            },
            async saveDigest() {
                this.saving = true;
                const result = await requestJson('PUT', 'settings/digest', digestPayload(this.digestRows, this.digest));
                this.saving = false;
                this.digestErrors = result.status === 422 ? digestErrors(result.data) : {rows: {}, table: ''};
                this.showResult(result, 'Saved.');
                if (this.digestErrors.table) {
                    this.message = this.digestErrors.table;
                }
                if (result.ok) {
                    router.reload({only: ['digest']});
                }
            },
            signOut,
            async copyFeedUrl() {
                try {
                    await navigator.clipboard.writeText(this.feedUrl);
                    this.message = 'Copied.';
                    this.messageIsError = false;
                } catch {
                    this.message = 'Copying failed. Select the URL and copy it.';
                    this.messageIsError = true;
                }
            },
            async changeEmail() {
                this.emailForm.busy = true;
                const result = await requestJson('PUT', 'settings/account/email', {email: this.emailForm.email});
                this.emailForm.busy = false;
                this.emailForm.error = result.ok ? '' : (result.data?.errors?.email?.[0] || result.data?.message || NOT_SAVED);
                this.emailForm.message = result.ok ? result.data.message : '';
                if (result.ok) {
                    this.emailForm.email = '';
                }
            },
            async saveTimezone() {
                this.timezoneForm.busy = true;
                const result = await requestJson('PUT', 'settings/account/timezone', {timezone: this.timezoneForm.timezone});
                this.timezoneForm.busy = false;
                this.timezoneForm.error = result.ok ? '' : (result.data?.errors?.timezone?.[0] || result.data?.message || NOT_SAVED);
                this.timezoneForm.message = result.ok ? 'Saved.' : '';
            },
            async removeAccount() {
                this.deleteForm.busy = true;
                this.deleteForm.error = await deleteAccount(this.deleteForm.confirm);
                this.deleteForm.busy = false;
            },
            async regenerateFeedUrl() {
                this.saving = true;
                const result = await requestJson('POST', 'settings/account/feed-token');
                this.saving = false;
                this.showResult(result, 'New feed URL created. The old one no longer works.');
                if (result.ok) {
                    this.feedUrl = result.data.feed_url;
                }
            },
        },
    }
</script>
