// @vitest-environment jsdom
import {afterEach, describe, expect, test, vi} from 'vitest';
import {flushPromises, mount} from '@vue/test-utils';
import {router} from '@inertiajs/vue3';

vi.mock('@inertiajs/vue3', () => ({router: {reload: vi.fn()}}));
const requests = [];
let formResult = {ok: true, data: {}};
vi.mock('../../resources/js/http', () => ({
    requestJson: vi.fn(async (method, url, body) => {
        requests.push({method, url, body});
        return {ok: true, data: {}};
    }),
    requestForm: vi.fn(async (method, url, body) => {
        requests.push({method, url, number: body.get('number'), file: body.get('image')?.name});
        return formResult;
    }),
}));
vi.mock('@dnd-kit/vue', () => ({DragDropProvider: {template: '<div><slot /></div>'}}));
vi.mock('@dnd-kit/vue/sortable', () => ({isSortable: () => false, useSortable: () => ({isDragging: {value: false}})}));

import Newsletter from '../../resources/js/Pages/Newsletter.vue';

const Link = {props: ['href'], template: '<a :href="href"><slot/></a>'};
const global = {components: {Link}, stubs: {AppShell: {template: '<div><slot name="sidebar"/><slot/></div>'}}};

const props = {
    edition: {number: 1, subject: 'Weekly #1', free_text: 'Words', items: []},
    past: [],
    send: {named: true, recipients: 1, email_verified: true},
    archive_public: false,
    public_url: null,
};
const mounted = [];
const page = (extra = {}) => {
    const wrapper = mount(Newsletter, {props: {...props, ...extra}, global});
    mounted.push(wrapper);
    return wrapper;
};

afterEach(() => {
    mounted.splice(0).forEach(wrapper => wrapper.unmount());
    requests.length = 0;
    formResult = {ok: true, data: {}};
    router.reload.mockClear();
});

describe('newsletter page and the design', () => {
    test('no template choice; the text is the design\'s body text', () => {
        const wrapper = page();

        expect(wrapper.find('select').exists()).toBe(false);
        expect(wrapper.text()).not.toContain('Template');
        expect(wrapper.find('label[for="newsletter-free-text"]').text()).toContain('the body text of the design');
        expect(wrapper.find('[data-body-off]').exists()).toBe(false);
    });

    test('a note when the design leaves the body text out', () => {
        const wrapper = page({body_shown: false});

        expect(wrapper.find('[data-body-off]').text()).toContain('not part of the mail');
        expect(wrapper.find('textarea').element.value).toBe('Words');
    });
});

describe('header image', () => {
    const section = wrapper => wrapper.find('[data-edition-image]');
    const upload = async wrapper => {
        const input = section(wrapper).find('input[type="file"]');
        Object.defineProperty(input.element, 'files', {value: [new File(['x'], 'big.png', {type: 'image/png'})]});
        await input.trigger('change');
        await flushPromises();
    };

    test('shown only while the design has the Header image block on', () => {
        expect(section(page()).exists()).toBe(false);
        expect(section(page({image_shown: false})).exists()).toBe(false);

        const wrapper = page({image_shown: true});
        expect(section(wrapper).text()).toContain('Header Image');
        expect(section(wrapper).text()).toContain('1200 × 400 pixels');
        expect(section(wrapper).text()).toContain('Upload image');
        expect(section(wrapper).find('img').exists()).toBe(false);
        // Below the text field
        const text = wrapper.find('#newsletter-free-text').element;
        expect(text.compareDocumentPosition(section(wrapper).element) & Node.DOCUMENT_POSITION_FOLLOWING).toBeTruthy();
    });

    test('a stored image shows with Replace and Remove', () => {
        const wrapper = page({image_shown: true, edition: {...props.edition, image: 'https://news.example/storage/e-1200.jpg'}});

        expect(section(wrapper).find('img').attributes('src')).toBe('https://news.example/storage/e-1200.jpg');
        expect(section(wrapper).text()).toContain('Replace');
        expect(section(wrapper).find('button').text()).toBe('Remove');
    });

    test('an upload goes with the edition number and reloads the edition', async () => {
        const wrapper = page({image_shown: true});

        await upload(wrapper);

        expect(requests).toEqual([{method: 'POST', url: 'newsletter/image', number: '1', file: 'big.png'}]);
        expect(section(wrapper).find('[role="status"]').text()).toBe('Image saved.');
        expect(router.reload).toHaveBeenCalledWith({only: ['edition']});
    });

    test('a refused upload shows the message and reloads nothing', async () => {
        formResult = {ok: false, data: {errors: {image: ['The image must be at most 2 MB.']}}};
        const wrapper = page({image_shown: true});

        await upload(wrapper);

        expect(section(wrapper).find('[role="status"]').text()).toBe('The image must be at most 2 MB.');
        expect(router.reload).not.toHaveBeenCalled();
    });

    test('remove sends the edition number', async () => {
        const wrapper = page({image_shown: true, edition: {...props.edition, image: 'https://news.example/storage/e-1200.jpg'}});

        await section(wrapper).find('button').trigger('click');
        await flushPromises();

        expect(requests).toEqual([{method: 'DELETE', url: 'newsletter/image', body: {number: 1}}]);
        expect(section(wrapper).find('[role="status"]').text()).toBe('Image removed.');
        expect(router.reload).toHaveBeenCalledWith({only: ['edition']});
    });
});
