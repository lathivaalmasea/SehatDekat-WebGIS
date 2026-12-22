import {haversine} from './geo.mjs';

const $ = id => document.getElementById(id);
const page = document.body.dataset.page;
const notice = $('notice');
const locationStatus = $('locationStatus');
const geoStatus = $('geoStatus');
const params = new URLSearchParams(location.search);
const center = [-7.8014, 110.3688];
const icons = ['hospital', 'heart-pulse', 'bandaid'];
const number = new Intl.NumberFormat('id-ID', {maximumFractionDigits: 2});
let map, markers, thematic, locationMarker, origin, worker, spatialRequest = 0, data, boundary, regionsChart;
let boundaryError = '';
const markerIndex = new Map();

function node(tag, className, content) {
    const el = document.createElement(tag);
    if (className) el.className = className;
    if (content !== undefined) el.textContent = content;
    return el;
}
function link(label, url, style = 'small-link', external = false) {
    const a = node('a', style, label);
    a.href = url;
    if (external) { a.target = '_blank'; a.rel = 'noopener noreferrer'; }
    return a;
}
function directions(f) {
    const query = new URLSearchParams({api: '1', destination: [f.latitude, f.longitude].join(',')});
    if (origin) query.set('origin', origin.join(','));
    return 'https://www.google.com/maps/dir/?' + query;
}
function setNotice(message = '') {
    notice.textContent = message;
    notice.hidden = !message;
}
function resetMap() {
    if (!map) return;
    if (boundary) map.fitBounds(L.geoJSON(boundary).getBounds(), {padding: [18, 18], maxZoom: 14});
    else map.setView(center, 13);
}
function startMap() {
    if (!$('map')) return;
    if (!window.L) {
        $('map').append(node('p', 'map-message', 'Leaflet tidak dapat dimuat.'));
        return;
    }
    map = L.map('map', {scrollWheelZoom: false}).setView(center, 13);
    const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        maxZoom: 19
    }).addTo(map);
    let tileNote;
    tiles.on('tileerror', () => {
        if (!tileNote) {
            tileNote = node('span', 'tile-note', 'Peta dasar memerlukan internet');
            $('map').append(tileNote);
        }
    });
    thematic = L.featureGroup().addTo(map);
    markers = L.layerGroup().addTo(map);
    $('reset')?.addEventListener('click', resetMap);
    if (page === 'nearby') {
        map.getContainer().classList.add('location-picker');
        map.on('click', event => setOrigin([event.latlng.lat, event.latlng.lng], 'Titik manual dipilih.'));
    }
}
function makeLegend(extra = []) {
    const legend = $('legend');
    if (!legend) return;
    legend.replaceChildren(...[...data.categories.map(c => [c.nama, c.warna]), ...extra].map(([name, color]) => {
        const item = node('span', 'legend-item', name);
        const dot = node('i', 'dot');
        dot.style.background = color;
        item.prepend(dot);
        return item;
    }));
}
function setOrigin(point, message) {
    origin = point;

    locationStatus.textContent = message + ' Jarak ditampilkan secara garis lurus.';
    if (map) {
        if (locationMarker) locationMarker.remove();
        locationMarker = L.circleMarker(point, {pane: 'markerPane', radius: 9, color: '#fff', weight: 3,
            fillColor: '#0f172a', fillOpacity: 1}).bindTooltip('Lokasi pilihan').addTo(map);
        map.setView(point, Math.max(map.getZoom(), 13));
    }
    render();
}
function addMarkers(rows) {
    if (!map) return;
    markers.clearLayers();
    markerIndex.clear();
    for (const f of rows) {
        const popup = node('div', 'popup');
        popup.append(node('strong', '', f.nama), node('p', '', f.kategori + ' · ' + f.wilayah),
            node('p', '', f.alamat || 'Alamat belum tercatat'),
            link('Detail fasilitas', 'detail.php?id=' + f.id));
        const marker = L.circleMarker([f.latitude, f.longitude], {
            radius: 7, color: '#fff', weight: 2, fillColor: f.warna, fillOpacity: 1
        }).bindPopup(popup).addTo(markers);
        markerIndex.set(String(f.id), marker);
    }
}
function focusFacility(f) {

    const marker = markerIndex.get(String(f.id));
    if (!marker) return;
    if (origin) {
        map.fitBounds([origin, marker.getLatLng()], {padding: [42, 42], maxZoom: 16});
    } else map.setView(marker.getLatLng(), 16);
    marker.openPopup();
}
function metric(label, value, icon, color) {
    const card = node('article', 'panel metric');
    const badge = node('span', 'metric-icon');
    badge.style.color = color;
    badge.append(node('i', 'bi bi-' + icon));
    card.append(badge, node('span', 'metric-label', label), node('strong', '', value));
    return card;
}
function counts(rows, field) {
    const result = new Map();
    for (const f of rows) result.set(String(f[field]), (result.get(String(f[field])) || 0) + 1);
    return result;
}
function categoryList(byCategory) {
    $('categoryList')?.replaceChildren(...data.categories.map(c => {
        const row = node('div', 'distribution-row');
        const dot = node('i', 'dot');
        dot.style.background = c.warna;
        row.append(dot, node('span', '', c.nama), node('strong', '', byCategory.get(String(c.id)) || 0));
        return row;
    }));
}
function drawChart(id, type, labels, values, backgroundColor) {
    if (!$(id) || !window.Chart) return null;
    return new Chart($(id), {type, data: {labels, datasets: [{label: 'Fasilitas', data: values,
        backgroundColor, borderWidth: 0, borderRadius: type === 'bar' ? 5 : 0}]}, options: {
        responsive: true, maintainAspectRatio: false, animation: false, plugins: {legend: {display: false}},
        ...(type === 'bar' ? {scales: {y: {beginAtZero: true, ticks: {precision: 0}}, x: {grid: {display: false}}}} : {cutout: '72%'})
    }});
}
function drawRegions(byRegion) {
    regionsChart?.destroy();
    regionsChart = drawChart('regionsChart', 'bar', data.regions.map(w => w.nama),
        data.regions.map(w => byRegion.get(String(w.id)) || 0), '#0f766e');
}
function dashboard(rows) {
    const byCategory = counts(rows, 'kategori_id');
    $('metrics').replaceChildren(metric('Total fasilitas', rows.length, 'geo-alt', '#0f766e'),
        ...data.categories.map((c, i) => metric(c.nama, byCategory.get(String(c.id)) || 0, icons[i] || 'plus-circle', c.warna)));
    categoryList(byCategory);
    drawChart('categoriesChart', 'doughnut', data.categories.map(c => c.nama),
        data.categories.map(c => byCategory.get(String(c.id)) || 0), data.categories.map(c => c.warna));
    drawRegions(counts(rows, 'wilayah_id'));
}
function list(rows) {
    const results = $('results');
    if (!results) return;
    if (page === 'nearby' && !origin) {
        results.replaceChildren(node('p', 'empty', 'Pilih lokasi untuk mengurutkan fasilitas berdasarkan jarak.'));
        return;
    }
    if (!rows.length) {
        results.replaceChildren(node('p', 'empty', 'Tidak ada fasilitas yang sesuai dengan filter.'));
        return;
    }
    const ranked = rows.map(f => ({f, km: origin ? haversine(origin, [Number(f.latitude), Number(f.longitude)]) : null}));
    if (origin) ranked.sort((a, b) => a.km - b.km || a.f.nama.localeCompare(b.f.nama, 'id'));
    results.replaceChildren(...ranked.map(({f, km}) => {
        const card = node('article', 'result');
        const dot = node('i', 'dot');
        dot.style.background = f.warna;
        const category = node('span', 'legend-item', f.kategori + ' · ' + f.wilayah);
        category.prepend(dot);
        const actions = node('div', 'actions');
        actions.append(link('Detail', 'detail.php?id=' + f.id));
        if (map) {
            const show = node('button', 'btn btn-sm btn-outline-secondary', 'Lihat di peta');
            show.type = 'button';
            show.addEventListener('click', () => focusFacility(f));
            actions.append(show);
        }
        if (origin) actions.append(link('Petunjuk arah', directions(f), 'small-link', true));
        card.append(category, node('h3', '', f.nama), node('p', '', f.alamat || 'Alamat belum tercatat'));
        if (km !== null) card.append(node('strong', 'distance', number.format(km) + ' km garis lurus'));
        card.append(actions);
        return card;
    }));
}
function detail(f) {
    const root = $('detail');
    if (!f) { root.append(node('p', '', 'Fasilitas tidak ditemukan.')); return; }
    root.append(node('span', 'tag', f.kategori), node('h1', '', f.nama));
    const attributes = node('dl');
    for (const [label, value] of [
        ['Alamat', f.alamat], ['Wilayah', f.wilayah + ' · ' + f.kota], ['Koordinat (lintang, bujur)', f.latitude + ', ' + f.longitude],
        ['Layanan', f.layanan], ['Kontak', f.kontak], ['Sumber', f.sumber], ['Tanggal data', f.tanggal_data]
    ]) attributes.append(node('dt', '', label), node('dd', '', value || 'Belum tercatat'));
    const actions = node('div', 'actions');
    actions.append(link('Lihat di peta', 'peta.php?id=' + f.id, 'btn btn-primary'),
        link('Petunjuk arah', directions(f), 'btn btn-outline-secondary', true));
    root.append(attributes, actions);
}
const km = area => number.format(area / 1e6) + ' km²';
const percent = result => number.format(result.covered / result.area * 100) + '%';
function spatial(rows) {
    const id = ++spatialRequest;
    if (!rows.length) {
        drawSpatial(rows, null, boundary ? 'Tidak ada fasilitas pada kategori ini. Statistik cakupan tidak dihitung.' : boundaryError);
        return;
    }
    try {
        const initializing = !worker;
        worker ??= new Worker('assets/js/spatial-worker.js');
        const reportError = () => drawSpatial(rows, null, 'Analisis gagal. Periksa library Turf dan geometri batas.');
        worker.onerror = reportError;
        worker.onmessage = ({data}) => {
            if (data.id !== spatialRequest) return;
            if (data.error) reportError();
            else drawSpatial(rows, data.result, boundary ? 'Batas administrasi: Geoportal Pemerintah Daerah DIY.' : boundaryError);
        };
        drawSpatial(rows, null, 'Menghitung cakupan geografis…');
        worker.postMessage({id, points: rows.map(f => [Number(f.longitude), Number(f.latitude)]),
            radius: Number($('radius').value), ...(initializing ? {boundary} : {})});
    } catch {
        drawSpatial(rows, null, 'Analisis tidak dapat dimulai pada browser ini.');
    }
}
function drawSpatial(rows, result, message) {
    const byRegion = counts(rows, 'wilayah_id');
    thematic?.clearLayers();
    geoStatus.textContent = message;
    if (thematic && boundary) {
        const max = Math.max(1, ...byRegion.values());
        L.geoJSON(boundary, {style: f => ({
            color: '#0f766e', weight: 1.3, fillColor: '#0f766e',
            fillOpacity: page === 'distribution' ? 0.08 + 0.57 * (byRegion.get(String(data.regions.find(w => w.kode === f.properties.kode)?.id)) || 0) / max : 0.04
        }), onEachFeature: (f, layer) => {
            const region = data.regions.find(w => w.kode === f.properties.kode);
            const count = byRegion.get(String(region?.id)) || 0;
            layer.bindTooltip(node('span', '', (region?.nama || f.properties.kode) + ' · ' + count + ' fasilitas'));
        }}).addTo(thematic);
        if (page === 'analysis' && result?.total) {
            for (const [feature, color] of [[result.total.outside, '#f59e0b'], [result.total.inside, '#14b8a6']]) {
                if (feature) L.geoJSON(feature, {interactive: false, style: {color, weight: 1, fillOpacity: .30}}).addTo(thematic);
            }
        }
        markers.eachLayer(marker => marker.bringToFront());
    }
    if (map && page === 'analysis' && result?.preview) {
        L.geoJSON(result.preview, {interactive: false, style: {color: '#14b8a6', fillOpacity: .27}}).addTo(thematic);
        markers.eachLayer(marker => marker.bringToFront());
    }
    makeLegend(page === 'analysis' && result?.preview ? [['Buffer sebelum klip', '#14b8a6']] :
        page === 'analysis' && result?.total ? [['Dalam radius', '#14b8a6'], ['Di luar radius', '#f59e0b']] :
        page === 'distribution' && boundary ? [['Teal lebih gelap: lebih banyak fasilitas', '#0f766e']] : []);
    const total = result?.total;
    $('metrics').replaceChildren(metric('Fasilitas dianalisis', rows.length, 'geo-alt', '#0f766e'),
        metric('Dalam radius', total ? km(total.covered) : '—', 'check-circle', '#0f766e'),
        metric('Di luar radius', total ? km(total.uncovered) : '—', 'bounding-box', '#b45309'),
        metric('Cakupan wilayah', total ? percent(total) : '—', 'pie-chart', '#0284c7'));
    const table = $('comparison').tBodies[0];
    table.replaceChildren(...data.regions.map(w => {
        const row = node('tr');
        const r = result?.regions?.get(w.kode);
        row.append(node('th', '', w.nama), node('td', '', byRegion.get(String(w.id)) || 0),
            ...['area', 'covered', 'uncovered'].map(key => node('td', '', r ? km(r[key]) : '—')),
            node('td', '', r ? percent(r) : '—'));
        return row;
    }));
    if (page === 'distribution') {
        categoryList(counts(rows, 'kategori_id'));
        drawRegions(byRegion);
    }
}
function render() {
    if (!data) return;
    const term = $('search')?.value.trim().toLocaleLowerCase('id') || '';
    const category = $('category')?.value;
    const region = $('region')?.value;
    const rows = data.facilities.filter(f => (!term || f.nama.toLocaleLowerCase('id').includes(term)) &&
        (!category || String(f.kategori_id) === category) && (!region || String(f.wilayah_id) === region));
    addMarkers(rows);
    list(rows);
    if (page === 'analysis' || page === 'distribution') spatial(rows);
    if (page === 'dashboard') dashboard(rows);
}
async function loadBoundary() {
    try {
        const response = await fetch('data/geojson/kemantren.geojson');
        if (!response.ok) throw new Error();
        const geo = await response.json();
        if (geo.type !== 'FeatureCollection' || !geo.features?.length) throw new Error();
        const codes = new Set(geo.features.map(f => f.properties?.kode));
        if (data.regions.some(w => !codes.has(w.kode)) || codes.size !== geo.features.length ||
            codes.size !== data.regions.length) throw new Error();
        boundary = geo;
        resetMap();
    } catch {
        boundaryError = 'Batas kemantren belum tersedia, tidak lengkap, atau tidak cocok dengan kode di database. Luas dan persentase belum dihitung.';
    }
}
async function init() {
    startMap();
    try {
        const id = params.get('id');
        const response = await fetch('api/fasilitas.php' + (page === 'detail' && id ? '?id=' + encodeURIComponent(id) : ''));
        data = await response.json();
        if (!response.ok) throw new Error(data.error);
        setNotice(data.facilities.length || page === 'detail' ? '' : 'Inventaris fasilitas kosong. Impor dataset atau tambahkan fasilitas melalui Administrator.');
        if (page === 'detail') { detail(id ? data.facilities[0] : null); return; }
        for (const [id, values] of [['category', data.categories], ['region', data.regions]]) {
            if ($(id)) for (const item of values) $(id).add(new Option(item.nama, item.id));
        }
        if (map || page === 'analysis' || page === 'distribution') await loadBoundary();
        if (map && boundary && ['dashboard', 'peta', 'nearby'].includes(page)) {
            L.geoJSON(boundary, {interactive: false, style: {color: '#0f766e', weight: 1, fillOpacity: .04}}).addTo(thematic);
        }
        makeLegend(page === 'nearby' ? [['Lokasi pilihan', '#0f172a']] : []);
        render();
        for (const id of ['search', 'category', 'region', 'radius']) $(id)?.addEventListener('input', render);
        if (page === 'peta' && id) {
            const f = data.facilities.find(f => String(f.id) === id);
            if (f) focusFacility(f);
            else setNotice('Fasilitas pilihan tidak ditemukan.');
        }
        $('locate')?.addEventListener('click', () => {
            if (!navigator.geolocation) {
                locationStatus.textContent = 'GPS browser tidak tersedia. Klik peta untuk memilih lokasi.';
                return;
            }
            const button = $('locate');
            button.disabled = true;
            locationStatus.textContent = 'Mencari lokasi perangkat…';
            navigator.geolocation.getCurrentPosition(({coords}) => {
                button.disabled = false;
                setOrigin([coords.latitude, coords.longitude], 'Lokasi perangkat ditemukan.');
            }, () => {
                button.disabled = false;
                locationStatus.textContent = 'GPS tidak tersedia atau izin ditolak. Klik peta untuk memilih lokasi.';
            }, {timeout: 10000, maximumAge: 15000});
        });
    } catch (error) {
        setNotice(error.message || 'Data gagal dimuat.');
    }
}
init();




