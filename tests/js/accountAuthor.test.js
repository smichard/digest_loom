// @vitest-environment jsdom
import {afterEach, describe, expect, test, vi} from 'vitest';
import {flushPromises, mount} from '@vue/test-utils';

const requests = [];
let jsonResult = {ok: true, data: {author_name: 'Jane Doe', author_linkedin: '', author_picture: null}};
let formResult = {ok: true, data: {author_name: '', author_linkedin: '', author_picture: 'https://news.example/storage/author-pictures/1/abc-256.jpg'}};
vi.mock('../../resources/js/http', () => ({
    requestJson: vi.fn(async (method, url, body) => {
        requests.push({method, url, body});
        return jsonResult;
    }),
    requestForm: vi.fn(async (method, url, body) => {
        requests.push({method, url, file: body.get('picture')?.name});
        return formResult;
    }),
}));

import AccountAuthor from '../../resources/js/Parts/AccountAuthor.vue';

const author = {author_name: '', author_linkedin: '', author_picture: null};
const mounted = [];
const section = (props = {}) => {
    const wrapper = mount(AccountAuthor, {props: {author, ...props}});
    mounted.push(wrapper);
    return wrapper;
};
const upload = async wrapper => {
    const input = wrapper.find('input[type="file"]');
    Object.defineProperty(input.element, 'files', {value: [new File(['x'], 'me.png', {type: 'image/png'})]});
    await input.trigger('change');
    await flushPromises();
};

afterEach(() => {
    mounted.splice(0).forEach(wrapper => wrapper.unmount());
    requests.length = 0;
    jsonResult = {ok: true, data: {author_name: 'Jane Doe', author_linkedin: '', author_picture: null}};
});

describe('author details in the account menu', () => {
    test('name, picture and LinkedIn, in that order', () => {
        const text = section().text();

        expect(text.indexOf('Your name')).toBeGreaterThan(-1);
        expect(text.indexOf('Your name')).toBeLessThan(text.indexOf('Profile picture'));
        expect(text.indexOf('Profile picture')).toBeLessThan(text.indexOf('LinkedIn profile'));
    });

    test('Save sends name and LinkedIn and reports it', async () => {
        const wrapper = section();
        await wrapper.find('input[type="text"]').setValue(' Jane Doe ');
        await wrapper.find('input[type="url"]').setValue('https://www.linkedin.com/in/jane-doe');

        await wrapper.find('form').trigger('submit');
        await flushPromises();

        expect(requests).toEqual([{method: 'PUT', url: 'settings/account/author', body: {author_name: ' Jane Doe ', author_linkedin: 'https://www.linkedin.com/in/jane-doe'}}]);
        expect(wrapper.find('[role="status"]:not(:empty)').text()).toBe('Saved.');
        expect(wrapper.find('input[type="text"]').element.value).toBe('Jane Doe');
    });

    test('a refusal shows its message', async () => {
        jsonResult = {ok: false, data: {errors: {author_linkedin: ['Enter your LinkedIn profile address, like https://www.linkedin.com/in/your-name.']}}};
        const wrapper = section();

        await wrapper.find('form').trigger('submit');
        await flushPromises();

        expect(wrapper.text()).toContain('Enter your LinkedIn profile address');
    });

    test('an upload shows the picture with Replace and Remove', async () => {
        const wrapper = section();

        await upload(wrapper);

        expect(requests).toEqual([{method: 'POST', url: 'settings/account/author-picture', file: 'me.png'}]);
        expect(wrapper.find('img').attributes('src')).toContain('author-pictures/1/abc-256.jpg');
        expect(wrapper.text()).toContain('Replace');
        expect(wrapper.text()).toContain('Remove');
    });

    test('Remove deletes the picture', async () => {
        jsonResult = {ok: true, data: {author_name: '', author_linkedin: '', author_picture: null}};
        const wrapper = section({author: {...author, author_picture: 'https://news.example/storage/p-256.jpg'}});

        await wrapper.findAll('button').find(button => button.text() === 'Remove').trigger('click');
        await flushPromises();

        expect(requests).toEqual([{method: 'DELETE', url: 'settings/account/author-picture', body: undefined}]);
        expect(wrapper.find('img').exists()).toBe(false);
    });

    test('a refused picture shows the message', async () => {
        formResult = {ok: false, data: {errors: {picture: ['The picture must be at least 200 pixels wide and high.']}}};
        const wrapper = section();

        await upload(wrapper);

        expect(wrapper.text()).toContain('The picture must be at least 200 pixels wide and high.');
        expect(wrapper.find('img').exists()).toBe(false);
    });
});
