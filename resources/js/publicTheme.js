export const THEME_KEY = 'newsletter-theme';

// Reading localStorage itself can throw, so storage is a function that is called inside the try
const browserStorage = () => globalThis.localStorage;

// Called as a method of window, which a detached matchMedia refuses
const browserMatchMedia = query => globalThis.matchMedia?.(query);

/**
 * The visitor's stored choice, or null without one, with an invalid value, or when the browser refuses storage.
 */
export function storedTheme(storage = browserStorage) {
    try {
        const value = storage().getItem(THEME_KEY);
        return value === 'light' || value === 'dark' ? value : null;
    } catch {
        return null;
    }
}

/**
 * The theme the page shows now: light or dark. The operator's `system` follows the browser.
 */
export function currentTheme(root = document.documentElement, matchMedia = browserMatchMedia) {
    const theme = root.dataset.theme;
    if (theme === 'dark' || theme === 'light') {
        return theme;
    }
    return matchMedia('(prefers-color-scheme: dark)')?.matches ? 'dark' : 'light';
}

/**
 * Apply the stored choice before the page is painted. Nothing is stored here.
 */
export function applyStoredTheme(root = document.documentElement, storage = browserStorage) {
    const theme = storedTheme(storage);
    if (theme !== null) {
        root.dataset.theme = theme;
    }
}

/**
 * Show the toggle and make it switch the page. The choice is stored when the browser lets it.
 */
export function wireToggle(button, root = document.documentElement, storage = browserStorage, matchMedia = browserMatchMedia) {
    const show = () => {
        const dark = currentTheme(root, matchMedia) === 'dark';
        button.setAttribute('aria-pressed', String(dark));
        button.setAttribute('aria-label', dark ? 'Switch to light theme' : 'Switch to dark theme');
    };
    show();
    button.hidden = false;
    button.addEventListener('click', () => {
        const next = currentTheme(root, matchMedia) === 'dark' ? 'light' : 'dark';
        root.dataset.theme = next;
        try {
            storage().setItem(THEME_KEY, next);
        } catch {
            // The page still switches for this visit
        }
        show();
    });
}
