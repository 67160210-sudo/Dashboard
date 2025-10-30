<?php
// dashboard.php - Pink Theme
$DB_HOST = '127.0.0.1';
$DB_USER = 's67160210';
$DB_PASS = 'YTbnV5JE';
$DB_NAME = 's67160210';

$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_errno) {
  http_response_code(500);
  die('Database connection failed: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

function fetch_all($mysqli, $sql) {
  $res = $mysqli->query($sql);
  if (!$res) return [];
  $rows = [];
  while ($row = $res->fetch_assoc()) $rows[] = $row;
  $res->free();
  return $rows;
}

$monthly = fetch_all($mysqli, "SELECT ym, net_sales FROM v_monthly_sales");
$category = fetch_all($mysqli, "SELECT category, net_sales FROM v_sales_by_category");
$region = fetch_all($mysqli, "SELECT region, net_sales FROM v_sales_by_region");
$topProducts = fetch_all($mysqli, "SELECT product_name, qty_sold, net_sales FROM v_top_products");
$payment = fetch_all($mysqli, "SELECT payment_method, net_sales FROM v_payment_share");
$hourly = fetch_all($mysqli, "SELECT hour_of_day, net_sales FROM v_hourly_sales");
$newReturning = fetch_all($mysqli, "SELECT date_key, new_customer_sales, returning_sales FROM v_new_vs_returning ORDER BY date_key");
$kpis = fetch_all($mysqli, "
  SELECT
    (SELECT SUM(net_amount) FROM fact_sales WHERE date_key >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)) AS sales_30d,
    (SELECT SUM(quantity)   FROM fact_sales WHERE date_key >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)) AS qty_30d,
    (SELECT COUNT(DISTINCT customer_id) FROM fact_sales WHERE date_key >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)) AS buyers_30d
");
$kpi = $kpis ? $kpis[0] : ['sales_30d'=>0,'qty_30d'=>0,'buyers_30d'=>0];

