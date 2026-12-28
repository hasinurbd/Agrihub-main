<?php

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/forecast_data.php';

$forecasts = getDemandForecasts();

// Filter by crop with ?crop=Aman Rice (or All).
$cropFilter = trim($_GET['crop'] ?? '');
$shown = $cropFilter === ''
    ? $forecasts
    : array_values(array_filter($forecasts, function ($f) use ($cropFilter) {
        return strcasecmp($f['crop'], $cropFilter) === 0;
    }));

// Totals for the cards (always across all crops).
$currentTotal = array_sum(array_column($forecasts, 'current'));
$predictedTotal = array_sum(array_column($forecasts, 'predicted'));
$growth = $currentTotal > 0 ? (($predictedTotal - $currentTotal) / $currentTotal) * 100 : 0;
$avgConfidence = count($forecasts) ? array_sum(array_column($forecasts, 'confidence')) / count($forecasts) : 0;

// Longest bar in the chart = 100%.
$maxValue = 0;
foreach ($shown as $f) {
    $maxValue = max($maxValue, (float) $f['current'], (float) $f['predicted']);
}

function pct($value, $max)
{
    return $max > 0 ? round(((float) $value / $max) * 100, 1) : 0;
}

$pageTitle = 'Demand Forecast';
$pageSubtitle = 'Crop demand: current vs predicted (metric tons)';

require_once __DIR__ . '/includes/header.php';
?>

<div class="dashboard-grid">
    <div class="prototype-stat-card">
        <div class="prototype-stat-icon"><?= icon('batch', 22) ?></div>
        <div class="prototype-stat-info">
            <small>Current demand</small>
            <strong><?= e(number_format($currentTotal)) ?> ton</strong>
            <small>across <?= count($forecasts) ?> crops</small>
        </div>
    </div>
    <div class="prototype-stat-card">
        <div class="prototype-stat-icon"><?= icon('forecast', 22) ?></div>
        <div class="prototype-stat-info">
            <small>Predicted demand</small>
            <strong><?= e(number_format($predictedTotal)) ?> ton</strong>
            <small>next forecast period</small>
        </div>
    </div>
    <div class="prototype-stat-card">
        <div class="prototype-stat-icon"><?= icon('chevron', 22) ?></div>
        <div class="prototype-stat-info">
            <small>Expected growth</small>
            <strong class="<?= $growth >= 0 ? 'status-success' : 'status-danger' ?>">
                <?= e(($growth >= 0 ? '+' : '') . number_format($growth, 1)) ?>%
            </strong>
            <small>compared with current demand</small>
        </div>
    </div>
    <div class="prototype-stat-card">
        <div class="prototype-stat-icon"><?= icon('check-badge', 22) ?></div>
        <div class="prototype-stat-info">
            <small>Average confidence</small>
            <strong><?= e(number_format($avgConfidence, 0)) ?>%</strong>
            <small>forecast confidence</small>
        </div>
    </div>
</div>

<div class="page-toolbar">
    <div class="filter-buttons">
        <a href="demand_forecast.php" class="filter-btn <?= $cropFilter === '' ? 'active' : '' ?>">All crops</a>
        <?php foreach ($forecasts as $f): ?>
            <a href="demand_forecast.php?crop=<?= urlencode($f['crop']) ?>"
               class="filter-btn <?= strcasecmp($cropFilter, $f['crop']) === 0 ? 'active' : '' ?>">
                <?= e($f['crop']) ?>
            </a>
        <?php endforeach; ?>
    </div>
    <div class="toolbar-right">
        <a class="btn btn-light" href="price_trends.php">View market prices</a>
        <a class="btn btn-primary" href="market_orders.php">+ New market order</a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h3>Demand comparison</h3>
            <p class="card-subtitle">Each row shows current demand (dark) and predicted demand (light).</p>
        </div>
        <div class="chart-legend">
            <span class="legend-item"><span class="legend-dot" style="background:var(--green-900)"></span>Current</span>
            <span class="legend-item"><span class="legend-dot" style="background:var(--green-500)"></span>Predicted</span>
        </div>
    </div>

    <?php if (empty($shown)): ?>
        <p class="empty-state">No forecast data for this crop.</p>
    <?php endif; ?>

    <?php foreach ($shown as $f): ?>
        <div class="demand-row">
            <div class="demand-label">
                <strong><?= e($f['crop']) ?></strong>
                <small><?= e($f['region'] ?? '') ?></small>
            </div>
            <div class="demand-bars">
                <div class="demand-bar-line">
                    <div class="demand-bar-track">
                        <div class="demand-bar-fill current" style="width: <?= pct($f['current'], $maxValue) ?>%"></div>
                    </div>
                    <span class="demand-value"><?= e(number_format((float) $f['current'])) ?></span>
                </div>
                <div class="demand-bar-line">
                    <div class="demand-bar-track">
                        <div class="demand-bar-fill predicted" style="width: <?= pct($f['predicted'], $maxValue) ?>%"></div>
                    </div>
                    <span class="demand-value"><?= e(number_format((float) $f['predicted'])) ?></span>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="table-responsive dashboard-section">
    <table>
        <thead>
            <tr>
                <th>Crop</th>
                <th>Region</th>
                <th>Current (ton)</th>
                <th>Predicted (ton)</th>
                <th>Change</th>
                <th>Confidence</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($shown as $f):
            $change = (float) $f['current'] > 0 ? (($f['predicted'] - $f['current']) / $f['current']) * 100 : 0; ?>
            <tr>
                <td><strong><?= e($f['crop']) ?></strong></td>
                <td><?= e($f['region'] ?? '—') ?></td>
                <td><?= e(number_format((float) $f['current'])) ?></td>
                <td><?= e(number_format((float) $f['predicted'])) ?></td>
                <td class="<?= $change >= 0 ? 'status-success' : 'status-danger' ?>">
                    <?= e(($change >= 0 ? '+' : '') . number_format($change, 1)) ?>%
                </td>
                <td>
                    <div class="confidence-cell">
                        <div class="confidence-track"><div class="confidence-fill" style="width: <?= (int) $f['confidence'] ?>%"></div></div>
                        <span><?= e((int) $f['confidence']) ?>%</span>
                    </div>
                </td>
                <td>
                    <a class="action-link" href="market_orders.php?crop=<?= urlencode(
                        $f['crop_id']
                    ) ?>">Order</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
