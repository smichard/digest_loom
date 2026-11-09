import {describe, expect, test} from 'vitest';
import {browserTimeZone, digestFormFrom, digestPayload, hourLabel, NO_TAGS_CHOSEN} from '../../resources/js/digest.js';

function digest(overrides = {}) {
    return {
        enabled: false,
        frequency: 'daily',
        weekday: 1,
        hour: 7,
        timezone: null,
        timezones: ['UTC', 'Europe/Berlin', 'America/New_York'],
        tags: [],
        available_tags: ['news', 'tech'],
        ai_summary: false,
        ai_ready: true,
        email_verified: true,
        ...overrides,
    };
}

describe('digestFormFrom', () => {
    test('suggests the browser time zone until one is saved', () => {
        expect(digestFormFrom(digest(), 'Europe/Berlin').timezone).toBe('Europe/Berlin');
        expect(digestFormFrom(digest({timezone: 'America/New_York'}), 'Europe/Berlin').timezone).toBe('America/New_York');
    });

    test('falls back to UTC for a browser time zone the server does not know', () => {
        expect(digestFormFrom(digest(), 'Mars/Olympus').timezone).toBe('UTC');
        expect(digestFormFrom(digest(), '').timezone).toBe('UTC');
    });

    test('saved tags select the tag scope', () => {
        expect(digestFormFrom(digest(), 'UTC')).toMatchObject({scope: 'home', tags: []});
        expect(digestFormFrom(digest({tags: ['news']}), 'UTC')).toMatchObject({scope: 'tags', tags: ['news']});
    });

    test('the summary is off while the AI provider is not set up', () => {
        expect(digestFormFrom(digest({ai_summary: true}), 'UTC').aiSummary).toBe(true);
        expect(digestFormFrom(digest({ai_summary: true, ai_ready: false}), 'UTC').aiSummary).toBe(false);
    });
});

describe('digestPayload', () => {
    test('sends the home scope without tags', () => {
        const form = {...digestFormFrom(digest(), 'Europe/Berlin'), enabled: true, tags: ['news']};

        expect(digestPayload(form, digest())).toEqual({
            body: {enabled: true, frequency: 'daily', weekday: 1, hour: 7, timezone: 'Europe/Berlin', tags: [], ai_summary: false},
            error: '',
        });
    });

    test('sends the chosen tags in feed order', () => {
        const form = {...digestFormFrom(digest(), 'UTC'), scope: 'tags', tags: ['tech', 'news']};

        expect(digestPayload(form, digest()).body.tags).toEqual(['news', 'tech']);
    });

    test('the tag scope needs a tag', () => {
        const form = {...digestFormFrom(digest(), 'UTC'), scope: 'tags', tags: []};

        expect(digestPayload(form, digest())).toEqual({body: null, error: NO_TAGS_CHOSEN});
    });

    test('never asks for a summary without an AI provider', () => {
        const form = {...digestFormFrom(digest(), 'UTC'), aiSummary: true};

        expect(digestPayload(form, digest({ai_ready: false})).body.ai_summary).toBe(false);
        expect(digestPayload(form, digest()).body.ai_summary).toBe(true);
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
