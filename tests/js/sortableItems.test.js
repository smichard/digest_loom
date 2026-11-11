// @vitest-environment jsdom
import {afterEach, describe, expect, test, vi} from 'vitest';
import {flushPromises, mount} from '@vue/test-utils';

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

function mountList(props = {}) {
    return mount(SortableItems, {
        props: {items, ...props},
    });
}

function provider(wrapper) {
    return wrapper.findComponent({name: 'DragDropProvider'});
}

function titles(wrapper) {
    return wrapper.findAll('li a').map(link => link.text());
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
        expect(wrapper.findAll('[data-remove]')).toHaveLength(4);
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

describe('large editions', () => {
    test('a move re-renders only the rows between the old and the new place', async () => {
        const many = Array.from({length: 100}, (_, index) => ({
            url: `https://example.com/${index}`,
            title: `Post ${index}`,
        }));
        const sync = {};
        const wrapper = mount(SortableItems, {
            props: {items: many},
            global: {
                mixins: [{
                    updated() {
                        if (this.$options.name === 'SortableItem' && this.item?.url) {
                            sync[this.item.url] = (sync[this.item.url] ?? 0) + 1;
                        }
                    },
                }],
            },
        });
        expect(wrapper.findAll('li')).toHaveLength(100);

        // From the third place to the sixth (move(index, delta))
        wrapper.vm.move(2, 3);
        await wrapper.vm.$nextTick();

        // The rows that changed place: 2, 3, 4 and 5
        expect(Object.keys(sync).map(url => Number(url.split('/').pop())).sort((a, b) => a - b)).toEqual([2, 3, 4, 5]);
        expect(wrapper.findAll('li a')[2].text()).toBe('Post 3');
    });
});

describe('saving the order', () => {
    afterEach(() => {
        vi.useRealTimers();
    });

    function mountSaving(save) {
        return mount(SortableItems, {
            props: {items, save},
        });
    }

    const urls = list => list.map(item => item.url);
    const status = wrapper => wrapper.find('[data-save-status]');

    test('three quick moves become one save after the pause', async () => {
        vi.useFakeTimers();
        const save = vi.fn(async () => ({ok: true}));
        const wrapper = mountSaving(save);

        wrapper.vm.move(0, 1);
        wrapper.vm.move(2, -1);
        wrapper.vm.move(3, -1);
        await wrapper.vm.$nextTick();

        expect(save).not.toHaveBeenCalled();
        expect(titles(wrapper)).toEqual(['B', 'C', 'D', 'A']);

        await vi.advanceTimersByTimeAsync(500);
        await flushPromises();

        expect(save).toHaveBeenCalledTimes(1);
        expect(save).toHaveBeenCalledWith(urls([items[1], items[2], items[3], items[0]]));
        expect(status(wrapper).text()).toBe('Order saved');
    });

    test('a failed save puts the last saved order back and says so', async () => {
        vi.useFakeTimers();
        const save = vi.fn(async () => ({ok: false, message: 'The order could not be saved.'}));
        const wrapper = mountSaving(save);

        wrapper.vm.move(0, 1);
        await vi.advanceTimersByTimeAsync(500);
        await flushPromises();

        expect(titles(wrapper)).toEqual(['A', 'B', 'C', 'D']);
        expect(status(wrapper).text()).toBe('The order could not be saved.');
        expect(wrapper.emitted('reorder').at(-1)[0].map(item => item.title)).toEqual(['A', 'B', 'C', 'D']);
        expect(wrapper.find('button').exists()).toBe(true);
        expect(wrapper.text()).not.toContain('Undo');
    });

    test('undo restores the order before the change and saves it', async () => {
        vi.useFakeTimers();
        const save = vi.fn(async () => ({ok: true}));
        const wrapper = mountSaving(save);

        wrapper.vm.move(0, 1);
        await vi.advanceTimersByTimeAsync(500);
        await flushPromises();
        expect(save).toHaveBeenCalledTimes(1);

        const undo = wrapper.findAll('button').find(button => button.text() === 'Undo');
        expect(undo).toBeDefined();
        await undo.trigger('click');

        expect(titles(wrapper)).toEqual(['A', 'B', 'C', 'D']);
        await vi.advanceTimersByTimeAsync(500);
        await flushPromises();

        expect(save).toHaveBeenCalledTimes(2);
        expect(save).toHaveBeenLastCalledWith(urls(items));
    });

    test('a move during a pending save is saved right after it', async () => {
        vi.useFakeTimers();
        let resolveFirst;
        const save = vi.fn()
            .mockImplementationOnce(() => new Promise(resolve => {
                resolveFirst = resolve;
            }))
            .mockImplementation(async () => ({ok: true}));
        const wrapper = mountSaving(save);

        wrapper.vm.move(0, 1);
        await vi.advanceTimersByTimeAsync(500);
        expect(save).toHaveBeenCalledTimes(1);

        // While the first request is still open
        wrapper.vm.move(0, 1);
        resolveFirst({ok: true});
        await flushPromises();
        expect(save).toHaveBeenCalledTimes(1);

        await vi.advanceTimersByTimeAsync(500);
        await flushPromises();

        expect(save).toHaveBeenCalledTimes(2);
        expect(save).toHaveBeenLastCalledWith(urls(items));
    });

    test('the saved note and undo disappear after a while', async () => {
        vi.useFakeTimers();
        const wrapper = mountSaving(vi.fn(async () => ({ok: true})));

        wrapper.vm.move(0, 1);
        await vi.advanceTimersByTimeAsync(500);
        await flushPromises();
        expect(wrapper.text()).toContain('Undo');

        await vi.advanceTimersByTimeAsync(4000);
        expect(status(wrapper).exists()).toBe(false);
        await vi.advanceTimersByTimeAsync(4000);
        expect(wrapper.text()).not.toContain('Undo');
    });
});
