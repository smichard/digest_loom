import {reactive} from 'vue';
import {outcome, requestJson} from './http.js';
import {notice} from './notice.js';

/**
 * Create a share-list store. The list lives on the server; the store holds the shared URLs
 * for the current page and sends add and remove requests.
 * @param {Object} options
 * @param {Function} options.request (method, path, body) => Promise resolving to a requestJson result or a Boolean
 * @param {Function} options.notify Shows why adding or removing was refused
 */
export function createSharedStore({request = requestJson, notify = message => notice.show(message)} = {}) {
    const state = reactive({urls: [], loaded: false});

    function setShared(url, isShared) {
        const urls = state.urls.filter(sharedUrl => sharedUrl !== url);
        state.urls = isShared ? [...urls, url] : urls;
    }

    return {
        state,
        /** Replace the shared URLs with the list the server sent with the page. */
        load(urls) {
            state.urls = Array.isArray(urls) ? [...urls] : [];
            state.loaded = true;
        },
        /** Whether a page has sent the list yet; only then is the count right. */
        known() {
            return state.loaded;
        },
        count() {
            return state.urls.length;
        },
        isShared(url) {
            return state.urls.includes(url);
        },
        /**
         * Add the post to the share list if it is not listed, otherwise remove it (with its text).
         * The button changes at once and goes back, with a notice why, if the server does not accept the change.
         * Resolves to whether the post is in the list afterwards.
         */
        async toggle(post) {
            const wasShared = state.urls.includes(post.url);
            setShared(post.url, !wasShared);

            let result;
            try {
                result = outcome(wasShared
                    ? await request('DELETE', 'share', {url: post.url})
                    : await request('POST', 'share', {url: post.url}));
            } catch {
                result = outcome(false);
            }
            if (!result.ok) {
                setShared(post.url, wasShared);
                notify(result.message);
                return wasShared;
            }
            return !wasShared;
        },
    };
}

export const shared = createSharedStore();
