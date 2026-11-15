import {afterEach, describe, expect, test, vi} from 'vitest';
import {accountAction, accountStatus, auditDetails, consoleHref, dateText, durationText, limitText, loadStoredBackups, markSignInsRemoved, nextDirection, signInCountText, sizeText, waitingText} from '../../resources/js/admin.js';

describe('accountStatus', () => {
    test('suspended wins over admin', () => {
        expect(accountStatus({suspended_at: '2026-11-10T07:00:00+00:00', admin: true})).toBe('suspended');
        expect(accountStatus({suspended_at: null, admin: true})).toBe('admin');
        expect(accountStatus({suspended_at: null, admin: false})).toBe('active');
    });
});

describe('texts', () => {
    test('dates', () => {
        expect(dateText('2026-11-10T07:04:32+00:00')).toBe('2026-11-10 07:04');
        expect(dateText(null)).toBe('Never');
    });

    test('limit overrides', () => {
        expect(limitText(null)).toBe('Plan');
        expect(limitText(0)).toBe('Unlimited');
        expect(limitText(1000)).toBe('1000');
    });

    test('audit details', () => {
        expect(auditDetails({details: {reason: 'Bulk sign-ups'}})).toBe('Bulk sign-ups');
        expect(auditDetails({details: {field: 'feeds', old: null, new: 1000}})).toBe('feeds: none → 1000');
        expect(auditDetails({details: {field: 'comp_plan', old: 'premium', new: null}})).toBe('comp_plan: premium → none');
        expect(auditDetails({details: null})).toBe('');
    });

    test('sizes and durations', () => {
        expect(sizeText(512)).toBe('512 B');
        expect(sizeText(1234567)).toBe('1.2 MB');
        expect(sizeText(null)).toBe('');
        expect(durationText('2026-11-10T07:00:00Z', '2026-11-10T07:00:42Z')).toBe('42 s');
        expect(durationText('2026-11-10T07:00:00Z', '2026-11-10T07:03:05Z')).toBe('3 min 5 s');
        expect(durationText('2026-11-10T07:00:00Z', null)).toBe('');
    });
});

describe('consoleHref', () => {
    test('keeps the search and page', () => {
        expect(consoleHref('accounts')).toBe('admin');
        expect(consoleHref('accounts', {search: 'example.org', page: 2})).toBe('admin?q=example.org&page=2');
        expect(consoleHref('audit', {page: 3})).toBe('admin/audit?page=3');
        expect(consoleHref('backups')).toBe('admin/backups');
    });

    test('keeps the sort and its direction', () => {
        expect(consoleHref('accounts', {sort: 'name'})).toBe('admin?sort=name');
        expect(consoleHref('accounts', {sort: 'name', direction: 'desc'})).toBe('admin?sort=name&direction=desc');
        expect(consoleHref('accounts', {search: 'example.org', sort: 'stars', direction: 'asc', page: 3}))
            .toBe('admin?q=example.org&sort=stars&direction=asc&page=3');
    });
});

describe('nextDirection', () => {
    test('a new column starts ascending', () => {
        expect(nextDirection('', '', 'name')).toBe('asc');
        expect(nextDirection('name', 'desc', 'stars')).toBe('asc');
    });

    test('the sorted column toggles', () => {
        expect(nextDirection('name', 'asc', 'name')).toBe('desc');
        expect(nextDirection('name', 'desc', 'name')).toBe('asc');
    });
});

