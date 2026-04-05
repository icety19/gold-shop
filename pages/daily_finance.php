<?php
$page_title = 'บันทึกรายวันทอง | GOLD SHOP';
require_once __DIR__ . '/../includes/header.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $record_date = $_POST['record_date'] ?? date('Y-m-d');
    $starting_balance = (float) ($_POST['starting_balance'] ?? 0);
    $sales = (float) ($_POST['sales'] ?? 0);
    $redemption = (float) ($_POST['redemption'] ?? 0);
    $redemption_interest = (float) ($_POST['redemption_interest'] ?? 0);
    $renew_interest = (float) ($_POST['renew_interest'] ?? 0);
    $income = (float) ($_POST['income'] ?? 0);
    $expenses = (float) ($_POST['expenses'] ?? 0);
    $gold_saving = (float) ($_POST['gold_saving'] ?? 0);
    $withdraw_saving = (float) ($_POST['withdraw_saving'] ?? 0);
    $pawn = (float) ($_POST['pawn'] ?? 0);
    $old_gold_bought = (float) ($_POST['old_gold_bought'] ?? 0);
    $remaining_balance = (float) ($_POST['remaining_balance'] ?? 0);

    $stmt = $pdo->prepare("
        INSERT INTO daily_finance (record_date, starting_balance, sales, redemption, redemption_interest,
            renew_interest, income, expenses, gold_saving, withdraw_saving, pawn,
            old_gold_bought, remaining_balance, created_by)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE
            sales=VALUES(sales), redemption=VALUES(redemption), redemption_interest=VALUES(redemption_interest),
            renew_interest=VALUES(renew_interest), income=VALUES(income), expenses=VALUES(expenses),
            gold_saving=VALUES(gold_saving), withdraw_saving=VALUES(withdraw_saving), pawn=VALUES(pawn),
            old_gold_bought=VALUES(old_gold_bought), remaining_balance=VALUES(remaining_balance)
    ");
    if (
        $stmt->execute([
            $record_date,
            $starting_balance,
            $sales,
            $redemption,
            $redemption_interest,
            $renew_interest,
            $income,
            $expenses,
            $gold_saving,
            $withdraw_saving,
            $pawn,
            $old_gold_bought,
            $remaining_balance,
            $_SESSION['user_id']
        ])
    ) {
        $message = '<div class="alert alert-success border-0 d-flex align-items-center mb-4 rounded-3"><i class="fas fa-check-circle me-3 fs-4 text-success"></i><span>บันทึกข้อมูลสรุปรายวันเรียบร้อยแล้ว!</span></div>';
    }
}

// Fetch existing data for today if available
$today_date = date('Y-m-d');
$stmt = $pdo->prepare("SELECT * FROM daily_finance WHERE record_date = ?");
$stmt->execute([$today_date]);
$today_data = $stmt->fetch();

$val_sales = $today_data['sales'] ?? 0;
$val_redemption = $today_data['redemption'] ?? 0;
$val_redemption_interest = $today_data['redemption_interest'] ?? 0;
$val_renew_interest = $today_data['renew_interest'] ?? 0;
$val_income = $today_data['income'] ?? 0;
$val_expenses = $today_data['expenses'] ?? 0;
$val_gold_saving = $today_data['gold_saving'] ?? 0;
$val_withdraw_saving = $today_data['withdraw_saving'] ?? 0;
$val_pawn = $today_data['pawn'] ?? 0;
$val_old_gold_bought = $today_data['old_gold_bought'] ?? 0;

$last_balance = (float) ($pdo->query("SELECT remaining_balance FROM daily_finance WHERE record_date < '$today_date' ORDER BY record_date DESC LIMIT 1")->fetchColumn() ?? 0);
?>

<div class="row align-items-center mb-5 fade-in">
    <div class="col-md-8">
        <h3 class="fw-bold text-dark mb-1"><i class="fas fa-calculator text-gold me-2"></i>บันทึกรายวันร้านทอง</h3>
        <p class="text-secondary small mb-0">สรุปยอดรายรับ-รายจ่าย เพื่อปิดยอดบัญชีประจำวัน</p>
    </div>
    <div class="col-md-4 text-md-end mt-3 mt-md-0">
        <div class="kpi-card py-2 px-4 d-inline-block text-center" style="background: white; border: 1px solid rgba(0,0,0,0.05);">
            <div class="text-secondary small fw-bold text-uppercase">ยอดยกมาล่าสุด</div>
            <div class="fw-bold text-dark fs-5 font-ui">฿<?= number_format($last_balance, 2) ?></div>
        </div>
    </div>
</div>

<?= $message ?>

