import {readFileSync} from 'node:fs';
import {dirname, join} from 'node:path';
import {fileURLToPath} from 'node:url';

export const root = join(dirname(fileURLToPath(import.meta.url)), '../../..');
export const tokenCss = readFileSync(join(root, 'resources/css/digest-loom-tokens.css'), 'utf8').replace(/\/\*[\s\S]*?\*\//g, '');

// Declarations of the first rule whose selector is exactly `selector`, outside @media and @theme.
export function declarations(selector, css = tokenCss) {
    const out = {};
    const rule = new RegExp(`(?:^|\\})\\s*${selector.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}\\s*\\{([^}]*)\\}`, 'm').exec(css);
    if (!rule) throw new Error(`no rule for ${selector}`);
    for (const [, name, value] of rule[1].matchAll(/(--[\w-]+)\s*:\s*([^;]+);/g)) out[name] = value.trim();
    return out;
}

const srgbToLinear = c => (c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4);
const linearToSrgb = c => (c <= 0.0031308 ? c * 12.92 : 1.055 * c ** (1 / 2.4) - 0.055);

export function parseHex(hex) {
    let h = hex.replace('#', '');
    if (h.length === 3) h = [...h].map(c => c + c).join('');
    return [0, 2, 4].map(i => parseInt(h.slice(i, i + 2), 16) / 255);
}

function toOklab([r, g, b]) {
    const [lr, lg, lb] = [r, g, b].map(srgbToLinear);
    const l = Math.cbrt(0.4122214708 * lr + 0.5363325363 * lg + 0.0514459929 * lb);
    const m = Math.cbrt(0.2119034982 * lr + 0.6806995451 * lg + 0.1073969566 * lb);
    const s = Math.cbrt(0.0883024619 * lr + 0.2817188376 * lg + 0.6299787005 * lb);
    return [
        0.2104542553 * l + 0.793617785 * m - 0.0040720468 * s,
        1.9779984951 * l - 2.428592205 * m + 0.4505937099 * s,
        0.0259040371 * l + 0.7827717662 * m - 0.808675766 * s,
    ];
}

function fromOklab([L, a, b]) {
    const l = (L + 0.3963377774 * a + 0.2158037573 * b) ** 3;
    const m = (L - 0.1055613458 * a - 0.0638541728 * b) ** 3;
    const s = (L - 0.0894841775 * a - 1.291485548 * b) ** 3;
    const lin = [
        4.0767416621 * l - 3.3077115913 * m + 0.2309699292 * s,
        -1.2684380046 * l + 2.6097574011 * m - 0.3413193965 * s,
        -0.0041960863 * l - 0.7034186147 * m + 1.707614701 * s,
    ];
    return lin.map(c => Math.min(1, Math.max(0, linearToSrgb(Math.min(1, Math.max(0, c))))));
}

const named = {white: [1, 1, 1], black: [0, 0, 0]};

// Resolves a token value (hex, white/black, var(), color-mix(in oklab, A, B p%)) to sRGB 0..1.
export function resolve(value, vars) {
    value = value.trim();
    const v = /^var\((--[\w-]+)\)$/.exec(value);
    if (v) {
        if (!(v[1] in vars)) throw new Error(`undefined ${v[1]}`);
        return resolve(vars[v[1]], vars);
    }
    if (value in named) return named[value];
    if (value.startsWith('#')) return parseHex(value);
    const mix = /^color-mix\(in oklab,\s*(.+?),\s*(.+?)\s+(\d+(?:\.\d+)?)%\)$/.exec(value);
    if (mix) {
        const [a, b] = [resolve(mix[1], vars), resolve(mix[2], vars)].map(toOklab);
        const t = Number(mix[3]) / 100;
        return fromOklab(a.map((x, i) => x * (1 - t) + b[i] * t));
    }
    throw new Error(`cannot resolve ${value}`);
}

export function luminance(rgb) {
    const [r, g, b] = rgb.map(srgbToLinear);
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

export function contrast(a, b) {
    const [hi, lo] = [luminance(a), luminance(b)].sort((x, y) => y - x);
    return (hi + 0.05) / (lo + 0.05);
}
