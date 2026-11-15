// @vitest-environment jsdom
import {describe, expect, test} from 'vitest';
import {mount} from '@vue/test-utils';
import Settings from '../../resources/js/Pages/Settings.vue';

// The whole order, most used first, with Admin last for administrators.
const ORDER = ['Feeds', 'Favorites', 'Digest', 'Social Networks', 'Newsletter', 'AI', 'Plan', 'General', 'Account'];

const digest = {digests: [], ai_ready: false, email_verified: true, max: 1, upgrade: null};

function mountMenu({section = 'general', withDigest = true, withNewsletter = true, billing = true, admin = false} = {}) {
    return mount(Settings, {
        props: {
            section,
            digest: withDigest ? digest : null,
            billing,
            admin,
            general: {theme: 'system', default_dark_background: '#101B20', dark_background: null, autoplay_enabled: false, autoplay_seconds: 5},
            autoplayIntervals: [5, 10],
            ai: {provider: 'openai', endpoint: '', model: '', fixed_endpoints: {}},
            social: {networks: [], share_networks: [], generate_on_add: false, mastodon_instance: '', system_prompts: {}, default_system_prompts: {}},
        },
        global: {
            mocks: {$page: {props: {newsletter: withNewsletter ? {slug: 'weekly'} : null}}},
            stubs: {
                AppShell: {props: ['title'], template: '<div><span id="page-title">{{ title }}</span><slot /></div>'},
                StateMessage: true,
                Link: {props: ['href'], template: '<a :href="href"><slot /></a>'},
                SubNav: {
                    props: ['label', 'items', 'current'],
                    template: '<nav><a v-for="item in items" :key="item.key" class="menu-item" :href="item.href">{{ item.label }}</a></nav>',
                },
            },
        },
    });
}

const labels = wrapper => wrapper.findAll('.menu-item').map(item => item.text());
const hrefs = wrapper => wrapper.findAll('.menu-item').map(item => item.attributes('href'));

describe('Settings menu order', () => {
    test('an administrator on an installation with every menu sees the fixed order, Admin last', () => {
        const wrapper = mountMenu({admin: true});

        expect(labels(wrapper)).toEqual([...ORDER, 'Admin']);
    });

    test('a non-administrator gets no Admin entry', () => {
        expect(labels(mountMenu())).toEqual(ORDER);
    });

    test('a menu the installation does not offer is left out without reordering the others', () => {
        expect(labels(mountMenu({withDigest: false}))).toEqual(ORDER.filter(label => label !== 'Digest'));
        expect(labels(mountMenu({withNewsletter: false}))).toEqual(ORDER.filter(label => label !== 'Newsletter'));
        expect(labels(mountMenu({billing: false}))).toEqual(ORDER.filter(label => label !== 'Plan'));
    });

    test('the menu URLs do not change and /settings still opens General', () => {
        const wrapper = mountMenu();

        expect(hrefs(wrapper)).toEqual([
            'settings/feeds', 'settings/favorites', 'settings/digest', 'settings/social',
            'settings/newsletter', 'settings/ai', 'settings/plan', 'settings', 'settings/account',
        ]);
        expect(hrefs(wrapper)[labels(wrapper).indexOf('General')]).toBe('settings');
        expect(labels(mountMenu({section: 'general'}))[0]).toBe('Feeds');
    });
});

describe('Social Networks menu name', () => {
    test('the menu, its page title and the menu item say Social Networks', () => {
        const wrapper = mountMenu({section: 'social'});

        expect(wrapper.find('#page-title').text()).toBe('Settings / Social Networks');
        expect(labels(wrapper)).toContain('Social Networks');
        expect(wrapper.text()).not.toContain('Social Media');
    });

    test('the section id and URL stay social', () => {
        const wrapper = mountMenu({section: 'social'});

        expect(hrefs(wrapper)[labels(wrapper).indexOf('Social Networks')]).toBe('settings/social');
    });
});