function nf($n) { return number_format((float)$n, 2); }
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Retail DW Dashboard – Pink Theme</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <style>
    body {
      background: #fff0f6;
      color: #4a044e;
      font-family: "Prompt", sans-serif;
    }
    h2, h5 { color: #be185d; }
    .card {
      background: #ffe4ef;
      border: 1px solid #f9a8d4;
      border-radius: 1rem;
      box-shadow: 0 2px 6px rgba(236,72,153,0.2);
    }
    .kpi { font-size: 1.4rem; font-weight: 700; color: #9d174d; }
    .sub { color: #ec4899; font-size: .9rem; }
    .btn-danger { background: #ec4899; border-color: #ec4899; }
    .btn-danger:hover { background: #db2777; border-color: #db2777; }
    .grid { display: grid; gap: 1rem; grid-template-columns: repeat(12, 1fr); }
    .col-12 { grid-column: span 12; }
    .col-6 { grid-column: span 6; }
    .col-4 { grid-column: span 4; }
    .col-8 { grid-column: span 8; }
    @media (max-width: 991px) {
      .col-6, .col-4, .col-8 { grid-column: span 12; }
    }
    canvas { max-height: 360px; }
  </style>
</head>
<body class="p-3 p-md-4">
  <div class="container-fluid">
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h2 class="mb-0">ยอดขาย (Retail DW) — Dashboard 💖</h2>
      <div>
        <a href="logout.php" class="btn btn-sm btn-danger">Logout</a>
        <span class="sub ms-2">แหล่งข้อมูล: MySQL (mysqli)</span>
      </div>
    </div>

    <!-- KPI -->
    <div class="grid mb-3">
      <div class="card p-3 col-4">
        <h5>ยอดขาย 30 วัน</h5>
        <div class="kpi">฿<?= nf($kpi['sales_30d']) ?></div>
      </div>
      <div class="card p-3 col-4">
        <h5>จำนวนชิ้นขาย 30 วัน</h5>
        <div class="kpi"><?= number_format((int)$kpi['qty_30d']) ?> ชิ้น</div>
      </div>
      <div class="card p-3 col-4">
        <h5>จำนวนผู้ซื้อ 30 วัน</h5>
        <div class="kpi"><?= number_format((int)$kpi['buyers_30d']) ?> คน</div>
      </div>
    </div>

    <!-- Charts -->
    <div class="grid">
      <div class="card p-3 col-8">
        <h5>ยอดขายรายเดือน (2 ปี)</h5>
        <canvas id="chartMonthly"></canvas>
      </div>
      <div class="card p-3 col-4">
        <h5>สัดส่วนยอดขายตามหมวด</h5>
        <canvas id="chartCategory"></canvas>
      </div>
      <div class="card p-3 col-6">
        <h5>Top 10 สินค้าขายดี</h5>
        <canvas id="chartTopProducts"></canvas>
      </div>
      <div class="card p-3 col-6">
        <h5>ยอดขายตามภูมิภาค</h5>
        <canvas id="chartRegion"></canvas>
      </div>
      <div class="card p-3 col-6">
        <h5>วิธีการชำระเงิน</h5>
        <canvas id="chartPayment"></canvas>
      </div>
      <div class="card p-3 col-6">
        <h5>ยอดขายรายชั่วโมง</h5>
        <canvas id="chartHourly"></canvas>
      </div>
      <div class="card p-3 col-12">
        <h5>ลูกค้าใหม่ vs ลูกค้าเดิม (รายวัน)</h5>
        <canvas id="chartNewReturning"></canvas>
      </div>
    </div>
  </div>

<script>
const monthly = <?= json_encode($monthly, JSON_UNESCAPED_UNICODE) ?>;
const category = <?= json_encode($category, JSON_UNESCAPED_UNICODE) ?>;
const region = <?= json_encode($region, JSON_UNESCAPED_UNICODE) ?>;
const topProducts = <?= json_encode($topProducts, JSON_UNESCAPED_UNICODE) ?>;
const payment = <?= json_encode($payment, JSON_UNESCAPED_UNICODE) ?>;
const hourly = <?= json_encode($hourly, JSON_UNESCAPED_UNICODE) ?>;
const newReturning = <?= json_encode($newReturning, JSON_UNESCAPED_UNICODE) ?>;

const toXY = (arr, x, y) => ({ labels: arr.map(o => o[x]), values: arr.map(o => parseFloat(o[y])) });
const pink = '#ec4899', lightPink = '#f9a8d4', deepPink = '#be185d';

function pinkScales() {
  return {
    x: { ticks: { color: deepPink }, grid: { color: 'rgba(236,72,153,0.15)' } },
    y: { ticks: { color: deepPink }, grid: { color: 'rgba(236,72,153,0.15)' } }
  };
}

// Monthly
(() => {
  const {labels, values} = toXY(monthly, 'ym', 'net_sales');
  new Chart(document.getElementById('chartMonthly'), {
    type: 'line',
    data: { labels, datasets: [{ label: 'ยอดขาย (฿)', data: values, tension: .25, fill: true, borderColor: pink, backgroundColor: 'rgba(236,72,153,0.2)' }] },
    options: { plugins: { legend: { labels: { color: deepPink } } }, scales: pinkScales() }
  });
})();

// Category
(() => {
  const {labels, values} = toXY(category, 'category', 'net_sales');
  new Chart(document.getElementById('chartCategory'), {
    type: 'doughnut',
    data: { labels, datasets: [{ data: values, backgroundColor: ['#f472b6','#ec4899','#db2777','#f9a8d4','#fbcfe8'] }] },
    options: { plugins: { legend: { position: 'bottom', labels: { color: deepPink } } } }
  });
})();

// Top Products
(() => {
  const labels = topProducts.map(o => o.product_name);
  const qty = topProducts.map(o => parseInt(o.qty_sold));
  new Chart(document.getElementById('chartTopProducts'), {
    type: 'bar',
    data: { labels, datasets: [{ label: 'ชิ้นที่ขาย', data: qty, backgroundColor: pink }] },
    options: { indexAxis: 'y', plugins: { legend: { labels: { color: deepPink } } }, scales: pinkScales() }
  });
})();

// Region
(() => {
  const {labels, values} = toXY(region, 'region', 'net_sales');
  new Chart(document.getElementById('chartRegion'), {
    type: 'bar',
    data: { labels, datasets: [{ label: 'ยอดขาย (฿)', data: values, backgroundColor: lightPink, borderColor: pink }] },
    options: { plugins: { legend: { labels: { color: deepPink } } }, scales: pinkScales() }
  });
})();

// Payment
(() => {
  const {labels, values} = toXY(payment, 'payment_method', 'net_sales');
  new Chart(document.getElementById('chartPayment'), {
    type: 'pie',
    data: { labels, datasets: [{ data: values, backgroundColor: ['#f9a8d4','#f472b6','#ec4899','#be185d','#fbcfe8'] }] },
    options: { plugins: { legend: { position: 'bottom', labels: { color: deepPink } } } }
  });
})();

// Hourly
(() => {
  const {labels, values} = toXY(hourly, 'hour_of_day', 'net_sales');
  new Chart(document.getElementById('chartHourly'), {
    type: 'bar',
    data: { labels, datasets: [{ label: 'ยอดขาย (฿)', data: values, backgroundColor: pink }] },
    options: { plugins: { legend: { labels: { color: deepPink } } }, scales: pinkScales() }
  });
})();

// New vs Returning
(() => {
  const labels = newReturning.map(o => o.date_key);
  const newC = newReturning.map(o => parseFloat(o.new_customer_sales));
  const retC = newReturning.map(o => parseFloat(o.returning_sales));
  new Chart(document.getElementById('chartNewReturning'), {
    type: 'line',
    data: { labels,
      datasets: [
        { label: 'ลูกค้าใหม่ (฿)', data: newC, borderColor: pink, tension: .25 },
        { label: 'ลูกค้าเดิม (฿)', data: retC, borderColor: deepPink, tension: .25 }
      ]
    },
    options: { plugins: { legend: { labels: { color: deepPink } } }, scales: pinkScales() }
  });
})();
</script>
</body>
</html>
