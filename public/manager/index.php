<?php
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/db.php';

requireRole('manager');

$managerName = htmlspecialchars(
    $_SESSION['username'] ?? 'Management',
    ENT_QUOTES,
    'UTF-8'
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Management Analytics | Aga Khan Hospital Kisumu</title>

    <link rel="icon" href="/assets/images/favicon.ico">
    <link rel="stylesheet" href="/manager/assets/css/manager.css">

    <script src="/assets/js/chart.umd.min.js"></script>
</head>

<body class="manager-page">

<div class="dashboard-shell">

    <header class="topbar">
        <div class="brand">
            <div class="brand-mark">AK</div>
            <div>
                <h1>AGA KHAN HOSPITAL</h1>
                <p>KISUMU · MANAGEMENT ANALYTICS</p>
            </div>
        </div>

        <div class="topbar-right">
            <div class="manager-profile">
                <span class="status-dot"></span>
                <span><?= $managerName ?></span>
            </div>

            <a href="/logout.php" class="logout-link">Sign out</a>
        </div>
    </header>

    <main class="dashboard-content">

        <section class="welcome-section">
            <div>
                <p class="eyebrow">TELEPHONE OPERATIONS</p>
                <h2>Management Overview</h2>
                <p class="welcome-description">
                    Consolidated outgoing call activity and switchboard performance.
                </p>
            </div>

            <div class="live-indicator">
                <span class="status-dot"></span>
                LIVE DATA
            </div>
        </section>

        <section class="glass-card" style="padding:20px; margin-bottom:22px;">
            <label for="facilityFilter" style="display:block; margin-bottom:10px; color:#cbd5e1;">
                REPORTING FACILITY
            </label>
            <select id="facilityFilter"
                    style="min-width:280px; padding:12px; border-radius:10px;
                           background:#101e38; color:#fff; border:1px solid #22d3ee;">
                <option value="all">All Facilities</option>
                <option value="1">Aga Khan Hospital Kisumu</option>
                <option value="2">Kisii Medical Centre</option>
            </select>

            <div class="report-controls">
                <div class="report-field">
                    <label for="periodFilter">REPORTING PERIOD</label>
                    <select id="periodFilter">
                        <option value="all">All Records</option>
                        <option value="today">Today</option>
                        <option value="yesterday">Yesterday</option>
                        <option value="7days">Last 7 Days</option>
                        <option value="30days">Last 30 Days</option>
                        <option value="year">This Year</option>
                        <option value="custom">Custom Date Range</option>
                    </select>
                </div>

                <div class="report-field custom-date-field" id="customDateFields" hidden>
                    <label for="startDate">START DATE</label>
                    <input type="date" id="startDate">
                </div>

                <div class="report-field custom-date-field" id="customEndField" hidden>
                    <label for="endDate">END DATE</label>
                    <input type="date" id="endDate">
                </div>

                <div class="report-actions">
                    <button type="button" id="exportCsv" class="report-button">
                        Export CSV
                    </button>
                    <button type="button" id="printReport" class="report-button secondary">
                        Print Report
                    </button>
                </div>
            </div>
        </section>

        <section class="kpi-grid">

            <article class="glass-card kpi-card">
                <div class="kpi-heading">
                    <span>Total Outgoing Calls</span>
                    <span class="kpi-icon blue">↗</span>
                </div>
                <div class="kpi-value" id="totalCalls">—</div>
                <p class="kpi-caption">All registered outgoing calls</p>
            </article>

            <article class="glass-card kpi-card">
                <div class="kpi-heading">
                    <span>Calls That Rang</span>
                    <span class="kpi-icon cyan">✓</span>
                </div>
                <div class="kpi-value" id="callsRang">—</div>
                <p class="kpi-caption">Numbers that rang successfully</p>
            </article>

            <article class="glass-card kpi-card">
                <div class="kpi-heading">
                    <span>Calls That Did Not Ring</span>
                    <span class="kpi-icon purple">!</span>
                </div>
                <div class="kpi-value" id="callsNotRang">—</div>
                <p class="kpi-caption">Numbers that did not ring</p>
            </article>

            <article class="glass-card kpi-card">
                <div class="kpi-heading">
                    <span>Active Operators</span>
                    <span class="kpi-icon green">◎</span>
                </div>
                <div class="kpi-value" id="activeOperators">—</div>
                <p class="kpi-caption">
                    <span id="operatorsWithCalls">—</span> operators have registered calls
                </p>
            </article>

        </section>

        <section class="analytics-grid final-analytics-grid">

            <article class="glass-card chart-card">
                <div class="card-heading">
                    <div>
                        <p class="eyebrow">CALL PERFORMANCE</p>
                        <h3>Call Outcomes</h3>
                    </div>
                    <span class="chart-tag">OUTCOMES</span>
                </div>
                <div class="chart-container">
                    <canvas id="outcomeChart"></canvas>
                </div>
                <p class="chart-note">Distribution of calls according to whether the dialled number rang.</p>
            </article>

            <article class="glass-card chart-card">
                <div class="card-heading">
                    <div>
                        <p class="eyebrow">CALL ACTIVITY</p>
                        <h3>Call Volume Trends</h3>
                    </div>
                    <span class="chart-tag" id="trendGrouping">TREND</span>
                </div>
                <div class="chart-container">
                    <canvas id="trendChart"></canvas>
                </div>
                <p class="chart-note">Outgoing call volume across the selected reporting period.</p>
            </article>

            <article class="glass-card chart-card">
                <div class="card-heading">
                    <div>
                        <p class="eyebrow">TEAM PERFORMANCE</p>
                        <h3>Operator Comparison</h3>
                    </div>
                    <span class="chart-tag">OPERATORS</span>
                </div>
                <div class="chart-container">
                    <canvas id="operatorChart"></canvas>
                </div>
                <p class="chart-note">Aggregate calls registered by each switchboard operator.</p>
            </article>

            <article class="glass-card chart-card">
                <div class="card-heading">
                    <div>
                        <p class="eyebrow">CALL DISTRIBUTION</p>
                        <h3>Peak Calling Hours</h3>
                    </div>
                    <span class="chart-tag">24 HOURS</span>
                </div>
                <div class="chart-container">
                    <canvas id="hourlyChart"></canvas>
                </div>
                <p class="chart-note">Call distribution by hour, using the reporting system's recorded timestamps.</p>
            </article>

            <article class="glass-card chart-card popular-card">
                <div class="card-heading">
                    <div>
                        <p class="eyebrow">DIALLED DESTINATIONS</p>
                        <h3>Frequently Dialled Numbers</h3>
                    </div>
                    <span class="chart-tag">TOP 10</span>
                </div>
                <div class="table-responsive">
                    <table class="popular-table">
                        <thead>
                            <tr>
                                <th>Number</th>
                                <th>Total Calls</th>
                                <th>Rang</th>
                                <th>Not Rang</th>
                            </tr>
                        </thead>
                        <tbody id="popularNumbersBody">
                            <tr><td colspan="4" class="empty-state">Loading report...</td></tr>
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="glass-card chart-card report-status-card">
                <div class="card-heading">
                    <div>
                        <p class="eyebrow">REPORTING STATUS</p>
                        <h3>Management Overview</h3>
                    </div>
                    <span class="chart-tag">LIVE</span>
                </div>
                <div class="activity-content">
                    <div class="activity-symbol">⌁</div>
                    <h4>Analytics connected</h4>
                    <p>Management reporting is connected to the outgoing call register.</p>
                    <div class="connection-status">
                        <span class="status-dot"></span>
                        <span id="apiStatus">Connecting to analytics service...</span>
                    </div>
                    <p class="report-period-label" id="reportPeriodLabel">Preparing report...</p>
                </div>
            </article>

        </section>

        <footer class="dashboard-footer">
            <span>Aga Khan Hospital Kisumu · Telephone Management System</span>
            <span>Management access · Aggregated statistics only</span>
        </footer>

    </main>
</div>

<script>
let outcomeChart = null;
let trendChart = null;
let operatorChart = null;
let hourlyChart = null;
let latestReport = null;

const chartText = '#cbd5e1';
const chartGrid = 'rgba(148, 190, 255, 0.10)';

function chartOptions(horizontal = false) {
    return {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: horizontal ? 'y' : 'x',
        plugins: {
            legend: {
                labels: {
                    color: chartText,
                    usePointStyle: true,
                    padding: 18
                }
            }
        },
        scales: {
            x: {
                ticks: { color: chartText },
                grid: { color: chartGrid }
            },
            y: {
                beginAtZero: true,
                ticks: { color: chartText, precision: 0 },
                grid: { color: chartGrid }
            }
        }
    };
}

function makeChart(existing, canvasId, config) {
    if (existing) existing.destroy();
    return new Chart(document.getElementById(canvasId), config);
}

function updateCharts(result) {
    const data = result.data;

    outcomeChart = makeChart(outcomeChart, 'outcomeChart', {
        type: 'doughnut',
        data: {
            labels: ['Calls that rang', 'Calls that did not ring'],
            datasets: [{
                data: [Number(data.calls_rang), Number(data.calls_not_rang)],
                backgroundColor: ['#22d3ee', '#a78bfa'],
                borderColor: 'rgba(10, 20, 45, 0.8)',
                borderWidth: 4,
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '72%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: chartText,
                        padding: 18,
                        usePointStyle: true
                    }
                }
            }
        }
    });

    const trends = result.trends || [];
    trendChart = makeChart(trendChart, 'trendChart', {
        type: 'line',
        data: {
            labels: trends.map(x => x.period_label),
            datasets: [{
                label: 'Total calls',
                data: trends.map(x => Number(x.total_calls)),
                borderColor: '#22d3ee',
                backgroundColor: 'rgba(34, 211, 238, 0.13)',
                fill: true,
                tension: 0.35,
                pointRadius: 4
            }]
        },
        options: chartOptions()
    });

    const operators = result.operators || [];
    operatorChart = makeChart(operatorChart, 'operatorChart', {
        type: 'bar',
        data: {
            labels: operators.map(x => x.operator_name),
            datasets: [{
                label: 'Calls registered',
                data: operators.map(x => Number(x.total_calls)),
                backgroundColor: 'rgba(67, 140, 255, 0.78)',
                borderColor: '#438cff',
                borderWidth: 1,
                borderRadius: 5
            }]
        },
        options: chartOptions(true)
    });

    const hours = result.hourly || [];
    hourlyChart = makeChart(hourlyChart, 'hourlyChart', {
        type: 'bar',
        data: {
            labels: hours.map(x => x.hour),
            datasets: [{
                label: 'Calls',
                data: hours.map(x => Number(x.total_calls)),
                backgroundColor: 'rgba(34, 211, 238, 0.72)',
                borderRadius: 4
            }]
        },
        options: chartOptions()
    });

    document.getElementById('trendGrouping').textContent =
        (result.period.trend_grouping || 'trend').toUpperCase();

    renderPopularNumbers(result.popular_numbers || []);
}

