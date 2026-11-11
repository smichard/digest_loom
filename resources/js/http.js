export const TOO_MANY_REQUESTS = 'Too many requests, try again in a moment.';
export const NOT_SAVED = "Couldn't save the change. Try again.";

function readCookie(name) {
    const match = document.cookie.split('; ').find(cookie => cookie.startsWith(name + '='));
    return match ? decodeURIComponent(match.slice(name.length + 1)) : '';
}

/**
 * Send a JSON request to the app, with the CSRF token from the XSRF-TOKEN cookie.
 * Resolves to {ok, status, data}, where data is the parsed JSON response body or null.
 * A network failure resolves to {ok: false, status: 0, data: null}.
 * Paths are relative so they follow the page's <base> when the app runs on a sub-path.
 * @param {String} method
 * @param {String} path
 * @param {Object} body
 */
export function requestJson(method, path, body) {
    return send(method, path, {'Content-Type': 'application/json'}, JSON.stringify(body));
}

/**
 * Send a multipart form, such as a file upload, the way requestJson sends JSON. The browser sets the content type.
 * @param {String} method
 * @param {String} path
 * @param {FormData} body
 */
export function requestForm(method, path, body) {
    return send(method, path, {}, body);
}

async function send(method, path, headers, body) {
    let response;
    try {
        response = await fetch(path, {
            method,
            headers: {
                ...headers,
                'Accept': 'application/json',
                'X-XSRF-TOKEN': readCookie('XSRF-TOKEN'),
            },
            body,
        });
    } catch {
        return {ok: false, status: 0, data: null};
    }

    let data = null;
    try {
        data = await response.json();
    } catch {
        // Empty (204) or non-JSON body
    }
    if (response.status === 429) {
        data = {...data, message: TOO_MANY_REQUESTS};
    }
    return {ok: response.ok, status: response.status, data};
}

/**
 * Reduce what a request function returned, the result of requestJson or a plain Boolean, to {ok, message}.
 * A failure without a message from the server gets a generic one.
 * @param {Object|Boolean} result
 */
export function outcome(result) {
    const ok = typeof result === 'boolean' ? result : Boolean(result?.ok);
    return {ok, message: ok ? '' : (result?.data?.message || NOT_SAVED)};
}
