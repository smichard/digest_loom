// @vitest-environment jsdom
import {readFileSync} from 'node:fs';
import {describe, expect, test} from 'vitest';
import {importSummary, parseOpml} from '../../resources/js/opml.js';

function fixture(name) {
    // Relative to the project root: under jsdom, import.meta.url is not a file URL
    return readFileSync(`tests/js/fixtures/opml/${name}`, 'utf8');
}

function opml(body, head = '') {
    return `<?xml version="1.0" encoding="UTF-8"?><opml version="2.0" xmlns:rss="urn:digest-loom:opml:1"><head>${head}</head><body>${body}</body></opml>`;
}

function row(overrides) {
    return {title: '', tags: 'imported', url: '', site: '', color: '', hidden: false, ...overrides};
}

describe('parseOpml', () => {
    test('own tags win over folders and categories', () => {
        const result = parseOpml(opml('<outline text="Folder"><outline text="A" xmlUrl="https://a.example/feed" category="/cat" rss:tags="one,two"/></outline>'));

        expect(result.rows[0].tags).toBe('one, two');
    });

    test('reads exports made with the old urn:rss-reader namespace', () => {
        const old = opml('<outline text="A" xmlUrl="https://a.example/feed" htmlUrl="https://a.example" rss:tags="one" rss:color="#0078b9" rss:hidden="true"/>')
            .replace('urn:digest-loom:opml:1', 'urn:rss-reader:opml:1');

        expect(parseOpml(old).rows).toEqual([row({title: 'A', tags: 'one', url: 'https://a.example/feed', site: 'https://a.example', color: '#0078b9', hidden: true})]);
    });

    test('nested folders become tags from the outermost in, followed by categories', () => {
        const result = parseOpml(opml('<outline text="Tech"><outline title="AI Stuff"><outline text="A" xmlUrl="https://a.example/feed" category="/news,/topics/cloud/,misc"/></outline></outline>'));

        expect(result.rows[0].tags).toBe('Tech, AI-Stuff, news, cloud, misc');
    });

    test('whitespace becomes a hyphen, # is removed and duplicates are dropped', () => {
        const result = parseOpml(opml('<outline text="  Tech   News "><outline text="A" xmlUrl="https://a.example/feed" category="#Tech-News, /#go"/></outline>'));

        expect(result.rows[0].tags).toBe('Tech-News, go');
    });

    test('a feed without folder or category gets the tag imported', () => {
        expect(parseOpml(opml('<outline text="A" xmlUrl="https://a.example/feed"/>')).rows[0].tags).toBe('imported');
    });

    test('the title falls back from text to title to the host', () => {
        const result = parseOpml(opml('<outline text="Text" title="Title" xmlUrl="https://a.example/1"/><outline title="Title" xmlUrl="https://a.example/2"/><outline xmlUrl="https://blog.example.org/feed"/>'));

        expect(result.rows.map(row => row.title)).toEqual(['Text', 'Title', 'blog.example.org']);
    });

    test('duplicates and invalid URLs are skipped and counted', () => {
        const body = [
            '<outline text="Listed" xmlUrl="https://listed.example/feed"/>',
            '<outline text="New" xmlUrl=" https://new.example/feed "/>',
            '<outline text="Again" xmlUrl="https://new.example/feed"/>',
            '<outline text="Feed scheme" xmlUrl="feed://x.example/feed"/>',
            '<outline text="Script" xmlUrl="javascript:alert(1)"/>',
            '<outline text="Folder only"/>',
        ].join('');

        const result = parseOpml(opml(body), ['https://listed.example/feed']);

        expect(result).toMatchObject({opml: true, added: 1, duplicates: 2, invalid: 2});
        expect(result.rows).toEqual([row({title: 'New', url: 'https://new.example/feed'})]);
    });

    test('other readers\' htmlUrl is not used as picture origin', () => {
        expect(parseOpml(opml('<outline text="A" xmlUrl="https://a.example/feed" htmlUrl="https://a.example"/>')).rows[0].site).toBe('');
    });

    test.each([
        ['an HTML page', '<!DOCTYPE html><html><body><p>Hello</p></body></html>'],
        ['broken XML', '<opml version="2.0"><body><outline text="A"></body>'],
        ['another XML format', '<?xml version="1.0"?><rss version="2.0"><channel/></rss>'],
        ['an empty file', ''],
    ])('%s is not OPML', (name, text) => {
        expect(parseOpml(text)).toEqual({opml: false, rows: [], added: 0, duplicates: 0, invalid: 0});
    });
});

describe('files from other readers', () => {
    test('Feedly', () => {
        expect(parseOpml(fixture('feedly.opml')).rows).toEqual([
            row({title: 'Ars Technica', tags: 'Tech-News', url: 'https://feeds.arstechnica.com/arstechnica/index'}),
            row({title: 'The Verge', tags: 'Tech-News', url: 'https://www.theverge.com/rss/index.xml'}),
            row({title: 'Serious Eats', tags: 'Cooking', url: 'https://www.seriouseats.com/feeds/all'}),
        ]);
    });

    test('Inoreader', () => {
        expect(parseOpml(fixture('inoreader.opml')).rows).toEqual([
            row({title: 'LWN.net', tags: 'Open-Source', url: 'https://lwn.net/headlines/rss'}),
            row({title: 'Hacker News', url: 'https://hnrss.org/frontpage'}),
        ]);
    });

    test('NetNewsWire', () => {
        expect(parseOpml(fixture('netnewswire.opml')).rows).toEqual([
            row({title: 'Daring Fireball', url: 'https://daringfireball.net/feeds/json'}),
            row({title: 'Six Colors', tags: 'Apple', url: 'https://feedpress.me/sixcolors'}),
        ]);
    });

    test('Miniflux', () => {
        expect(parseOpml(fixture('miniflux.opml')).rows).toEqual([
            row({title: 'Kubernetes Blog', tags: 'All', url: 'https://kubernetes.io/feed.xml'}),
            row({title: 'selfh.st', tags: 'Self-Hosting', url: 'https://selfh.st/rss/'}),
        ]);
    });
});

describe('round trip', () => {
    // round-trip.opml is written by tests/Feature/OpmlExportTest.php from these rows
    test('an export imported into an empty list gives the original rows', () => {
        const result = parseOpml(fixture('round-trip.opml'));

        expect(result.rows).toEqual([
            {title: 'Tech & Science', tags: 'tech, science', url: 'https://example.com/tech.xml', site: 'https://example.com', color: '', hidden: false},
            {title: 'Daily News', tags: 'news', url: 'https://news.example.org/rss', site: '', color: '#0078b9', hidden: false},
            {title: 'Quiet Blog', tags: 'tech', url: 'https://blog.example.net/feed', site: '', color: '', hidden: true},
            {title: 'Podcasts', tags: 'audio, news', url: 'https://pod.example.com/feed.xml', site: 'https://pod.example.com', color: 'rebeccapurple', hidden: false},
        ]);
    });
});

describe('importSummary', () => {
    test.each([
        [{added: 8, duplicates: 3, invalid: 1}, 'Added 8 feeds. Skipped 3 already in your list and 1 invalid.'],
        [{added: 1, duplicates: 0, invalid: 0}, 'Added 1 feed.'],
        [{added: 0, duplicates: 2, invalid: 0}, 'Added 0 feeds. Skipped 2 already in your list.'],
        [{added: 5, duplicates: 0, invalid: 2}, 'Added 5 feeds. Skipped 2 invalid.'],
    ])('%o', (counts, text) => {
        expect(importSummary(counts)).toBe(text);
    });
});
