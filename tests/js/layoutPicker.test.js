// @vitest-environment jsdom
import {describe, expect, test} from 'vitest';
import {mount} from '@vue/test-utils';
import LayoutPicker from '../../resources/js/Parts/LayoutPicker.vue';

const options = [{key: 'list', name: 'List'}, {key: 'cards', name: 'Cards'}, {key: 'two-column', name: 'Two-column cards'}];
const picker = (props = {}) => mount(LayoutPicker, {props: {options, modelValue: 'list', legend: 'Layout', name: 'layout', ...props}, attachTo: document.body});

describe('layout picker', () => {
    test('an icon and a visible name per option, the chosen one checked', () => {
        const wrapper = picker({modelValue: 'cards'});

        expect(wrapper.find('legend').text()).toBe('Layout');
        expect(wrapper.findAll('label').map(label => label.text())).toEqual(['List', 'Cards', 'Two-column cards']);
        expect(wrapper.findAll('svg')).toHaveLength(3);
        expect(wrapper.findAll('input').map(input => input.element.checked)).toEqual([false, true, false]);
        wrapper.unmount();
    });

    test('native radios in one group, each named by its label, so the arrow keys and screen readers work', () => {
        const wrapper = picker();
        const inputs = wrapper.findAll('input[type="radio"]');

        expect(new Set(inputs.map(input => input.attributes('name'))).size).toBe(1);
        // The icon is hidden from assistive technology, the name is the label's text
        expect(inputs.every(input => input.element.closest('label').querySelector('[aria-hidden="true"]') !== null)).toBe(true);
        expect(inputs.map(input => input.element.closest('label').textContent.trim())).toEqual(['List', 'Cards', 'Two-column cards']);
        inputs[1].element.focus();
        expect(document.activeElement).toBe(inputs[1].element);
        wrapper.unmount();
    });

    test('an option with the four-column icon draws a wider grid than the two-column cards', () => {
        const wrapper = picker({options: [...options, {key: 'grid', name: 'Grid', icon: 'four-column'}]});
        const icons = wrapper.findAll('svg');

        expect(icons[2].findAll('rect')).toHaveLength(8);
        expect(icons[3].findAll('rect')).toHaveLength(16);
        wrapper.unmount();
    });

    test('the options keep their size and wrap instead of shrinking', () => {
        const wrapper = picker({options: [...options, {key: 'grid', name: 'Grid', icon: 'four-column'}]});
        const row = wrapper.find('fieldset > div');

        expect(row.classes()).toEqual(expect.arrayContaining(['flex', 'flex-wrap', 'gap-3']));
        expect(row.classes()).not.toContain('grid-cols-3');
        expect(row.classes()).not.toContain('max-w-md');
        expect(wrapper.findAll('label').every(label => label.classes().includes('w-32') && label.classes().includes('shrink-0'))).toBe(true);
        wrapper.unmount();
    });

    test('choosing an option emits its key', async () => {
        const wrapper = picker();

        await wrapper.findAll('input')[2].setValue();

        expect(wrapper.emitted('update:modelValue')).toEqual([['two-column']]);
        wrapper.unmount();
    });
});
