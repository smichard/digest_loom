import {reactive} from 'vue';
import {NOT_SAVED, requestJson} from './http.js';

// The server refuses an eleventh link on one post; the form says so before sending
export const MAX_LINKS = 10;

/**
 * The domain of a link, without a leading "www.", as shown when it has no label.
 * @param {String} url
 */
export function domainLabel(url) {
    try {
        const host = new URL(url).hostname;
        return host.replace(/^www\./i, '') || url;
    } catch {
        return url;
    }
}

/**
 * The text of a link: its label, or its domain when it has none.
 * @param {Object} link
 */
export function displayLabel(link) {
    const label = (link?.label || '').trim();
    return label || domainLabel(link?.url || '');
}

function cleanLabel(label) {
    const trimmed = (label || '').trim();
    return trimmed === '' ? null : trimmed;
}

function fieldErrors(data) {
    const errors = data?.errors;
    if (!errors || typeof errors !== 'object') {
        return {};
    }
    const first = {};
    for (const [field, messages] of Object.entries(errors)) {
        const message = Array.isArray(messages) ? messages[0] : messages;
        if (typeof message === 'string') {
            first[field] = message;
        }
    }
    return first;
}

/**
 * Create a custom-links store. The links live on the server; the store holds them by post URL
 * for the current page, so every rendered copy of a post changes at once.
 * @param {Object} options
 * @param {Function} options.request (method, path, body) => Promise resolving to a requestJson result
 */
export function createCustomLinksStore({request = requestJson} = {}) {
    const state = reactive({map: {}});

    function setLinks(postUrl, links) {
        const map = {...state.map};
        if (Array.isArray(links) && links.length > 0) {
            map[postUrl] = links.map(link => ({...link}));
        } else {
            delete map[postUrl];
        }
        state.map = map;
    }

    const countFor = url => (state.map[url] || []).length;

    /** Resolves to {ok, fieldErrors, message}; a success replaces the post's links from the response. */
    async function send(method, path, body) {
        let result;
        try {
            result = await request(method, path, body);
        } catch {
            result = {ok: false, status: 0, data: null};
        }
        if (!result?.ok) {
            return {ok: false, fieldErrors: fieldErrors(result?.data), message: result?.data?.message || NOT_SAVED};
        }
        if (result.data?.post_url) {
            setLinks(result.data.post_url, result.data.links);
        }
        return {ok: true, fieldErrors: {}, message: ''};
    }

    return {
        state,
        /** Replace the links with the map the server sent with the page, keyed by post URL. */
        load(map) {
            state.map = map && typeof map === 'object' && !Array.isArray(map) ? {...map} : {};
        },
        forPost(url) {
            return state.map[url] || [];
        },
        count(url) {
            return countFor(url);
        },
        isFull(url) {
            return countFor(url) >= MAX_LINKS;
        },
        add(postUrl, url, label) {
            return send('POST', 'posts/links', {post_url: postUrl, url, label: cleanLabel(label)});
        },
        update(link, url, label) {
            return send('PUT', `posts/links/${link.id}`, {url, label: cleanLabel(label)});
        },
        remove(link) {
            return send('DELETE', `posts/links/${link.id}`, {});
        },
    };
}

export const customLinks = createCustomLinksStore();