describe('accountAction', () => {
    afterEach(() => {
        vi.unstubAllGlobals();
    });

    test('sends the action and returns the new row', async () => {
        vi.stubGlobal('document', {cookie: ''});
        const fetch = vi.fn(async () => ({ok: true, status: 200, json: async () => ({account: {id: 7, suspended_at: 'x'}})}));
        vi.stubGlobal('fetch', fetch);

        expect(await accountAction('POST', 7, '/suspend', {reason: 'Spam'})).toEqual({ok: true, account: {id: 7, suspended_at: 'x'}, error: ''});
        const [path, options] = fetch.mock.calls[0];
        expect(path).toBe('admin/users/7/suspend');
        expect(options.method).toBe('POST');
        expect(JSON.parse(options.body)).toEqual({reason: 'Spam'});
    });

    test('returns the first reason of a refusal', async () => {
        vi.stubGlobal('document', {cookie: ''});
        const body = {message: 'x', errors: {account: ["You can't suspend or delete your own account here."]}};
        vi.stubGlobal('fetch', vi.fn(async () => ({ok: false, status: 422, json: async () => body})));

        expect(await accountAction('DELETE', 1, '', {confirm: 'admin'}))
            .toEqual({ok: false, account: null, error: "You can't suspend or delete your own account here."});
    });
});

describe('sign-in cleanup', () => {
    afterEach(() => {
        vi.unstubAllGlobals();
    });

    test('waiting time', () => {
        const now = Date.parse('2026-11-15T12:00:00Z');
        expect(waitingText('2026-11-15T07:00:00Z', now)).toBe('today');
        expect(waitingText('2026-11-14T11:00:00Z', now)).toBe('1 day');
        expect(waitingText('2026-11-10T09:00:00Z', now)).toBe('5 days');
        expect(waitingText(null, now)).toBe('');
    });

    test('the count line', () => {
        expect(signInCountText(0)).toBe('Nothing to remove.');
        expect(signInCountText(1)).toBe('1 identity to remove.');
        expect(signInCountText(3)).toBe('3 identities to remove.');
    });

    test('marking all sends one request and returns what remains', async () => {
        vi.stubGlobal('document', {cookie: ''});
        const fetch = vi.fn(async () => ({ok: true, status: 200, json: async () => ({remaining: 0})}));
        vi.stubGlobal('fetch', fetch);

        expect(await markSignInsRemoved()).toEqual({ok: true, remaining: 0, error: ''});
        const [path, options] = fetch.mock.calls[0];
        expect(path).toBe('admin/sign-ins');
        expect(options.method).toBe('DELETE');
    });

    test('marking one names the entry', async () => {
        vi.stubGlobal('document', {cookie: ''});
        const fetch = vi.fn(async () => ({ok: true, status: 200, json: async () => ({remaining: 2})}));
        vi.stubGlobal('fetch', fetch);

        expect(await markSignInsRemoved(5)).toEqual({ok: true, remaining: 2, error: ''});
        expect(fetch.mock.calls[0][0]).toBe('admin/sign-ins/5');
    });

    test('a refusal returns the first reason and no count', async () => {
        vi.stubGlobal('document', {cookie: ''});
        const body = {message: 'x', errors: {sign_in: ['This identity still has an account.']}};
        vi.stubGlobal('fetch', vi.fn(async () => ({ok: false, status: 404, json: async () => body})));

        expect(await markSignInsRemoved(5)).toEqual({ok: false, remaining: null, error: 'This identity still has an account.'});
    });
});

describe('loadStoredBackups', () => {
    afterEach(() => {
        vi.unstubAllGlobals();
    });

    test('returns the backups or the storage error', async () => {
        vi.stubGlobal('document', {cookie: ''});
        const backups = [{name: 'rss-backup-20261109-033000.tar.gz.enc', size: 20, created_at: '2026-11-09T03:30:00+00:00'}];
        vi.stubGlobal('fetch', vi.fn(async () => ({ok: true, status: 200, json: async () => ({backups, error: null})})));
        expect(await loadStoredBackups()).toEqual({backups, error: ''});

        vi.stubGlobal('fetch', vi.fn(async () => ({ok: true, status: 200, json: async () => ({backups: null, error: "The backup storage can't be read: denied"})})));
        expect(await loadStoredBackups()).toEqual({backups: [], error: "The backup storage can't be read: denied"});
    });
});
