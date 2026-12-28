const assert = require('assert');
const fs = require('fs');
const vm = require('vm');

const jquery = function () { return { on: function () {} }; };
jquery.ajaxSetup = function () {};
jquery.inArray = function (value, array) { return array.indexOf(value); };
jquery.each = function (array, callback) { array.forEach(function (item, index) { callback(index, item); }); };
const context = { $: jquery, console: console, window: {}, document: {} };
vm.runInNewContext(fs.readFileSync(__dirname + '/../js/constants.js', 'utf8'), context);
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

const activities = [
    { id: 1, distance_meters: 405, duration_sec: 100, avg_hr: 140, max_hr: 160, elevation_m: 2 },
    { id: 2, distance_meters: 600, duration_sec: 156, avg_hr: 150, max_hr: 170, elevation_m: 3 },
    { id: 3, distance_meters: 2005, duration_sec: 400, avg_hr: 0, max_hr: 155, elevation_m: 10 }
];
let summary = context.GarminMerge.summarizeActivities(activities, [1, 3]);
assert.strictEqual(summary.distance_km, 0.6);
assert.strictEqual(summary.extra_distance_km, 2.41);
assert.strictEqual(summary.duration_sec, 156);
assert.strictEqual(summary.avg_hr, 150);
assert.strictEqual(summary.max_hr, 170);
assert.strictEqual(summary.elevation_m, 3);
summary = context.GarminMerge.summarizeActivities(activities, []);
assert.strictEqual(summary.distance_km, 3.01);
assert.strictEqual(summary.extra_distance_km, 0);
assert.strictEqual(summary.duration_sec, 656);
assert.strictEqual(summary.avg_hr, 146);
summary = context.GarminMerge.summarizeActivities(activities, [1, 2, 3]);
assert.strictEqual(summary.distance_km, 0);
assert.strictEqual(summary.extra_distance_km, 3.01);
assert.strictEqual(summary.duration_sec, 0);
assert.strictEqual(summary.avg_hr, 0);
assert.strictEqual(context.GarminMerge.supportsExtraDistance(context.EventTypes.TEMPO_RUN), true);
assert.strictEqual(context.GarminMerge.supportsExtraDistance(context.EventTypes.RECOVERY_RUN), false);
assert.strictEqual(context.GarminMerge.supportsExtraDistance(context.EventTypes.SWIMMING), false);
assert.strictEqual(context.GarminMerge.distanceKmFromMeters(2005), 2.01);
console.log('Garmin merge tests passed.');
