importScripts('../vendor/turf.min.js');
const methods = import('./geo.mjs');
let boundary;
self.onmessage = async ({data}) => {
    const {id, points, radius} = data;
    if ('boundary' in data) boundary = data.boundary;
    try {
        const {coverage, bufferPoints} = await methods;
        const result = boundary ? coverage(self.turf, points, boundary, radius) :
            {preview: bufferPoints(self.turf, points, radius)};
        if (result.regions) {
            for (const row of result.regions.values()) {
                delete row.inside;
                delete row.outside;
            }
        }
        self.postMessage({id, result});
    } catch (error) {
        self.postMessage({id, error: error.message});
    }
};
