import {readFileSync} from 'node:fs';
import {join} from 'node:path';
import {describe, expect, test} from 'vitest';
import {root} from './support/tokens.js';

// Every on/off setting on the settings page and its sections uses the shared toggle, never a plain checkbox.
const settings = [
    'resources/js/Pages/Settings.vue',
    'resources/js/Parts/McpBlock.vue',
    'resources/js/Parts/NewsletterSettings.vue',
];

// The opening tag of each input in a template, so a class anywhere in the tag counts.
function inputs(source) {
    return [...source.matchAll(/<input\b[^>]*>/g)].map(match => match[0]);
}

function checkboxes(source) {
    return inputs(source).filter(tag => /\btype="checkbox"/.test(tag));
}

const read = file => readFileSync(join(root, file), 'utf8');

describe('settings checkboxes are toggle switches', () => {
    test.each(settings)('%s has no plain checkbox', file => {
        const plain = checkboxes(read(file)).filter(tag => !/\bui-switch\b/.test(tag));
        expect(plain).toEqual([]);
    });

    test.each(settings)('%s still has its settings', file => {
        expect(checkboxes(read(file)).length).toBeGreaterThan(0);
    });

    test('the Social Networks menu has the generate-on-add switch below the networks and sends it', () => {
        const source = read('resources/js/Pages/Settings.vue');
        const networks = source.indexOf('v-model="socialForm.networks"');
        const toggle = inputs(source).find(tag => tag.includes('v-model="socialForm.generateOnAdd"'));
        expect(toggle).toMatch(/\bui-switch\b/);
        const toggleAt = source.indexOf('v-model="socialForm.generateOnAdd"');
        expect(toggleAt).toBeGreaterThan(networks);
        // The toggle sits under its own "AI-assisted draft" heading, below the network list
        const heading = source.search(/<h3[^>]*>\s*AI-assisted draft\s*<\/h3>/);
        expect(heading).toBeGreaterThan(networks);
        expect(heading).toBeLessThan(toggleAt);
        expect(source).toContain('Generate texts when a post is added');
        expect(source).toContain('generate_on_add: this.socialForm.generateOnAdd');
    });

    test('the detector tells a switch from a plain checkbox', () => {
        expect(checkboxes('<input type="checkbox" v-model="a">')).toHaveLength(1);
        expect(checkboxes('<input type="checkbox" class="ui-switch" v-model="a">')).toHaveLength(1);
        expect(checkboxes('<input type="text" class="ui-switch">')).toEqual([]);
        // A checkbox whose tag carries the class on another line is still a switch
        expect(checkboxes('<input\n  type="checkbox"\n  class="ui-switch">')).toHaveLength(1);
    });

    test('the shared style has the knob on the left when off and on the right when on', () => {
        const css = readFileSync(join(root, 'resources/css/app.css'), 'utf8');
        const rule = selector => new RegExp(`${selector.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}\\s*\\{([^}]*)\\}`).exec(css);
        expect(rule('.ui-switch')).not.toBeNull();
        expect(rule('.ui-switch::before')).not.toBeNull();
        expect(rule('.ui-switch::before')[1]).toContain('left-0.5');
        expect(rule('.ui-switch:checked::before')[1]).toContain('translate-x-4');
        expect(rule('.ui-switch:disabled')[1]).toContain('opacity-50');
    });
});
