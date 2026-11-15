// @vitest-environment jsdom
import {afterEach, describe, expect, test, vi} from 'vitest';
import {flushPromises, mount} from '@vue/test-utils';

const copied = [];
vi.mock('../../resources/js/newsletter.js', async importOriginal => ({
    ...(await importOriginal()),
    copyText: vi.fn(async text => {
        copied.push(text);
        return true;
    }),
}));

import NewsletterSettings from '../../resources/js/Parts/NewsletterSettings.vue';

const profile = {
    name: 'Running On Clouds',
    public_id: 'k3x9m2q7wz4a',
    introduction: '',
    archive_public: true,
    archive_layout: 'list',
    header_image: null,
};
const menu = (overrides = {}) => ({
    profile: {...profile, ...overrides},
    addresses: {from_domain: 'news.example', from_address: 'hello@news.example', archive_base: 'https://news.example/newsletter/'},
    design: {},
    design_limits: {},
    recipients: [],
    max_recipients: 100,
});
const address = 'https://news.example/newsletter/k3x9m2q7wz4a/running-on-clouds';
const mounted = [];
const settings = (overrides = {}) => {
    const wrapper = mount(NewsletterSettings, {props: {menu: menu(overrides)}, global: {stubs: {NewsletterDesign: true}}});
    mounted.push(wrapper);
    return wrapper;
};

afterEach(() => {
    mounted.splice(0).forEach(wrapper => wrapper.unmount());
    copied.splice(0);
});

describe('Newsletter menu public address', () => {
    test('is a read-only field with Copy and an Open page link in a new tab', () => {
        const wrapper = settings();
        const field = wrapper.find('#newsletter-archive-url');

        expect(field.element.value).toBe(address);
        expect(field.attributes('readonly')).toBeDefined();
        expect(wrapper.findAll('button').map(button => button.text())).toContain('Copy');

        const open = wrapper.findAll('a').find(link => link.text() === 'Open page');
        expect(open.attributes('href')).toBe(address);
        expect(open.attributes('target')).toBe('_blank');
        expect(open.attributes('rel')).toBe('noopener');
    });

    test('Copy copies the address and says so', async () => {
        const wrapper = settings();
        await wrapper.findAll('button').find(button => button.text() === 'Copy').trigger('click');
        await flushPromises();

        expect(copied).toEqual([address]);
        expect(wrapper.text()).toContain('Copied.');
    });

    test('the row is hidden while the public page is off', () => {
        const wrapper = settings({archive_public: false});

        expect(wrapper.find('#newsletter-archive-url').exists()).toBe(false);
        expect(wrapper.text()).not.toContain('Open page');
    });
});
