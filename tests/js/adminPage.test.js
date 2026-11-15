// @vitest-environment jsdom
import {afterEach, beforeEach, describe, expect, test, vi} from 'vitest';
import {mount} from '@vue/test-utils';

const {router} = vi.hoisted(() => ({router: {get: vi.fn(), reload: vi.fn(), visit: vi.fn()}}));
vi.mock('@inertiajs/vue3', () => ({usePage: () => ({props: {sharing: true, newsletter: true}}), router}));

import Admin from '../../resources/js/Pages/Admin.vue';

// The application registers the link component globally; here it is a plain anchor.
const global = {components: {Link: {props: ['href'], template: '<a :href="href"><slot/></a>'}}};
const mounted = [];

const account = overrides => ({
    id: 1,
    name: 'dana',
    email: 'dana@example.org',
    email_verified: true,
    sign_in: 'oidc',
    plan: 'Pro',
    comp_plan: null,
    limits: {},
    created_at: '2026-11-01T10:00:00+00:00',
    last_login_at: '2026-11-15T09:00:00+00:00',
    last_login_days: 0,
    feeds: 2,
    stars: 3,
    suspended_at: null,
    suspension_reason: null,
    admin: false,
    self: false,
    ...overrides,
});

const consolePage = props => {
    const wrapper = mount(Admin, {
        props: {
            tab: 'accounts',
            billing: false,
            backups: false,
            oidc: false,
            search: '',
            sort: '',
            direction: '',
            accounts: {data: [account()], page: 1, last_page: 1, total: 1},
            ...props,
        },
        global,
    });
    mounted.push(wrapper);

    return wrapper;
};

const headers = wrapper => wrapper.findAll('thead th');
const labels = wrapper => headers(wrapper).map(th => th.text().replace(/[ ↑↓]$/, ''));

beforeEach(() => {
    router.get.mockClear();
});

afterEach(() => mounted.splice(0).forEach(wrapper => wrapper.unmount()));

describe('the accounts table', () => {
    test('lists a column per value, with the days after the last sign-in', () => {
        expect(labels(consolePage())).toEqual(['Name', 'Email', 'Sign-in', 'Created', 'Last sign-in', 'Days ago', 'Feeds', 'Stars', 'Status']);
        expect(labels(consolePage({billing: true}))).toEqual(['Name', 'Email', 'Sign-in', 'Plan', 'Created', 'Last sign-in', 'Days ago', 'Feeds', 'Stars', 'Status']);
    });

    test('shows the days ago value, or Never without a sign-in', () => {
        const wrapper = consolePage({
            accounts: {
                data: [account({id: 1, last_login_days: 0}), account({id: 2, name: 'erin', last_login_at: null, last_login_days: null})],
                page: 1,
                last_page: 1,
                total: 2,
            },
        });

        const days = wrapper.findAll('tbody tr').map(row => row.findAll('td')[5].text());
        expect(days).toEqual(['0', 'Never']);
    });

    test('spans the empty state over the visible columns', () => {
        expect(consolePage({accounts: {data: [], page: 1, last_page: 1, total: 0}}).find('tbody td').attributes('colspan')).toBe('9');
        expect(consolePage({billing: true, accounts: {data: [], page: 1, last_page: 1, total: 0}}).find('tbody td').attributes('colspan')).toBe('10');
    });

    test('marks only the sorted column and its direction', () => {
        expect(headers(consolePage({sort: 'name', direction: 'asc'})).map(th => th.attributes('aria-sort')))
            .toEqual(['ascending', 'none', 'none', 'none', 'none', 'none', 'none', 'none', 'none']);
        expect(headers(consolePage({sort: 'stars', direction: 'desc'}))[7].attributes('aria-sort')).toBe('descending');
        expect(consolePage({sort: 'name', direction: 'asc'}).find('thead th').text()).toBe('Name↑');
        expect(consolePage({sort: 'name', direction: 'desc'}).find('thead th').text()).toBe('Name↓');
        expect(consolePage({sort: '', direction: ''}).find('thead th').text()).toBe('Name');
    });

    test('a header press sorts a new column ascending', async () => {
        const wrapper = consolePage({search: 'example.org'});
        await wrapper.findAll('thead th')[7].find('button').trigger('click');

        expect(router.get).toHaveBeenCalledWith('admin?q=example.org&sort=stars&direction=asc');
    });

    test('a header press on the sorted column turns the direction around', async () => {
        const wrapper = consolePage({sort: 'name', direction: 'asc'});
        await wrapper.find('thead th button').trigger('click');

        expect(router.get).toHaveBeenCalledWith('admin?sort=name&direction=desc');
    });

    test('the search keeps the sort', async () => {
        const wrapper = consolePage({sort: 'stars', direction: 'desc'});
        await wrapper.find('input[type=search]').setValue(' example.org ');
        await wrapper.find('form').trigger('submit');

        expect(router.get).toHaveBeenCalledWith('admin?q=example.org&sort=stars&direction=desc');
    });
});
