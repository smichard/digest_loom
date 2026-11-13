import {readFileSync} from 'node:fs';
import {join} from 'node:path';
import {describe, expect, test} from 'vitest';
import {root} from './support/tokens.js';

const read = file => readFileSync(join(root, file), 'utf8');

describe('share entry buttons keep one width', () => {
    const page = read('resources/js/Pages/Share.vue');
    const buttons = page.match(/<button\b[^>]*?class="ui-button[^"]*"[^>]*>/gs) ?? [];

    test('the network, newsletter and remove buttons share one width class', () => {
        const fixed = buttons.filter(tag => /\bui-button-fixed\b/.test(tag));
        expect(fixed).toHaveLength(3);
        expect(fixed.some(tag => tag.includes('networkButton(post, network).disabled'))).toBe(true);
        expect(fixed.some(tag => tag.includes('newsletterButton(post).disabled'))).toBe(true);
        expect(fixed.some(tag => tag.includes('remove(post)'))).toBe(true);
    });

    test('the width is fixed, not a minimum, and long labels are cut off', () => {
        const css = read('resources/css/app.css');
        const rule = /\.ui-button-fixed\s*\{([^}]*)\}/.exec(css);
        expect(rule).not.toBeNull();
        expect(rule[1]).toMatch(/\bw-56\b/);
        expect(rule[1]).not.toMatch(/min-w/);
        expect(page.match(/<span class="truncate">/g)).toHaveLength(3);
    });

    test('the generate button replaces the inline Generate box', () => {
        expect(page).not.toContain('>Generate</button>');
        expect(page).toContain('textPlaceholder(post, network)');
    });
});
