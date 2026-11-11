import {afterEach, describe, expect, test, vi} from 'vitest';
import {requestForm, requestJson} from '../../resources/js/http.js';

describe('requestJson', () => {
    afterEach(() => {
        vi.unstubAllGlobals();
    });

    test('sends JSON with the decoded XSRF-TOKEN cookie', async () => {
        vi.stubGlobal('document', {cookie: 'other=1; XSRF-TOKEN=abc%3D%3D; last=2'});
        const fetch = vi.fn(async () => ({ok: true, status: 204, json: async () => { throw new SyntaxError('empty'); }}));
        vi.stubGlobal('fetch', fetch);

        expect(await requestJson('PUT', 'settings', {theme: 'dark'})).toEqual({ok: true, status: 204, data: null});
        const [path, options] = fetch.mock.calls[0];
        expect(path).toBe('settings');
        expect(options.method).toBe('PUT');
        expect(options.headers['X-XSRF-TOKEN']).toBe('abc==');
        expect(options.headers.Accept).toBe('application/json');
        expect(JSON.parse(options.body)).toEqual({theme: 'dark'});
    });

    test('returns the parsed body of a validation error', async () => {
        vi.stubGlobal('document', {cookie: ''});
        const errors = {message: 'Invalid', errors: {'rows.0.tags': ['Tags are required.']}};
        vi.stubGlobal('fetch', vi.fn(async () => ({ok: false, status: 422, json: async () => errors})));

        expect(await requestJson('PUT', 'settings/feeds', {rows: []})).toEqual({ok: false, status: 422, data: errors});
    });

    test('requestForm sends the form as is, without a content type, so the browser adds the boundary', async () => {
        vi.stubGlobal('document', {cookie: 'XSRF-TOKEN=abc'});
        const fetch = vi.fn(async () => ({ok: true, status: 200, json: async () => ({header_image: null})}));
        vi.stubGlobal('fetch', fetch);
        const form = {fake: 'form data'};

        expect(await requestForm('POST', 'settings/newsletter/header-image', form)).toEqual({ok: true, status: 200, data: {header_image: null}});
        const [, options] = fetch.mock.calls[0];
        expect(options.body).toBe(form);
        expect(options.headers).toEqual({'Accept': 'application/json', 'X-XSRF-TOKEN': 'abc'});
    });

    test('turns a rate limit response into the "too many requests" message', async () => {
        vi.stubGlobal('document', {cookie: ''});
        vi.stubGlobal('fetch', vi.fn(async () => ({ok: false, status: 429, json: async () => ({message: 'Too Many Attempts.'})})));

        expect(await requestJson('POST', 'starred', {})).toEqual({ok: false, status: 429, data: {message: 'Too many requests, try again in a moment.'}});
    });

    test('reports a network failure', async () => {
        vi.stubGlobal('document', {cookie: ''});
        vi.stubGlobal('fetch', vi.fn(async () => { throw new TypeError('Failed to fetch'); }));

        expect(await requestJson('PUT', 'settings', {})).toEqual({ok: false, status: 0, data: null});
    });
});
