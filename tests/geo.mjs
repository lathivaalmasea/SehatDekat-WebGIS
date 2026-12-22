import assert from 'node:assert/strict';
import fs from 'node:fs';
import {createRequire} from 'node:module';
import {haversine, coverage} from '../assets/js/geo.mjs';
const turf = createRequire(import.meta.url)('../assets/vendor/turf.min.js');
assert.equal(haversine([0, 0], [0, 0]), 0);
assert.ok(Math.abs(haversine([0, 0], [0, 1]) - 111.19508) < 0.00001);
assert.equal(haversine([-7, 110], [-8, 111]), haversine([-8, 111], [-7, 110]));
const boundary = JSON.parse(fs.readFileSync(new URL('../data/geojson/kemantren.geojson', import.meta.url)));
const rows = JSON.parse(fs.readFileSync(new URL('../data/fasilitas-ssfk.json', import.meta.url)));
assert.equal(boundary.features.length, 14);
const points = rows.map(f => [f.longitude, f.latitude]);
const outputs = [1, 3, 5].map(radius => coverage(turf, points, boundary, radius));
for (const {total, regions} of outputs) {
    assert.equal(regions.size, 14);
    for (const row of [total, ...regions.values()]) {
        assert.ok(row.covered >= 0 && row.uncovered >= 0);
        assert.ok(Math.abs(row.covered + row.uncovered - row.area) < row.area * .0001);
        for (const f of [row.inside, row.outside].filter(Boolean)) assert.ok(turf.booleanValid(f));
    }
}
assert.ok(outputs[0].total.covered < outputs[1].total.covered);
assert.ok(outputs[1].total.covered <= outputs[2].total.covered + .01);
const single = coverage(turf, [points[0]], boundary, 1).total.covered;
const duplicate = coverage(turf, [points[0], points[0]], boundary, 1).total.covered;
assert.ok(Math.abs(single - duplicate) < .01);
assert.throws(() => coverage(turf, points, turf.featureCollection([]), 1));
console.log('LULUS Haversine, batas 14 kemantren, radius 1/3/5 km, klip, area pelengkap, union duplikat, dan geometri kosong.');
console.log(outputs.map((out, i) => ({radius_km: [1, 3, 5][i], luas_km2: out.total.area / 1e6,
    dalam_km2: out.total.covered / 1e6, luar_km2: out.total.uncovered / 1e6})));

