const assert = require('assert');
const fs = require('fs');
const vm = require('vm');

const jquery = function () { return { on: function () {} }; };
jquery.ajaxSetup = function () {};
const context = { $: jquery, console: console, window: {}, document: {} };
vm.runInNewContext(fs.readFileSync(__dirname + '/../js/functions.js', 'utf8'), context);

const html = context.GarminLaps.render('<unsafe>', [[400, 100], [600, 156], [800, 208], [1200, 312]]);
assert(html.includes('&lt;unsafe&gt;'));
assert(!html.includes('<unsafe>'));
assert.strictEqual((html.match(/<tr>/g) || []).length, 5);
assert.strictEqual((html.match(/<th>/g) || []).length, 3);
assert(html.includes('4:10'));
assert(html.includes('4:20'));
assert.strictEqual(context.GarminLaps.table([]), '');
let query = context.GarminMerge.parseQuery('?mergeGarmin=6%2C5&other=1');
assert.deepStrictEqual(Array.from(query.ids), ['6', '5']);
assert.strictEqual(query.cleanQuery, '?other=1');
query = context.GarminMerge.parseQuery('?other=1&mergeGarmin=6,5');
assert.deepStrictEqual(Array.from(query.ids), ['6', '5']);
assert.strictEqual(query.cleanQuery, '?other=1');
assert.strictEqual(context.GarminMerge.parseQuery('?mergeGarmin=6%2').ids, null);
console.log('Garmin lap rendering tests passed.');
