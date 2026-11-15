import { test } from 'node:test';
import assert from 'node:assert/strict';
import { project, polygonPath } from './map-projection.js';

test('Indonesia bounds preserve aspect and north-up orientation', () => {
    assert.deepEqual(project([94.5, 6.5]), [30, 30]);
    assert.deepEqual(project([141.5, -11.5]), [970, 390]);
    assert.deepEqual(project([106.8, -6.2]), [276, 284]);
    assert.ok(project([140, -2])[0] > project([95, -2])[0]);
    assert.ok(project([110, 5])[1] < project([110, -10])[1]);
});

test('polygon vertices use the exact same projection as partner coordinates', () => {
    const jakarta = [106.8, -6.2];
    const [x, y] = project(jakarta);
    assert.equal(polygonPath([[jakarta, [107, -6], jakarta]]), `M${x},${y}L280,280L${x},${y}Z`);
});
