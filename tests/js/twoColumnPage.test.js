import {readFileSync} from 'node:fs';
import {describe, expect, test} from 'vitest';

const shell = readFileSync(new URL('../../resources/js/Parts/TwoColumnPage.vue', import.meta.url), 'utf8');

describe('two-column page shell', () => {
    test('contains desktop overflow so only the content pane scrolls', () => {
        expect(shell).toContain('md:flex h-full min-h-0 md:[contain:layout_paint]');
        expect(shell).toContain('md:overflow-auto md:h-full');
    });

    test.each(['Posts', 'Share', 'Newsletter', 'Settings', 'Admin'])('%s uses the shared shell', page => {
        const source = readFileSync(new URL(`../../resources/js/Pages/${page}.vue`, import.meta.url), 'utf8');
        expect(source).toContain('<TwoColumnPage');
        expect(source).not.toContain('md:flex h-full min-h-0');
    });
});
