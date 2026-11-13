import {describe, expect, test} from 'vitest';
import {contrast, declarations, resolve, tokenCss} from './support/tokens.js';

const LIGHT = ':root, :root[data-theme="light"]';
const DARK = ':root[data-theme="dark"]';

// Token pairs the components use, [foreground, background, minimum ratio].
const TEXT = 4.5;
const COMPONENT = 3;
const pairs = [
    ['text', 'bg', TEXT], ['text', 'surface', TEXT], ['text', 'hover', TEXT], ['text', 'accent-soft', TEXT],
    ['muted', 'bg', TEXT], ['muted', 'surface', TEXT], ['muted', 'hover', TEXT],
    ['accent-text', 'accent-soft', TEXT], ['accent-text', 'surface', TEXT], ['accent-text', 'bg', TEXT],
    ['primary-contrast', 'primary', TEXT],
    ['danger', 'bg', TEXT], ['danger', 'surface', TEXT], ['danger', 'danger-soft', TEXT],
    ['success', 'bg', TEXT], ['success', 'surface', TEXT], ['success', 'success-soft', TEXT],
    ['star', 'surface', COMPONENT], ['star', 'bg', COMPONENT],
    ['control', 'surface', COMPONENT], ['control', 'bg', COMPONENT],
    // The toggle switch: knob on the off track, knob on the on track, off track on the page
    ['surface', 'control', COMPONENT], ['surface', 'text', COMPONENT],
    ['ring', 'surface', COMPONENT], ['ring', 'bg', COMPONENT],
];

function tokens(theme, darkBackground) {
    const vars = declarations(':root');
    if (darkBackground) Object.assign(vars, declarations(':root[data-dark-bg]'), {'--app-dark-bg': darkBackground});
    return {...vars, ...declarations(theme === 'dark' ? DARK : LIGHT)};
}

function failures(vars) {
    return pairs.flatMap(([fg, bg, min]) => {
        const ratio = contrast(resolve(`var(--dl-${fg})`, vars), resolve(`var(--dl-${bg})`, vars));
        return ratio >= min ? [] : [`${fg} on ${bg}: ${ratio.toFixed(2)} < ${min}`];
    });
}

describe('contrast of the token pairs', () => {
    test('light theme', () => expect(failures(tokens('light'))).toEqual([]));
    test('dark theme', () => expect(failures(tokens('dark'))).toEqual([]));

    test.each(['#006b6b', '#000000', '#0a0a0a', '#1e293b', '#14213d', '#2b2b2b', '#101828'])('dark theme with APP_DARK_BACKGROUND %s', color => {
        expect(failures(tokens('dark', color))).toEqual([]);
    });

    test('the system theme uses the dark values under a dark preference', () => {
        const system = /@media \(prefers-color-scheme: dark\)\s*\{\s*:root\[data-theme="system"\]\s*\{([^}]*)\}/.exec(tokenCss);
        expect(system).not.toBeNull();
        const body = block => block.replace(/\s+/g, ' ').trim();
        const dark = Object.entries(declarations(DARK)).map(([k, v]) => `${k}: ${v};`).join(' ');
        const sys = [...system[1].matchAll(/(--[\w-]+)\s*:\s*([^;]+);/g)].map(([, k, v]) => `${k}: ${v.trim()};`).join(' ');
        expect(body(sys)).toBe(body(dark));
    });

    test('a deliberately bad value is reported', () => {
        const bad = {...tokens('light'), '--dl-light-muted': '#aaaaaa'};
        expect(failures(bad)).toEqual(expect.arrayContaining([expect.stringContaining('muted on surface')]));
    });
});
