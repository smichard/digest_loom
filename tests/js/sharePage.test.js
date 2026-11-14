// @vitest-environment jsdom
import {afterEach, describe, expect, test, vi} from 'vitest';
import {flushPromises, mount} from '@vue/test-utils';

const {reload} = vi.hoisted(() => ({reload: vi.fn()}));
vi.mock('@inertiajs/vue3', () => ({router: {reload}}));

const {requests, requestJson} = vi.hoisted(() => {
    const requests = [];
    const requestJson = vi.fn(async (method, path, body) => {
        requests.push({method, path, body});
        return {ok: true, data: {}};
    });
    return {requests, requestJson};
});
vi.mock('../../resources/js/http', () => ({requestJson}));

import Share from '../../resources/js/Pages/Share.vue';

const Link = {props: ['href'], template: '<a :href="href"><slot/></a>'};
const global = {
    components: {Link},
    stubs: {
        AppShell: {props: ['current', 'title'], template: '<div><slot name="sidebar"/><slot/></div>'},
        Post: true,
        StateMessage: {template: '<p><slot/></p>'},
    },
};

const props = {
    posts: [],
    networks: [{value: 'linkedin', label: 'LinkedIn'}],
    plan_required: null,
};

const mounted = [];
function page(overrides = {}) {
    const wrapper = mount(Share, {props: {...props, ...overrides}, global});
    mounted.push(wrapper);
    return wrapper;
}

afterEach(() => {
    mounted.splice(0).forEach(wrapper => wrapper.unmount());
    requests.splice(0);
    requestJson.mockClear();
    reload.mockClear();
});

describe('adding a link on the share page', () => {
    test('the Add link button sits on the heading line and opens the form', async () => {
        const wrapper = page();

        const heading = wrapper.find('h2');
        expect(heading.text()).toBe('Share List');
        const button = heading.element.parentElement.querySelector('button');
        expect(button.textContent).toContain('Add link');
        expect(wrapper.find('form').exists()).toBe(false);

        await wrapper.findAll('button').find(button => button.text().includes('Add link')).trigger('click');

        expect(wrapper.find('form input#share-link-url').exists()).toBe(true);
        expect(wrapper.find('form').text()).toContain('Cancel');
    });

    test('no Add link button on a plan without the share list', () => {
        const wrapper = page({plan_required: 'The share list is part of Pro.'});

        expect(wrapper.text()).not.toContain('Add link');
        expect(wrapper.find('form').exists()).toBe(false);
    });

    test('submitting posts the URL and reloads the list', async () => {
        const wrapper = page();
        await wrapper.find('button').trigger('click');
        await wrapper.find('#share-link-url').setValue('https://example.com/article');

        await wrapper.find('form').trigger('submit');
        await flushPromises();

        expect(requests).toEqual([{method: 'POST', path: 'share/links', body: {url: 'https://example.com/article'}}]);
        expect(reload).toHaveBeenCalledWith({only: ['posts', 'generations']});
        expect(wrapper.find('form').exists()).toBe(false);
    });

    test('an error from the server is shown next to the field and the form stays open', async () => {
        requestJson.mockResolvedValueOnce({ok: false, data: {errors: {url: ['Already in the share list.']}}});
        const wrapper = page();
        await wrapper.find('button').trigger('click');
        await wrapper.find('#share-link-url').setValue('https://example.com/article');

        await wrapper.find('form').trigger('submit');
        await flushPromises();

        expect(wrapper.find('#share-link-error').text()).toBe('Already in the share list.');
        expect(wrapper.find('#share-link-url').attributes('aria-invalid')).toBe('true');
        expect(wrapper.find('#share-link-url').element.value).toBe('https://example.com/article');
        expect(reload).not.toHaveBeenCalled();
    });

    test('Cancel closes the form and clears the field', async () => {
        const wrapper = page();
        await wrapper.find('button').trigger('click');
        await wrapper.find('#share-link-url').setValue('https://example.com/article');

        const cancel = wrapper.findAll('form button').find(button => button.text() === 'Cancel');
        await cancel.trigger('click');

        expect(wrapper.find('form').exists()).toBe(false);
        await wrapper.find('button').trigger('click');
        expect(wrapper.find('#share-link-url').element.value).toBe('');
    });
});
