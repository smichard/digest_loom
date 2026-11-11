// @vitest-environment jsdom
import {describe, expect, test, vi} from 'vitest';
import {mount} from '@vue/test-utils';

// The drag library drives the DOM and needs layout, which jsdom has not. The stubs keep the component's own
// contract testable: it reorders its list and emits it, and it emits a cancel without touching the order.
vi.mock('@dnd-kit/vue', () => ({
    DragDropProvider: {
        name: 'DragDropProvider',
        emits: ['dragEnd'],
        template: '<div><slot /></div>',
    },
}));

vi.mock('@dnd-kit/vue/sortable', () => ({
    isSortable: source => Boolean(source?.sortable),
    useSortable: () => ({isDragging: {value: false}}),
}));

import SortableItems from '../../resources/js/Parts/SortableItems.vue';

const items = [
    {url: 'https://example.com/a', title: 'A'},
    {url: 'https://example.com/b', title: 'B'},
    {url: 'https://example.com/c', title: 'C'},
    {url: 'https://example.com/d', title: 'D'},
];

function mountList() {
    return mount(SortableItems, {
        props: {items},
        slots: {
            item: '<span class="row-title">{{ params.item.title }}</span>',
            actions: '<button type="button" class="row-remove">Remove</button>',
        },
    });
}

function provider(wrapper) {
    return wrapper.findComponent({name: 'DragDropProvider'});
}

function titles(wrapper) {
    return wrapper.findAll('.row-title').map(title => title.text());
}

describe('SortableItems', () => {
    test('a drop emits the new order and shows it at once', async () => {
        const wrapper = mountList();
        expect(titles(wrapper)).toEqual(['A', 'B', 'C', 'D']);

        provider(wrapper).vm.$emit('dragEnd', {canceled: false, operation: {source: {sortable: true, initialIndex: 2, index: 0}}});
        await wrapper.vm.$nextTick();

        const emitted = wrapper.emitted('reorder');
        expect(emitted).toHaveLength(1);
        expect(emitted[0][0].map(item => item.title)).toEqual(['C', 'A', 'B', 'D']);
        expect(titles(wrapper)).toEqual(['C', 'A', 'B', 'D']);
    });

    test('a drag that ended where it started emits nothing', async () => {
        const wrapper = mountList();

        provider(wrapper).vm.$emit('dragEnd', {canceled: false, operation: {source: {sortable: true, initialIndex: 1, index: 1}}});
        await wrapper.vm.$nextTick();

        expect(wrapper.emitted('reorder')).toBeUndefined();
        expect(titles(wrapper)).toEqual(['A', 'B', 'C', 'D']);
    });

    test('a cancelled drag emits cancel and keeps the order', async () => {
        const wrapper = mountList();

        provider(wrapper).vm.$emit('dragEnd', {canceled: true, operation: {source: {sortable: true, initialIndex: 3, index: 0}}});
        await wrapper.vm.$nextTick();

        expect(wrapper.emitted('cancel')).toHaveLength(1);
        expect(wrapper.emitted('reorder')).toBeUndefined();
        expect(titles(wrapper)).toEqual(['A', 'B', 'C', 'D']);
    });

    test('a new order from the page replaces the list', async () => {
        const wrapper = mountList();

        await wrapper.setProps({items: [items[3], items[0], items[1], items[2]]});

        expect(titles(wrapper)).toEqual(['D', 'A', 'B', 'C']);
    });

    test('every row keeps its own content and Remove button', () => {
        const wrapper = mountList();

        expect(wrapper.findAll('li')).toHaveLength(4);
        expect(wrapper.findAll('.row-remove')).toHaveLength(4);
        expect(wrapper.findAll('button[aria-label^="Drag "]')).toHaveLength(4);
    });

    test('the first and last rows cannot move past the ends', () => {
        const wrapper = mountList();

        expect(wrapper.findAll('button[aria-label$=" up"]')[0].attributes('disabled')).toBeDefined();
        expect(wrapper.findAll('button[aria-label$=" down"]')[3].attributes('disabled')).toBeDefined();
        expect(wrapper.findAll('button[aria-label$=" down"]')[0].attributes('disabled')).toBeUndefined();
    });

    test('moving down shows the new order and announces the position', async () => {
        const wrapper = mountList();

        await wrapper.findAll('button[aria-label$=" down"]')[0].trigger('click');

        expect(titles(wrapper)).toEqual(['B', 'A', 'C', 'D']);
        expect(wrapper.emitted('reorder')[0][0].map(item => item.title)).toEqual(['B', 'A', 'C', 'D']);
        expect(wrapper.find('p[role="status"]').text()).toBe("'A' moved to position 2 of 4");
    });

    test('a cancelled drag is announced as returned to its place', async () => {
        const wrapper = mountList();

        provider(wrapper).vm.$emit('dragEnd', {canceled: true, operation: {source: {sortable: true, initialIndex: 2, index: 0}}});
        await wrapper.vm.$nextTick();

        expect(wrapper.find('p[role="status"]').text()).toBe("'C' returned to its place");
    });
});
