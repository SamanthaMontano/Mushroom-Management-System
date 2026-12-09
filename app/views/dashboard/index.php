<?php
$firstName = explode(' ', $_SESSION['employee_name'] ?? 'User')[0];
$harvestByVariety = $harvestByVariety ?? [];
$productionOverview = $productionOverview ?? [];
$harvestTotalAllTime = array_sum(array_map('floatval', array_column($harvestByVariety, 'total_kg')));
$productionTotal = array_sum(array_map('intval', array_column($productionOverview, 'batch_count')));
$harvestRows = array_values(array_filter($harvestByVariety, static function ($row) {
    return (float) $row['total_kg'] > 0;
}));
$harvestColors = ['#6FAF79', '#64B9A5', '#6EA9CC', '#9B89C1', '#C5A65C', '#C47E79'];
?>

<section class="dashboard-welcome<?= $isOwner ? ' dashboard-welcome--owner' : '' ?>">
    <div id="welcomeProductCarousel" class="carousel slide welcome-product-carousel" data-bs-ride="carousel" data-bs-interval="6000" data-bs-pause="hover" aria-label="CDM mushroom farm and products">
        <div class="carousel-inner">
            <div class="carousel-item active">
                <img class="welcome-product-image" src="<?= BASE_URL ?>/images/mushroom-farm.jpg" alt="Mushrooms growing on logs inside a cultivation farm">
                <div class="carousel-caption"><span>Grown with care at CDM</span></div>
            </div>
            <div class="carousel-item">
                <img class="welcome-product-image" src="<?= BASE_URL ?>/images/mushroom-cultivation.jpg" alt="Fresh oyster mushrooms growing in clusters">
                <div class="carousel-caption"><span>Fresh oyster mushroom clusters</span></div>
            </div>
            <div class="carousel-item">
                <img class="welcome-product-image" src="<?= BASE_URL ?>/images/mushroom-harvest.jpg" alt="Farm worker harvesting mushrooms inside a grow room">
                <div class="carousel-caption"><span>Harvesting in the grow room</span></div>
            </div>
        </div>
        <div class="welcome-carousel-controls" role="group" aria-label="Carousel controls">
            <button class="welcome-carousel-arrow" type="button" data-bs-target="#welcomeProductCarousel" data-bs-slide="prev" aria-label="Previous slide">
                <i data-lucide="arrow-left" aria-hidden="true"></i>
            </button>
            <div class="carousel-indicators welcome-carousel-indicators">
                <button type="button" data-bs-target="#welcomeProductCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
                <button type="button" data-bs-target="#welcomeProductCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
                <button type="button" data-bs-target="#welcomeProductCarousel" data-bs-slide-to="2" aria-label="Slide 3"></button>
            </div>
            <button class="welcome-carousel-arrow" type="button" data-bs-target="#welcomeProductCarousel" data-bs-slide="next" aria-label="Next slide">
                <i data-lucide="arrow-right" aria-hidden="true"></i>
            </button>
        </div>
    </div>
    <?php if ($isOwner): ?>
        <div class="dashboard-welcome-decoration" aria-hidden="true">
            <i data-lucide="leaf"></i>
            <i data-lucide="leaf"></i>
        </div>
    <?php endif; ?>
    <div class="dashboard-welcome-content">
        <span class="eyebrow"><?php if ($isOwner): ?><i data-lucide="leaf" aria-hidden="true"></i><?php endif; ?><?= $isOwner ? 'Farm operations overview' : 'Business management overview' ?></span>
        <h2>Welcome back, <?= e($firstName) ?></h2>
        <p><?= $isOwner ? 'Your cultivation and harvest activity at a glance.' : 'Your sales and delivery activity at a glance.' ?></p>
        <span class="welcome-date"><i class="bi bi-calendar3" aria-hidden="true"></i> <?= date('l, F j, Y') ?></span>
    </div>
</section>

