// @vitest-environment jsdom
import {afterEach, describe, expect, test, vi} from 'vitest';
import {mount} from '@vue/test-utils';

vi.mock('@inertiajs/vue3', () => ({router: {visit: vi.fn()}}));

import PostsToolbar from '../../resources/js/Parts/PostsToolbar.vue';

// The application registers the link component globally; here it is a plain anchor.
const Link = {props: ['href'], template: '<a :href="href"><slot/></a>'};
const mounted = [];

function toolbar(props = {}) {
    const wrapper = mount(PostsToolbar, {
        props: {format: 'list', ...props},
        global: {components: {Link}, stubs: {FormatSelector: true}},
    });
    mounted.push(wrapper);

    return wrapper;
}

function backLink(wrapper) {
    return wrapper.findAll('a').find(link => link.text().includes('« Back'));
}

afterEach(() => mounted.splice(0).forEach(wrapper => wrapper.unmount()));

describe('PostsToolbar', () => {
    test('shows no back link for the time filter alone or the starred view', () => {
        expect(backLink(toolbar({since: '24h'}))).toBeUndefined();
        expect(backLink(toolbar({starred: true}))).toBeUndefined();
    });

    test('shows the back link for search, tags, feeds and later pages', () => {
        expect(backLink(toolbar({search: 'quasar'}))).toBeDefined();
        expect(backLink(toolbar({tag: 'Ecosystem'}))).toBeDefined();
        expect(backLink(toolbar({feed: 'https://example.com/feed.xml'}))).toBeDefined();
        expect(backLink(toolbar({page: 2}))).toBeDefined();
    });

    test('shows the back link on a tag page with a time filter', () => {
        expect(backLink(toolbar({tag: 'Ecosystem', since: '7d'}))).toBeDefined();
    });
});
