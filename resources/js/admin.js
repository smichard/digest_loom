import {NOT_SAVED, requestJson} from './http.js';

/**
 * Texts and requests of the admin console.
 */

export const BACKUP_REQUESTED = 'The backup will start within a minute.';
export const RESTORE_DRILL_URL = 'https://github.com/smichard/digest_loom#restore-drill';

/** The Sign-ins tab's CSV, through the page's <base> like the other console paths */
export const SIGN_INS_EXPORT = 'admin/sign-ins/export';

export const SIGN_IN_METHODS = {local: 'Local', oidc: 'OIDC', email: 'Email link'};

/** The limits an admin can override, in display order */
export const LIMITS = [
    {key: 'feeds', label: 'Feeds'},
    {key: 'starred', label: 'Starred posts'},
    {key: 'shared', label: 'Share list'},
    {key: 'ai_generations_per_day', label: 'AI generations per day'},
];

/** "suspended", "admin" or "active"; a suspended admin is suspended. */
export function accountStatus(account) {
    if (account.suspended_at) {
        return 'suspended';
    }
    return account.admin ? 'admin' : 'active';
}

/** "2026-11-10 07:04" from an ISO 8601 time, or "Never" without one. */
export function dateText(iso) {
    return iso ? iso.slice(0, 16).replace('T', ' ') : 'Never';
}

/** An override for the table: "Plan" without one, "Unlimited" for 0. */
export function limitText(value) {
    if (value === null || value === undefined) {
        return 'Plan';
    }
    return value === 0 ? 'Unlimited' : String(value);
}

function valueText(value) {
    return value === null || value === undefined ? 'none' : String(value);
}

/** An audit entry's details in one line: the reason, or "feeds: none → 1000". */
export function auditDetails(entry) {
    const details = entry.details || {};
    if (details.field) {
        return `${details.field}: ${valueText(details.old)} → ${valueText(details.new)}`;
    }
    return details.reason || '';
}

/** The console's URL of a tab with its search, sort and page, relative to the page's <base>. */
export function consoleHref(tab, {search = '', page = 1, sort = '', direction = ''} = {}) {
    const path = tab === 'accounts' ? 'admin' : `admin/${tab}`;
    const params = new URLSearchParams();
    if (search) {
        params.set('q', search);
    }
    if (sort) {
        params.set('sort', sort);
        if (direction) {
            params.set('direction', direction);
        }
    }
    if (page > 1) {
        params.set('page', String(page));
    }
    const query = params.toString();
    return query ? `${path}?${query}` : path;
}

/**
 * The direction a header press asks for: ascending for a column that isn't sorted yet, the opposite of the current
 * direction for the sorted one.
 * @param {String} sort The sorted column, '' without one
 * @param {String} direction Its direction
 * @param {String} key The column the pressed header stands for
 */
export function nextDirection(sort, direction, key) {
    return sort === key && direction === 'asc' ? 'desc' : 'asc';
}

/**
 * Send an admin action on an account. Resolves to {ok, account, error}: the account's new row, or the first
 * reason the server gave.
 * @param {String} method
 * @param {Number} id The account's ID
 * @param {String} path The action below the account, e.g. "/suspend", or "" for the account itself
 * @param {Object} body
 */
export async function accountAction(method, id, path, body) {
    const result = await requestJson(method, `admin/users/${id}${path}`, body);
    if (result.ok) {
        return {ok: true, account: result.data?.account || null, error: ''};
    }
    const errors = Object.values(result.data?.errors || {});
    return {ok: false, account: null, error: errors[0]?.[0] || result.data?.message || NOT_SAVED};
}

/** "1.2 MB" for a size in bytes, or "" without one. */
export function sizeText(bytes) {
    if (bytes === null || bytes === undefined) {
        return '';
    }
    const units = ['B', 'KB', 'MB', 'GB', 'TB'];
    let size = bytes;
    let unit = 0;
    while (size >= 1000 && unit < units.length - 1) {
        size /= 1000;
        unit++;
    }
    return unit === 0 ? `${size} B` : `${size.toFixed(1)} ${units[unit]}`;
}

/** "42 s" or "3 min 5 s" between two ISO times, or "" while running. */
export function durationText(start, end) {
    if (!start || !end) {
        return '';
    }
    const seconds = Math.max(0, Math.round((Date.parse(end) - Date.parse(start)) / 1000));
    return seconds < 60 ? `${seconds} s` : `${Math.floor(seconds / 60)} min ${seconds % 60} s`;
}

/** "3 days" since an ISO time, for how long a cleanup entry has waited; "today" or "1 day" at the start. */
export function waitingText(iso, now = Date.now()) {
    if (!iso) {
        return '';
    }
    const days = Math.max(0, Math.floor((now - Date.parse(iso)) / 86400000));
    if (days === 0) {
        return 'today';
    }
    return days === 1 ? '1 day' : `${days} days`;
}

/** The Sign-ins tab's count line: nothing to remove, or how many identities are waiting. */
export function signInCountText(total) {
    if (total === 0) {
        return 'Nothing to remove.';
    }
    return total === 1 ? '1 identity to remove.' : `${total} identities to remove.`;
}

/**
 * Mark one entry, or every listed one without an ID, as removed at the provider.
 * Resolves to {ok, remaining, error}: how many entries are left, or the first reason the server gave.
 * @param {Number|null} id
 */
export async function markSignInsRemoved(id = null) {
    const result = await requestJson('DELETE', id === null ? 'admin/sign-ins' : `admin/sign-ins/${id}`, {});
    if (result.ok) {
        return {ok: true, remaining: result.data?.remaining ?? 0, error: ''};
    }
    const errors = Object.values(result.data?.errors || {});
    return {ok: false, remaining: null, error: errors[0]?.[0] || result.data?.message || NOT_SAVED};
}

/**
 * The stored backups, or the storage's error instead. Resolves to {backups, error}.
 */
export async function loadStoredBackups() {
    const result = await requestJson('GET', 'admin/backups/stored');
    if (!result.ok) {
        return {backups: [], error: result.data?.message || "The stored backups couldn't be loaded."};
    }
    return {backups: result.data.backups || [], error: result.data.error || ''};
}