function renderPopularNumbers(numbers) {
    const body = document.getElementById('popularNumbersBody');

    if (!numbers.length) {
        body.innerHTML = '<tr><td colspan="4" class="empty-state">No calls found for this reporting selection.</td></tr>';
        return;
    }

    body.innerHTML = numbers.map(item => {
        const row = document.createElement('tr');
        const values = [
            item.number_called,
            Number(item.total_calls).toLocaleString(),
            Number(item.calls_rang).toLocaleString(),
            Number(item.calls_not_rang).toLocaleString()
        ];

        values.forEach(value => {
            const cell = document.createElement('td');
            cell.textContent = value;
            row.appendChild(cell);
        });

        return row.outerHTML;
    }).join('');
}

function getReportParameters() {
    const params = new URLSearchParams();

    params.set('facility', document.getElementById('facilityFilter').value);
    params.set('period', document.getElementById('periodFilter').value);

    if (params.get('period') === 'custom') {
        const start = document.getElementById('startDate').value;
        const end = document.getElementById('endDate').value;

        if (!start || !end) {
            throw new Error('Select both a start date and an end date.');
        }

        if (end < start) {
            throw new Error('The end date cannot be earlier than the start date.');
        }

        params.set('start_date', start);
        params.set('end_date', end);
    }

    return params;
}

