import {describe, expect, test} from 'vitest';
import {
    browserTimeZone, canAddDigest, chosenTags, digestErrors, digestPayload, digestRowsFrom, dropdownPlacement, hourLabel, newDigestRow,
    tagSelectKeyAction, toggleTag,
} from '../../resources/js/digest.js';

function digest(overrides = {}) {
    return {
        digests: [
            {id: 4, name: 'Morning', frequency: 'daily', weekday: 1, hour: 7, tags: ['news'], ai_summary: true, enabled: true},
            {id: 9, name: 'Weekend', frequency: 'weekly', weekday: 6, hour: 9, tags: [], ai_summary: false, enabled: false},
        ],
        max: 10,
        timezone: 'Europe/Berlin',
        available_tags: ['news', 'tech', 'animals'],
        ai_ready: true,
        email_verified: true,
        ...overrides,
    };
}

describe('digestRowsFrom', () => {
    test('makes one editable row per saved digest with its own key', () => {
        const rows = digestRowsFrom(digest());

        expect(rows).toHaveLength(2);
        expect(rows[0]).toMatchObject({id: 4, name: 'Morning', frequency: 'daily', hour: 7, tags: ['news'], aiSummary: true, enabled: true});
        expect(rows[1]).toMatchObject({id: 9, weekday: 6, enabled: false});
        expect(rows[0].key).not.toBe(rows[1].key);
    });

    test('copies the tags, so editing a row leaves the server values alone', () => {
        const source = digest();
        digestRowsFrom(source)[0].tags.push('tech');

        expect(source.digests[0].tags).toEqual(['news']);
    });

    test('the summary is off while the AI provider is not set up', () => {
        expect(digestRowsFrom(digest())[0].aiSummary).toBe(true);
        expect(digestRowsFrom(digest({ai_ready: false}))[0].aiSummary).toBe(false);
    });

    test('no digests, no rows', () => {
        expect(digestRowsFrom(digest({digests: []}))).toEqual([]);
    });
});

describe('adding and deleting rows', () => {
    test('a new row has the defaults and no id', () => {
        expect(newDigestRow()).toMatchObject({id: null, name: '', frequency: 'daily', weekday: 1, hour: 7, tags: [], aiSummary: false, enabled: true});
    });

    test('rows can be added up to the limit', () => {
        const rows = Array.from({length: 9}, () => newDigestRow());
        expect(canAddDigest(rows, 10)).toBe(true);

        rows.push(newDigestRow());
        expect(canAddDigest(rows, 10)).toBe(false);
        expect(canAddDigest([], 10)).toBe(true);
    });
});

describe('digestPayload', () => {
    test('sends every row, new ones without an id', () => {
        const rows = [...digestRowsFrom(digest()), {...newDigestRow(), name: '  Evening '}];

        expect(digestPayload(rows, digest()).digests).toEqual([
            {id: 4, name: 'Morning', frequency: 'daily', weekday: 1, hour: 7, tags: ['news'], ai_summary: true, enabled: true},
            {id: 9, name: 'Weekend', frequency: 'weekly', weekday: 6, hour: 9, tags: [], ai_summary: false, enabled: false},
            {id: null, name: 'Evening', frequency: 'daily', weekday: 1, hour: 7, tags: [], ai_summary: false, enabled: true},
        ]);
    });

    test('a deleted row is not sent, and no rows is a valid save', () => {
        const rows = digestRowsFrom(digest());
        rows.splice(0, 1);

        expect(digestPayload(rows, digest()).digests.map(row => row.id)).toEqual([9]);
        expect(digestPayload([], digest())).toEqual({digests: []});
    });

    test('sends the chosen tags in feed order and drops tags no feed has any more', () => {
        const rows = digestRowsFrom(digest());
        rows[0].tags = ['gone', 'tech', 'news'];

        expect(digestPayload(rows, digest()).digests[0].tags).toEqual(['news', 'tech']);
    });

    test('never asks for a summary the provider cannot write', () => {
        const rows = digestRowsFrom(digest());
        rows[0].aiSummary = true;

        expect(digestPayload(rows, digest({ai_ready: false})).digests[0].ai_summary).toBe(false);
    });
});

