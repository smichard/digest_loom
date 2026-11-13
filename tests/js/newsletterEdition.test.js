// @vitest-environment jsdom
import {afterEach, describe, expect, test, vi} from 'vitest';
import {mount} from '@vue/test-utils';

vi.mock('@inertiajs/vue3', () => ({router: {reload: vi.fn()}}));

import NewsletterEdition from '../../resources/js/Pages/NewsletterEdition.vue';

// The application registers the link component globally; here it is a plain anchor.
const Link = {props: ['href'], template: '<a :href="href"><slot/></a>'};
const global = {components: {Link}};

const edition = {
    number: 2,
    subject: 'Week 2',
    sent_at: '2026-11-10T10:00:00+00:00',
    template: null,
    free_text: '',
    items: [],
};
const mounted = [];
const page = () => {
    const wrapper = mount(NewsletterEdition, {
        props: {edition, counts: {sent: 2, pending: 0, failed: 0}},
        global,
    });
    mounted.push(wrapper);
    return wrapper;
};
const backLink = wrapper => wrapper.find('a[href="newsletter"]');

afterEach(() => mounted.splice(0).forEach(wrapper => wrapper.unmount()));

describe('back link of a past edition', () => {
    test('points to the newsletter page under the label Newsletter, without the « marker', () => {
        const link = backLink(page());

        expect(link.exists()).toBe(true);
        expect(link.text()).toBe('Newsletter');
        expect(link.text()).not.toContain('«');
    });

    test('is styled like a main navigation item and is at least as tall', () => {
        const link = backLink(page());

        expect(link.classes()).toEqual(expect.arrayContaining([
            'flex', 'min-h-11', 'items-center', 'gap-3', 'rounded-button', 'px-3', 'py-2',
            'font-medium', 'text-muted',
            'hover:bg-hover', 'hover:text-ink',
            'focus-visible:outline-2', 'focus-visible:outline-ring',
        ]));
    });

    test('shows the envelope icon at the left, hidden from assistive technology', () => {
        const link = backLink(page());
        const icon = link.element.firstElementChild;

        expect(icon.tagName.toLowerCase()).toBe('svg');
        expect(icon.getAttribute('class')).toContain('lucide-mail');
        expect(icon.getAttribute('aria-hidden')).toBe('true');
    });
});