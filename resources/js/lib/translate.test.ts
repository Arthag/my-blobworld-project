import assert from 'node:assert/strict';
import { test } from 'node:test';

import { choosePlural, fill, translate } from './translate.ts';

test('two plain forms: one, then other', () => {
    assert.equal(choosePlural('one coin|many coins', 1), 'one coin');
    assert.equal(choosePlural('one coin|many coins', 0), 'many coins');
    assert.equal(choosePlural('one coin|many coins', 5), 'many coins');
});

test('explicit counts and ranges', () => {
    const text = '{0} no coins|{1} :count coin|[2,*] :count coins';
    assert.equal(choosePlural(text, 0), 'no coins');
    assert.equal(choosePlural(text, 1), ':count coin');
    assert.equal(choosePlural(text, 2), ':count coins');
    assert.equal(choosePlural(text, 1000), ':count coins');
    assert.equal(choosePlural('[0,1] few|[2,5] some|[6,*] many', 4), 'some');
});

test('text without a pipe is returned unchanged', () => {
    assert.equal(choosePlural('Nothing to choose', 3), 'Nothing to choose');
});

test('numbers are formatted for the locale', () => {
    assert.equal(fill(':n coins', { n: 1234.5 }, 'en'), '1,234.5 coins');
    assert.equal(fill(':n Münzen', { n: 1234.5 }, 'de'), '1.234,5 Münzen');
    assert.equal(fill(':name hat :n', { name: 'Bluppy', n: 3 }, 'de'), 'Bluppy hat 3');
});

test('longer placeholder names win', () => {
    assert.equal(fill(':counter :count', { count: 1, counter: 'x' }, 'en'), 'x 1');
});

test('translate: plural entries in both languages and missing keys', () => {
    const en = { 'coins.count': '{1} :count coin|[0,*] :count coins' };
    const de = { 'coins.count': '{1} :count Münze|[0,*] :count Münzen' };
    assert.equal(translate(en, 'en', 'coins.count', {}, 1), '1 coin');
    assert.equal(translate(en, 'en', 'coins.count', {}, 10), '10 coins');
    assert.equal(translate(de, 'de', 'coins.count', {}, 1), '1 Münze');
    assert.equal(translate(de, 'de', 'coins.count', {}, 1500), '1.500 Münzen');

    const missing: string[] = [];
    assert.equal(translate(en, 'en', 'nope.key', {}, undefined, (key) => missing.push(key)), 'nope.key');
    assert.deepEqual(missing, ['nope.key']);
});