async function loadDashboard() {
    const apiStatus = document.getElementById('apiStatus');
    apiStatus.textContent = 'Loading management statistics...';

    try {
        const params = getReportParameters();
        const response = await fetch(
            '/manager/api/summary.php?' + params.toString(),
            {
                method: 'GET',
                cache: 'no-store',
                headers: { 'Accept': 'application/json' }
            }
        );

        if (!response.ok) {
            const errorResult = await response.json().catch(() => ({}));
            throw new Error(errorResult.message || 'Analytics service returned HTTP ' + response.status);
        }

        const result = await response.json();

        if (!result.success) {
            throw new Error(result.message || 'Unable to retrieve management statistics.');
        }

        latestReport = result;
        const data = result.data;

        document.getElementById('totalCalls').textContent =
            Number(data.total_calls).toLocaleString();

        document.getElementById('callsRang').textContent =
            Number(data.calls_rang).toLocaleString();

        document.getElementById('callsNotRang').textContent =
            Number(data.calls_not_rang).toLocaleString();

        document.getElementById('activeOperators').textContent =
            Number(data.active_operators).toLocaleString();

        document.getElementById('operatorsWithCalls').textContent =
            Number(data.operators_with_calls).toLocaleString();

        updateCharts(result);

        const start = result.period.start_date;
        const end = result.period.end_date;
        document.getElementById('reportPeriodLabel').textContent =
            start && end ? 'Reporting dates: ' + start + ' to ' + end :
            'Reporting period: All available records';

        apiStatus.textContent = 'Live statistics loaded successfully';

    } catch (error) {
        console.error('Manager dashboard error:', error);
        apiStatus.textContent = error.message;
    }
}