describe('digestErrors', () => {
    test('maps the first message of each field to its row', () => {
        const data = {errors: {
            'digests.0.name': ['This name is already used.', 'second'],
            'digests.2.name': ['A name is required.'],
            'digests.2.tags.1': ['Choose tags of your feeds.'],
            'digests.2.enabled': ['The digest is part of Pro.'],
        }};

        expect(digestErrors(data)).toEqual({
            rows: {
                0: {name: 'This name is already used.'},
                2: {name: 'A name is required.', tags: 'Choose tags of your feeds.', enabled: 'The digest is part of Pro.'},
            },
            table: '',
        });
    });

    test('keeps the message about the table itself apart', () => {
        expect(digestErrors({errors: {digests: ['You can have at most 10 digests.']}})).toEqual({rows: {}, table: 'You can have at most 10 digests.'});
    });

    test('no errors, or no body', () => {
        expect(digestErrors({})).toEqual({rows: {}, table: ''});
        expect(digestErrors(null)).toEqual({rows: {}, table: ''});
    });
});

describe('tag selection', () => {
    const available = ['news', 'tech', 'animals'];

    test('toggling adds a tag in the order of the feeds and removes it again', () => {
        expect(toggleTag(['animals'], 'news', available)).toEqual(['news', 'animals']);
        expect(toggleTag(['news', 'animals'], 'news', available)).toEqual(['animals']);
        expect(toggleTag([], 'tech', available)).toEqual(['tech']);
    });

    test('chips show only tags the user still has', () => {
        expect(chosenTags(['animals', 'gone', 'news'], available)).toEqual(['news', 'animals']);
    });

    test('escape closes an open list and leaves other keys to the browser', () => {
        expect(tagSelectKeyAction('Escape', true)).toBe('close');
        expect(tagSelectKeyAction('Escape', false)).toBeNull();
        expect(tagSelectKeyAction(' ', true)).toBeNull();
        expect(tagSelectKeyAction('Tab', true)).toBeNull();
    });
});

describe('dropdownPlacement', () => {
    const viewport = {width: 800, height: 600};
    const button = (overrides = {}) => ({left: 100, top: 40, bottom: 60, width: 120, ...overrides});

    test('hangs below the button, on its left edge', () => {
        expect(dropdownPlacement(button(), 200, viewport)).toEqual({left: 100, top: 68, maxHeight: 532, above: false});
    });

    test('flips above the button when the list does not fit below but does above', () => {
        const placement = dropdownPlacement(button({top: 500, bottom: 520}), 300, viewport);

        expect(placement).toEqual({left: 100, top: 192, maxHeight: 492, above: true});
    });

    test('caps the height at the room above when even that is too short', () => {
        const placement = dropdownPlacement(button({top: 300, bottom: 320, left: 20}), 700, viewport);

        expect(placement.above).toBe(true);
        expect(placement.maxHeight).toBe(292);
        expect(placement.top).toBe(8);
    });

    test('stays below when there is no more room above than below', () => {
        const placement = dropdownPlacement(button({top: 8, bottom: 28}), 500, {width: 800, height: 40});

        expect(placement.above).toBe(false);
        expect(placement.top).toBe(36);
    });

    test('stays inside the left and right edges of the viewport', () => {
        expect(dropdownPlacement(button({left: 2}), 100, viewport).left).toBe(8);
        expect(dropdownPlacement(button({left: 760}), 100, viewport).left).toBe(672);
    });
});

describe('labels', () => {
    test('hours have two digits', () => {
        expect(hourLabel(7)).toBe('07:00');
        expect(hourLabel(23)).toBe('23:00');
    });

    test('the browser time zone is a name', () => {
        expect(typeof browserTimeZone()).toBe('string');
    });
});
