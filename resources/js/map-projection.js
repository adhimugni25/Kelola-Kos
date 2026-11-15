// Equirectangular projection: 20 SVG units per degree on both axes.
export function project([longitude, latitude]) {
    return [Number(((longitude - 94.5) * 20 + 30).toFixed(4)), Number(((6.5 - latitude) * 20 + 30).toFixed(4))];
}

export function polygonPath(rings) {
    return rings.map((ring) => ring.map((point, index) => `${index ? 'L' : 'M'}${project(point).join(',')}`).join('') + 'Z').join('');
}
