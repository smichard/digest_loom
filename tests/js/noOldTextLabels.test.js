import {readdirSync, readFileSync, statSync} from 'node:fs';
import {join} from 'node:path';
import {expect, test} from 'vitest';

const files = dir => readdirSync(dir).flatMap(name => {
    const path = join(dir, name);
    return statSync(path).isDirectory() ? files(path) : [path];
});

test('no user-visible label calls the texts "Body text" or "Closing text"', () => {
    const hits = [...files('resources/js'), ...files('resources/views')]
        .filter(path => /\.(vue|js|php)$/.test(path))
        .filter(path => /body text|closing text/i.test(readFileSync(path, 'utf8')));

    expect(hits).toEqual([]);
});
