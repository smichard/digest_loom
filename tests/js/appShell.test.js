// @vitest-environment jsdom
import {readFileSync} from 'node:fs';
import {dirname, join} from 'node:path';
import {fileURLToPath} from 'node:url';
import {afterEach, beforeEach, describe, expect, test, vi} from 'vitest';
import {mount} from '@vue/test-utils';
import {ref} from 'vue';

const pageProps = ref({sharing: true, newsletter: true});
vi.mock('@inertiajs/vue3', () => ({usePage: () => ({props: pageProps.value}), router: {visit: vi.fn()}}));

import AppNav from '../../resources/js/Parts/AppNav.vue';
import AppShell from '../../resources/js/Parts/AppShell.vue';
import {starred} from '../../resources/js/starred.js';
import {shared} from '../../resources/js/shared.js';

// The application registers the link component globally; here it is a plain anchor.
const Link = {props: ['href'], template: '<a :href="href"><slot/></a>'};
const global = {components: {Link}};
const mounted = [];
const nav = props => {
    const wrapper = mount(AppNav, {props, global});
    mounted.push(wrapper);
    return wrapper;
};
const labels = wrapper => wrapper.findAll('a').map(a => a.text());

beforeEach(() => {
    pageProps.value = {sharing: true, newsletter: true};
    starred.load(Array.from({length: 7}, (_, i) => `https://example.com/${i}`));
    shared.load(Array.from({length: 4}, (_, i) => `https://example.com/${i}`));
});
afterEach(() => mounted.splice(0).forEach(wrapper => wrapper.unmount()));

describe('AppNav', () => {
    test('lists the destinations with their counts', () => {
        expect(labels(nav({current: 'posts'}))).toEqual(['Posts', 'Starred - 7', 'Share List - 4', 'Newsletter', 'Settings']);
    });

    test('hides the share list and newsletter links when they are not offered', () => {
        pageProps.value = {sharing: false, newsletter: false};
        expect(labels(nav({}))).toEqual(['Posts', 'Starred - 7', 'Settings']);
    });

    test('keeps the addresses, including the share list link back to the starred view', () => {
        const wrapper = nav({shareHref: 'share?from=starred'});
        expect(wrapper.findAll('a').map(a => a.attributes('href'))).toEqual(['./', 'starred', 'share?from=starred', 'newsletter', 'settings']);
    });

    test('marks only the current destination', () => {
        const current = nav({current: 'starred'}).findAll('a').filter(a => a.attributes('aria-current'));
        expect(current.map(a => a.text())).toEqual(['Starred - 7']);
        expect(current[0].attributes('aria-current')).toBe('page');
    });

    test('shows the plain name until a page has sent the list', () => {
        vi.spyOn(starred, 'known').mockReturnValue(false);
        expect(labels(nav({}))).toContain('Starred');
        vi.restoreAllMocks();
    });

    test('is a labelled navigation landmark and its icons are hidden from assistive technology', () => {
        const wrapper = nav({});
        expect(wrapper.find('nav').attributes('aria-label')).toBe('Main');
        wrapper.findAll('svg').forEach(svg => expect(svg.attributes('aria-hidden')).toBe('true'));
    });
});

describe('AppShell', () => {
    const shell = (props = {}, slots = {}) => {
        const wrapper = mount(AppShell, {props, slots, global: {...global, stubs: {BrandLogo: true}}});
        mounted.push(wrapper);
        return wrapper;
    };

    test('has a skip link, navigation, banner and main landmarks in focus order', () => {
        const wrapper = shell({title: 'Settings'}, {default: '<p>content</p>'});
        const skip = wrapper.find('a[href="#main-content"]');
        expect(skip.text()).toBe('Skip to content');
        expect(wrapper.find('main#main-content').exists()).toBe(true);
        expect(wrapper.find('header').exists()).toBe(true);
        expect(wrapper.find('nav[aria-label="Main"]').exists()).toBe(true);
        const html = wrapper.html();
        expect(html.indexOf('Skip to content')).toBeLessThan(html.indexOf('aria-label="Main"'));
        expect(html.indexOf('aria-label="Main"')).toBeLessThan(html.indexOf('<header'));
        expect(html.indexOf('<header')).toBeLessThan(html.indexOf('<main'));
    });

    test('shows the page title when there is no toolbar and the toolbar when there is one', () => {
        expect(shell({title: 'Share List'}).find('header').text()).toBe('Share List');
        const withToolbar = shell({title: 'Ignored'}, {toolbar: '<div id="toolbar">tools</div>'});
        expect(withToolbar.find('header #toolbar').exists()).toBe(true);
        expect(withToolbar.find('header').text()).not.toContain('Ignored');
    });

    test('renders the page lists in the sidebar and the content in main', () => {
        const wrapper = shell({}, {sidebar: '<p id="lists">lists</p>', default: '<p id="body">body</p>'});
        expect(wrapper.find('aside #lists').exists()).toBe(true);
        expect(wrapper.find('main #body').exists()).toBe(true);
    });

    test('lets only the content region scroll at desktop width', () => {
        const wrapper = shell();
        expect(wrapper.classes()).toEqual(expect.arrayContaining(['md:flex', 'h-full', 'min-h-0']));
        expect(wrapper.classes().join(' ')).toContain('md:[contain:layout_paint]');
        expect(wrapper.find('main').classes()).toContain('md:overflow-auto');
        expect(wrapper.find('aside').classes()).toContain('md:overflow-auto');
    });

    test('hides the chrome while the flip view is shown', () => {
        const wrapper = shell({columnsVisible: false});
        expect(wrapper.find('aside').isVisible()).toBe(false);
        expect(wrapper.find('main').isVisible()).toBe(false);
    });

    test('collapses the lists behind a button below md', async () => {
        const wrapper = shell({collapsible: true});
        const button = wrapper.find('button[aria-controls="shell-menu"]');
        expect(button.attributes('aria-expanded')).toBe('false');
        expect(wrapper.find('#shell-menu').classes()).toContain('hidden');
        await button.trigger('click');
        expect(button.attributes('aria-expanded')).toBe('true');
        expect(wrapper.find('#shell-menu').classes()).not.toContain('hidden');
    });
});

describe('pages on the shell', () => {
    test.each(['Posts', 'Share', 'Newsletter', 'Settings', 'Admin'])('%s uses AppShell', page => {
        const source = readFileSync(join(dirname(fileURLToPath(import.meta.url)), `../../resources/js/Pages/${page}.vue`), 'utf8');
        expect(source).toContain('<AppShell');
        expect(source).not.toContain('TwoColumnPage');
    });
});
