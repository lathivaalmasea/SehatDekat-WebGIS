export function haversine(a, b) {
    const radians = degrees => degrees * Math.PI / 180;
    const lat = radians(b[0] - a[0]);
    const lon = radians(b[1] - a[1]);
    const h = Math.sin(lat / 2) ** 2 + Math.cos(radians(a[0])) *
        Math.cos(radians(b[0])) * Math.sin(lon / 2) ** 2;
    return 6371.0088 * 2 * Math.asin(Math.sqrt(Math.min(1, h)));
}
const merge = (turf, items) => items.length > 1 ? turf.union(turf.featureCollection(items)) : items[0] ?? null;
export function bufferPoints(turf, points, radius) {
    if (!Number.isFinite(radius) || radius <= 0 || points.some(([lon, lat]) =>
        !Number.isFinite(lon) || Math.abs(lon) > 180 || !Number.isFinite(lat) || Math.abs(lat) > 90)) {
        throw new Error('Titik atau radius tidak valid.');
    }
    return merge(turf, points.map(point => turf.buffer(turf.point(point), radius, {units: 'kilometers', steps: 32})));
}
export function coverage(turf, points, regions, radius) {
    if (regions.type !== 'FeatureCollection' || !regions.features.length ||
        regions.features.some(feature => !['Polygon', 'MultiPolygon'].includes(feature.geometry?.type) ||
            !turf.booleanValid(feature) || !turf.area(feature))) {
        throw new Error('Geometri batas wilayah tidak valid.');
    }
    const buffered = bufferPoints(turf, points, radius);
    const calc = boundary => {
        const area = turf.area(boundary);
        const pair = buffered && turf.featureCollection([boundary, buffered]);
        const inside = pair ? turf.intersect(pair) : null;
        const outside = pair ? turf.difference(pair) : boundary;
        const covered = turf.area(inside ? inside : turf.featureCollection([]));
        return {area, covered, uncovered: outside ? turf.area(outside) : 0, inside, outside};
    };
    return {total: calc(merge(turf, regions.features)), regions: new Map(regions.features.map(f => [f.properties.kode, calc(f)]))};
}


