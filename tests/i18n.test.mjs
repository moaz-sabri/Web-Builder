import test from 'node:test';
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';

const ar = JSON.parse(await readFile('src/i18n/ar.json', 'utf8'));
const en = JSON.parse(await readFile('src/i18n/en.json', 'utf8'));

test('Arabic and English have the same keys, none empty', () => {
    assert.deepEqual(Object.keys(ar).sort(), Object.keys(en).sort());
    for (const k of Object.keys(en)) assert.ok(ar[k].trim() && en[k].trim(), k);
});

test('every t() key used in the templates exists', async () => {
    const { readdir } = await import('node:fs/promises');
    for (const f of await readdir('templates', { recursive: true })) {
        if (!f.endsWith('.twig')) continue;
        const text = await readFile(`templates/${f}`, 'utf8');
        for (const [, key] of text.matchAll(/\bt\('([a-z0-9_.]+)'/g)) assert.ok(key in en, `${f}: ${key}`);
    }
});
