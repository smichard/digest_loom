// @vitest-environment jsdom
import {afterEach, describe, expect, test, vi} from 'vitest';
import {flushPromises, mount} from '@vue/test-utils';

const requests = [];
let jsonResult = {ok: true, data: {}};
vi.mock('../../resources/js/http', () => ({
    requestJson: vi.fn(async (method, url, body) => {
        requests.push({method, url, body});
        return jsonResult;
    }),
    requestForm: vi.fn(),
}));
vi.mock('../../resources/js/newsletter.js', async importOriginal => ({...(await importOriginal()), copyText: vi.fn(async () => true)}));

import FavoritesSettings from '../../resources/js/Parts/FavoritesSettings.vue';
import Settings from '../../resources/js/Pages/Settings.vue';

const Link = {props: ['href'], template: '<a :href="href"><slot/></a>'};
const favorites = {
    available: true, upgrade: null, is_public: false, feed_public: false, layout: 'list', layouts: ['list', 'cards', 'two-column', 'grid'],
    page_url: null, feed_url: null, personal_feed_url: 'https://news.example/favorites?token=abc',
};
const mounted = [];
const menu = (props = {}) => {
    const wrapper = mount(FavoritesSettings, {props: {favorites: {...favorites, ...props}}, global: {components: {Link}}, attachTo: document.body});
    mounted.push(wrapper);
    return wrapper;
};
const switches = wrapper => wrapper.findAll('input.ui-switch');

afterEach(() => {
    mounted.splice(0).forEach(wrapper => wrapper.unmount());
    requests.length = 0;
    jsonResult = {ok: true, data: {}};
});

describe('Favorites menu', () => {
    test('page switch, four layouts, feed switch and the personal feed, in this order', () => {
        const wrapper = menu();
        const html = wrapper.html();

        expect(switches(wrapper)).toHaveLength(2);
        expect(wrapper.findAll('fieldset label').map(label => label.text())).toEqual(['List', 'Cards', 'Two-column cards', 'Grid']);
        expect(wrapper.findAll('fieldset input').map(input => input.element.checked)).toEqual([true, false, false, false]);
        expect(html.indexOf('Publish the favorites page')).toBeLessThan(html.indexOf('<legend'));
        expect(html.indexOf('<legend')).toBeLessThan(html.indexOf('Publish the public RSS feed'));
        expect(html.indexOf('Publish the public RSS feed')).toBeLessThan(html.indexOf('Regenerate feed URL'));
        expect(wrapper.find('#feed-url').element.value).toBe('https://news.example/favorites?token=abc');
    });

    test('the feed switch works while the page is off', () => {
        const wrapper = menu();
        expect(switches(wrapper)[0].element.checked).toBe(false);
        expect(switches(wrapper)[1].element.disabled).toBe(false);
        expect(wrapper.text()).not.toContain('only available while the page is on');
    });

    test('a feed-only save shows the feed address and no page address', async () => {
        jsonResult = {ok: true, data: {page_url: null, feed_url: 'https://news.example/abc123def456/favorites.xml'}};
        const wrapper = menu();
        await switches(wrapper)[1].setValue(true);

        await wrapper.find('form').trigger('submit');
        await flushPromises();

        expect(requests[0].body).toEqual({is_public: false, feed_public: true, layout: 'list'});
        expect(wrapper.find('#favorites-feed-url').element.value).toBe('https://news.example/abc123def456/favorites.xml');
        expect(wrapper.find('#favorites-page-url').exists()).toBe(false);
        expect(wrapper.find('[data-open-page]').exists()).toBe(false);
    });

    test('the page address has an Open page link to the web page', () => {
        const wrapper = menu({is_public: true, page_url: 'https://news.example/abc123def456/favorites'});
        const open = wrapper.find('[data-open-page]');

        expect(open.text()).toBe('Open page');
        expect(open.attributes('href')).toBe('https://news.example/abc123def456/favorites');
        expect(open.attributes('target')).toBe('_blank');
        expect(open.attributes('rel')).toBe('noopener');
    });

    test('an address disappears after its switch is saved off', async () => {
        const wrapper = menu({is_public: true, feed_public: true, page_url: 'https://news.example/abc123def456/favorites', feed_url: 'https://news.example/abc123def456/favorites.xml'});
        jsonResult = {ok: true, data: {page_url: null, feed_url: 'https://news.example/abc123def456/favorites.xml'}};
        await switches(wrapper)[0].setValue(false);

        await wrapper.find('form').trigger('submit');
        await flushPromises();

        expect(wrapper.find('#favorites-page-url').exists()).toBe(false);
        expect(wrapper.find('#favorites-feed-url').exists()).toBe(true);
    });

    test('the texts name the page as a web page and the feeds as RSS feeds', () => {
        const text = menu().text();
        expect(text).toContain('public web page');
        expect(text).toContain('RSS feed of your starred articles for feed readers');
        expect(text).toContain('Personal starred posts RSS feed');
        expect(text).toContain('it is not a web page');
    });

    test('Grid is the fourth option, has its own icon and is saved as grid', async () => {
        const wrapper = menu();
        const icons = wrapper.findAll('fieldset svg');

        expect(icons).toHaveLength(4);
        expect(icons[3].html()).not.toBe(icons[2].html());
        await wrapper.findAll('fieldset input')[3].setValue();
        await wrapper.find('form').trigger('submit');
        await flushPromises();

        expect(requests[0].body.layout).toBe('grid');
    });

    test('save sends the switches and the layout and shows the address with a copy button', async () => {
        jsonResult = {ok: true, data: {page_url: 'https://news.example/abc123def456/favorites', feed_url: 'https://news.example/abc123def456/favorites.xml'}};
        const wrapper = menu();
        await switches(wrapper)[0].setValue(true);
        await switches(wrapper)[1].setValue(true);
        await wrapper.findAll('fieldset input')[2].setValue();

        await wrapper.find('form').trigger('submit');
        await flushPromises();

        expect(requests).toEqual([{method: 'PUT', url: 'settings/favorites', body: {is_public: true, feed_public: true, layout: 'two-column'}}]);
        expect(wrapper.text()).toContain('Saved.');
        expect(wrapper.find('#favorites-page-url').element.value).toBe('https://news.example/abc123def456/favorites');
        expect(wrapper.find('#favorites-feed-url').element.value).toBe('https://news.example/abc123def456/favorites.xml');
        await wrapper.findAll('button').find(button => button.text() === 'Copy').trigger('click');
        await flushPromises();
        expect(wrapper.text()).toContain('Copied.');
    });

    test('a refusal shows its message', async () => {
        jsonResult = {ok: false, data: {errors: {favorites_page: ['The favorites page is part of Pro.']}}};
        const wrapper = menu();

        await wrapper.find('form').trigger('submit');
        await flushPromises();

        expect(wrapper.text()).toContain('The favorites page is part of Pro.');
    });

    test('Starter gets the upgrade note and the personal feed, without switches or layouts', () => {
        const wrapper = menu({available: false, upgrade: 'The favorites page is part of Pro.'});

        expect(wrapper.find('[data-favorites-upgrade]').text()).toContain('The favorites page is part of Pro.');
        expect(wrapper.find('[data-favorites-upgrade] a').attributes('href')).toBe('settings/plan');
        expect(switches(wrapper)).toHaveLength(0);
        expect(wrapper.find('fieldset').exists()).toBe(false);
        expect(wrapper.find('#feed-url').exists()).toBe(true);
        expect(wrapper.text()).toContain('Regenerate feed URL');
    });

    test('regenerating shows the new personal URL', async () => {
        jsonResult = {ok: true, data: {feed_url: 'https://news.example/favorites?token=new'}};
        const wrapper = menu();

        await wrapper.findAll('button').find(button => button.text() === 'Regenerate feed URL').trigger('click');
        await flushPromises();

        expect(requests).toEqual([{method: 'POST', url: 'settings/account/feed-token', body: undefined}]);
        expect(wrapper.find('#feed-url').element.value).toBe('https://news.example/favorites?token=new');
        expect(wrapper.text()).toContain('The old one no longer works');
    });
});

