import assert from 'node:assert/strict';
import test from 'node:test';
import { matchesDashboardFilter } from '../../resources/js/dashboard-filters.js';

const item = (category) => ({ dataset: { dashboardFilterItem: category } });

test('the all filter keeps every alert and schedule category visible', () => {
    assert.equal(matchesDashboardFilter(item('overdue'), 'all'), true);
    assert.equal(matchesDashboardFilter(item('issues'), 'all'), true);
    assert.equal(matchesDashboardFilter(item('maintenance'), 'all'), true);
});

test('a category filter keeps only matching alerts or schedule entries', () => {
    assert.equal(matchesDashboardFilter(item('overdue'), 'overdue'), true);
    assert.equal(matchesDashboardFilter(item('issues'), 'overdue'), false);
    assert.equal(matchesDashboardFilter(item('maintenance'), 'inspections'), false);
    assert.equal(matchesDashboardFilter(item('inspections'), 'inspections'), true);
});
