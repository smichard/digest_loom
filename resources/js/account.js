import {requestJson} from './http.js';

/**
 * The time zone the Account menu selects: the saved one, else the browser's if the server knows it, else UTC.
 * @param {{timezone: String|null, timezones: String[]}} account
 * @param {String} browserZone
 */
export function accountTimezone(account, browserZone) {
    return account.timezone || (account.timezones.includes(browserZone) ? browserZone : 'UTC');
}

/**
 * End the session (and the remember cookie) and go to the login page.
 */
export async function signOut() {
    const result = await requestJson('POST', 'logout');
    window.location.href = result.data?.redirect || 'login';
}

/**
 * Delete the signed-in account, confirmed by the typed account name, and go to the login page.
 * Resolves to the reason when the server refuses, for example a name that doesn't match.
 * @param {String} confirm
 * @returns {Promise<String>}
 */
export async function deleteAccount(confirm) {
    const result = await requestJson('DELETE', 'settings/account', {confirm});
    if (result.ok) {
        window.location.href = result.data?.redirect || 'login';
        return '';
    }
    return result.data?.errors?.confirm?.[0] || result.data?.message || 'Deleting failed. Please try again.';
}