<?php
$productSalesRows = array_column($productSalesOverview ?? [], null, 'product_group');
$fruitingBagSales = $productSalesRows['Fruiting Bags'] ?? [];
$oysterMushroomSales = $productSalesRows['Oyster Mushroom'] ?? [];
?>
<section class="card-panel mb-3" aria-labelledby="product-sales-overview-heading">
    <div class="dashboard-section-heading">
        <h6 id="product-sales-overview-heading">Overall product sales</h6>
        <a class="section-note text-decoration-none" href="<?= BASE_URL ?>/inventory">Inventory &amp; fulfillment <i class="bi bi-arrow-up-right"></i></a>
    </div>
    <div class="row g-3">
        <?php foreach ([
            ['name' => 'Fruiting Bags', 'data' => $fruitingBagSales],
            ['name' => 'Oyster Mushroom', 'data' => $oysterMushroomSales],
        ] as $productSummary): ?>
            <div class="col-md-6">
                <div class="owner-metric h-100">
                    <span><?= e($productSummary['name']) ?></span>
                    <strong><?= peso($productSummary['data']['total_sales'] ?? 0) ?></strong>
                    <small><?= number_format((float) ($productSummary['data']['quantity_sold'] ?? 0), 2) ?> sold · <?= (int) ($productSummary['data']['transaction_count'] ?? 0) ?> transactions</small>
                </div>
            </div>
        <?php endforeach; ?>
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

<?php if ($isOwner): ?>
<section class="card-panel weather-advisory-card mb-3" id="weatherAdvisory" data-endpoint="<?= e(BASE_URL) ?>/dashboard/weather" aria-labelledby="weather-heading">
    <div class="dashboard-section-heading weather-heading">
        <div>
            <h6 id="weather-heading"><span class="weather-heading-icon"><i data-lucide="cloud-sun" aria-hidden="true"></i></span>Weather &amp; Farm Advisory</h6>
            <span class="weather-location" id="weatherLocation">Valladolid, Negros Occidental, Philippines</span>
        </div>
        <button class="btn btn-sm btn-outline-secondary weather-refresh" id="weatherRefresh" type="button" aria-label="Refresh weather">
            <i data-lucide="refresh-cw" aria-hidden="true"></i><span>Refresh</span>
        </button>
    </div>
    <div class="weather-status" id="weatherStatus" role="status">Loading current weather…</div>
    <div class="weather-overview">
        <div class="weather-current">
            <span class="weather-current-icon"><i id="weatherCurrentIcon" data-lucide="cloud-sun" aria-hidden="true"></i></span>
            <div>
                <div class="weather-temperature"><strong id="weatherTemperature">—</strong><span>°C</span></div>
                <div class="weather-condition" id="weatherCondition">Waiting for live conditions</div>
            </div>
        </div>
        <div class="weather-facts">
            <div><i data-lucide="droplets" aria-hidden="true"></i><span>Humidity</span><strong id="weatherHumidity">—</strong></div>
            <div><i data-lucide="cloud-rain" aria-hidden="true"></i><span>Rain chance</span><strong id="weatherRainChance">—</strong></div>
            <div><i data-lucide="wind" aria-hidden="true"></i><span>Wind</span><strong id="weatherWind">—</strong></div>
        </div>
        <div class="weather-forecast">
            <div class="weather-forecast-title">Today’s forecast</div>
            <div class="weather-forecast-condition"><i id="weatherForecastIcon" data-lucide="cloud" aria-hidden="true"></i><strong id="weatherForecastCondition">—</strong></div>
            <div class="weather-forecast-range"><span id="weatherForecastLow">—</span><span class="weather-range-divider"></span><span id="weatherForecastHigh">—</span></div>
            <div class="weather-forecast-caption">Low <span id="weatherForecastLowCaption">—</span> · High <span id="weatherForecastHighCaption">—</span></div>
        </div>
    </div>
    <div class="weather-advisory">
        <div class="weather-advisory-title"><i data-lucide="sprout" aria-hidden="true"></i><strong id="weatherAdvisoryHeadline">Preparing today’s advisory…</strong></div>
        <div class="weather-advisory-columns">
            <div><h6>Potential risks</h6><ul id="weatherRisks"><li>Checking forecast…</li></ul></div>
            <div><h6>Precautions</h6><ul id="weatherPrecautions"><li>Checking forecast…</li></ul></div>
            <div><h6>Suggested activities</h6><ul id="weatherActivities"><li>Checking forecast…</li></ul></div>
        </div>
    </div>
    <div class="weather-note"><i data-lucide="info" aria-hidden="true"></i> Outdoor weather is not a substitute for actual growing-room temperature and humidity readings.</div>
    <div class="weather-footer">
        <span>Last updated: <time id="weatherUpdatedAt">—</time></span>
        <a href="https://open-meteo.com/" target="_blank" rel="noopener noreferrer">Weather data by Open-Meteo</a>
    </div>