function exportCsv() {
    if (!latestReport) {
        alert('Load the management report before exporting.');
        return;
    }

    const rows = [
        ['AKHK TELEPHONE MANAGEMENT REPORT'],
        ['Facility filter', latestReport.facility],
        ['Reporting period', latestReport.period.type],
        ['Start date', latestReport.period.start_date || 'All'],
        ['End date', latestReport.period.end_date || 'All'],
        [],
        ['SUMMARY'],
        ['Total calls', latestReport.data.total_calls],
        ['Calls that rang', latestReport.data.calls_rang],
        ['Calls that did not ring', latestReport.data.calls_not_rang],
        ['Active operators', latestReport.data.active_operators],
        ['Operators with calls', latestReport.data.operators_with_calls],
        [],
        ['CALL TRENDS'],
        ['Period', 'Total calls', 'Rang', 'Did not ring'],
        ...(latestReport.trends || []).map(x => [
            x.period_label, x.total_calls, x.calls_rang, x.calls_not_rang
        ]),
        [],
        ['OPERATOR PERFORMANCE'],
        ['Operator', 'Total calls', 'Rang', 'Did not ring'],
        ...(latestReport.operators || []).map(x => [
            x.operator_name, x.total_calls, x.calls_rang, x.calls_not_rang
        ]),
        [],
        ['PEAK CALLING HOURS'],
        ['Hour', 'Total calls'],
        ...(latestReport.hourly || []).map(x => [x.hour, x.total_calls]),
        [],
        ['FREQUENTLY DIALLED NUMBERS'],
        ['Number', 'Total calls', 'Rang', 'Did not ring'],
        ...(latestReport.popular_numbers || []).map(x => [
            x.number_called, x.total_calls, x.calls_rang, x.calls_not_rang
        ])
    ];

    const csv = rows.map(row => row.map(value => {
        const safe = String(value ?? '').replace(/"/g, '""');
        return '"' + safe + '"';
    }).join(',')).join('\r\n');

    const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');

    link.href = url;
    link.download = 'AKHK-management-report-' +
        new Date().toISOString().slice(0, 10) + '.csv';

    document.body.appendChild(link);
    link.click();
    link.remove();
    URL.revokeObjectURL(url);
}

document.getElementById('facilityFilter').addEventListener('change', loadDashboard);

document.getElementById('periodFilter').addEventListener('change', function () {
    const custom = this.value === 'custom';
    document.getElementById('customDateFields').hidden = !custom;
    document.getElementById('customEndField').hidden = !custom;

    if (!custom) loadDashboard();
});

document.getElementById('startDate').addEventListener('change', () => {
    if (document.getElementById('periodFilter').value === 'custom') loadDashboard();
});

document.getElementById('endDate').addEventListener('change', () => {
    if (document.getElementById('periodFilter').value === 'custom') loadDashboard();
});

document.getElementById('exportCsv').addEventListener('click', exportCsv);
document.getElementById('printReport').addEventListener('click', () => window.print());

loadDashboard();
</script>

</body>
</html>
