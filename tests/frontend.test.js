'use strict';

const assert = require('assert');
const { normalize, hashCandidates } = require('../assets/js/frontend.js');

// Turkish casing: dotted and dotless i must match however the visitor types them.
assert.ok(normalize('İstanbul konseri').includes(normalize('istanbul')));
assert.ok(normalize('İstanbul konseri').includes(normalize('İSTANBUL')));
assert.ok(normalize('Işık gösterisi').includes(normalize('ışık')));
assert.ok(normalize('Işık gösterisi').includes(normalize('IŞIK')));
assert.ok(normalize('WiFi var mı?').includes(normalize('WIFI')));
assert.strictEqual(normalize('  iki\n  satır '), 'iki satir');

assert.deepStrictEqual(hashCandidates(''), []);
assert.deepStrictEqual(hashCandidates('#soru'), ['soru']);
assert.deepStrictEqual(hashCandidates('#%d0%b0'), ['%d0%b0', 'а']);
assert.deepStrictEqual(hashCandidates('#%E0%A4%A'), ['%E0%A4%A']); // malformed: must not throw

console.log('frontend.js tests passed.');
