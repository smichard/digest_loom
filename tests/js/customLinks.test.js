import {describe, expect, test} from 'vitest';
import {MAX_LINKS, createCustomLinksStore, displayLabel, domainLabel} from '../../resources/js/customLinks.js';
import {NOT_SAVED} from '../../resources/js/http.js';

const POST_URL = 'https://example.com/read/1';

function link(id, url, label = null, position = id) {
    return {id, url, label, position};
}

function okResponse(postUrl, links) {
    return {ok: true, status: 200, data: {post_url: postUrl, links}};
}

function recordingRequest(results) {
    const calls = [];
    const queue = Array.isArray(results) ? [...results] : [results];
    const request = async (method, path, body) => {
        calls.push({method, path, body});
        const next = queue.length > 1 ? queue.shift() : queue[0];
        if (next instanceof Error) {
            throw next;
        }
        return next;
    };
    return {request, calls};
}

describe('custom links store', () => {
    test('adding a link sends the post URL, URL and label and replaces the links from the response', async () => {
        const links = [link(1, 'https://example.com/a', 'Archive')];
        const {request, calls} = recordingRequest(okResponse(POST_URL, links));
        const store = createCustomLinksStore({request});

        const result = await store.add(POST_URL, 'https://example.com/a', 'Archive');

        expect(result).toEqual({ok: true, fieldErrors: {}, message: ''});
        expect(calls).toEqual([{method: 'POST', path: 'posts/links', body: {post_url: POST_URL, url: 'https://example.com/a', label: 'Archive'}}]);
        expect(store.forPost(POST_URL)).toEqual(links);
        expect(store.count(POST_URL)).toBe(1);
    });

    test('an empty label is sent as null', async () => {
        const {request, calls} = recordingRequest(okResponse(POST_URL, [link(1, 'https://example.com/a')]));
        const store = createCustomLinksStore({request});

        await store.add(POST_URL, 'https://example.com/a', '   ');

        expect(calls[0].body.label).toBeNull();
    });

    test('editing a link sends the id and keeps the order the server returns', async () => {
        const first = link(1, 'https://example.com/a', 'First', 1);
        const second = link(2, 'https://example.com/b', 'Second', 2);
        const {request, calls} = recordingRequest(okResponse(POST_URL, [first, second]));
        const store = createCustomLinksStore({request});

        await store.update(first, 'https://example.com/a2', 'Archive');

        expect(calls[0]).toEqual({method: 'PUT', path: 'posts/links/1', body: {url: 'https://example.com/a2', label: 'Archive'}});
        expect(store.forPost(POST_URL).map(item => item.id)).toEqual([1, 2]);
        expect(store.forPost(POST_URL)[0].label).toBe('First');
    });

    test('deleting the last link removes the post from the map', async () => {
        const {request, calls} = recordingRequest([okResponse(POST_URL, [link(1, 'https://example.com/a')]), okResponse(POST_URL, [])]);
        const store = createCustomLinksStore({request});

        await store.add(POST_URL, 'https://example.com/a');
        expect(store.count(POST_URL)).toBe(1);

        const result = await store.remove({id: 1});

        expect(result.ok).toBe(true);
        expect(calls[1]).toEqual({method: 'DELETE', path: 'posts/links/1', body: {}});
        expect(store.count(POST_URL)).toBe(0);
        expect(store.forPost('https://example.com/other')).toEqual([]);
    });

    test('a refused link reports the field error and leaves the links alone', async () => {
        const {request} = recordingRequest({ok: false, status: 422, data: {
            message: 'Only http and https addresses are allowed.',
            errors: {url: ['Only http and https addresses are allowed.']},
        }});
        const store = createCustomLinksStore({request});
        store.load({[POST_URL]: [link(1, 'https://example.com/a')]});

        const result = await store.add(POST_URL, 'javascript:alert(1)');

        expect(result.ok).toBe(false);
        expect(result.fieldErrors).toEqual({url: 'Only http and https addresses are allowed.'});
        expect(store.count(POST_URL)).toBe(1);
    });

    test('a failure without a field error or message gets a generic one', async () => {
        const store = createCustomLinksStore({request: recordingRequest(new Error('offline')).request});

        const result = await store.add(POST_URL, 'https://example.com/a');

        expect(result).toEqual({ok: false, fieldErrors: {}, message: NOT_SAVED});
        expect(store.count(POST_URL)).toBe(0);
    });

    test('load replaces the map, and it is empty without a map', () => {
        const store = createCustomLinksStore({request: recordingRequest({}).request});

        store.load({[POST_URL]: [link(1, 'https://example.com/a')], 'https://example.com/2': [link(2, 'https://example.com/b')]});
        expect(store.count(POST_URL)).toBe(1);
        expect(store.count('https://example.com/2')).toBe(1);

        store.load({});
        expect(store.count(POST_URL)).toBe(0);

        store.load(undefined);
        expect(store.count(POST_URL)).toBe(0);
    });

    test('a post is full at ten links and not before', () => {
        const store = createCustomLinksStore({request: recordingRequest({}).request});
        const links = Array.from({length: MAX_LINKS - 1}, (_, index) => link(index + 1, `https://example.com/${index}`));

        store.load({[POST_URL]: links});
        expect(store.isFull(POST_URL)).toBe(false);

        store.load({[POST_URL]: [...links, link(MAX_LINKS, 'https://example.com/last')]});
        expect(store.isFull(POST_URL)).toBe(true);
        expect(store.isFull('https://example.com/other')).toBe(false);
    });
});

describe('link labels', () => {
    test.each([
        ['a label wins', {url: 'https://www.example.com/a', label: 'Archive'}, 'Archive'],
        ['the domain without www', {url: 'https://www.example.com/a', label: null}, 'example.com'],
        ['a subdomain is kept', {url: 'https://news.example.com/a', label: ''}, 'news.example.com'],
        ['only a leading www is dropped', {url: 'https://wwwx.example.com/a', label: null}, 'wwwx.example.com'],
        ['an unparseable URL as it is', {url: 'not a url', label: null}, 'not a url'],
    ])('%s', (name, value, expected) => {
        expect(displayLabel(value)).toBe(expected);
    });

    test('the domain of a URL without www', () => {
        expect(domainLabel('https://www.example.com/read/1')).toBe('example.com');
        expect(domainLabel('https://example.com/read/1')).toBe('example.com');
    });
});