describe('Settings page', () => {
    const general = {theme: 'system', default_dark_background: '#101B20', dark_background: null, autoplay_enabled: false, autoplay_seconds: 5};
    const settings = props => mount(Settings, {
        props: {section: 'favorites', favorites, general, autoplayIntervals: [5, 10], ai: {provider: 'openai', endpoint: '', model: '', fixed_endpoints: {}}, social: {networks: [], share_networks: [], mastodon_instance: '', system_prompts: {}}, ...props},
        global: {
            mocks: {$page: {props: {newsletter: true}}},
            components: {Link},
            stubs: {AppShell: {template: '<div><slot /></div>'}, SubNav: {props: ['items'], template: '<ul><li v-for="item in items" :key="item.key">{{ item.label }}</li></ul>'}, StateMessage: true},
        },
    });

    test('the Favorites entry follows Newsletter and the menu is shown', () => {
        const wrapper = settings();
        mounted.push(wrapper);

        const labels = wrapper.findAll('li').map(item => item.text());
        expect(labels.indexOf('Favorites')).toBe(labels.indexOf('Newsletter') + 1);
        expect(wrapper.find('#feed-url').exists()).toBe(true);
    });

    test('the Account menu has no feed URL any more', () => {
        const wrapper = settings({
            section: 'account', favorites: null,
            account: {name: 'demo', method: 'Local account', email: null, email_verified: false, email_editable: false, email_managed_by: null, author: null, timezone: 'UTC', timezones: ['UTC']},
        });
        mounted.push(wrapper);

        expect(wrapper.find('#feed-url').exists()).toBe(false);
        expect(wrapper.text()).not.toContain('Regenerate feed URL');
        expect(wrapper.text()).toContain('Download my data');
    });
});
