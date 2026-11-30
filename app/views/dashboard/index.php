<?php
$firstName = explode(' ', $_SESSION['employee_name'] ?? 'User')[0];
$harvestByVariety = $harvestByVariety ?? [];
$productionOverview = $productionOverview ?? [];
$harvestTotalAllTime = array_sum(array_map('floatval', array_column($harvestByVariety, 'total_kg')));
$productionTotal = array_sum(array_map('intval', array_column($productionOverview, 'batch_count')));
$harvestRows = array_values(array_filter($harvestByVariety, static function ($row) {
    return (float) $row['total_kg'] > 0;
}));
$harvestColors = ['#24633D', '#4E8961', '#82A98C', '#B4C9B8', '#B3834E', '#64786A'];
?>

<section class="dashboard-welcome">
    <img class="dashboard-welcome-image" src="<?= BASE_URL ?>/images/mushroom-farm.jpg" alt="" aria-hidden="true">
    <div class="dashboard-welcome-content">
        <span class="eyebrow"><?= $isOwner ? 'Farm operations overview' : 'Business management overview' ?></span>
        <h2>Welcome back, <?= e($firstName) ?></h2>
        <p><?= $isOwner ? 'Your cultivation and harvest activity at a glance.' : 'Your sales and delivery activity at a glance.' ?></p>
        <span class="welcome-date"><i class="bi bi-calendar3" aria-hidden="true"></i> <?= date('l, F j, Y') ?></span>
    </div>
</section>

<?php if ($isOwner): ?>
<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon stat-icon--green"><i data-lucide="boxes"></i></div>
            <div class="stat-value"><?= (int) $activeBatches ?></div>
            <div class="stat-label">Active Batches</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon stat-icon--amber"><i data-lucide="chart-no-axes-combined"></i></div>
            <div class="stat-value"><?= number_format((float) $totalHarvest, 1) ?> <small>kg</small></div>
            <div class="stat-label">Harvest This Month</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon stat-icon--yellow"><i data-lucide="package-search"></i></div>
            <div class="stat-value"><?= (int) $lowStockCount ?></div>
            <div class="stat-label">Low Stock Items</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon stat-icon--indigo"><i data-lucide="truck"></i></div>
            <div class="stat-value"><?= (int) $pendingDeliveries ?></div>
            <div class="stat-label">Pending Deliveries</div>
        </div>
    </div>
</div>

<?php if ($isOwner): ?>
    <div class="owner-metrics mb-3" aria-label="Owner business summary">
        <div class="owner-metric"><span>Sales this month</span><strong><?= peso($salesThisMonth) ?></strong></div>
        <div class="owner-metric"><span>Expenses this month</span><strong><?= peso($expensesThisMonth) ?></strong></div>
        <div class="owner-metric"><span>Active employees</span><strong><?= (int) $activeEmployees ?></strong></div>
    </div>
<?php endif; ?>

