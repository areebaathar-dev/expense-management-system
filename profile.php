<?php require 'db.php'; auth(); $uid = $_SESSION['uid'];

if(isset($_POST['update_budget'])){
    csrf_check();
    $budget = (int)$_POST['budget'];
    $month = date('Y-m');
    $conn->query("INSERT INTO budgets (user_id, month_year, budget_limit) VALUES ($uid, '$month', $budget) ON DUPLICATE KEY UPDATE budget_limit=$budget");
    alert("Budget Updated Successfully!");
}

if(isset($_POST['update_pass'])){
    csrf_check();
    if(strlen($_POST['new_pass']) < 4){
        alert("Password must be at least 4 characters!", "error");
    } else {
        $new_pass = password_hash($_POST['new_pass'], PASSWORD_BCRYPT);
        $conn->query("UPDATE users SET password='$new_pass' WHERE id=$uid");
        alert("Password Changed Successfully!");
    }
}

$user = $conn->query("SELECT * FROM users WHERE id=$uid")->fetch_assoc();
$budget = $conn->query("SELECT budget_limit FROM budgets WHERE user_id=$uid AND month_year='".date('Y-m')."'")->fetch_row()[0]?? 0;
$month_spent = $conn->query("SELECT CAST(SUM(amount) AS UNSIGNED) FROM expenses WHERE user_id=$uid AND DATE_FORMAT(expense_date,'%Y-%m')='".date('Y-m')."'")->fetch_row()[0]?? 0;
$total_expenses = $conn->query("SELECT COUNT(*) FROM expenses WHERE user_id=$uid")->fetch_row()[0]?? 0;
$total_spent = $conn->query("SELECT SUM(amount) FROM expenses WHERE user_id=$uid")->fetch_row()[0]?? 0;
?>
<!doctype html><html data-bs-theme="<?=$_SESSION['theme']?>"><head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<title>Profile & Settings</title>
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
    transition: all 0.4s cubic-bezier(0.4,0,0.2,1);
}
[data-bs-theme="dark"].card{
    background: #1e293b;
    color: #e2e8f0;
}
.card:hover{transform: translateY(-5px); box-shadow: 0 20px 40px rgba(0,0,0,0.15)}
.btn{border-radius:12px; font-weight:600; transition: all 0.3s}
.btn:hover{transform: translateY(-2px); box-shadow: 0 8px 16px rgba(0,0,0,0.15)}
.form-control{
    border-radius:12px;
    border: 2px solid #e2e8f0;
    transition: all 0.3s;
}
[data-bs-theme="dark"].form-control{
    background: #334155;
    border-color: #475569;
    color: #e2e8f0;
}
.form-control:focus{border-color:#667eea; box-shadow: 0 0 0 4px rgba(102,126,234,0.1)}
[data-bs-theme="dark"].card-header{
    background: #334155!important;
    color: #e2e8f0;
    border-bottom: 1px solid #475569;
}
[data-bs-theme="dark"].text-muted{
    color: #94a3b8!important;
}
[data-bs-theme="dark"].bg-white{
    background: #334155!important;
}
</style></head>
<body>
<nav class="navbar shadow-sm sticky-top glass-nav animate__animated animate__fadeInDown">
<div class="container">
  <a href="index.php" class="navbar-brand fw-bold"><i class="fa fa-arrow-left"></i> Back to Dashboard</a>
  <h5 class="mb-0 fw-bold d-none d-md-block"><i class="fa fa-user-cog text-primary"></i> Profile & Settings</h5>
</div></nav>

<div class="container my-5">
<?php if(isset($_SESSION['msg'])){ echo $_SESSION['msg']; unset($_SESSION['msg']); }?>
<div class="row g-3">
  <div class="col-md-4">
    <div class="card shadow-sm animate__animated animate__fadeInLeft">
      <div class="card-body text-center p-4">
        <img src="<?=getAvatar($user['name'])?>" width="120" class="rounded-circle mb-3 shadow-lg border border-3 border-primary animate__animated animate__pulse animate__infinite" style="animation-duration: 3s;">
        <h4 class="fw-bold"><?=$user['name']?></h4>
        <p class="text-muted"><i class="fa fa-envelope"></i> <?=$user['email']?></p>
        <span class="badge bg-primary rounded-pill"><i class="fa fa-calendar"></i> Member since <?=date('M Y', strtotime($user['created_at']??'now'))?></span>
        <hr>
        <div class="text-start">
          <p class="mb-2"><i class="fa fa-chart-pie text-primary"></i> Total Expenses: <strong class="float-end"><?=$total_expenses?></strong></p>
          <p class="mb-0"><i class="fa fa-coins text-warning"></i> Total Spent: <strong class="float-end">Rs. <?=number_format($total_spent)?></strong></p>
        </div>
      </div>
    </div>
  </div>

  <div class="col-md-8">
    <div class="card shadow-sm mb-3 animate__animated animate__fadeInRight">
      <div class="card-header" style="background: linear-gradient(135deg, #667eea, #764ba2); color:white; border-radius: 20px 20px 0 0">
        <h6 class="mb-0 fw-bold"><i class="fa fa-bullseye"></i> Monthly Budget Management</h6>
      </div>
      <div class="card-body">
        <form method="POST" class="mb-3">
          <input type="hidden" name="csrf" value="<?=$_SESSION['csrf']?>">
          <label class="form-label fw-semibold">Set Budget for <?=date('F Y')?></label>
          <div class="input-group mb-2">
            <span class="input-group-text bg-primary text-white fw-bold">Rs.</span>
            <input name="budget" type="number" min="0" step="1000" class="form-control form-control-lg" value="<?=$budget?>" placeholder="Enter budget amount" required>
          </div>
          <button name="update_budget" class="btn btn-primary w-100">
            <i class="fa fa-save"></i> Update Budget
          </button>
        </form>

        <?php if($budget > 0):?>
        <div id="budgetChart"></div>
        <div class="d-flex justify-content-between small mt-2">
          <span>Spent: <strong class="text-danger">Rs. <?=number_format($month_spent)?></strong></span>
          <span>Budget: <strong class="text-primary">Rs. <?=number_format($budget)?></strong></span>
          <span>Left: <strong class="text-<?=$month_spent>$budget?'danger':'success'?>">Rs. <?=number_format(max(0,$budget-$month_spent))?></strong></span>
        </div>
        <?php else:?>
        <div class="alert alert-info mb-0 border-0"><i class="fa fa-info-circle"></i> No budget set for this month. Set one to track your spending!</div>
        <?php endif;?>
      </div>
    </div>

    <div class="card shadow-sm animate__animated animate__fadeInRight" style="animation-delay: 0.2s">
      <div class="card-header bg-white border-0"><h6 class="mb-0 fw-bold"><i class="fa fa-key text-warning"></i> Security Settings</h6></div>
      <div class="card-body">
        <form method="POST">
          <input type="hidden" name="csrf" value="<?=$_SESSION['csrf']?>">
          <div class="form-floating mb-3">
            <input name="new_pass" type="password" class="form-control" placeholder="New Password" required minlength="4">
            <label><i class="fa fa-lock"></i> New Password (min 4 characters)</label>
          </div>
          <button name="update_pass" class="btn btn-warning w-100">
            <i class="fa fa-shield"></i> Change Password
          </button>
        </form>
      </div>
    </div>
  </div>
</div>
</div>

<?php if($budget > 0):?>
<script>
var isDark = document.documentElement.getAttribute('data-bs-theme')=='dark';
var budgetOptions = {
  series: [<?=min(100,($month_spent/$budget)*100)?>],
  chart: {type: 'radialBar', height: 250},
  plotOptions: {
    radialBar: {
      hollow: {size: '70%'},
      dataLabels: {
        name: {show: true, fontSize: '16px', fontWeight: 600, offsetY: -10, color: isDark?'#e2e8f0':'#64748b'},
        value: {show: true, fontSize: '30px', fontWeight: 700, formatter: (val) => val + '%', color: isDark?'#e2e8f0':'#1e293b'}
      }
    }
  },
  colors: [<?=($month_spent>$budget)?"'#ef4444'":"'#10b981'"?>],
  labels: ['Budget Used']
};
new ApexCharts(document.querySelector("#budgetChart"), budgetOptions).render();
</script>
<?php endif;?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>