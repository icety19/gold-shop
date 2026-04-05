<?php
require_once 'config/db.php';
if (!isLoggedIn()) { header('Location: login.php'); exit; }

// --- DATA AGGREGATION FOR ANALYTICS ---

// 1. Sales by Product Category (Treemap-style Horizontal Bar)
$s_categories = $pdo->query("SELECT item_type, SUM(principal_amount) as total FROM pawn_tickets GROUP BY item_type ORDER BY total DESC");
$cat_labels = []; $cat_data = [];
while($r = $s_categories->fetch()) {
    $cat_labels[] = $r['item_type'] ?: 'Other';
    $cat_data[] = (float)$r['total'];
}

// 2. Income Distribution (Pie)
$s_dist = $pdo->query("SELECT SUM(sales) as s, SUM(redemption_interest) as ri, SUM(renew_interest) as rni FROM daily_finance")->fetch();
$dist_data = [(float)$s_dist['s'], (float)$s_dist['ri'], (float)$s_dist['rni']];

// 3. Monthly Sales Comparison (2024 vs 2025)
$sales_2024 = array_fill(0, 12, 0);
$sales_2025 = array_fill(0, 12, 0);

$q24 = $pdo->query("SELECT MONTH(record_date) as mo, SUM(sales) as s FROM daily_finance WHERE YEAR(record_date) = 2024 GROUP BY mo");
while($r = $q24->fetch()) $sales_2024[$r['mo']-1] = (float)$r['s'];

$q25 = $pdo->query("SELECT MONTH(record_date) as mo, SUM(sales) as s FROM daily_finance WHERE YEAR(record_date) = 2025 GROUP BY mo");
while($r = $q25->fetch()) $sales_2025[$r['mo']-1] = (float)$r['s'];

// 4. Continuous Trend (Last 30 Days)
$trend_labels = []; $trend_income = []; $trend_expense = [];
for($i=29; $i>=0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $trend_labels[] = date('d/m', strtotime($d));
    $st = $pdo->prepare("SELECT income, expenses FROM daily_finance WHERE record_date = ?");
    $st->execute([$d]);
    $dr = $st->fetch();
    $trend_income[] = (float)($dr['income'] ?? 0);
    $trend_expense[] = (float)($dr['expenses'] ?? 0);
}

$page_title = 'ศูนย์วิเคราะห์ข้อมูลเชิงลึก | GOLD SHOP';
include 'includes/header.php';
?>

