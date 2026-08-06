<?php require 'db.php'; auth(); $uid = $_SESSION['uid'];

if(isset($_POST['theme'])){
    $_SESSION['theme'] = $_SESSION['theme'] == 'light'? 'dark' : 'light';
    header("Location: index.php");
}

if(isset($_POST['add'])){
    csrf_check();
    $amount = (int)$_POST['amount'];
    $date = $_POST['date'];
    $cat = isset($_POST['cat']) && $_POST['cat']!= ''? trim($_POST['cat']) : '';

    if($amount <= 0){
        alert("Amount must be positive integer!", "error");
    }
    elseif($date > date('Y-m-d')){
        alert("Future date not allowed!", "error");
    }
    elseif($cat == ''){
        alert("Please select a category!", "error");
        header("Location: index.php"); exit();
    }
    else{
        $receipt = null;
        if(isset($_FILES['receipt']) && $_FILES['receipt']['error']==0){
            if(!is_dir('uploads')) mkdir('uploads', 0777, true);
            $ext = pathinfo($_FILES['receipt']['name'], PATHINFO_EXTENSION);
            $receipt = 'receipt_'.$uid.'_'.time().'.'.$ext;
            move_uploaded_file($_FILES['receipt']['tmp_name'], 'uploads/'.$receipt);
        }

        $recurring = isset($_POST['recurring'])? 1 : 0;
        $over = checkBudget($uid, $amount);
        if($over) alert("Budget will exceed by Rs.$over!", "warning");

        $stmt = $conn->prepare("INSERT INTO expenses (user_id,title,amount,category,expense_date,note,receipt,is_recurring) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->bind_param("isissssi", $uid, $_POST['title'], $amount, $cat, $date, $_POST['note'], $receipt, $recurring);
        if(!$stmt->execute()){
            die("MySQL Error: ". $stmt->error);
        }
        alert("Expense Added Successfully!");
        header("Location: index.php");
        exit();
    }
}

if(isset($_POST['update'])){
    csrf_check();
    $amount = (int)$_POST['amount'];
    $date = $_POST['date'];
    $cat = isset($_POST['cat']) && $_POST['cat']!= ''? trim($_POST['cat']) : '';
    if($amount <= 0) alert("Amount must be positive!", "error");
    elseif($date > date('Y-m-d')) alert("Future date not allowed!", "error");
    elseif($cat == '') alert("Please select a category!", "error");
    else{
        $recurring = isset($_POST['recurring'])? 1 : 0;
        $stmt = $conn->prepare("UPDATE expenses SET title=?,amount=?,category=?,expense_date=?,note=?,is_recurring=? WHERE id=? AND user_id=?");
        $stmt->bind_param("sdsssiii", $_POST['title'], $amount, $cat, $date, $_POST['note'], $recurring, $_POST['id'], $uid);
        $stmt->execute();
        alert("Expense Updated Successfully!", "info");
        header("Location: index.php");
        exit();
    }
}

if(isset($_GET['del'])){
    $row = $conn->query("SELECT receipt FROM expenses WHERE id={$_GET['del']} AND user_id=$uid")->fetch_assoc();
    if($row && $row['receipt']) @unlink('uploads/'.$row['receipt']);
    $conn->query("DELETE FROM expenses WHERE id={$_GET['del']} AND user_id=$uid");
    alert("Expense Deleted!", "warning");
    header("Location: index.php");
    exit();
}

$month = date('Y-m');
$total = $conn->query("SELECT CAST(SUM(amount) AS UNSIGNED) FROM expenses WHERE user_id=$uid")->fetch_row()[0]?? 0;
$month_total = $conn->query("SELECT CAST(SUM(amount) AS UNSIGNED) FROM expenses WHERE user_id=$uid AND DATE_FORMAT(expense_date,'%Y-%m')='$month'")->fetch_row()[0]?? 0;

$budget_result = $conn->query("SELECT budget_limit FROM budgets WHERE user_id=$uid AND month_year='$month'")->fetch_row();
$budget = $budget_result[0]?? 0;

$count = $conn->query("SELECT COUNT(*) FROM expenses WHERE user_id=$uid")->fetch_row()[0]?? 0;
$recurring_count = $conn->query("SELECT COUNT(*) FROM expenses WHERE user_id=$uid AND is_recurring=1")->fetch_row()[0]?? 0;

$expenses = $conn->query("SELECT *, CAST(amount AS UNSIGNED) as amount FROM expenses WHERE user_id=$uid ORDER BY expense_date DESC");
$chart_data = $conn->query("SELECT category, CAST(SUM(amount) AS UNSIGNED) as total FROM expenses WHERE user_id=$uid AND category!= '' AND category IS NOT NULL GROUP BY category ORDER BY total DESC");

$edit_data = isset($_GET['edit'])? $conn->query("SELECT *, CAST(amount AS UNSIGNED) as amount FROM expenses WHERE id={$_GET['edit']} AND user_id=$uid")->fetch_assoc() : null;
?>
<!doctype html><html data-bs-theme="<?=$_SESSION['theme']?>"><head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<title>Dashboard - Expense Management System</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
:root{
    --primary:#667eea;--secondary:#764ba2;--success:#10b981;--danger:#ef4444;
    --warning:#f59e0b;--info:#06b6d4;
}
body{
    font-family: 'Inter', sans-serif;
    background: #f5f7fa;
    transition: all 0.3s ease;
}
[data-bs-theme="dark"] body{
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    color: #e2e8f0;
}
.glass-nav{
    backdrop-filter: blur(20px) saturate(180%);
    background: rgba(255,255,255,0.85);
    border-bottom: 1px solid rgba(0,0,0,0.05);
    box-shadow: 0 4px 30px rgba(0,0,0,0.05);
}
[data-bs-theme="dark"].glass-nav{
    background: rgba(15,23,42,0.85);
    border-bottom: 1px solid rgba(255,255,255,0.1);
}
.card{
    border:none;
    border-radius:20px;
    transition: all 0.4s cubic-bezier(0.4,0,0.2,1);
    overflow: hidden;
}
[data-bs-theme="dark"].card{
    background: #1e293b;
    color: #e2e8f0;
}
.card:hover{
    transform: translateY(-8px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.15);
}
.stat-card{
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    color:white;
    position: relative;
    overflow: hidden;
}
.stat-card::before{
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
    animation: pulse 3s ease-in-out infinite;
}
@keyframes pulse {
    0%, 100% { transform: scale(1); opacity: 0.5; }
    50% { transform: scale(1.1); opacity: 0.8; }
}
.stat-icon{
    width:70px;height:70px;border-radius:18px;
    display:flex;align-items:center;justify-content:center;
    font-size:30px;background:rgba(255,255,255,0.2);
    backdrop-filter: blur(10px);
    position: relative;
    z-index: 1;
}
.table-hover tbody tr{
    transition: all 0.2s;
    cursor: pointer;
}
.table-hover tbody tr:hover{
    background: rgba(102,126,234,0.08);
    transform: scale(1.01);
}
[data-bs-theme="dark"].table-hover tbody tr:hover{
    background: rgba(102,126,234,0.15);
}
.btn{
    border-radius:12px;
    font-weight:600;
    transition: all 0.3s cubic-bezier(0.4,0,0.2,1);
    border: none;
}
.btn:hover{
    transform: translateY(-2px);
    box-shadow: 0 8px 16px rgba(0,0,0,0.15);
}
.btn-gradient-nav{
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    padding: 8px 18px;
    box-shadow: 0 4px 15px rgba(102,126,234,0.4);
}
.btn-gradient-nav:hover{
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(102,126,234,0.6);
    color: white;
}
.btn-gradient-success{
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    padding: 8px 18px;
    box-shadow: 0 4px 15px rgba(16,185,129,0.4);
}
.btn-gradient-success:hover{
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(16,185,129,0.6);
    color: white;
}
.form-control,.form-select{
    border-radius:12px;
    border: 2px solid #e2e8f0;
    transition: all 0.3s;
}
[data-bs-theme="dark"].form-control,[data-bs-theme="dark"].form-select{
    background: #334155;
    border-color: #475569;
    color: #e2e8f0;
}
.form-control:focus,.form-select:focus{
    border-color:var(--primary);
    box-shadow: 0 0 0 4px rgba(102,126,234,0.1);
    transform: translateY(-1px);
}
.clickable-card{cursor:pointer; transition: all 0.3s}
.clickable-card:active{transform: scale(0.98)}
.equal-card{height: 140px}
.category-badge{
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border-radius: 10px;
    font-weight: 600;
    font-size: 13px;
}
.amount-input-group.input-group-text{
    font-size: 14px;
    font-weight: 700;
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    border: none;
}
.amount-input-group input{
    font-size: 24px!important;
    font-weight: 700!important;
    letter-spacing: 1px;
}
[data-bs-theme="dark"].table{
    color: #e2e8f0;
}
[data-bs-theme="dark"].table-light{
    background: #334155;
    color: #e2e8f0;
}
[data-bs-theme="dark"].card-header{
    background: #334155!important;
    color: #e2e8f0;
    border-bottom: 1px solid #475569;
}
</style></head>
<body>
<nav class="navbar navbar-expand-lg shadow-sm sticky-top glass-nav animate__animated animate__fadeInDown">
<div class="container-fluid px-4">
  <a class="navbar-brand fw-bold d-flex align-items-center gap-2">
    <i class="fa fa-wallet text-primary"></i>
    <span class="d-none d-md-inline">Expense Management System</span>
    <span class="d-md-none">EMS</span>
  </a>
  <div class="d-flex align-items-center gap-2">
    <a href="analytics.php" class="btn btn-gradient-nav">
      <i class="fa fa-chart-line"></i> <span class="d-none d-md-inline">Analytics</span>
    </a>
    <a href="report.php" class="btn btn-gradient-success">
      <i class="fa fa-file-export"></i> <span class="d-none d-md-inline">Report</span>
    </a>
    <form method="POST">
      <button name="theme" class="btn btn-sm btn-outline-secondary" title="Toggle Theme">
        <i class="fa fa-<?= $_SESSION['theme']=='light'?'moon':'sun'?>"></i>
      </button>
    </form>
    <div class="dropdown">
      <img src="<?=getAvatar($_SESSION['name'])?>" width="42" class="rounded-circle dropdown-toggle border border-3 border-primary" data-bs-toggle="dropdown" style="cursor:pointer; transition: all 0.3s;" onmouseover="this.style.transform='scale(1.1)'" onmouseout="this.style.transform='scale(1)'">
      <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 animate__animated animate__fadeIn">
        <li><h6 class="dropdown-header"><i class="fa fa-user-circle"></i> <?=$_SESSION['name']?></h6></li>
        <li><a class="dropdown-item" href="profile.php"><i class="fa fa-cog me-2"></i>Settings & Budget</a></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item text-danger" href="logout.php"><i class="fa fa-sign-out me-2"></i>Logout</a></li>
      </ul>
    </div>
  </div>
</div></nav>

<div class="container-fluid my-4 px-4">
<?php if(isset($_SESSION['msg'])){ echo $_SESSION['msg']; unset($_SESSION['msg']); }?>

<?php if($budget > 0 && $month_total > $budget):?>
<div class="alert alert-danger border-0 shadow-sm d-flex align-items-center animate__animated animate__shakeX">
  <i class="fa fa-exclamation-triangle fa-2x me-3"></i>
  <div>
    <strong>Budget Exceeded!</strong><br>
    You've spent Rs.<?=number_format($month_total)?> of Rs.<?=number_format($budget)?> budget this month.
  </div>
  <button class="btn-close ms-auto" data-bs-dismiss="alert"></button>
</div>
<?php endif;?>

<div class="row g-3 mb-4">
  <div class="col-xl-3 col-md-6">
    <div class="card stat-card shadow equal-card animate__animated animate__fadeInUp">
      <div class="card-body d-flex justify-content-between align-items-center h-100">
        <div>
          <p class="text-white-50 mb-1 small fw-semibold">TOTAL LIFETIME</p>
          <h3 class="mb-0 fw-bold">Rs. <?=number_format($total)?></h3>
        </div>
        <div class="stat-icon"><i class="fa fa-wallet"></i></div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="card shadow equal-card animate__animated animate__fadeInUp" style="animation-delay: 0.1s; background: linear-gradient(135deg, #10b981, #059669); color:white">
      <div class="card-body d-flex justify-content-between align-items-center h-100">
        <div>
          <p class="text-white-50 mb-1 small fw-semibold"><?=strtoupper(date('F Y'))?></p>
          <h3 class="mb-0 fw-bold">Rs. <?=number_format($month_total)?></h3>
        </div>
        <div class="stat-icon"><i class="fa fa-calendar-check"></i></div>
      </div>
    </div>
  </div>
  <div class="col-xl-3 col-md-6">
    <a href="profile.php" class="text-decoration-none">
      <div class="card shadow clickable-card equal-card animate__animated animate__fadeInUp" style="animation-delay: 0.2s; background: linear-gradient(135deg, <?=$budget==0?'#64748b,#475569':($month_total>$budget?'#ef4444,#dc2626':'#f59e0b,#d97706')?>); color:white">
        <div class="card-body d-flex justify-content-between align-items-center h-100">
          <div>
            <p class="text-white-50 mb-1 small fw-semibold">BUDGET LEFT</p>
            <h3 class="mb-0 fw-bold"><?=$budget==0?'Not Set':'Rs. '.number_format(max(0, $budget-$month_total))?></h3>
          </div>
          <div class="stat-icon"><i class="fa fa-bullseye"></i></div>
        </div>
      </div>
    </a>
  </div>
  <div class="col-xl-3 col-md-6">
    <div class="card shadow equal-card animate__animated animate__fadeInUp" style="animation-delay: 0.3s; background: linear-gradient(135deg, #06b6d4, #0891b2); color:white">
      <div class="card-body d-flex justify-content-between align-items-center h-100">
        <div>
          <p class="text-white-50 mb-1 small fw-semibold">TOTAL ENTRIES</p>
          <h3 class="mb-0 fw-bold"><?=$count?></h3>
          <small class="text-white-50"><?=$recurring_count?> recurring</small>
        </div>
        <div class="stat-icon"><i class="fa fa-list"></i></div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-8">
    <div class="card shadow-sm animate__animated animate__fadeInLeft">
      <div class="card-header bg-white border-0 py-3">
        <h5 class="mb-0 fw-bold"><i class="fa fa-<?=$edit_data?'pen-to-square':'plus-circle'?> text-primary"></i> <?=$edit_data? 'Update' : 'Add New'?> Expense</h5>
      </div>
      <div class="card-body">
        <form method="POST" enctype="multipart/form-data" class="row g-3">
          <input type="hidden" name="csrf" value="<?=$_SESSION['csrf']?>">
          <?php if($edit_data):?><input type="hidden" name="id" value="<?=$edit_data['id']?>"><?php endif;?>

          <div class="col-md-4">
            <label class="form-label small fw-semibold">Title <span class="text-danger">*</span></label>
            <input name="title" class="form-control" placeholder="e.g. Lunch, Uber" value="<?=$edit_data['title']??''?>" required>
          </div>

          <div class="col-md-2">
            <label class="form-label small fw-semibold">Amount <span class="text-danger">*</span></label>
            <div class="input-group amount-input-group">
              <span class="input-group-text">Rs</span>
              <input name="amount" type="number" min="1" step="1" class="form-control" placeholder="0" value="<?=$edit_data['amount']??''?>" required>
            </div>
          </div>

          <div class="col-md-3">
            <label class="form-label small fw-semibold">Category <span class="text-danger">*</span></label>
            <select name="cat" class="form-select" required>
              <option value="">-- Select Category --</option>
              <?php
              $categories = ['Food','Transport','Bills','Shopping','Healthcare','Entertainment','Education','Rent','Other'];
              foreach($categories as $c):?>
                <option value="<?=$c?>" <?=($edit_data['category']??'')==$c?'selected':''?>>
                  <?=$c?>
                </option>
              <?php endforeach;?>
            </select>
          </div>

          <div class="col-md-3">
            <label class="form-label small fw-semibold">Date <span class="text-danger">*</span></label>
            <input name="date" type="date" class="form-control" value="<?=$edit_data['expense_date']??date('Y-m-d')?>" max="<?=date('Y-m-d')?>" required>
          </div>

          <div class="col-md-4">
            <label class="form-label small fw-semibold">Note (Optional)</label>
            <input name="note" class="form-control" placeholder="Add a note..." value="<?=$edit_data['note']??''?>">
          </div>

          <div class="col-md-3">
            <label class="form-label small fw-semibold">Receipt (Optional)</label>
            <input name="receipt" type="file" class="form-control" accept="image/*,.pdf">
          </div>

          <div class="col-md-3">
            <label class="form-label small fw-semibold">Options</label>
            <div class="form-check mt-2">
              <input class="form-check-input" type="checkbox" name="recurring" id="recurring" <?=($edit_data['is_recurring']??0)?'checked':''?>>
              <label class="form-check-label" for="recurring">
                <i class="fa fa-repeat"></i> Recurring Monthly
              </label>
            </div>
          </div>

          <div class="col-md-2 d-flex align-items-end">
            <?php if($edit_data):?>
            <div class="d-grid gap-1 w-100">
              <button name="update" class="btn btn-warning"><i class="fa fa-save"></i> Update</button>
              <a href="index.php" class="btn btn-secondary btn-sm"><i class="fa fa-times"></i> Cancel</a>
            </div>
            <?php else:?>
            <button name="add" class="btn btn-primary w-100"><i class="fa fa-plus"></i> Add Expense</button>
            <?php endif;?>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card shadow-sm animate__animated animate__fadeInRight">
      <div class="card-header bg-white border-0 py-3">
        <h5 class="mb-0 fw-bold"><i class="fa fa-chart-pie text-primary"></i> Category Breakdown</h5>
      </div>
      <div class="card-body"><div id="pieChart"></div></div>
    </div>
  </div>
</div>

<div class="card shadow-sm animate__animated animate__fadeInUp">
<div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
  <h5 class="mb-0 fw-bold"><i class="fa fa-table text-primary"></i> All Transactions</h5>
  <div class="d-flex gap-2 align-items-center">
    <span class="badge bg-primary rounded-pill"><?=$count?> Records</span>
    <button onclick="exportCSV()" class="btn btn-sm btn-success">
      <i class="fa fa-file-csv"></i> Export CSV
    </button>
  </div>
</div>
<div class="card-body">
<div class="table-responsive">
<table id="expenseTable" class="table table-hover align-middle">
<thead class="table-light">
  <tr>
    <th>Details</th>
    <th>Amount</th>
    <th>Category</th>
    <th>Date</th>
    <th>Receipt</th>
    <th>Actions</th>
  </tr>
</thead>
<tbody>
<?php mysqli_data_seek($expenses,0); while($row = $expenses->fetch_assoc()):?>
<tr class="animate__animated animate__fadeIn">
  <td>
    <div class="d-flex align-items-center gap-2">
      <div class="rounded p-2" style="background: <?=getCategoryColor($row['category'])?>20">
        <i class="fa fa-<?=getCategoryIcon($row['category'])?>" style="color: <?=getCategoryColor($row['category'])?>"></i>
      </div>
      <div>
        <div class="fw-semibold"><?=$row['title']?></div>
        <div class="d-flex gap-1 mt-1">
          <?php if($row['is_recurring']):?>
            <span class="badge bg-info bg-opacity-10 text-info border border-info small">
              <i class="fa fa-repeat"></i> Recurring
            </span>
          <?php endif;?>
          <?php if($row['note']):?>
            <span class="badge bg-secondary bg-opacity-10 text-secondary border small" title="<?=$row['note']?>">
              <i class="fa fa-note-sticky"></i> Note
            </span>
          <?php endif;?>
        </div>
      </div>
    </div>
  </td>
  <td class="fw-bold text-primary fs-5">Rs. <?=number_format($row['amount'])?></td>
  <td>
    <?php if($row['category'] && trim($row['category'])!= ''):?>
      <span class="category-badge" style="background: <?=getCategoryColor($row['category'])?>20; color: <?=getCategoryColor($row['category'])?>; border: 1px solid <?=getCategoryColor($row['category'])?>40">
        <i class="fa fa-<?=getCategoryIcon($row['category'])?>"></i>
        <?=htmlspecialchars($row['category'])?>
      </span>
    <?php else:?>
      <span class="text-danger small fw-bold">Not Set</span>
    <?php endif;?>
  </td>
  <td>
    <i class="fa fa-calendar text-muted me-1"></i>
    <?=date('d M, Y', strtotime($row['expense_date']))?>
  </td>
  <td>
    <?php if($row['receipt']):?>
      <a href="uploads/<?=$row['receipt']?>" target="_blank" class="btn btn-sm btn-outline-primary">
        <i class="fa fa-eye"></i> View
      </a>
    <?php else:?>
      <span class="text-muted small">No receipt</span>
    <?php endif;?>
  </td>
  <td>
    <div class="btn-group" role="group">
      <a href="?edit=<?=$row['id']?>" class="btn btn-sm btn-outline-warning" title="Edit">
        <i class="fa fa-edit"></i>
      </a>
      <a href="?del=<?=$row['id']?>" onclick="return confirmDelete(event, this.href)" class="btn btn-sm btn-outline-danger" title="Delete">
        <i class="fa fa-trash"></i>
      </a>
    </div>
  </td>
</tr>
<?php endwhile;?>
</tbody>
</table>
</div>
</div>
</div>
</div>

<script>
function confirmDelete(e, url) {
  e.preventDefault();
  Swal.fire({
    title: 'Are you sure?',
    text: "You won't be able to revert this!",
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ef4444',
    cancelButtonColor: '#64748b',
    confirmButtonText: 'Yes, delete it!',
    background: document.documentElement.getAttribute('data-bs-theme')=='dark'?'#1e293b':'#fff',
    color: document.documentElement.getAttribute('data-bs-theme')=='dark'?'#fff':'#000'
  }).then((result) => {
    if (result.isConfirmed) {
      window.location.href = url;
    }
  });
  return false;
}

function exportCSV() {
  let csv = 'Date,Title,Category,Amount,Note,Recurring\n';
  <?php mysqli_data_seek($expenses,0); while($row = $expenses->fetch_assoc()):?>
  csv += '<?=$row['expense_date']?>,<?=$row['title']?>,<?=$row['category']?>,<?=$row['amount']?>,<?=addslashes($row['note']??'')?>,<?=$row['is_recurring']?'Yes':'No'?>\n';
  <?php endwhile;?>
  const blob = new Blob([csv], { type: 'text/csv' });
  const url = window.URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = 'expenses_<?=date('Y-m-d')?>.csv';
  a.click();
}

var pieOptions = {
  series: [<?php mysqli_data_seek($chart_data,0); while($r=$chart_data->fetch_assoc()) echo "{$r['total']},";?>],
  labels: [<?php mysqli_data_seek($chart_data,0); while($r=$chart_data->fetch_assoc()) echo "'".addslashes($r['category'])."',";?>],
  chart: {type: 'donut', height: 300, animations: {enabled: true, easing: 'easeinout', speed: 800}},
  colors: [<?php mysqli_data_seek($chart_data,0); while($r=$chart_data->fetch_assoc()) echo "'".getCategoryColor($r['category'])."',";?>],
  legend: {position: 'bottom', fontSize: '13px', fontFamily: 'Inter'},
  plotOptions: {
    pie: {
      donut: {
        size: '70%',
        labels: {
          show: true,
          total: {
            show: true,
            label: 'Total',
            fontSize: '16px',
            fontWeight: 700,
            color: document.documentElement.getAttribute('data-bs-theme')=='dark'?'#e2e8f0':'#64748b',
            formatter: function(w) {
              return 'Rs. ' + w.globals.seriesTotals.reduce((a, b) => a + b, 0).toLocaleString()
            }
          }
        }
      }
    }
  },
  dataLabels: {enabled: false},
  tooltip: {
    y: {
      formatter: function(val) {
        return 'Rs. ' + val.toLocaleString()
      }
    }
  }
};
new ApexCharts(document.querySelector("#pieChart"), pieOptions).render();
</script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(()=>{
  $('#expenseTable').DataTable({
    pageLength:10,
    order:[[3,'desc']],
    language:{
      search:"_INPUT_",
      searchPlaceholder:"Search expenses...",
      lengthMenu:"Show _MENU_ entries"
    }
  });
});
</script>
</body></html>