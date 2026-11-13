// @vitest-environment jsdom
import {afterEach, describe, expect, test, vi} from 'vitest';
import {mount} from '@vue/test-utils';

vi.mock('@inertiajs/vue3', () => ({router: {reload: vi.fn()}}));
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

afterEach(() => mounted.splice(0).forEach(wrapper => wrapper.unmount()));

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
