// @vitest-environment jsdom
import {afterEach, describe, expect, test, vi} from 'vitest';
import {flushPromises, mount} from '@vue/test-utils';
import MarkdownField from '../../resources/js/Parts/MarkdownField.vue';

const field = (props = {}) => mount(MarkdownField, {
    props: {id: 'newsletter-free-text', field: 'primary', label: 'Primary text', modelValue: '', maxlength: 5000, ...props},
    attachTo: document.body,
});

const answer = (html) => vi.fn(async () => ({ok: true, status: 200, json: async () => ({html})}));

afterEach(() => {
    vi.unstubAllGlobals();
});

describe('markdown field', () => {
    test('the Write tab is the textarea and is shown first', () => {
        const wrapper = field({modelValue: 'A **bold** word'});

        expect(wrapper.findAll('[role="tab"]').map(tab => tab.text())).toEqual(['Write', 'Preview']);
        expect(wrapper.find('[role="tab"][aria-selected="true"]').text()).toBe('Write');
        expect(wrapper.find('textarea').element.value).toBe('A **bold** word');
        expect(wrapper.find('textarea').attributes('maxlength')).toBe('5000');
        wrapper.unmount();
    });

    test('the Preview tab shows the rendered HTML from the server', async () => {
        const fetch = answer('<p>A <strong>bold</strong> word</p>');
        vi.stubGlobal('fetch', fetch);
        const wrapper = field({modelValue: 'A **bold** word'});

        await wrapper.findAll('[role="tab"]')[1].trigger('click');
        await flushPromises();

        expect(fetch).toHaveBeenCalledTimes(1);
        expect(fetch.mock.calls[0][0]).toBe('newsletter/markdown-preview');
        expect(JSON.parse(fetch.mock.calls[0][1].body)).toEqual({text: 'A **bold** word', field: 'primary'});
        expect(wrapper.find('[role="tabpanel"]:not([style*="display: none"]) strong').text()).toBe('bold');
        wrapper.unmount();
    });

    test('an empty field says there is nothing to preview and asks the server nothing', async () => {
        const fetch = answer('');
        vi.stubGlobal('fetch', fetch);
        const wrapper = field({modelValue: '   '});

        await wrapper.findAll('[role="tab"]')[1].trigger('click');
        await flushPromises();

        expect(fetch).not.toHaveBeenCalled();
        expect(wrapper.text()).toContain('Nothing to preview yet.');
        wrapper.unmount();
    });

    test('a failed render says so', async () => {
        vi.stubGlobal('fetch', vi.fn(async () => ({ok: false, status: 500, json: async () => null})));
        const wrapper = field({modelValue: 'A word'});

        await wrapper.findAll('[role="tab"]')[1].trigger('click');
        await flushPromises();

        expect(wrapper.text()).toContain("Couldn't render the preview. Try again.");
        wrapper.unmount();
    });

    test('the arrow keys move between the tabs and focus the new one', async () => {
        vi.stubGlobal('fetch', answer('<p>A word</p>'));
        const wrapper = field({modelValue: 'A word'});
        const tabs = wrapper.findAll('[role="tab"]');

        await tabs[0].trigger('keydown', {key: 'ArrowRight'});
        await flushPromises();

        expect(wrapper.findAll('[role="tab"]')[1].attributes('aria-selected')).toBe('true');
        expect(document.activeElement).toBe(wrapper.findAll('[role="tab"]')[1].element);

        await wrapper.findAll('[role="tab"]')[1].trigger('keydown', {key: 'ArrowLeft'});
        expect(wrapper.findAll('[role="tab"]')[0].attributes('aria-selected')).toBe('true');
        wrapper.unmount();
    });

    test('typing emits the new value and the input event', async () => {
        const wrapper = field();

        await wrapper.find('textarea').setValue('Hello');

        expect(wrapper.emitted('update:modelValue')).toEqual([['Hello']]);
        expect(wrapper.emitted('input')).toHaveLength(1);
        wrapper.unmount();
    });
});
