import {readFileSync} from 'node:fs';
import {describe, expect, test} from 'vitest';
import {copyText, createUndo, descriptionCounter, newsletterAddresses, newsletterButton, newsletterUrlName, recipientOrigin, sendBlockers, sendQuestion} from '../../resources/js/newsletter.js';

describe('newsletter url name', () => {
    // The same cases as tests/Unit/NewsletterUrlNameTest.php, so the live preview shows the address that is used
    const cases = JSON.parse(readFileSync('tests/Fixtures/newsletter-url-names.json', 'utf8'));

    test.each(cases)('%s', (name, segment) => {
        expect(newsletterUrlName(name)).toBe(segment);
    });

    test('examples from the spec', () => {
        expect(newsletterUrlName('Café, Bar & Co.')).toBe('cafe-bar-co');
        expect(newsletterUrlName('!!!')).toBe('newsletter');
    });
});

describe('newsletter addresses', () => {
    const addresses = {from_domain: 'news.example.com', from_address: 'rss@example.org', archive_base: 'https://rss.example/newsletter/'};

    test('with a newsletter domain', () => {
        expect(newsletterAddresses(' Running On Clouds ', 'k3x9m2q7wz4a', addresses)).toEqual({
            sender: 'Running On Clouds <k3x9m2q7wz4a@news.example.com>',
            archiveUrl: 'https://rss.example/newsletter/k3x9m2q7wz4a/running-on-clouds',
        });
    });

    test('without a newsletter domain', () => {
        expect(newsletterAddresses('Running On Clouds', 'k3x9m2q7wz4a', {...addresses, from_domain: null}).sender).toBe('Running On Clouds <rss@example.org>');
    });

    test('a name without letters ends in newsletter', () => {
        expect(newsletterAddresses('!!!', 'k3x9m2q7wz4a', addresses).archiveUrl).toBe('https://rss.example/newsletter/k3x9m2q7wz4a/newsletter');
    });

    test('nothing before the first save, when there is no ID', () => {
        expect(newsletterAddresses('Running On Clouds', null, addresses)).toEqual({sender: null, archiveUrl: null});
    });
});

describe('newsletter button', () => {
    test('hidden without newsletters', () => {
        expect(newsletterButton(null)).toBe(null);
    });

    test('add', () => {
        expect(newsletterButton({state: null, edition: null})).toEqual({label: 'Add to newsletter', disabled: false});
    });

    test('in the current edition', () => {
        expect(newsletterButton({state: 'current', edition: 3})).toEqual({label: 'In newsletter', disabled: true});
    });

    test('already sent', () => {
        expect(newsletterButton({state: 'sent', edition: 2})).toEqual({label: 'Sent in edition 2', disabled: true});
    });
});

describe('send', () => {
    test('nothing missing', () => {
        expect(sendBlockers({named: true, items: [{}], recipients: 2, emailVerified: true})).toEqual([]);
    });

    test('names each missing item', () => {
        const missing = sendBlockers({named: false, items: [], recipients: 0, emailVerified: false});

        expect(missing).toHaveLength(4);
        expect(missing[0]).toBe('Choose a newsletter name first, in Settings → Newsletter.');
        expect(missing[1]).toContain('link');
        expect(missing[2]).toContain('recipient');
        expect(missing[3]).toContain('email');
    });

    test('only the name missing', () => {
        expect(sendBlockers({named: false, items: [{}], recipients: 2, emailVerified: true})).toEqual(['Choose a newsletter name first, in Settings → Newsletter.']);
    });

    test('question names the recipients', () => {
        expect(sendQuestion(1, 3)).toBe('Send edition 1 to 3 recipients?');
        expect(sendQuestion(4, 1)).toBe('Send edition 4 to 1 recipient?');
    });
});

describe('undo', () => {
    test('restores the text before the enhancement once', () => {
        const undo = createUndo();
        expect(undo.available()).toBe(false);

        undo.enhanced('hi all here are the links of the week');
        expect(undo.available()).toBe(true);
        expect(undo.take()).toBe('hi all here are the links of the week');
        expect(undo.available()).toBe(false);
    });

    test('an edit ends it', () => {
        const undo = createUndo();
        undo.enhanced('before');
        undo.edited();

        expect(undo.available()).toBe(false);
    });
});

describe('settings', async () => {
    const {RECIPIENT_STATUS, sortedResults, templateFormFrom} = await import('../../resources/js/newsletter.js');
    const defaults = {name: 'Default', header: '', footer: '', accent_color: '#2563eb', layout: 'list'};

    test('a new template starts from the default values with an empty name', () => {
        expect(templateFormFrom(null, defaults)).toEqual({id: null, name: '', header: '', footer: '', accent_color: '#2563eb', layout: 'list'});
    });

    test('an existing template keeps its id', () => {
        const form = templateFormFrom({id: 3, name: 'Weekly', header: 'h', footer: 'f', accent_color: '#ff0000', layout: 'cards'}, defaults);

        expect(form.id).toBe(3);
        expect(form.layout).toBe('cards');
    });

    test('invited addresses come first', () => {
        const results = sortedResults([{email: 'x', result: 'invalid'}, {email: 'a', result: 'invited'}]);

        expect(results.map(result => result.email)).toEqual(['a', 'x']);
    });

    test('status labels', () => {
        expect(RECIPIENT_STATUS.confirmed).toBe('Confirmed');
    });
});

describe('description counter', () => {
    test('counts characters against the limit', () => {
        expect(descriptionCounter('')).toEqual({label: '0 / 1000', over: false});
        expect(descriptionCounter('a'.repeat(1000))).toEqual({label: '1000 / 1000', over: false});
        expect(descriptionCounter('a'.repeat(1001))).toEqual({label: '1001 / 1000', over: true});
    });

    test('a letter outside the basic plane counts once, as the server counts it', () => {
        expect(descriptionCounter('😀é').label).toBe('2 / 1000');
    });

    test('an earlier longer text shows as over', () => {
        expect(descriptionCounter('a'.repeat(1500))).toEqual({label: '1500 / 1000', over: true});
    });
});

describe('copy text', () => {
    test('writes to the clipboard', async () => {
        const written = [];
        expect(await copyText('https://rss.example/newsletter/k3x9m2q7wz4a/x', {writeText: async (text) => written.push(text)})).toBe(true);
        expect(written).toEqual(['https://rss.example/newsletter/k3x9m2q7wz4a/x']);
    });

    test('false when the browser refuses or has no clipboard', async () => {
        expect(await copyText('x', {writeText: async () => { throw new Error('denied'); }})).toBe(false);
        expect(await copyText('x', undefined)).toBe(false);
    });
});

describe('recipient origin', () => {
    test('nothing for an address the owner added', () => {
        expect(recipientOrigin({source: 'owner', consent_source: null})).toBe('');
    });

    test('the public page or an edition', () => {
        expect(recipientOrigin({source: 'signup', consent_source: 'overview'})).toBe('Signed up on the public page');
        expect(recipientOrigin({source: 'signup', consent_source: 'edition_3'})).toBe('Signed up on edition 3');
        expect(recipientOrigin({source: 'signup', consent_source: null})).toBe('Signed up on the public page');
    });
});
