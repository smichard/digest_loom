import {afterEach, describe, expect, test, vi} from 'vitest';
import {accountTimezone, deleteAccount} from '../../resources/js/account.js';

describe('deleteAccount', () => {
    afterEach(() => {
        vi.unstubAllGlobals();
    });

    test('sends the typed name and goes to the login page', async () => {
        vi.stubGlobal('document', {cookie: ''});
        vi.stubGlobal('window', {location: {href: 'settings/account'}});
        const fetch = vi.fn(async () => ({ok: true, status: 200, json: async () => ({redirect: 'https://rss.example/login'})}));
        vi.stubGlobal('fetch', fetch);

        expect(await deleteAccount('dana')).toBe('');
        const [path, options] = fetch.mock.calls[0];
        expect(path).toBe('settings/account');
        expect(options.method).toBe('DELETE');
        expect(JSON.parse(options.body)).toEqual({confirm: 'dana'});
        expect(window.location.href).toBe('https://rss.example/login');
    });

    test('returns the reason of a refused confirmation and stays on the page', async () => {
        vi.stubGlobal('document', {cookie: ''});
        vi.stubGlobal('window', {location: {href: 'settings/account'}});
        const errors = {message: 'Type your account name to confirm.', errors: {confirm: ['Type your account name to confirm.']}};
        vi.stubGlobal('fetch', vi.fn(async () => ({ok: false, status: 422, json: async () => errors})));

        expect(await deleteAccount('dan')).toBe('Type your account name to confirm.');
        expect(window.location.href).toBe('settings/account');
    });

    test('reports a network failure', async () => {
        vi.stubGlobal('document', {cookie: ''});
        vi.stubGlobal('window', {location: {href: 'settings/account'}});
        vi.stubGlobal('fetch', vi.fn(async () => { throw new TypeError('Failed to fetch'); }));

        expect(await deleteAccount('dana')).toBe('Deleting failed. Please try again.');
    });
});

describe('accountTimezone', () => {
    const account = timezone => ({timezone, timezones: ['UTC', 'Europe/Berlin', 'America/New_York']});

    test('keeps the saved zone', () => {
        expect(accountTimezone(account('America/New_York'), 'Europe/Berlin')).toBe('America/New_York');
    });

    test('suggests the browser zone until one is saved', () => {
        expect(accountTimezone(account(null), 'Europe/Berlin')).toBe('Europe/Berlin');
    });

    test('falls back to UTC for a browser zone the server does not know', () => {
        expect(accountTimezone(account(null), 'Mars/Olympus')).toBe('UTC');
        expect(accountTimezone(account(null), '')).toBe('UTC');
    });
});