<div class="dash-analytics" style="margin: -3rem -1rem; padding: 3rem 2rem;">
    <div class="container-fluid">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h4 class="fw-black text-white mb-1" style="letter-spacing:-0.5px;">ศูนย์วิเคราะห์ข้อมูลเชิงลึก</h4>
                <div class="text-muted small fw-bold text-uppercase opacity-75" style="letter-spacing:1px;">Advanced Business Intelligence Dashboard</div>
            </div>
            <div class="text-end">
                <div class="ana-metric-small">ยอดขายรวมปี 2025</div>
                <div class="ana-value-small text-info">฿<?= number_format(array_sum($sales_2025), 2) ?></div>
            </div>
        </div>

        <!-- Row 1: Distribution & Product -->
        <div class="row g-3 mb-3">
            <div class="col-lg-4">
                <div class="ana-panel">
                    <h6>ยอดขายแยกตามประเภทสินค้า</h6>
                    <div class="chart-h-md">
                        <canvas id="productChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="ana-panel">
                    <h6>สัดส่วนรายได้รวม</h6>
                    <div class="chart-h-md">
                        <canvas id="distChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="ana-panel">
                    <h6>ข้อมูลสรุปด่วน</h6>
                    <div class="d-flex flex-column gap-4 mt-2">
                        <div>
                            <div class="ana-metric-small">มูลค่าตั๋วเฉลี่ย (AVG)</div>
                            <div class="ana-value-small">฿<?= number_format($pdo->query("SELECT AVG(principal_amount) FROM pawn_tickets")->fetchColumn() ?: 0, 2) ?></div>
                        </div>
                        <div>
                            <div class="ana-metric-small">น้ำหนักทองคงคลังทั้งหมด</div>
                            <div class="ana-value-small text-warning"><?= number_format($pdo->query("SELECT SUM(CASE WHEN type IN ('Add','Buy_Old') THEN weight_gram ELSE -weight_gram END) FROM gold_stock")->fetchColumn() ?: 0, 2) ?> g.</div>
                        </div>
                        <div>
                            <div class="ana-metric-small">ตั๋วจำนำปกติ (ACTIVE)</div>
                            <div class="ana-value-small text-success"><?= $pdo->query("SELECT COUNT(*) FROM pawn_tickets WHERE status='Normal'")->fetchColumn() ?> ใบ</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 2: Monthly Comparison -->
        <div class="row g-3 mb-3">
            <div class="col-12">
                <div class="ana-panel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="mb-0">ความต่อเนื่องยอดขายปี 2024 เปรียบเทียบ 2025</h6>
                        <div class="small text-secondary fw-bold">หน่วย: ล้านบาท</div>
                    </div>
                    <div class="chart-h-lg">
                        <canvas id="monthlyChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 3: Long Term Trend -->
        <div class="row g-3">
            <div class="col-12">
                <div class="ana-panel">
                    <h6>แนวโน้มกระแสเงินสด (30 วันล่าสุด)</h6>
                    <div class="chart-h-sm">
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    Chart.defaults.color = '#71717A';
    Chart.defaults.font.family = 'Inter';

    // 1. Product Chart (Horizontal Bar)
    new Chart(document.getElementById('productChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($cat_labels) ?>,
            datasets: [{
                data: <?= json_encode($cat_data) ?>,
                backgroundColor: ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6'],
                borderRadius: 5
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { display: false, grid: { display: false } },
                y: { grid: { display: false }, ticks: { color: '#E2E8F0', font: { weight: 'bold' } } }
            }
        }
    });

    // 2. Distribution Chart (Doughnut)
    new Chart(document.getElementById('distChart'), {
        type: 'doughnut',
        data: {
            labels: ['ยอดขายทอง', 'ดอกเบี้ยไถ่ถอน', 'ดอกเบี้ยต่อสัญญา'],
            datasets: [{
                data: <?= json_encode($dist_data) ?>,
                backgroundColor: ['#3B82F6', '#10B981', '#F59E0B'],
                borderWidth: 0,
                hoverOffset: 15
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 20 } } },
            cutout: '70%'
        }
    });

    // 3. Monthly Comparison Chart (Grouped Bar)
    new Chart(document.getElementById('monthlyChart'), {
        type: 'bar',
        data: {
            labels: ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
            datasets: [
                {
                    label: '2024',
                    data: <?= json_encode($sales_2024) ?>,
                    backgroundColor: '#1E3A8A',
                    borderRadius: 4
                },
                {
                    label: '2025',
                    data: <?= json_encode($sales_2025) ?>,
                    backgroundColor: '#F59E0B',
                    borderRadius: 4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { grid: { color: '#27272A' }, ticks: { color: '#71717A' } },
                x: { grid: { display: false } }
            },
            plugins: { legend: { position: 'top', align: 'end' } }
        }
    });

    // 4. Line Trend Chart
    new Chart(document.getElementById('trendChart'), {
        type: 'line',
        data: {
            labels: <?= json_encode($trend_labels) ?>,
            datasets: [
                {
                    label: 'รายรับ',
                    data: <?= json_encode($trend_income) ?>,
                    borderColor: '#10B981',
                    borderWidth: 2,
                    pointRadius: 3,
                    fill: false,
                    tension: 0.3
                },
                {
                    label: 'รายจ่าย',
                    data: <?= json_encode($trend_expense) ?>,
                    borderColor: '#EF4444',
                    borderWidth: 2,
                    pointRadius: 0,
                    fill: false,
                    tension: 0.3
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { display: false },
                x: { grid: { color: '#27272A' }, ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 10 } }
            }
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>