<div class="row g-3 mb-3">
    <?php if ($isOwner): ?>
        <div class="col-lg-7">
            <section class="card-panel h-100 dashboard-chart-panel" aria-labelledby="sales-trend-heading">
                <div class="dashboard-section-heading">
                    <h6 id="sales-trend-heading"><span class="chart-heading-icon"><i data-lucide="chart-no-axes-combined" aria-hidden="true"></i></span>Sales trend</h6>
                    <span class="chart-period">Last 6 months</span>
                </div>
                <div class="chart-container"><canvas id="salesTrendChart" aria-label="Sales trend over the last six months"></canvas></div>
            </section>
        </div>
        <div class="col-lg-5">
    <?php else: ?>
        <div class="col-lg-12">
    <?php endif; ?>
        <section class="card-panel h-100 dashboard-chart-panel" aria-labelledby="harvest-variety-heading">
            <div class="dashboard-section-heading">
                <h6 id="harvest-variety-heading"><span class="chart-heading-icon"><i data-lucide="chart-pie" aria-hidden="true"></i></span>Harvest by variety</h6>
                <span class="chart-period">All-time yield</span>
            </div>
            <?php if ($harvestTotalAllTime > 0): ?>
                <div class="harvest-chart-layout">
                    <div class="harvest-donut-wrap">
                        <canvas id="harvestVarietyChart" aria-label="Harvest weight by mushroom variety"></canvas>
                        <div class="harvest-donut-center" aria-hidden="true">
                            <strong><?= number_format($harvestTotalAllTime, 1) ?></strong>
                            <span>Total kg</span>
                        </div>
                    </div>
                    <div class="harvest-legend" aria-label="Harvest by variety values and percentages">
                        <?php foreach ($harvestRows as $index => $row): ?>
                            <?php $percentage = $harvestTotalAllTime > 0 ? ((float) $row['total_kg'] / $harvestTotalAllTime) * 100 : 0; ?>
                            <div class="harvest-legend-row">
                                <div class="harvest-legend-name">
                                    <span class="harvest-legend-dot" data-color-index="<?= $index % count($harvestColors) ?>" style="background:<?= e($harvestColors[$index % count($harvestColors)]) ?>"></span>
                                    <span><?= e($row['mushroom_variety']) ?></span>
                                </div>
                                <div class="harvest-legend-value">
                                    <?= number_format((float) $row['total_kg'], 1) ?> kg
                                    <small><?= number_format($percentage, 0) ?>%</small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="dashboard-empty">Harvest data will appear here once a harvest is recorded.</div>
            <?php endif; ?>
        </section>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <section class="card-panel h-100" aria-labelledby="production-overview-heading">
            <div class="dashboard-section-heading">
                <h6 id="production-overview-heading">Production overview</h6>
                <span class="section-note"><?= $productionTotal ?> total batches</span>
            </div>
            <?php if ($productionTotal > 0): ?>
                <div class="production-overview-list">
                    <?php foreach ($productionOverview as $row): ?>
                        <?php $batchCount = (int) $row['batch_count']; ?>
                        <div class="production-overview-row">
                            <span class="status-name"><?= e($row['status']) ?></span>
                            <span class="production-progress" aria-label="<?= e($row['status']) ?>: <?= $batchCount ?> batches">
                                <span class="status-<?= e(strtolower($row['status'])) ?>" style="width:<?= number_format(($batchCount / $productionTotal) * 100, 2, '.', '') ?>%"></span>
                            </span>
                            <span class="status-count"><?= $batchCount ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="dashboard-empty">Production batches will appear here when created.</div>
            <?php endif; ?>
        </section>
    </div>
    <div class="col-lg-7">
        <section class="card-panel h-100" aria-labelledby="upcoming-harvests-heading">
            <div class="dashboard-section-heading">
                <h6 id="upcoming-harvests-heading">Upcoming harvests</h6>
                <a class="section-note text-decoration-none" href="<?= BASE_URL ?>/production">View production <i class="bi bi-arrow-up-right"></i></a>
            </div>
            <?php if (!empty($upcomingHarvests)): ?>
                <div class="upcoming-list">
                    <?php foreach ($upcomingHarvests as $batch): ?>
                        <div class="upcoming-row">
                            <span class="activity-mark"><i data-lucide="calendar-days" aria-hidden="true"></i></span>
                            <div class="upcoming-copy">
                                <div class="upcoming-title"><?= e($batch['batch_code']) ?> <span class="text-muted fw-normal">· <?= e($batch['mushroom_variety']) ?></span></div>
                                <div class="upcoming-detail"><?= e($batch['status']) ?></div>
                            </div>
                            <span class="upcoming-date"><?= niceDate($batch['expected_harvest_date'], 'M j, Y') ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="dashboard-empty">No upcoming harvest dates are scheduled.</div>
            <?php endif; ?>
        </section>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <section class="card-panel h-100" aria-labelledby="recent-harvests-heading">
            <div class="dashboard-section-heading">
                <h6 id="recent-harvests-heading">Recent harvests</h6>
                <a class="section-note text-decoration-none" href="<?= BASE_URL ?>/harvest">View all <i class="bi bi-arrow-up-right"></i></a>
            </div>
            <?php if (!empty($recentHarvests)): ?>
                <div class="activity-list">
                    <?php foreach ($recentHarvests as $harvest): ?>
                        <div class="activity-row">
                            <span class="activity-mark"><i data-lucide="wheat" aria-hidden="true"></i></span>
                            <div class="activity-copy">
                                <div class="activity-title"><?= e($harvest['batch_code']) ?> · <?= e($harvest['mushroom_variety']) ?></div>
                                <div class="activity-detail"><?= number_format((float) $harvest['weight_kg'], 2) ?> kg · Grade <?= e($harvest['grade']) ?></div>
                            </div>
                            <span class="activity-date"><?= niceDate($harvest['harvest_date'], 'M j') ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="dashboard-empty">No harvest records yet.</div>
            <?php endif; ?>
        </section>
    </div>
    <div class="col-lg-4">
        <section class="card-panel h-100" aria-labelledby="recent-activities-heading">
            <div class="dashboard-section-heading">
                <h6 id="recent-activities-heading">Recent activities</h6>
                <span class="section-note">Latest recorded activity</span>
            </div>
            <?php if (!empty($recentActivities)): ?>
                <div class="activity-list">
                    <?php foreach ($recentActivities as $activity): ?>
                        <div class="activity-row">
                            <span class="activity-mark">
                                <i data-lucide="<?= $activity['activity_type'] === 'Sale recorded' ? 'receipt' : ($activity['activity_type'] === 'Harvest recorded' ? 'wheat' : 'settings-2') ?>" aria-hidden="true"></i>
                            </span>
                            <div class="activity-copy">
                                <div class="activity-title"><?= e($activity['activity_type']) ?></div>
                                <div class="activity-detail"><?= e($activity['activity_detail']) ?></div>
                            </div>
                            <div class="text-end">
                                <div class="activity-date"><?= niceDate($activity['activity_date'], 'M j') ?></div>
                                <div class="activity-detail">
                                    <?= $activity['activity_unit'] === 'PHP' ? peso($activity['activity_value']) : number_format((float) $activity['activity_value'], 1) . ' ' . e($activity['activity_unit']) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="dashboard-empty">Recorded harvest and processing activity will appear here.</div>
            <?php endif; ?>
        </section>
    </div>
    <div class="col-lg-4">
        <section class="card-panel h-100" aria-labelledby="low-stock-heading">
            <div class="dashboard-section-heading">
                <h6 id="low-stock-heading">Low stock alerts</h6>
                <a class="section-note text-decoration-none" href="<?= BASE_URL ?>/inventory">Inventory <i class="bi bi-arrow-up-right"></i></a>
            </div>
            <?php if (!empty($lowStockItems)): ?>
                <div class="activity-list">
                    <?php foreach ($lowStockItems as $item): ?>
                        <div class="activity-row">
                            <span class="activity-mark"><i data-lucide="package" aria-hidden="true"></i></span>
                            <div class="activity-copy">
                                <div class="activity-title"><?= e($item['item_name']) ?></div>
                                <div class="activity-detail"><?= number_format((float) $item['quantity'], 1) ?> <?= e($item['unit']) ?> remaining</div>
                            </div>
                            <span><?= statusBadge($item['status']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="dashboard-empty">No low-stock items at this time.</div>
            <?php endif; ?>
        </section>
    </div>
</div>

<section class="card-panel" aria-labelledby="quick-actions-heading">
    <div class="dashboard-section-heading">
        <h6 id="quick-actions-heading">Quick actions</h6>
        <span class="section-note">Go to a farm workflow</span>
    </div>
    <div class="dashboard-quick-actions">
        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/production"><i data-lucide="plus"></i> New batch</a>
        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/harvest"><i data-lucide="wheat"></i> Record harvest</a>
        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/processing"><i data-lucide="settings-2"></i> Processing</a>
        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/inventory"><i data-lucide="boxes"></i> Inventory</a>
        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/sales"><i data-lucide="receipt"></i> Sales</a>
        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/delivery"><i data-lucide="truck"></i> Delivery</a>
        <?php if ($isOwner): ?>
            <a class="btn btn-outline-success" href="<?= BASE_URL ?>/report"><i data-lucide="chart-no-axes-combined"></i> Reports</a>
        <?php endif; ?>
    </div>
</section>
<?php else: ?>
<div class="row g-3 mb-3">
    <div class="col-6 col-xl-4">
        <div class="stat-card">
            <div class="stat-icon stat-icon--green"><i data-lucide="banknote"></i></div>
            <div class="stat-value"><?= peso($salesThisMonth) ?></div>
            <div class="stat-label">Sales This Month</div>
        </div>
    </div>
    <div class="col-6 col-xl-4">
        <div class="stat-card">
            <div class="stat-icon stat-icon--amber"><i data-lucide="receipt"></i></div>
            <div class="stat-value"><?= (int) $salesCountThisMonth ?></div>
            <div class="stat-label">Transactions This Month</div>
        </div>
    </div>
    <div class="col-6 col-xl-4">
        <div class="stat-card">
            <div class="stat-icon stat-icon--indigo"><i data-lucide="truck"></i></div>
            <div class="stat-value"><?= (int) $pendingDeliveries ?></div>
            <div class="stat-label">Pending Deliveries</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <section class="card-panel h-100" aria-labelledby="employee-recent-sales-heading">
            <div class="dashboard-section-heading">
                <h6 id="employee-recent-sales-heading">Recent sales</h6>
                <a class="section-note text-decoration-none" href="<?= BASE_URL ?>/sales">View sales <i class="bi bi-arrow-up-right"></i></a>
            </div>
            <?php if (!empty($recentSales)): ?>
                <div class="activity-list">
                    <?php foreach ($recentSales as $sale): ?>
                        <div class="activity-row">
                            <span class="activity-mark"><i data-lucide="receipt" aria-hidden="true"></i></span>
                            <div class="activity-copy">
                                <div class="activity-title"><?= e($sale['invoice_no']) ?> · <?= e($sale['customer_name']) ?></div>
                                <div class="activity-detail"><?= e($sale['product_name']) ?> · <?= number_format((float) $sale['quantity'], 2) ?> <?= e($sale['unit']) ?></div>
                            </div>
                            <div class="text-end">
                                <div class="activity-date"><?= niceDate($sale['sale_date'], 'M j') ?></div>
                                <div class="activity-detail"><?= peso($sale['total_amount']) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="dashboard-empty">Sales transactions will appear here when recorded.</div>
            <?php endif; ?>
        </section>
    </div>
    <div class="col-lg-6">
        <section class="card-panel h-100" aria-labelledby="employee-recent-deliveries-heading">
            <div class="dashboard-section-heading">
                <h6 id="employee-recent-deliveries-heading">Recent deliveries</h6>
                <a class="section-note text-decoration-none" href="<?= BASE_URL ?>/delivery">View delivery <i class="bi bi-arrow-up-right"></i></a>
            </div>
            <?php if (!empty($recentDeliveries)): ?>
                <div class="activity-list">
                    <?php foreach ($recentDeliveries as $delivery): ?>
                        <div class="activity-row">
                            <span class="activity-mark"><i data-lucide="truck" aria-hidden="true"></i></span>
                            <div class="activity-copy">
                                <div class="activity-title"><?= e($delivery['invoice_no']) ?> · <?= e($delivery['customer_name']) ?></div>
                                <div class="activity-detail"><?= e($delivery['delivery_method']) ?></div>
                            </div>
                            <div class="text-end">
                                <div class="activity-date"><?= niceDate($delivery['fulfillment_date'], 'M j') ?></div>
                                <?= statusBadge($delivery['delivery_status']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="dashboard-empty">Delivery activity will appear here when scheduled.</div>
            <?php endif; ?>
        </section>
    </div>
</div>

<section class="card-panel" aria-labelledby="employee-quick-actions-heading">
    <div class="dashboard-section-heading">
        <h6 id="employee-quick-actions-heading">Quick actions</h6>
        <span class="section-note">Sales and delivery workflows</span>
    </div>
    <div class="dashboard-quick-actions">
        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/sales"><i data-lucide="receipt"></i> Sales</a>
        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/delivery"><i data-lucide="truck"></i> Delivery</a>
        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/settings"><i data-lucide="sliders-horizontal"></i> Account settings</a>
    </div>
</section>
<?php endif; ?>

<?php if ($isOwner): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
const harvestLabels = <?= json_encode(array_column($harvestRows, 'mushroom_variety'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
const harvestValues = <?= json_encode(array_map('floatval', array_column($harvestRows, 'total_kg'))) ?>;
const harvestColors = <?= json_encode(array_slice(array_merge($harvestColors, $harvestColors), 0, count($harvestRows))) ?>;
const harvestNeonColors = ['#72F5A2', '#35E6C6', '#66C7FF', '#B58BFF', '#FFD166', '#FF7C9B'];
const harvestCanvas = document.getElementById('harvestVarietyChart');
const dashboardCharts = [];
const dashboardStyles = getComputedStyle(document.documentElement);
const isDashboardDarkMode = () => document.documentElement.dataset.theme === 'dark';
Chart.defaults.color = dashboardStyles.getPropertyValue('--cmd-muted').trim();
Chart.defaults.font.family = 'Inter, sans-serif';
Chart.defaults.font.size = 10;

const neonGlowPlugin = {
    id: 'neonGlow',
    beforeDatasetDraw: function (chart) {
        if (!isDashboardDarkMode()) return;
        chart.ctx.save();
        chart.ctx.shadowColor = chart.config.type === 'line' ? 'rgba(103, 255, 160, .92)' : 'rgba(78, 255, 182, .64)';
        chart.ctx.shadowBlur = chart.config.type === 'line' ? 16 : 11;
    },
    afterDatasetDraw: function (chart) {
        if (isDashboardDarkMode()) chart.ctx.restore();
    }
};
Chart.register(neonGlowPlugin);

function syncHarvestLegendColors() {
    document.querySelectorAll('.harvest-legend-dot').forEach(function (dot) {
        const index = Number(dot.dataset.colorIndex) || 0;
        dot.style.backgroundColor = isDashboardDarkMode()
            ? harvestNeonColors[index % harvestNeonColors.length]
            : harvestColors[index % harvestColors.length];
    });
}

syncHarvestLegendColors();

function salesChartFill(context, darkMode) {
    const gradient = context.createLinearGradient(0, 0, 0, 280);
    gradient.addColorStop(0, darkMode ? 'rgba(91, 255, 159, .28)' : 'rgba(36, 99, 61, .22)');
    gradient.addColorStop(1, darkMode ? 'rgba(91, 255, 159, .015)' : 'rgba(36, 99, 61, .01)');
    return gradient;
}

if (harvestCanvas) {
    dashboardCharts.push(new Chart(harvestCanvas, {
        type: 'doughnut',
        data: {
            labels: harvestLabels,
            datasets: [{
                data: harvestValues,
                backgroundColor: isDashboardDarkMode() ? harvestNeonColors : harvestColors,
                borderColor: isDashboardDarkMode() ? '#24352A' : getComputedStyle(document.documentElement).getPropertyValue('--cmd-surface').trim(),
                borderWidth: 4,
                borderRadius: 6,
                spacing: 3,
                hoverOffset: 7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '78%',
            rotation: -90,
            plugins: { legend: { display: false }, tooltip: {
                backgroundColor: 'rgba(20, 45, 29, .96)',
                titleColor: '#ffffff',
                bodyColor: '#eaf2eb',
                titleFont: { weight: '600' },
                bodyFont: { weight: '500' },
                padding: 12,
                cornerRadius: 10,
                displayColors: true,
                usePointStyle: true,
                callbacks: { label: function (context) {
                const total = context.dataset.data.reduce((sum, value) => sum + value, 0);
                const value = Number(context.raw);
                const share = total > 0 ? (value / total * 100).toFixed(1) : '0.0';
                return ' ' + value.toFixed(1) + ' kg  ·  ' + share + '%';
            } } } }
        }
    }));
}

<?php if ($isOwner): ?>
const salesLabels = <?= json_encode(array_column($salesTrend, 'label'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
const salesData = <?= json_encode(array_map('floatval', array_column($salesTrend, 'total'))) ?>;
const salesCanvas = document.getElementById('salesTrendChart');
if (salesCanvas) {
    dashboardCharts.push(new Chart(salesCanvas, {
        type: 'line',
        data: {
            labels: salesLabels,
            datasets: [{
                label: 'Sales',
                data: salesData,
                borderColor: isDashboardDarkMode() ? '#72F5A2' : getComputedStyle(document.documentElement).getPropertyValue('--cmd-primary').trim(),
                backgroundColor: salesChartFill(salesCanvas.getContext('2d'), document.documentElement.dataset.theme === 'dark'),
                fill: true,
                tension: .34,
                pointRadius: 3,
                pointHoverRadius: 6,
                pointHitRadius: 14,
                pointBackgroundColor: isDashboardDarkMode() ? '#17251E' : getComputedStyle(document.documentElement).getPropertyValue('--cmd-surface').trim(),
                pointBorderColor: isDashboardDarkMode() ? '#72F5A2' : getComputedStyle(document.documentElement).getPropertyValue('--cmd-primary').trim(),
                pointBorderWidth: 2,
                pointHoverBorderWidth: 3,
                borderWidth: 3,
                borderCapStyle: 'round',
                borderJoinStyle: 'round'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(20, 45, 29, .96)',
                    titleColor: '#ffffff',
                    bodyColor: '#eaf2eb',
                    titleFont: { weight: '600' },
                    bodyFont: { weight: '500' },
                    padding: 12,
                    cornerRadius: 10,
                    displayColors: false,
                    callbacks: {
                        label: function (context) {
                            return 'Revenue  ₱' + Number(context.raw).toLocaleString('en-PH', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            });
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    border: { display: false },
                    ticks: { color: dashboardStyles.getPropertyValue('--cmd-muted').trim(), font: { size: 10, weight: '500' }, padding: 8 }
                },
                y: {
                    beginAtZero: true,
                    border: { display: false, dash: [3, 4] },
                    grid: { color: dashboardStyles.getPropertyValue('--cmd-chart-grid').trim(), drawTicks: false },
                    ticks: {
                        maxTicksLimit: 5,
                        color: dashboardStyles.getPropertyValue('--cmd-muted').trim(),
                        font: { size: 9, weight: '500' },
                        padding: 10,
                        callback: function (value) {
                            const amount = Number(value);
                            return amount >= 1000 ? '₱' + (amount / 1000).toFixed(amount % 1000 === 0 ? 0 : 1) + 'k' : '₱' + amount;
                        }
                    }
                }
            }
        }
    }));
}
<?php endif; ?>
document.addEventListener('cmd:themechange', function () {
    const styles = getComputedStyle(document.documentElement);
    const darkMode = isDashboardDarkMode();
    Chart.defaults.color = styles.getPropertyValue('--cmd-muted').trim();
    Chart.defaults.borderColor = styles.getPropertyValue('--cmd-chart-grid').trim();
    syncHarvestLegendColors();
    dashboardCharts.forEach(function (chart) {
        if (chart.canvas.id === 'harvestVarietyChart') {
            chart.data.datasets[0].backgroundColor = darkMode ? harvestNeonColors : harvestColors;
            chart.data.datasets[0].borderColor = darkMode ? '#24352A' : styles.getPropertyValue('--cmd-surface').trim();
        }
        if (chart.canvas.id === 'salesTrendChart') {
            chart.data.datasets[0].borderColor = darkMode ? '#72F5A2' : styles.getPropertyValue('--cmd-primary').trim();
            chart.data.datasets[0].backgroundColor = salesChartFill(chart.canvas.getContext('2d'), darkMode);
            chart.data.datasets[0].pointBackgroundColor = darkMode ? '#17251E' : styles.getPropertyValue('--cmd-surface').trim();
            chart.data.datasets[0].pointBorderColor = darkMode ? '#72F5A2' : styles.getPropertyValue('--cmd-primary').trim();
            chart.options.scales.y.grid.color = styles.getPropertyValue('--cmd-chart-grid').trim();
            chart.options.scales.x.ticks.color = styles.getPropertyValue('--cmd-muted').trim();
            chart.options.scales.y.ticks.color = styles.getPropertyValue('--cmd-muted').trim();
        }
        chart.update();
    });
});
</script>
<?php endif; ?>
