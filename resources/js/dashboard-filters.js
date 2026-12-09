export function matchesDashboardFilter(item, selectedFilter) {
    return selectedFilter === 'all' || item.dataset.dashboardFilterItem === selectedFilter;
}
