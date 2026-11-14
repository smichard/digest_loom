// @vitest-environment jsdom
import {beforeEach, describe, expect, test} from 'vitest';
import {THEME_KEY, applyStoredTheme, currentTheme, storedTheme, wireToggle} from '../../resources/js/publicTheme.js';

// Storage is passed as a function, as the page reads it: the accessor itself can throw
const memory = (values = {}) => {
    const storage = {
        getItem: key => values[key] ?? null,
        setItem: (key, value) => { values[key] = value; },
    };
    return Object.assign(() => storage, storage);
};
const throwing = () => { throw new Error('blocked'); };
const media = dark => () => ({matches: dark});

let root;
let button;
beforeEach(() => {
    root = document.createElement('html');
    root.dataset.theme = 'light';
    button = document.createElement('button');
    button.hidden = true;
});

describe('stored choice', () => {
    test.each(['light', 'dark'])('a stored %s applies before paint', value => {
        applyStoredTheme(root, memory({[THEME_KEY]: value}));
        expect(root.dataset.theme).toBe(value);
    });

    test('an invalid value is ignored', () => {
        expect(storedTheme(memory({[THEME_KEY]: 'blue'}))).toBeNull();
        root.dataset.theme = 'dark';
        applyStoredTheme(root, memory({[THEME_KEY]: 'blue'}));
        expect(root.dataset.theme).toBe('dark');
    });

    test('throwing storage leaves the operator theme', () => {
        applyStoredTheme(root, throwing);
        expect(root.dataset.theme).toBe('light');
    });
});

describe('current theme', () => {
    test('system follows the browser', () => {
        root.dataset.theme = 'system';
        expect(currentTheme(root, media(true))).toBe('dark');
        expect(currentTheme(root, media(false))).toBe('light');
        expect(currentTheme(root, () => undefined)).toBe('light');
    });
});

describe('toggle', () => {
    test('is shown and labelled for the theme it switches to', () => {
        wireToggle(button, root, memory(), media(false));
        expect(button.hidden).toBe(false);
        expect(button.getAttribute('aria-label')).toBe('Switch to dark theme');
        expect(button.getAttribute('aria-pressed')).toBe('false');
    });

    test('offers light under the operator\'s dark and under system with a dark browser', () => {
        root.dataset.theme = 'dark';
        wireToggle(button, root, memory(), media(false));
        expect(button.getAttribute('aria-label')).toBe('Switch to light theme');

        root.dataset.theme = 'system';
        wireToggle(button, root, memory(), media(true));
        expect(button.getAttribute('aria-label')).toBe('Switch to light theme');
    });

    test('a click switches at once and stores the choice', () => {
        const storage = memory();
        wireToggle(button, root, storage, media(false));

        button.click();
        expect(root.dataset.theme).toBe('dark');
        expect(storage.getItem(THEME_KEY)).toBe('dark');
        expect(button.getAttribute('aria-label')).toBe('Switch to light theme');
        expect(button.getAttribute('aria-pressed')).toBe('true');

        button.click();
        expect(root.dataset.theme).toBe('light');
        expect(storage.getItem(THEME_KEY)).toBe('light');
    });

    test('refused storage still switches the page', () => {
        wireToggle(button, root, throwing, media(false));
        button.click();
        expect(root.dataset.theme).toBe('dark');
    });
});
