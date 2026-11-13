// @vitest-environment jsdom
import {afterEach, describe, expect, test, vi} from 'vitest';
import {flushPromises, mount} from '@vue/test-utils';

// The drag library needs layout, which jsdom has not; the list's own move buttons take the same path as a drop.
vi.mock('@dnd-kit/vue', () => ({
    DragDropProvider: {name: 'DragDropProvider', emits: ['dragEnd'], template: '<div><slot /></div>'},
}));
vi.mock('@dnd-kit/vue/sortable', () => ({
    isSortable: source => Boolean(source?.sortable),
    useSortable: () => ({isDragging: {value: false}}),
}));

const requests = [];
vi.mock('../../resources/js/http', () => ({
    requestJson: vi.fn(async (method, url, body) => {
        requests.push({method, url, body: JSON.parse(JSON.stringify(body))});
        return {ok: true, data: {}};
    }),
    requestForm: vi.fn(async (method, url) => {
        requests.push({method, url});
        return {ok: false, data: {errors: {image: ['The image must be at most 2 MB.']}}};
    }),
}));

import NewsletterDesign from '../../resources/js/Parts/NewsletterDesign.vue';
import {blockRows, offBlocks, switchBlock} from '../../resources/js/newsletter.js';

const design = {template: 'list', blocks: ['title', 'body', 'links', 'footer'], tagline: '', closing: '', footer: 'Imprint', accent: '#2563eb', image: null};
const limits = {templates: ['list', 'cards', 'grid'], blocks: ['header_image', 'title', 'body', 'links', 'closing', 'footer'], max_text: 2000, image_max_bytes: 2097152, image_min_width: 400};

const mounted = [];
function editor(props = {}) {
    const wrapper = mount(NewsletterDesign, {props: {design, limits, named: true, ...props}, attachTo: document.body});
    mounted.push(wrapper);
    return wrapper;
}

afterEach(() => {
    mounted.splice(0).forEach(wrapper => wrapper.unmount());
    requests.splice(0);
});

const rowNames = wrapper => wrapper.findAll('li[data-url] p.font-bold').map(name => name.text());
const offNames = wrapper => wrapper.findAll('li[data-off]').map(row => row.text());
const radios = wrapper => wrapper.findAll('input[type="radio"]');

describe('block helpers', () => {
    test('switching on puts a block last, switching off removes it, Links stay', () => {
        expect(switchBlock(['title', 'links'], 'closing', true)).toEqual(['title', 'links', 'closing']);
        expect(switchBlock(['title', 'links'], 'title', true)).toEqual(['title', 'links']);
        expect(switchBlock(['title', 'links'], 'title', false)).toEqual(['links']);
        expect(switchBlock(['title', 'links'], 'links', false)).toEqual(['title', 'links']);
    });

    test('rows and switched-off blocks', () => {
        expect(blockRows(['links', 'title'])).toEqual([{url: 'links', title: 'Links'}, {url: 'title', title: 'Title'}]);
        expect(offBlocks(['links', 'title'])).toEqual(['header_image', 'body', 'closing', 'footer']);
    });
});

describe('templates', () => {
    test('three named templates, the saved one chosen', () => {
        const wrapper = editor();

        expect(wrapper.findAll('fieldset label').map(label => label.text())).toEqual(['List', 'Cards', 'Two-column cards']);
        expect(radios(wrapper).map(radio => radio.element.checked)).toEqual([true, false, false]);
        // Native radios in one group: arrow keys move between them and each is named by its label
        expect(new Set(radios(wrapper).map(radio => radio.attributes('name'))).size).toBe(1);
        expect(radios(wrapper).every(radio => radio.element.closest('label') !== null)).toBe(true);
    });

    test('choosing one is saved with the design', async () => {
        const wrapper = editor();

        await radios(wrapper)[2].setValue();
        await wrapper.find('form').trigger('submit');
        await flushPromises();

        expect(requests).toEqual([{
            method: 'PUT',
            url: 'settings/newsletter/design',
            body: {template: 'grid', blocks: ['title', 'body', 'links', 'footer'], tagline: '', closing: '', footer: 'Imprint', accent: '#2563eb'},
        }]);
        expect(wrapper.emitted('changed')).toHaveLength(1);
        expect(wrapper.text()).toContain('Saved.');
    });

    test('the templates take keyboard focus', () => {
        const wrapper = editor();
        radios(wrapper)[1].element.focus();

        expect(document.activeElement).toBe(radios(wrapper)[1].element);
    });

    test('accent colour and tagline are sent', async () => {
        const wrapper = editor();

        await wrapper.find('input[type="color"]').setValue('#cc3300');
        await wrapper.find('textarea').setValue('Cloud news, weekly');
        await wrapper.find('form').trigger('submit');
        await flushPromises();

        expect(requests[0].body).toMatchObject({accent: '#cc3300', tagline: 'Cloud news, weekly'});
    });

    test('without a title there is nothing to edit', () => {
        const wrapper = editor({named: false});

        expect(wrapper.find('form').exists()).toBe(false);
        expect(wrapper.text()).toContain('Save a title first');
    });
});

