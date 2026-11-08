import {requestJson} from './http.js';

/**
 * End the session (and the remember cookie) and go to the login page.
 */
export async function signOut() {
    const result = await requestJson('POST', 'logout');
    window.location.href = result.data?.redirect || 'login';
}