</section>
<script>
(function () {
    const widget = document.getElementById('weatherAdvisory');
    const refreshButton = document.getElementById('weatherRefresh');
    if (!widget || !refreshButton) return;

    let requestPending = false;
    let hasWeatherData = false;
    const value = function (id, text) {
        const element = document.getElementById(id);
        if (element) element.textContent = text;
    };
    const renderList = function (id, entries) {
        const list = document.getElementById(id);
        if (!list) return;
        list.replaceChildren();
        entries.forEach(function (entry) {
            const item = document.createElement('li');
            item.textContent = entry;
            list.appendChild(item);
        });
    };
    const formatTemperature = function (number) {
        return Number(number).toFixed(1);
    };
    const formatUpdatedAt = function (timestamp) {
        const date = new Date(timestamp);
        return Number.isNaN(date.getTime())
            ? '—'
            : new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(date);
    };
    const renderWeather = function (payload) {
        const data = payload.data;
        value('weatherLocation', data.location);
        value('weatherTemperature', formatTemperature(data.current.temperatureC));
        value('weatherCondition', data.current.condition);
        value('weatherHumidity', Math.round(data.current.humidity) + '%');
        value('weatherRainChance', Math.round(data.today.precipitationChance) + '%');
        value('weatherWind', Number(data.current.windKmh).toFixed(1) + ' km/h');
        value('weatherForecastCondition', data.today.condition);
        value('weatherForecastLow', formatTemperature(data.today.lowC) + '°');
        value('weatherForecastHigh', formatTemperature(data.today.highC) + '°');
        value('weatherForecastLowCaption', formatTemperature(data.today.lowC) + '°C');
        value('weatherForecastHighCaption', formatTemperature(data.today.highC) + '°C');
        value('weatherAdvisoryHeadline', data.advisory.headline);
        value('weatherUpdatedAt', formatUpdatedAt(data.updatedAt));
        renderList('weatherRisks', data.advisory.risks);
        renderList('weatherPrecautions', data.advisory.precautions);
        renderList('weatherActivities', data.advisory.activities);

        const currentIcon = document.getElementById('weatherCurrentIcon');
        const forecastIcon = document.getElementById('weatherForecastIcon');
        if (currentIcon) currentIcon.setAttribute('data-lucide', data.current.icon);
        if (forecastIcon) forecastIcon.setAttribute('data-lucide', data.today.icon);
        if (window.lucide) window.lucide.createIcons();
        hasWeatherData = true;
        value('weatherStatus', payload.stale
            ? (payload.message || 'Live update unavailable; showing the last successful weather update.')
            : 'Live weather conditions for the configured farm location.');
        widget.classList.toggle('weather-is-stale', Boolean(payload.stale));
    };
    const loadWeather = async function (forceRefresh) {
        if (requestPending) return;
        requestPending = true;
        refreshButton.disabled = true;
        refreshButton.classList.add('is-loading');
        value('weatherStatus', hasWeatherData ? 'Refreshing weather…' : 'Loading current weather…');
        const separator = widget.dataset.endpoint.indexOf('?') === -1 ? '?' : '&';

        try {
            const response = await fetch(widget.dataset.endpoint + (forceRefresh ? separator + 'refresh=1' : ''), {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                credentials: 'same-origin'
            });
            const payload = await response.json();
            if (!response.ok || !payload.success || !payload.data) {
                throw new Error(payload.message || 'Weather data is unavailable.');
            }
            renderWeather(payload);
        } catch (error) {
            value('weatherStatus', hasWeatherData
                ? 'Could not refresh live weather; showing the last successful update.'
                : 'Live weather is currently unavailable. Try refreshing in a moment.');
            widget.classList.toggle('weather-is-stale', hasWeatherData);
        } finally {
            requestPending = false;
            refreshButton.disabled = false;
            refreshButton.classList.remove('is-loading');
        }
    };

    refreshButton.addEventListener('click', function () { loadWeather(true); });
    loadWeather(false);
    window.setInterval(function () { loadWeather(false); }, 15 * 60 * 1000);
})();
</script>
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
        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/inventory"><i data-lucide="boxes"></i> Overall Inventory</a>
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
        const colors = isDashboardDarkMode() ? harvestNeonColors : harvestColors;
        dot.style.backgroundColor = colors[index % colors.length];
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
                borderWidth: 3,
                borderRadius: 8,
                spacing: 4,
                hoverOffset: 10
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '70%',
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
