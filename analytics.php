<?php require 'db.php'; auth(); $uid = $_SESSION['uid'];

$monthly = $conn->query("SELECT DATE_FORMAT(expense_date,'%b %Y') as month, CAST(SUM(amount) AS UNSIGNED) as total FROM expenses WHERE user_id=$uid GROUP BY DATE_FORMAT(expense_date,'%Y-%m') ORDER BY expense_date DESC LIMIT 6");
$top_cat = $conn->query("SELECT category, CAST(SUM(amount) AS UNSIGNED) as total, COUNT(*) as cnt FROM expenses WHERE user_id=$uid GROUP BY category ORDER BY total DESC LIMIT 5");
$daily = $conn->query("SELECT expense_date, CAST(SUM(amount) AS UNSIGNED) as total FROM expenses WHERE user_id=$uid AND expense_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY expense_date ORDER BY expense_date");

$total_spent = $conn->query("SELECT CAST(SUM(amount) AS UNSIGNED) FROM expenses WHERE user_id=$uid")->fetch_row()[0]?? 0;
$avg_daily = $conn->query("SELECT CAST(AVG(daily_total) AS UNSIGNED) FROM (SELECT SUM(amount) as daily_total FROM expenses WHERE user_id=$uid GROUP BY expense_date) as t")->fetch_row()[0]?? 0;
$max_expense = $conn->query("SELECT CAST(MAX(amount) AS UNSIGNED) FROM expenses WHERE user_id=$uid")->fetch_row()[0]?? 0;
?>
<!doctype html><html data-bs-theme="<?=$_SESSION['theme']?>"><head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<title>Analytics - Expense Management System</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
body{font-family: 'Inter', sans-serif; background: #f5f7fa}
[data-bs-theme="dark"] body{background: #0f172a}
.glass-nav{backdrop-filter: blur(20px); background: rgba(255,255,255,0.8)}
[data-bs-theme="dark"].glass-nav{background: rgba(15,23,42,0.8)}
.card{border:none; border-radius:16px}

</style></head>
<body>
<nav class="navbar shadow-sm sticky-top glass-nav"><div class="container-fluid px-4">
  <a href="index.php" class="navbar-brand fw-bold"><i class="fa fa-arrow-left"></i> Dashboard</a>
  <span class="navbar-text fw-semibold"><i class="fa fa-chart-line text-primary"></i> Advanced Analytics</span>
</div></nav>

<div class="container-fluid my-4 px-4">
<div class="row g-3 mb-4">
  <div class="col-md-4"><div class="card shadow-sm border-0" style="background: linear-gradient(135deg, #667eea, #764ba2); color:white">
    <div class="card-body"><p class="text-white-50 mb-1 small">Lifetime Spending</p><h2 class="mb-0 fw-bold">Rs. <?=number_format($total_spent)?></h2></div>
  </div></div>
  <div class="col-md-4"><div class="card shadow-sm border-0 bg-success text-white">
    <div class="card-body"><p class="text-white-50 mb-1 small">Daily Average</p><h2 class="mb-0 fw-bold">Rs. <?=number_format($avg_daily)?></h2></div>
  </div></div>
  <div class="col-md-4"><div class="card shadow-sm border-0 bg-warning text-white">
    <div class="card-body"><p class="text-white-50 mb-1 small">Highest Expense</p><h2 class="mb-0 fw-bold">Rs. <?=number_format($max_expense)?></h2></div>
  </div></div>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="card shadow-sm"><div class="card-header bg-white border-0 py-3"><h5 class="mb-0 fw-bold"><i class="fa fa-chart-line text-primary"></i> Monthly Trend (Last 6 Months)</h5></div>
    <div class="card-body"><div id="monthlyChart"></div></div></div>
  </div>
  <div class="col-lg-4">
    <div class="card shadow-sm"><div class="card-header bg-white border-0 py-3"><h5 class="mb-0 fw-bold"><i class="fa fa-trophy text-warning"></i> Top 5 Categories</h5></div>
    <div class="card-body">
      <?php while($cat = $top_cat->fetch_assoc()):?>
      <div class="mb-3">
        <div class="d-flex justify-content-between mb-1"><span class="fw-semibold"><?=$cat['category']?></span><strong>Rs. <?=number_format($cat['total'])?></strong></div>
        <div class="progress" style="height:10px; border-radius:10px"><div class="progress-bar" style="width:<?=($cat['total']/$total_spent)*100?>%; background: linear-gradient(90deg, #667eea, #764ba2)"></div></div>
        <small class="text-muted"><?=$cat['cnt']?> transactions • <?=round(($cat['total']/$total_spent)*100,1)?>% of total</small>
      </div>
      <?php endwhile;?>
    </div></div>
  </div>
  
  <div class="col-12">
    <div class="card shadow-sm"><div class="card-header bg-white border-0 py-3"><h5 class="mb-0 fw-bold"><i class="fa fa-calendar-days text-primary"></i> Last 30 Days Activity</h5></div>
    <div class="card-body"><div id="dailyChart"></div></div></div>
  </div>
</div>

<script>
new ApexCharts(document.querySelector("#monthlyChart"), {
  series: [{name: 'Spending', data: [<?php mysqli_data_seek($monthly,0); while($r=$monthly->fetch_assoc()) echo "{$r['total']},";?>]}],
  chart: {type: 'area', height: 350, toolbar: {show: false}},
  colors: ['#667eea'],
  xaxis: {categories: [<?php mysqli_data_seek($monthly,0); while($r=$monthly->fetch_assoc()) echo "'{$r['month']}',";?>]},
  fill: {type: 'gradient', gradient: {shadeIntensity: 1, opacityFrom: 0.7, opacityTo: 0.3}},
  stroke: {curve: 'smooth', width: 3},
  dataLabels: {enabled: false},
  tooltip: {y: {formatter: function(val) {return 'Rs. ' + val.toLocaleString()}}}
}).render();

new ApexCharts(document.querySelector("#dailyChart"), {
  series: [{name: 'Daily Spend', data: [<?php while($r=$daily->fetch_assoc()) echo "{$r['total']},";?>]}],
  chart: {type: 'bar', height: 300, toolbar: {show: false}},
  colors: ['#667eea'],
  xaxis: {categories: [<?php mysqli_data_seek($daily,0); while($r=$daily->fetch_assoc()) echo "'".date('d M',strtotime($r['expense_date']))."',";?>]},
  plotOptions: {bar: {borderRadius: 8, columnWidth: '60%'}},
  dataLabels: {enabled: false},
  tooltip: {y: {formatter: function(val) {return 'Rs. ' + val.toLocaleString()}}}
}).render();
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>