import {describe, expect, test} from 'vitest';
import {shareUrl} from '../../resources/js/shareTargets.js';

const TEXT = 'Hi & bye\n\n#ai #news\nhttps://example.com/a?b=1&c=2';
const ENCODED = 'Hi%20%26%20bye%0A%0A%23ai%20%23news%0Ahttps%3A%2F%2Fexample.com%2Fa%3Fb%3D1%26c%3D2';

describe('shareUrl', () => {
    test('encodes line breaks, hashtags and ampersands', () => {
        expect(shareUrl('linkedin', 'Hi & bye\n\n#ai #news\nhttps://example.com/a?b=1&c=2'))
            .toBe('https://www.linkedin.com/feed/?shareActive=true&text=Hi%20%26%20bye%0A%0A%23ai%20%23news%0Ahttps%3A%2F%2Fexample.com%2Fa%3Fb%3D1%26c%3D2');
    });

    test('builds the Bluesky composer URL', () => {
        expect(shareUrl('bluesky', TEXT)).toBe('https://bsky.app/intent/compose?text=' + ENCODED);
    });

    test('builds the Threads composer URL', () => {
        expect(shareUrl('threads', TEXT)).toBe('https://www.threads.com/intent/post?text=' + ENCODED);
    });

    test('builds the Mastodon composer URL on the given instance', () => {
        expect(shareUrl('mastodon', TEXT, 'https://social.example.com:8443'))
            .toBe('https://social.example.com:8443/share?text=' + ENCODED);
    });
});