<form method="POST" id="financeForm" class="row g-4 fade-in fade-in-delay-1">
    <!-- Floating Summary Bar -->
    <div class="col-12 position-sticky z-3" style="top: 15px;">
        <div class="kpi-card border-gold p-4 shadow-lg" style="border-width: 2px;">
            <div class="row align-items-center text-center text-md-start">
                <div class="col-md-4">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <h6 class="text-muted small fw-bold text-uppercase tracking-wider mb-0">ยอดเงินคงเหลือสุทธิ</h6>
                        <div class="form-check form-switch small">
                            <input class="form-check-input" type="checkbox" id="enableAutoCalc" checked>
                            <label class="form-check-label text-muted" for="enableAutoCalc" style="font-size: 0.7rem;">คำนวณออโต้</label>
                        </div>
                    </div>
                    <p class="text-muted small mb-0">แก้ไขยอดได้ด้วยตนเองหากต้องการปรับปรุง</p>
                </div>
                <div class="col-md-4 py-3 py-md-0">
                    <input type="number" step="0.01" class="form-control text-center text-dark fs-2 fw-bold border-1 border-secondary border-opacity-10"
                        id="remaining_balance" name="remaining_balance" value="<?= $last_balance ?>" 
                        style="background:rgba(0,0,0,0.03); border-radius: 15px;">
                </div>
                <div class="col-md-4 text-center text-md-end">
                    <button type="submit" class="btn btn-gold btn-lg px-5 py-3 fw-bold rounded-pill shadow">
                        <i class="fas fa-save me-2"></i>บันทึกปิดยอด
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Revenue -->
    <div class="col-md-8">
        <div class="kpi-card p-4 h-100 fade-in fade-in-delay-2">
            <div class="d-flex align-items-center gap-3 mb-4">
                <div class="p-3 rounded-3"
                    style="background:rgba(16,185,129,0.15); border: 1px solid rgba(16,185,129,0.3);">
                    <i class="fas fa-plus text-emerald fs-5"></i>
                </div>
                <h6 class="fw-bold mb-0 text-white">รายการรับ (Inflow)</h6>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">วันที่บันทึกบัญชี</label>
                    <input type="date" class="form-control form-control-lg" name="record_date"
                        value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">เงินยกมา (สะสม)</label>
                    <input type="number" step="0.01" class="form-control form-control-lg fw-bold" id="starting_balance"
                        name="starting_balance" value="<?= $last_balance ?>" readonly>
                </div>
                <div class="col-12">
                    <hr class="border-secondary opacity-25 my-1">
                </div>
                <div class="col-md-4">
                    <label class="form-label text-success">ยอดขายทอง/เพชร</label>
                    <input type="number" step="0.01" class="form-control form-control-lg calc-field" id="sales"
                        name="sales" value="<?= $val_sales ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label text-success">ยอดรับไถ่ถอน</label>
                    <input type="number" step="0.01" class="form-control form-control-lg calc-field" id="redemption"
                        name="redemption" value="<?= $val_redemption ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label text-success">ดอกเบี้ยไถ่ถอน</label>
                    <input type="number" step="0.01" class="form-control form-control-lg calc-field"
                        id="redemption_interest" name="redemption_interest" value="<?= $val_redemption_interest ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label text-success">ดอกเบี้ยต่อสัญญา</label>
                    <input type="number" step="0.01" class="form-control form-control-lg calc-field" id="renew_interest"
                        name="renew_interest" value="<?= $val_renew_interest ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label text-success">รายรับเบ็ดเตล็ด</label>
                    <input type="number" step="0.01" class="form-control form-control-lg calc-field" id="income"
                        name="income" value="<?= $val_income ?>">
                </div>
            </div>
        </div>
    </div>

    <!-- Expenses -->
    <div class="col-md-4 fade-in fade-in-delay-3">
        <div class="kpi-card p-4 mb-4">
            <div class="d-flex align-items-center gap-3 mb-4">
                <div class="p-3 rounded-3"
                    style="background:rgba(239,68,68,0.15); border: 1px solid rgba(239,68,68,0.3);">
                    <i class="fas fa-minus text-danger fs-5"></i>
                </div>
                <h6 class="fw-bold mb-0 text-white">รายการจ่าย (Outflow)</h6>
            </div>
            <div class="mb-3">
                <label class="form-label text-danger">ค่าใช้จ่ายรวม/เบิกเงิน</label>
                <input type="number" step="0.01" class="form-control form-control-lg calc-field" id="expenses"
                    name="expenses" value="<?= $val_expenses ?>">
            </div>
            <div>
                <label class="form-label text-danger">คืนเงินออมทอง</label>
                <input type="number" step="0.01" class="form-control form-control-lg calc-field" id="withdraw_saving"
                    name="withdraw_saving" value="<?= $val_withdraw_saving ?>">
            </div>
        </div>

        <div class="kpi-card p-4">
            <h6 class="section-title mb-4">บันทึกช่วยจำ (Memo)</h6>
            <div class="mb-3">
                <label class="form-label">ออมทอง (เพิ่ม)</label>
                <input type="number" step="0.01" class="form-control" name="gold_saving" value="<?= $val_gold_saving ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">ส่งเงินจำนำออก</label>
                <input type="number" step="0.01" class="form-control" name="pawn" value="<?= $val_pawn ?>">
            </div>
            <div>
                <label class="form-label">รับซื้อทองเก่า</label>
                <input type="number" step="0.01" class="form-control" name="old_gold_bought" value="<?= $val_old_gold_bought ?>">
            </div>
        </div>
    </div>
</form>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const plusFields = ['starting_balance', 'sales', 'redemption', 'redemption_interest', 'renew_interest', 'income'];
        const minusFields = ['expenses', 'withdraw_saving'];
        function calculate() {
            if (!document.getElementById('enableAutoCalc').checked) return;
            let total = 0;
            plusFields.forEach(id => {
                const el = document.getElementById(id);
                if (el) total += parseFloat(el.value) || 0;
            });
            minusFields.forEach(id => {
                const el = document.getElementById(id);
                if (el) total -= parseFloat(el.value) || 0;
            });
            document.getElementById('remaining_balance').value = total.toFixed(2);
        }
        document.querySelectorAll('.calc-field').forEach(input => input.addEventListener('input', calculate));
        
        // If they manually type in the balance, disable auto-calc
        document.getElementById('remaining_balance').addEventListener('input', function() {
            document.getElementById('enableAutoCalc').checked = false;
        });
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>