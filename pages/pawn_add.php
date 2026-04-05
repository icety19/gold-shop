<?php
require_once '../config/db.php';
if (!isLoggedIn()) { header('Location: ../login.php'); exit; }

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ticket_number  = trim($_POST['ticket_number']);
    $customer_name  = trim($_POST['customer_name']);
    $id_card        = trim($_POST['id_card']);
    $phone          = trim($_POST['phone']);
    $address        = trim($_POST['address']);
    $item_type      = $_POST['item_type'];
    $item_detail    = trim($_POST['item_detail']);
    $item_weight    = (float)$_POST['item_weight'];
    $principal_amt  = (float)$_POST['principal_amount'];
    $interest_rate  = (float)$_POST['interest_rate'];
    $due_months    = (int)$_POST['due_months'];
    $created_at     = $_POST['created_at'] ?: date('Y-m-d');

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO pawn_tickets (ticket_number, customer_name, id_card, phone, address, item_type, item_detail, item_weight, principal_amount, interest_rate, due_months, status, created_at, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Normal', ?, ?)");
        $stmt->execute([$ticket_number, $customer_name, $id_card, $phone, $address, $item_type, $item_detail, $item_weight, $principal_amt, $interest_rate, $due_months, $created_at, $_SESSION['user_id']]);
        $ticket_id = $pdo->lastInsertId();
        $due_date = date('Y-m-d', strtotime("+$due_months months", strtotime($created_at)));
        
        // 1. Transaction record
        $stmt = $pdo->prepare("INSERT INTO pawn_transactions (ticket_id, due_date, payment_date, type) VALUES (?, ?, ?, 'Initial')");
        $stmt->execute([$ticket_id, $due_date, $created_at]);
        
        // 2. Update Pawn Daily Summary (counts and amounts)
        $stmt = $pdo->prepare("INSERT INTO pawn_daily (record_date, new_customer_count, new_customer_amount, created_by) 
                               VALUES (?, 1, ?, ?) 
                               ON DUPLICATE KEY UPDATE 
                               new_customer_count = new_customer_count + 1, 
                               new_customer_amount = new_customer_amount + ?");
        $stmt->execute([$created_at, $principal_amt, $_SESSION['user_id'], $principal_amt]);
        
        // 3. Sync to Main Shop Ledger (daily_finance)
        $stmt = $pdo->prepare("SELECT SUM(new_customer_amount + old_customer_amount + add_amount) as total_out, SUM(reduce_amount) as total_in FROM pawn_daily WHERE record_date = ?");
        $stmt->execute([$created_at]);
        $daily_totals = $stmt->fetch();
        
        $pawn_out = (float)$daily_totals['total_out'];
        $pawn_in  = (float)$daily_totals['total_in'];
        
        $stmt = $pdo->prepare("INSERT INTO daily_finance (record_date, pawn, redemption, created_by) 
            VALUES (?, ?, ?, ?) 
            ON DUPLICATE KEY UPDATE 
            pawn = ?, redemption = ?");
        $stmt->execute([$created_at, $pawn_out, $pawn_in, $_SESSION['user_id'], $pawn_out, $pawn_in]);

        $pdo->commit();
        $message = '<div class="alert alert-success border-0 d-flex align-items-center mb-4"><i class="fas fa-check-circle me-3 fs-4 text-success"></i><span>บันทึกตั๋วจำนำเลขที่ #'.$ticket_number.' เรียบร้อยแล้ว!</span></div>';
    } catch (Exception $e) { $pdo->rollBack(); $message = '<div class="alert alert-danger border-0">เกิดข้อผิดพลาด: ' . $e->getMessage() . '</div>'; }
}

$last_ticket = $pdo->query("SELECT ticket_number FROM pawn_tickets ORDER BY id DESC LIMIT 1")->fetchColumn();
$next_number = '';
if ($last_ticket && preg_match('/(\d+)$/', $last_ticket, $m)) {
    $prefix = preg_replace('/\d+$/', '', $last_ticket);
    $next_number = $prefix . str_pad((int)$m[1] + 1, strlen($m[1]), '0', STR_PAD_LEFT);
}

$page_title = 'บันทึกตั๋วใหม่ | GOLD SHOP';
include '../includes/header.php';
?>

<div class="row align-items-center mb-4 fade-in">
    <div class="col-md-7">
        <h4 class="fw-bold text-white mb-1"><i class="fas fa-plus-circle text-gold me-2"></i>บันทึกตั๋วจำนำฉบับใหม่</h4>
        <p class="text-muted small mb-0">ออกใบรับจำนำ บันทึกรายละเอียดทรัพย์สิน และข้อมูลลูกค้า</p>
    </div>
</div>


<?= $message ?>

<form method="POST" id="pawnForm" class="row g-4 fade-in fade-in-delay-1">
    <div class="col-lg-7">
        <div class="kpi-card p-4">
            <h6 class="section-title mb-4"><i class="fas fa-gem text-gold me-2"></i>ข้อมูลตั๋วและทรัพย์สิน</h6>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">เลขที่ใบตั๋ว</label>
                    <input type="text" name="ticket_number" class="form-control form-control-lg fw-bold text-gold" value="<?= $next_number ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">วันที่รับจำนำ</label>
                    <input type="date" name="created_at" class="form-control form-control-lg" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">ประเภททรัพย์สิน</label>
                    <input type="text" name="item_type" class="form-control form-control-lg" placeholder="ระบุประเภท เช่น สร้อยคอ, แหวน..." required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">น้ำหนักสุทธิ (กรัม)</label>
                    <div class="input-group">
                        <input type="number" step="0.01" name="item_weight" class="form-control form-control-lg" placeholder="0.00" required>
                        <span class="input-group-text">กรัม</span>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label">รายละเอียด / ตำหนิ / สภาพ</label>
                    <textarea name="item_detail" class="form-control" rows="2" placeholder="เช่น ลายสี่เสา ตัน, ตะขอนิ่ม แข็ง..."></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label">ยอดเงินต้น (บาท)</label>
                    <input type="number" step="0.01" name="principal_amount" class="form-control form-control-lg fw-bold text-warning fs-4" placeholder="0.00" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">ดอกเบี้ย (%)</label>
                    <input type="number" step="0.1" name="interest_rate" class="form-control form-control-lg" value="2.0">
                </div>
                <div class="col-md-4">
                    <label class="form-label">ระยะสัญญา (เดือน)</label>
                    <input type="number" name="due_months" class="form-control form-control-lg" value="1">
                </div>
            </div>
        </div>
    </div>

    <!-- Right Side: Customer -->
    <div class="col-lg-5">
        <div class="kpi-card p-4 mb-4">
            <h6 class="section-title mb-4"><i class="fas fa-user-tag text-gold me-2"></i>ข้อมูลผู้จำนำ</h6>
            <div class="mb-3">
                <label class="form-label">ชื่อ-นามสกุล ลูกค้า</label>
                <input type="text" name="customer_name" class="form-control form-control-lg" required placeholder="นาย/นาง/น.ส....">
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">เลขบัตรประชาชน</label>
                    <input type="text" name="id_card" class="form-control" placeholder="1xxxxxxxxxxxx" maxlength="13">
                </div>
                <div class="col-md-6">
                    <label class="form-label">เบอร์โทรศัพท์</label>
                    <input type="text" name="phone" class="form-control" placeholder="08xxxxxxxx">
                </div>
            </div>
            <div class="mt-3">
                <label class="form-label">ที่อยู่ปัจจุบัน</label>
                <textarea name="address" class="form-control" rows="3"></textarea>
            </div>
        </div>

        <button type="submit" class="btn btn-gold w-100 py-3 rounded-3 fw-bold shadow-lg fs-5">
            <i class="fas fa-save me-2"></i>บันทึกและออกใบตั๋ว
        </button>
        <p class="text-center text-muted small mt-3">ระบบจะบันทึกลงสรุปยอดประจำวันให้อัตโนมัติ</p>
    </div>
</form>

<?php include '../includes/footer.php'; ?>
