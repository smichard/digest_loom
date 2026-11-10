import {describe, expect, test} from 'vitest';
import {createUndo, newsletterButton, sendBlockers, sendQuestion} from '../../resources/js/newsletter.js';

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
        expect(sendBlockers({items: [{}], recipients: 2, emailVerified: true})).toEqual([]);
    });

    test('names each missing item', () => {
        const missing = sendBlockers({items: [], recipients: 0, emailVerified: false});

        expect(missing).toHaveLength(3);
        expect(missing[0]).toContain('link');
        expect(missing[1]).toContain('recipient');
        expect(missing[2]).toContain('email');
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
    const defaults = {name: 'Default', title: 'Newsletter', header: '', footer: '', accent_color: '#2563eb', layout: 'list'};

    test('a new template starts from the default values with an empty name', () => {
        expect(templateFormFrom(null, defaults)).toEqual({id: null, name: '', title: 'Newsletter', header: '', footer: '', accent_color: '#2563eb', layout: 'list'});
    });

    test('an existing template keeps its id', () => {
        const form = templateFormFrom({id: 3, name: 'Weekly', title: 'T', header: 'h', footer: 'f', accent_color: '#ff0000', layout: 'cards'}, defaults);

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
