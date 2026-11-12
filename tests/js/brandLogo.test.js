// @vitest-environment jsdom
import {readFileSync, readdirSync} from 'node:fs';
import {dirname, join} from 'node:path';
import {fileURLToPath} from 'node:url';
import {describe, expect, test} from 'vitest';
import {mount} from '@vue/test-utils';

import BrandLogo from '../../resources/js/Parts/BrandLogo.vue';

const root = join(dirname(fileURLToPath(import.meta.url)), '../..');
const kit = join(root, 'digest_loom_brand_assets');
const read = (base, path) => readFileSync(join(base, path));

// The kit folder is a working copy; the shipped files must equal it byte for byte.
const shipped = [
    ...readdirSync(join(kit, 'logos')).map(f => [`logos/${f}`, `resources/images/brand/logos/${f}`]),
    ...readdirSync(join(kit, 'icons')).map(f => [`icons/${f}`, `public/icons/${f}`]),
    ...readdirSync(join(kit, 'social')).filter(f => f.endsWith('.png')).map(f => [`social/${f}`, `public/icons/${f}`]),
];

describe('brand files', () => {
    test.each(shipped)('%s is byte-identical to the kit', (kitPath, appPath) => {
        expect(read(root, appPath).equals(read(kit, kitPath))).toBe(true);
    });
});

describe('BrandLogo', () => {
    test.each(['horizontal', 'lockup', 'icon'])('%s shows the light image on light and the dark image on dark', variant => {
        const [light, dark] = mount(BrandLogo, {props: {variant}}).findAll('img');
        expect(light.classes()).toContain('dark:hidden');
        expect(dark.classes()).toEqual(expect.arrayContaining(['hidden', 'dark:block']));
        // Vite inlines small SVGs as data URLs, so the two files are told apart by content, not name.
        expect(light.attributes('src')).toMatch(/svg/);
        expect(dark.attributes('src')).toMatch(/svg/);
        expect(light.attributes('src')).not.toBe(dark.attributes('src'));
    });

    test('is announced once', () => {
        const [light, dark] = mount(BrandLogo).findAll('img');
        expect(light.attributes('alt')).toBe('Digest Loom');
        expect(dark.attributes('aria-hidden')).toBe('true');
    });
});
