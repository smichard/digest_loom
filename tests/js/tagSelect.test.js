// @vitest-environment jsdom
import {afterEach, describe, expect, test} from 'vitest';
import {mount} from '@vue/test-utils';

import TagSelect from '../../resources/js/Parts/TagSelect.vue';

const options = ['news', 'tech', 'animals'];
const mounted = [];

function mountSelect(props = {}) {
    const wrapper = mount(TagSelect, {
        props: {id: 'digest-1-tags', modelValue: [], options, ...props},
        attachTo: document.body,
    });
    mounted.push(wrapper);

    return wrapper;
}

function panel() {
    return document.querySelector('#digest-1-tags-list');
}

function chooseButton(wrapper) {
    return wrapper.find('#digest-1-tags');
}

afterEach(() => {
    mounted.splice(0).forEach(wrapper => wrapper.unmount());
    document.body.innerHTML = '';
});

describe('TagSelect', () => {
    test('shows the chips of the chosen tags, and all feeds when there are none', () => {
        const wrapper = mountSelect({modelValue: ['animals', 'news']});

        expect(wrapper.findAll('[aria-label="Chosen tags"] li').map(chip => chip.text())).toEqual(['#news ×', '#animals ×']);
        expect(wrapper.text()).not.toContain('All home page feeds');

        expect(mountSelect().text()).toContain('All home page feeds');
    });

    test('the tag list floats outside the cell, so opening it moves nothing', async () => {
        const wrapper = mountSelect();

        expect(panel()).toBeNull();

        await chooseButton(wrapper).trigger('click');

        expect(panel()).not.toBeNull();
        expect(panel().parentElement).toBe(document.body);
        expect(wrapper.element.querySelector('fieldset')).toBeNull();
        expect(chooseButton(wrapper).attributes('aria-expanded')).toBe('true');
        expect(chooseButton(wrapper).attributes('aria-controls')).toBe('digest-1-tags-list');
    });

    test('several tags can be ticked while the list stays open', async () => {
        const wrapper = mountSelect();

        await chooseButton(wrapper).trigger('click');
        const checkbox = panel().querySelector('input[type="checkbox"]');
        checkbox.checked = true;
        checkbox.dispatchEvent(new Event('change', {bubbles: true}));
        await wrapper.vm.$nextTick();

        // The parent gives the new tags back; the list stays open
        await wrapper.setProps({modelValue: ['news']});
        expect(wrapper.emitted('update:modelValue')[0][0]).toEqual(['news']);
        expect(panel()).not.toBeNull();
        expect(wrapper.findAll('[aria-label="Chosen tags"] li').map(chip => chip.text())).toContain('#news ×');
    });

    test('a click inside the list keeps it open, a click outside closes it', async () => {
        const wrapper = mountSelect();
        await chooseButton(wrapper).trigger('click');

        panel().dispatchEvent(new MouseEvent('click', {bubbles: true}));
        await wrapper.vm.$nextTick();
        expect(panel()).not.toBeNull();

        document.body.dispatchEvent(new MouseEvent('click', {bubbles: true}));
        await wrapper.vm.$nextTick();
        expect(panel()).toBeNull();
        expect(chooseButton(wrapper).attributes('aria-expanded')).toBe('false');
    });

    test('escape closes the list and puts the focus back on the button', async () => {
        const wrapper = mountSelect();
        await chooseButton(wrapper).trigger('click');

        panel().dispatchEvent(new KeyboardEvent('keydown', {key: 'Escape', bubbles: true}));
        await wrapper.vm.$nextTick();

        expect(panel()).toBeNull();
        expect(document.activeElement).toBe(chooseButton(wrapper).element);
    });

    test('scrolling the page closes the list', async () => {
        const wrapper = mountSelect();
        await chooseButton(wrapper).trigger('click');

        window.dispatchEvent(new Event('scroll'));
        await wrapper.vm.$nextTick();

        expect(panel()).toBeNull();
    });

    test('without tags the button is disabled and says so', () => {
        const wrapper = mountSelect({options: []});

        expect(chooseButton(wrapper).text()).toBe('No tags yet');
        expect(chooseButton(wrapper).attributes('disabled')).toBeDefined();
    });
});
