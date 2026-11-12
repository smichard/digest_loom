import {readFileSync, readdirSync, statSync} from 'node:fs';
import {join, relative} from 'node:path';
import {describe, expect, test} from 'vitest';
import {root} from './support/tokens.js';

const palette = 'slate|gray|zinc|neutral|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose';
const colour = new RegExp(
    [
        // hex colours, not an anchor such as "#feed"
        '(?<![\\w&])#(?:[0-9a-fA-F]{8}|[0-9a-fA-F]{6}|[0-9a-fA-F]{3})(?![\\w-])(?=[\\s;,)"\'`}\\]]|$)',
        'rgba?\\(', 'hsla?\\(', 'oklch\\(',
        // raw palette utilities such as dark:text-gray-500 or bg-blue-600/40
        `(?<![\\w-])(?:[a-z0-9-]+:)*-?(?:bg|text|border|ring|outline|fill|stroke|from|via|to|divide|placeholder|accent|caret|decoration|shadow)-(?:${palette})-\\d{2,3}(?![\\w-])`,
    ].join('|'),
    'g',
);

// Token sources define colours; they are the one place raw values belong. Mail templates need literal
// colours because email clients do not support CSS variables, and the theme-color meta tag of the shell
// head takes a literal.
const allowed = ['resources/css/digest-loom-tokens.css', 'resources/views/app.blade.php', ...[
    'confirm-email-change', 'digest', 'layout', 'newsletter-confirmation', 'newsletter',
].map(name => `resources/views/mail/${name}.blade.php`)];

// Screens not yet moved to the semantic tokens, each phase of digest-loom-ui-redesign removes entries.
// This list must only shrink: a listed file without raw colours fails, so remove it.
const notMigrated = {
    'resources/js/Pages/Admin.vue': true,
    'resources/js/Pages/EmailLink.vue': true,
    'resources/js/Pages/Error.vue': true,
    'resources/js/Pages/Login.vue': true,
    'resources/js/Pages/Newsletter.vue': true,
    'resources/js/Pages/NewsletterEdition.vue': true,
    'resources/js/Pages/PlanRequired.vue': true,
    'resources/js/Pages/Posts.vue': true,
    'resources/js/Pages/Settings.vue': true,
    'resources/js/Pages/Share.vue': true,
    'resources/js/Parts/Feed.vue': true,
    'resources/js/Parts/FlipTile.vue': true,
    'resources/js/Parts/FlipView.vue': true,
    'resources/js/Parts/FormatSelector.vue': true,
    'resources/js/Parts/InlineConfirm.vue': true,
    'resources/js/Parts/McpBlock.vue': true,
    'resources/js/Parts/NewsletterSettings.vue': true,
    'resources/js/Parts/Notice.vue': true,
    'resources/js/Parts/Pager.vue': true,
    'resources/js/Parts/Post.vue': true,
    'resources/js/Parts/ShareButton.vue': true,
    'resources/js/Parts/SortableItem.vue': true,
    'resources/js/Parts/SortableItems.vue': true,
    'resources/js/Parts/StarButton.vue': true,
    'resources/js/Parts/TagSelect.vue': true,
    'resources/js/Parts/TagsHint.vue': true,
    'resources/js/Parts/TwoColumnPage.vue': true,
    'resources/views/billing/pay.blade.php': true,
    'resources/views/errors/minimal.blade.php': true,
    'resources/views/newsletter/archive.blade.php': true,
    'resources/views/newsletter/edition.blade.php': true,
    'resources/views/newsletter/layout.blade.php': true,
    'resources/views/newsletter/signup.blade.php': true,
};

function files(dir) {
    return readdirSync(dir).flatMap(name => {
        const path = join(dir, name);
        if (statSync(path).isDirectory()) return files(path);
        return /\.(vue|js|css|php)$/.test(name) ? [relative(root, path)] : [];
    });
}

const scanned = ['resources/js', 'resources/views', 'resources/css'].flatMap(dir => files(join(root, dir)));
const found = Object.fromEntries(
    scanned.filter(f => !allowed.includes(f)).map(f => [f, [...readFileSync(join(root, f), 'utf8').matchAll(colour)].map(m => m[0])]),
);

describe('no hardcoded colours', () => {
    test('migrated files use tokens only', () => {
        const offenders = Object.entries(found).filter(([f, hits]) => hits.length && !(f in notMigrated));
        expect(Object.fromEntries(offenders.map(([f, hits]) => [f, [...new Set(hits)].slice(0, 5)]))).toEqual({});
    });

    test('the not-yet-migrated list has no stale entries', () => {
        expect(Object.keys(notMigrated).filter(f => !(found[f]?.length))).toEqual([]);
    });

    test('the detector recognises a hex colour, a palette step and a token', () => {
        expect('class="bg-white dark:text-gray-500"'.match(colour)).toEqual(['dark:text-gray-500']);
        expect('color: #1a2b3c;'.match(colour)).toEqual(['#1a2b3c']);
        expect('<a href="#feed">'.match(colour)).toBeNull();
        expect('class="bg-surface text-ink border-line"'.match(colour)).toBeNull();
    });
});
