const assert = require('assert');
const fs = require('fs');
const vm = require('vm');

const jquery = function () { return { on: function () {} }; };
jquery.ajaxSetup = function () {};
const context = { $: jquery, console: console, window: {}, document: {} };
vm.runInNewContext(fs.readFileSync(__dirname + '/../js/functions.js', 'utf8'), context);

let query = context.GarminMerge.parseQuery('?mergeGarmin=6%2C5&other=1');
assert.deepStrictEqual(Array.from(query.ids), ['6', '5']);
assert.strictEqual(query.cleanQuery, '?other=1');
query = context.GarminMerge.parseQuery('?other=1&mergeGarmin=6,5');
assert.deepStrictEqual(Array.from(query.ids), ['6', '5']);
assert.strictEqual(query.cleanQuery, '?other=1');
assert.strictEqual(context.GarminMerge.parseQuery('?mergeGarmin=6%2').ids, null);
context.window.gTwoDecimalDistance = false;
assert.strictEqual(context.EventDialog.formatDistanceForInput(1.05), '01.1');
context.EventDialog.forceTwoDecimalDistance = true;
assert.strictEqual(context.EventDialog.formatDistanceForInput(1.05), '01.05');
console.log('Garmin merge query tests passed.');
