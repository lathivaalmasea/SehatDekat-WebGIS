import fs from 'node:fs';
import {createRequire} from 'node:module';
const require = createRequire(import.meta.url);
const turf = require('../assets/vendor/turf.min.js');
const [htmlPath, geoPath] = process.argv.slice(2);
if (!htmlPath || !geoPath) throw new Error('Gunakan: node scripts/prepare-dataset.mjs SSFK.html batas.geojson');
const html = fs.readFileSync(htmlPath, 'utf8');
const source = JSON.parse(html.match(/var RAW_DATA = ([^\r\n]+);/)?.[1] ?? 'null');
if (!Array.isArray(source)) throw new Error('Format RAW_DATA SSFK tidak dikenali.');
const geo = JSON.parse(fs.readFileSync(geoPath, 'utf8'));
const keys = 'danurejan gedongtengen gondokusuman gondomanan jetis kotagede kraton mantrijeron mergangsan ngampilan pakualaman tegalrejo umbulharjo wirobrajan'.split(' ');
const clean = value => String(value ?? '').trim();
const normalize = value => clean(value).toLowerCase().replace(/^kec\.\s*/, '').replace(/\s+/g, '').replace(/^margangsan$/, 'mergangsan');
const features = geo.features.filter(f => {
    const p = f.properties;
    return /^(kota[ .]*)?yogyakarta$/i.test(clean(p.wadmkk ?? p.WADMKK ?? p.kabupaten));
}).map(f => {
    const p = f.properties;
    return turf.feature(f.geometry, {kode: normalize(p.wadmkc ?? p.WADMKC ?? p.namobj ?? p.NAMOBJ)});
});
const regions = turf.featureCollection(features);
if (features.length !== 14 || keys.some(key => features.filter(f => f.properties.kode === key).length !== 1) ||
    features.some(f => !turf.booleanValid(f) || !turf.area(f))) {
    throw new Error('Diperlukan tepat 14 poligon kemantren yang valid.');
}
const category = {'Rumah Sakit': 1, Puskesmas: 2, Klinik: 3};
const accepted = [];
const skipped = [];
const positionReview = [];
for (const item of source) {
    const categoryId = category[item.jenis_pelayanan];
    if (!categoryId) continue;
    const name = clean(item.nama_sarana);
    const key = normalize(item.nama_kecamatan);
    const lat = Number(clean(item.koordinat_lat));
    const lon = Number(clean(item.koordinat_lng));
    const matchingRegion = features.find(f => f.properties.kode === key);
    const point = Number.isFinite(lat) && Number.isFinite(lon) ? turf.point([lon, lat]) : null;
    if (!point || !name || !matchingRegion || !features.some(f => turf.booleanPointInPolygon(point, f))) {
        skipped.push(name);
        continue;
    }
    if (!turf.booleanPointInPolygon(point, matchingRegion)) positionReview.push(name);
    const issued = clean(item.tgl_terbit);
    accepted.push({external_key: 'ssfk:' + item.id_md_faskes, nama: name, kategori_id: categoryId, wilayah: key,
        latitude: lat, longitude: lon, alamat: clean(item.alamat_sarana), layanan: clean(item.pelayanan),
        sumber: 'https://ssfk.jogjakota.go.id/data/', tanggal_data: /^\d{4}-\d{2}-\d{2}$/.test(issued) ? issued : null});
}
if (!accepted.length || accepted.length !== new Set(accepted.map(f => f.external_key)).size) {
    throw new Error('Dataset titik kosong atau identitas SSFK ganda.');
}
fs.mkdirSync('data/geojson', {recursive: true});
fs.writeFileSync('data/geojson/kemantren.geojson', JSON.stringify(regions) + '\n');
fs.writeFileSync('data/fasilitas-ssfk.json', JSON.stringify(accepted, null, 2) + '\n');
console.log({accepted: accepted.length, skipped, positionReview});