describe('blocks', () => {
    test('the enabled blocks in their order, the others apart', () => {
        const wrapper = editor();

        expect(rowNames(wrapper)).toEqual(['Title', 'Body text', 'Links', 'Footer']);
        expect(offNames(wrapper)).toEqual(['Header image', 'Closing text']);
    });

    test('moving a block down with the keyboard changes the saved order and is announced', async () => {
        const wrapper = editor();

        await wrapper.find('button[aria-label="Move Body text down"]').trigger('click');
        expect(rowNames(wrapper)).toEqual(['Title', 'Links', 'Body text', 'Footer']);
        expect(wrapper.find('p[role="status"][aria-live="polite"]').text()).toBe("'Body text' moved to position 3 of 4");

        await wrapper.find('form').trigger('submit');
        await flushPromises();
        expect(requests[0].body.blocks).toEqual(['title', 'links', 'body', 'footer']);
    });

    test('a drop reorders the blocks', async () => {
        const wrapper = editor();

        wrapper.findComponent({name: 'DragDropProvider'}).vm.$emit('dragEnd', {canceled: false, operation: {source: {sortable: true, initialIndex: 2, index: 1}}});
        await wrapper.vm.$nextTick();

        expect(rowNames(wrapper)).toEqual(['Title', 'Links', 'Body text', 'Footer']);
    });

    test('switching a block on puts it last, switching it off moves it apart', async () => {
        const wrapper = editor();

        await wrapper.find('li[data-off="closing"] input').setValue(true);
        expect(rowNames(wrapper)).toEqual(['Title', 'Body text', 'Links', 'Footer', 'Closing text']);
        expect(wrapper.find('li[data-url="closing"] textarea').exists()).toBe(true);

        await wrapper.find('input[aria-label="Show Title"]').setValue(false);
        expect(rowNames(wrapper)).toEqual(['Body text', 'Links', 'Footer', 'Closing text']);
        expect(offNames(wrapper)).toEqual(['Header image', 'Title']);

        await wrapper.find('form').trigger('submit');
        await flushPromises();
        expect(requests[0].body.blocks).toEqual(['body', 'links', 'footer', 'closing']);
    });

    test('Links has no switch', () => {
        const wrapper = editor();

        expect(wrapper.find('li[data-url="links"] input[type="checkbox"]').exists()).toBe(false);
        expect(wrapper.find('li[data-url="links"] [data-remove]').exists()).toBe(false);
        expect(wrapper.find('li[data-url="title"] input[type="checkbox"]').exists()).toBe(true);
    });

    test('the footer text is edited in its row', async () => {
        const wrapper = editor();

        await wrapper.find('li[data-url="footer"] textarea').setValue('New imprint');
        await wrapper.find('form').trigger('submit');
        await flushPromises();

        expect(requests[0].body.footer).toBe('New imprint');
    });
});

describe('header image', () => {
    const imageSection = wrapper => wrapper.find('[data-design-image]');

    test('shown only while its block is on, above the block list', async () => {
        const wrapper = editor();
        expect(imageSection(wrapper).exists()).toBe(false);

        await wrapper.find('li[data-off="header_image"] input').setValue(true);
        expect(imageSection(wrapper).exists()).toBe(true);
        expect(imageSection(wrapper).text()).toContain('Header Image');
        expect(imageSection(wrapper).text()).toContain('1200 × 400 pixels');
        const list = wrapper.find('ol').element;
        expect(imageSection(wrapper).element.compareDocumentPosition(list) & Node.DOCUMENT_POSITION_FOLLOWING).toBeTruthy();

        await wrapper.find('input[aria-label="Show Header image"]').setValue(false);
        expect(imageSection(wrapper).exists()).toBe(false);
    });

    test('a stored image shows with Replace and Remove', () => {
        const wrapper = editor({design: {...design, blocks: ['header_image', 'links'], image: 'https://news.example/storage/d-1200.jpg'}});

        expect(imageSection(wrapper).find('img').attributes('src')).toBe('https://news.example/storage/d-1200.jpg');
        expect(imageSection(wrapper).text()).toContain('Replace');
        expect(imageSection(wrapper).find('button').text()).toBe('Remove');
    });

    test('a refused upload shows the message', async () => {
        const wrapper = editor({design: {...design, blocks: ['header_image', 'links']}});
        const input = imageSection(wrapper).find('input[type="file"]');
        Object.defineProperty(input.element, 'files', {value: [new File(['x'], 'big.png', {type: 'image/png'})]});

        await input.trigger('change');
        await flushPromises();

        expect(requests).toEqual([{method: 'POST', url: 'settings/newsletter/design/image'}]);
        expect(imageSection(wrapper).find('[role="status"]').text()).toBe('The image must be at most 2 MB.');
        expect(wrapper.emitted('changed')).toBeUndefined();
    });
});
