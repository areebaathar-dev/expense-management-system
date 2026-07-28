<?php require 'db.php'; auth(); $uid = $_SESSION['uid'];
$month = $_GET['month']?? date('Y-m');
$expenses = $conn->query("SELECT *, CAST(amount AS UNSIGNED) as amount FROM expenses WHERE user_id=$uid AND DATE_FORMAT(expense_date,'%Y-%m')='$month' ORDER BY expense_date DESC");
$total = $conn->query("SELECT CAST(SUM(amount) AS UNSIGNED) FROM expenses WHERE user_id=$uid AND DATE_FORMAT(expense_date,'%Y-%m')='$month'")->fetch_row()[0]?? 0;
$budget = $conn->query("SELECT budget_limit FROM budgets WHERE user_id=$uid AND month_year='$month'")->fetch_row()[0]?? 0;
?>
<!doctype html><html data-bs-theme="<?=$_SESSION['theme']?>"><head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
<title>Monthly Report - Expense Management Pro</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
body{font-family: 'Inter', sans-serif; background: #f5f7fa; transition: all 0.3s}
[data-bs-theme="dark"] body{
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    color: #e2e8f0;
}
.glass-nav{backdrop-filter: blur(20px) saturate(180%); background: rgba(255,255,255,0.85); box-shadow: 0 4px 30px rgba(0,0,0,0.05)}
[data-bs-theme="dark"].glass-nav{background: rgba(15,23,42,0.85)}
.card{
    border:none;
    border-radius:20px;
    transition: all 0.4s;
}
[data-bs-theme="dark"].card{
    background: #1e293b;
    color: #e2e8f0;
}
.btn{border-radius:12px; font-weight:600; transition: all 0.3s}
.btn:hover{transform: translateY(-2px); box-shadow: 0 8px 16px rgba(0,0,0,0.15)}
[data-bs-theme="dark"].table{
    color: #e2e8f0;
}
[data-bs-theme="dark"].table-light{
    background: #334155;
    color: #e2e8f0;
}
[data-bs-theme="dark"].text-muted{
    color: #94a3b8!important;
}
@media print{.no-print{display:none!important}}
</style></head>
<body>
<nav class="navbar shadow-sm sticky-top glass-nav no-print animate__animated animate__fadeInDown">
<div class="container-fluid px-4">
  <a href="index.php" class="navbar-brand fw-bold"><i class="fa fa-arrow-left"></i> Dashboard</a>
  <div class="d-flex gap-2">
    <button onclick="generatePDF()" class="btn btn-success"><i class="fa fa-file-pdf"></i> Download PDF</button>
    <button onclick="window.print()" class="btn btn-primary"><i class="fa fa-print"></i> Print</button>
  </div>
</div></nav>

<div class="container my-4" id="reportContent">
<div class="card shadow-sm animate__animated animate__fadeInUp">
<div class="card-body p-5">
  <div class="text-center mb-4">
    <h2 class="fw-bold"><i class="fa fa-wallet text-primary"></i> Expense Report</h2>
    <p class="text-muted">Month: <?=date('F Y', strtotime($month.'-01'))?></p>
    <p class="text-muted small">User: <?=$_SESSION['name']?> | Email: <?=$_SESSION['email']?></p>
  </div>

  <div class="row mb-4 g-3">
    <div class="col-md-3">
      <div class="p-3 rounded" style="background: linear-gradient(135deg, #667eea20, #764ba220); border-left: 4px solid #667eea">
        <h6 class="text-muted mb-1 small fw-semibold">TOTAL EXPENSES</h6>
        <h3 class="text-primary mb-0 fw-bold">Rs. <?=number_format($total)?></h3>
      </div>
    </div>
    <div class="col-md-3">
      <div class="p-3 rounded" style="background: linear-gradient(135deg, #10b98120, #05966920); border-left: 4px solid #10b981">
        <h6 class="text-muted mb-1 small fw-semibold">TRANSACTIONS</h6>
        <h3 class="text-success mb-0 fw-bold"><?=$expenses->num_rows?></h3>
      </div>
    </div>
    <div class="col-md-3">
      <div class="p-3 rounded" style="background: linear-gradient(135deg, #06b6d420, #0891b220); border-left: 4px solid #06b6d4">
        <h6 class="text-muted mb-1 small fw-semibold">AVG PER DAY</h6>
        <h3 class="text-info mb-0 fw-bold">Rs. <?=number_format($total/date('t', strtotime($month.'-01')))?></h3>
      </div>
    <div class="col-md-3">
      <div class="p-3 rounded" style="background: linear-gradient(135deg, #f59e0b20, #d9770620); border-left: 4px solid #f59e0b">
        <h6 class="text-muted mb-1 small fw-semibold">BUDGET</h6>
        <h3 class="mb-0 fw-bold <?=$budget>0?($total>$budget?'text-danger':'text-warning'):'text-muted'?>"><?=$budget>0?'Rs. '.number_format($budget):'Not Set'?></h3>
      </div>
    </div>
  </div>

  <table class="table table-bordered" id="reportTable">
    <thead class="table-light">
      <tr>
        <th>Date</th>
        <th>Title</th>
        <th>Category</th>
        <th>Amount</th>
        <th>Note</th>
      </tr>
    </thead>
    <tbody>
      <?php mysqli_data_seek($expenses,0); while($row = $expenses->fetch_assoc()):?>
      <tr>
        <td><?=date('d M Y', strtotime($row['expense_date']))?></td>
        <td><?=$row['title']?></td>
        <td><?=$row['category']?></td>
        <td>Rs. <?=number_format($row['amount'])?></td>
        <td><?=$row['note']?:'-'?></td>
      </tr>
      <?php endwhile;?>
    </tbody>
    <tfoot class="table-light">
      <tr>
        <th colspan="3" class="text-end">Total:</th>
        <th>Rs. <?=number_format($total)?></th>
        <th></th>
      </tr>
    </tfoot>
  </table>

  <div class="text-center mt-4 text-muted small">
    <p>Generated on <?=date('d M Y, h:i A')?> | Expense Management System Pro v3.0</p>
  </div>
</div></div>
</div>

<script>
function generatePDF(){
  const { jsPDF } = window.jspdf;
  const doc = new jsPDF();
  doc.setFontSize(20);
  doc.setTextColor(102, 126, 234);
  doc.text('Expense Report', 14, 20);
  doc.setFontSize(12);
  doc.setTextColor(100);
  doc.text('<?=date('F Y', strtotime($month.'-01'))?>', 14, 28);
  doc.text('User: <?=$_SESSION['name']?>', 14, 35);
  doc.text('Total: Rs. <?=number_format($total)?>', 14, 42);
  <?php if($budget>0):?>doc.text('Budget: Rs. <?=number_format($budget)?>', 14, 49);<?php endif;?>
  doc.autoTable({
    html: '#reportTable',
    startY: <?=$budget>0?'55':'50'?>,
    theme: 'grid',
    headStyles: {fillColor: [102, 126, 234]},
    styles: {font: 'helvetica', fontSize: 10}
  });
  doc.save('Expense_Report_<?=$month?>.pdf');
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>