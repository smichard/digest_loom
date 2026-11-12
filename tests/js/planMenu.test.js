// @vitest-environment jsdom
import {mount} from '@vue/test-utils';
import {describe, expect, it} from 'vitest';
import Settings from '../../resources/js/Pages/Settings.vue';

const STARTER = {
    key: 'free', label: 'Starter',
    eyebrow: 'THE ESSENTIALS',
    tagline: 'Make room for the sources that matter most.',
    feeds_text: 'Up to 3 feeds',
    includes: null,
    features: ['MCP Server', 'Article starring'],
    prices: null,
    recommended: false,
};
const PRO = {
    key: 'pro', label: 'Pro',
    eyebrow: 'A MORE POWERFUL ROUTINE',
    tagline: 'For readers who collect, connect, and share insights.',
    feeds_text: 'Up to 50 feeds',
    includes: 'Everything in Starter, plus',
    features: ['MCP Server', 'Article starring', 'Sharing with AI-generated texts', 'Personal email digest'],
    prices: {monthly: '9.00 EUR', yearly: '90.00 EUR'},
    recommended: true,
};
const PUBLISHER = {
    key: 'premium', label: 'Publisher',
    eyebrow: 'FROM READING TO PUBLISHING',
    tagline: 'Turn your curated insights into something worth following.',
    feeds_text: 'Up to 150 feeds',
    includes: 'Everything in Pro, plus',
    features: ['MCP Server', 'Article starring', 'Sharing with AI-generated texts', 'Personal email digest', 'Newsletter editions to recipients', 'Public newsletter archive'],
    prices: {monthly: '19.00 EUR', yearly: '190.00 EUR'},
    recommended: false,
};

/** The Plan menu's values for a free account. */
function freePlan() {
    return {
        current: 'free', label: 'Starter', paid: false,
        usage: {feeds: {used: 1, limit: 3}, starred: {used: 0, limit: 500}, shared: {used: 0, limit: 20}},
        subscription: null,
        plans: [STARTER, PRO, PUBLISHER],
        email_verified: true,
        can_manage: false,
    };
}

/** The Plan menu's values for a Pro subscriber. */
function proPlan() {
    return {...freePlan(), current: 'pro', label: 'Pro', paid: true, can_manage: true};
}

function mountPlan(plan) {
    return mount(Settings, {
        props: {
            section: 'plan',
            billing: true,
            plan,
            general: {theme: 'system', default_dark_background: '#101B20', dark_background: null, autoplay_enabled: false, autoplay_seconds: 5},
            autoplayIntervals: [5, 10],
            ai: {provider: 'openai', endpoint: '', model: '', fixed_endpoints: {}},
            social: {networks: [], share_networks: [], mastodon_instance: '', system_prompts: {}},
        },
        global: {
            mocks: {$page: {props: {newsletter: null}}},
            stubs: {AppShell: {template: '<div><slot /></div>'}, SubNav: true, StateMessage: true, Link: {template: '<a><slot /></a>'}},
        },
    });
}

function cardFor(wrapper, label) {
    return wrapper.findAll('section').find(section => section.find('h3').text() === label);
}

describe('Plan menu cards', () => {
    it('shows the landing page copy and the features per plan', () => {
        const wrapper = mountPlan(freePlan());

        expect(cardFor(wrapper, 'Starter').text()).toContain('Up to 3 feeds');
        expect(cardFor(wrapper, 'Starter').text()).toContain('MCP Server');
        expect(cardFor(wrapper, 'Starter').text()).toContain('Article starring');

        expect(cardFor(wrapper, 'Pro').text()).toContain('For readers who collect, connect, and share insights.');
        expect(cardFor(wrapper, 'Pro').text()).toContain('Everything in Starter, plus');
        expect(cardFor(wrapper, 'Pro').text()).toContain('Sharing with AI-generated texts');
        expect(cardFor(wrapper, 'Pro').text()).toContain('Personal email digest');

        expect(cardFor(wrapper, 'Publisher').text()).toContain('Everything in Pro, plus');
        expect(cardFor(wrapper, 'Publisher').text()).toContain('Newsletter editions to recipients');
        expect(cardFor(wrapper, 'Publisher').text()).toContain('Public newsletter archive');
    });

    it('marks only the Pro plan as recommended', () => {
        const wrapper = mountPlan(freePlan());

        expect(cardFor(wrapper, 'Pro').text()).toContain('Recommended');
        expect(cardFor(wrapper, 'Starter').text()).not.toContain('Recommended');
        expect(cardFor(wrapper, 'Publisher').text()).not.toContain('Recommended');
    });

    it('shows the free plan without payment and starts on the monthly prices', () => {
        const wrapper = mountPlan(freePlan());

        expect(cardFor(wrapper, 'Starter').text()).toContain('Free');
        expect(cardFor(wrapper, 'Starter').text()).toContain('No payment required');
        expect(cardFor(wrapper, 'Pro').text()).toContain('9.00 EUR / month');
        expect(cardFor(wrapper, 'Pro').text()).toContain('Billed monthly');
        expect(wrapper.find('a[href="billing/checkout?plan=pro&interval=monthly"]').exists()).toBe(true);
        expect(wrapper.find('a[href="billing/checkout?plan=premium&interval=monthly"]').exists()).toBe(true);
    });

    it('switches the prices, notes and checkout links to the chosen interval', async () => {
        const wrapper = mountPlan(freePlan());

        await wrapper.findAll('button').find(button => button.text() === 'Yearly').trigger('click');

        expect(cardFor(wrapper, 'Pro').text()).toContain('90.00 EUR / year');
        expect(cardFor(wrapper, 'Pro').text()).toContain('Billed annually');
        expect(wrapper.find('a[href="billing/checkout?plan=pro&interval=yearly"]').exists()).toBe(true);
        expect(wrapper.find('a[href="billing/checkout?plan=premium&interval=yearly"]').exists()).toBe(true);
    });

    it('shows one Switch action per other paid plan for a subscriber', () => {
        const wrapper = mountPlan(proPlan());

        expect(cardFor(wrapper, 'Pro').text()).toContain('Current plan');
        expect(cardFor(wrapper, 'Publisher').find('button').text()).toBe('Switch');
        expect(cardFor(wrapper, 'Publisher').find('a').exists()).toBe(false);
    });
});
