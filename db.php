<?php
session_start();
$conn = new mysqli("localhost", "root", "", "expense");
if($conn->connect_error) die("DB Error: ". $conn->connect_error);

if(!isset($_SESSION['theme'])) $_SESSION['theme'] = 'light';
if(!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));

function auth() {
    if(!isset($_SESSION['uid'])) {
        header("Location: login.php");
        exit();
    }
}

function csrf_check(){
    if(!isset($_POST['csrf']) || $_POST['csrf']!== $_SESSION['csrf']) die("CSRF Error");
}

function alert($msg, $type='success'){
    $icon = $type=='error'?'error':($type=='warning'?'warning':($type=='info'?'info':'success'));
    $_SESSION['msg'] = "<script>document.addEventListener('DOMContentLoaded',()=>{Swal.fire({icon:'$icon',title:'$msg',toast:true,position:'top-end',timer:3000,showConfirmButton:false,background:'".($_SESSION['theme']=='dark'?'#1e293b':'#fff')."',color:'".($_SESSION['theme']=='dark'?'#fff':'#000')."'});});</script>";
}

function getAvatar($name){
    return 'https://ui-avatars.com/api/?name='.urlencode($name).'&background=667eea&color=fff&size=128&bold=true';
}

function checkBudget($uid, $amount){
    global $conn;
    $month = date('Y-m');
    $budget = $conn->query("SELECT budget_limit FROM budgets WHERE user_id=$uid AND month_year='$month'")->fetch_row()[0]?? 0;
    if($budget > 0){
        $spent = $conn->query("SELECT SUM(amount) FROM expenses WHERE user_id=$uid AND DATE_FORMAT(expense_date,'%Y-%m')='$month'")->fetch_row()[0]?? 0;
        if(($spent + $amount) > $budget) return round(($spent + $amount - $budget));
    }
    return false;
}

function getCategoryIcon($cat){
    $icons = [
        'Food'=>'utensils','Transport'=>'car','Bills'=>'file-invoice-dollar',
        'Shopping'=>'shopping-bag','Healthcare'=>'heartbeat','Entertainment'=>'film',
        'Education'=>'graduation-cap','Rent'=>'home','Other'=>'ellipsis-h'
    ];
    return $icons[$cat]?? 'circle';
}

function getCategoryColor($cat){
    $colors = [
        'Food'=>'#f59e0b','Transport'=>'#3b82f6','Bills'=>'#ef4444',
        'Shopping'=>'#ec4899','Healthcare'=>'#10b981','Entertainment'=>'#8b5cf6',
        'Education'=>'#06b6d4','Rent'=>'#f97316','Other'=>'#64748b'
    ];
    return $colors[$cat]?? '#64748b';
}
?>