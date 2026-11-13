const COMPOSERS = {
    bluesky: 'https://bsky.app/intent/compose?text=',
    linkedin: 'https://www.linkedin.com/feed/?shareActive=true&text=',
    threads: 'https://www.threads.com/intent/post?text=',
};

/**
 * The button below a network's text box. A missing text is generated on request; otherwise it shares the text,
 * which needs a ready, non-empty text.
 * @param {String} status 'ready', 'pending', 'failed' or 'missing'
 * @param {String} networkLabel e.g. 'Bluesky'
 * @param {Boolean} busy A request for the entry is running
 * @param {Boolean} hasText The text box holds text
 * @return {{label: String, generate: Boolean, disabled: Boolean}}
 */
export function shareButton(status, networkLabel, busy, hasText) {
    if (status === 'missing') {
        return {label: `Generate for ${networkLabel}`, generate: true, disabled: busy};
    }
    return {label: `Share on ${networkLabel}`, generate: false, disabled: status !== 'ready' || !hasText};
}

/**
 * URL of a network's post composer with the text filled in. LinkedIn doesn't document its
 * URL, so the share view also copies the text to the clipboard.
 * @param {String} network Network value, e.g. 'bluesky'
 * @param {String} text
 * @param {String|null} mastodonInstance Instance address like 'https://mastodon.social', used for Mastodon
 */
export function shareUrl(network, text, mastodonInstance) {
    const base = network === 'mastodon' ? mastodonInstance + '/share?text=' : COMPOSERS[network];
    return base + encodeURIComponent(text);
}
