<?php
require_once '../config/db.php';
if (!isLoggedIn()) { header('Location: ../login.php'); exit; }

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) { header('Location: pawn_list.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM pawn_tickets WHERE id = ?");
$stmt->execute([$id]);
$ticket = $stmt->fetch();
if (!$ticket) { header('Location: pawn_list.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM pawn_transactions WHERE ticket_id = ? ORDER BY created_at ASC, id ASC");
$stmt->execute([$id]);
$history = $stmt->fetchAll();

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $interest       = (float)$_POST['interest_paid'];
    $principal_paid = (float)$_POST['principal_paid'] ?? 0;
    $total          = $interest + $principal_paid;
    $doc_num        = $_POST['doc_number'];
    
    if ($_POST['action'] === 'renew') {
        $new_due_date = $_POST['new_due_date'];
        if ($principal_paid > 0) {
            $stmt = $pdo->prepare("UPDATE pawn_tickets SET principal_amount = principal_amount - ? WHERE id = ?");
            $stmt->execute([$principal_paid, $id]);
        }
        $stmt = $pdo->prepare("INSERT INTO pawn_transactions (ticket_id, due_date, payment_date, doc_number, interest_paid, principal_paid, total_paid, type) VALUES (?, ?, CURDATE(), ?, ?, ?, ?, 'Renew')");
        $stmt->execute([$id, $new_due_date, $doc_num, $interest, $principal_paid, $total]);
        
        // Update Daily Summary for Renew
        $stmt = $pdo->prepare("INSERT INTO pawn_daily (record_date, interest_amount, reduce_amount, created_by) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE interest_amount = interest_amount + ?, reduce_amount = reduce_amount + ?");
        $stmt->execute([date('Y-m-d'), $interest, $principal_paid, $_SESSION['user_id'], $interest, $principal_paid]);
        
        header("Location: pawn_renewal_detail.php?id=$id&msg=success"); exit;
    }
    
    if ($_POST['action'] === 'redeem') {
        $principal = $ticket['principal_amount'];
        $stmt = $pdo->prepare("UPDATE pawn_tickets SET principal_amount = 0, status = 'Redeemed', redemption_date = CURDATE() WHERE id = ?");
        $stmt->execute([$id]);
        $stmt = $pdo->prepare("INSERT INTO pawn_transactions (ticket_id, due_date, payment_date, doc_number, interest_paid, principal_paid, total_paid, type) VALUES (?, CURDATE(), CURDATE(), ?, ?, ?, ?, 'Redeem')");
        $stmt->execute([$id, $doc_num, $interest, $principal, $interest + $principal]);
        
        // Update Daily Summary for Redeem
        $stmt = $pdo->prepare("INSERT INTO pawn_daily (record_date, old_customer_count, old_customer_amount, interest_amount, created_by) VALUES (?, 1, ?, ?, ?) ON DUPLICATE KEY UPDATE old_customer_count = old_customer_count + 1, old_customer_amount = old_customer_amount + ?, interest_amount = interest_amount + ?");
        $stmt->execute([date('Y-m-d'), $principal, $interest, $_SESSION['user_id'], $principal, $interest]);
        
        header("Location: pawn_renewal_detail.php?id=$id&msg=redeemed"); exit;
    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'success')  $message = '<div class="alert alert-success border-0 rounded-3 d-flex align-items-center mb-4"><i class="fas fa-check-circle me-3 fs-4 text-success"></i><span>บันทึกการต่ออายุ / ลดต้น เรียบร้อยแล้ว</span></div>';
    if ($_GET['msg'] === 'redeemed') $message = '<div class="alert alert-success border-0 rounded-3 d-flex align-items-center mb-4"><i class="fas fa-check-circle me-3 fs-4 text-success"></i><span>ไถ่ถอนตั๋วสำเร็จ ตั๋วสถานะปิดเรียบร้อยแล้ว</span></div>';
}

$current_due_date = !empty($history) ? end($history)['due_date'] : $ticket['created_at'];
$renew_rate  = $ticket['interest_rate'] ?: 2.0;
$renew_interest = $ticket['principal_amount'] * ($renew_rate / 100);
$default_next_due = new DateTime($current_due_date);
$default_next_due->modify("+1 month");

$page_title = 'รายละเอียดตั๋ว | GOLD SHOP';
include '../includes/header.php';
?>

<div class="row align-items-center mb-4">
    <div class="col-8">
        <h4 class="fw-bold text-white mb-1"><i class="fas fa-search-plus text-gold me-2"></i>รายละเอียดตั๋วจำนำ</h4>
        <p class="text-muted small mb-0">ตรวจสอบข้อมูลตั๋ว ประวัติการจ่ายดอกเบี้ย และไถ่ถอน</p>
    </div>
    <div class="col-4 text-end">
        <a href="pawn_list.php" class="btn btn-outline-light border-secondary border-opacity-50 btn-sm">
            <i class="fas fa-arrow-left me-1"></i> กลับรายการ
        </a>
    </div>
</div>

<?= $message ?>

<div class="row g-4">
    <!-- Left: Highlight Info -->
    <div class="col-lg-12">
        <div class="kpi-card border-gold border-opacity-25 p-4 mb-4">
            <div class="row align-items-center g-4">
                <div class="col-md-3 text-center border-end border-secondary border-opacity-25">
                    <div class="text-muted small fw-bold text-uppercase tracking-wider mb-1">เลขที่ใบตั๋ว</div>
                    <div class="fs-2 fw-bold text-info font-ui">#<?= htmlspecialchars($ticket['ticket_number']) ?></div>
                    <?php if ($ticket['status'] === 'Redeemed'): ?>
                        <div class="badge-premium bg-transparent text-white py-1 px-3 mt-2 rounded-pill border border-secondary border-opacity-50">
                            ปิดตั๋วแล้ว
                        </div>
                    <?php else: ?>
                        <div class="badge-premium bg-success-subtle py-1 px-3 mt-2 rounded-pill">
                            ตั๋วปกติ
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-3 text-center text-md-start border-end border-secondary border-opacity-25 ps-md-4">
                    <div class="text-muted small fw-bold text-uppercase tracking-wider mb-1">ชื่อผู้จำนำ</div>
                    <div class="fs-4 fw-bold text-white"><?= htmlspecialchars($ticket['customer_name']) ?></div>
                    <div class="text-muted small"><i class="fas fa-phone-alt me-1 text-gold"></i><?= htmlspecialchars($ticket['phone'] ?: '-') ?></div>
                </div>
                <div class="col-md-3 text-center text-md-start border-end border-secondary border-opacity-25 ps-md-4">
                    <div class="text-muted small fw-bold text-uppercase tracking-wider mb-1">ทรัพย์สินที่จำนำ</div>
                    <div class="text-white fw-bold fs-5"><?= htmlspecialchars($ticket['item_type']) ?></div>
                    <div class="text-muted small"><?= htmlspecialchars($ticket['item_detail']) ?> (<?= number_format($ticket['item_weight'], 2) ?> ก.)</div>
                </div>
                <div class="col-md-3 text-center ps-md-4">
                    <div class="text-muted small fw-bold text-uppercase tracking-wider mb-1">ยอดเงินต้นคงเหลือ</div>
                    <div class="fs-2 fw-bold text-gold font-ui">฿<?= number_format($ticket['principal_amount'], 2) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Actions & History -->
    <div class="col-lg-8">
        <div class="table-premium shadow-lg mb-4">
            <div class="p-4 border-bottom border-secondary border-opacity-25 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-white"><i class="fas fa-history text-muted me-2"></i>ประวัติการทำรายการ (ต่อดอก / ลดต้น)</h6>
                <span class="badge-premium bg-info-subtle border-0">แสดงตามลำดับเวลา</span>
            </div>
            <div class="table-responsive" style="border-radius: 0 0 12px 12px; overflow:hidden;">
                <table class="table table-dark table-hover align-middle mb-0" style="--bs-table-bg: transparent;">
                    <thead style="background: rgba(0,0,0,0.6);">
                        <tr>
                            <th style="color:var(--gold-primary); font-weight:600;">วันที่ชำระ</th>
                            <th style="color:var(--gold-primary); font-weight:600;">ประเภท</th>
                            <th class="text-end" style="color:var(--gold-primary); font-weight:600;">ดอกเบี้ย ฿</th>
                            <th class="text-end" style="color:var(--gold-primary); font-weight:600;">ลดต้น ฿</th>
                            <th class="text-end fw-bold" style="color:var(--gold-primary); font-weight:600;">รวมจ่ายสุทธิ</th>
                            <th class="text-center" style="color:var(--gold-primary); font-weight:600;">ครบกำหนดใหม่</th>
                        </tr>
                    </thead>
                    <tbody style="border-top: none;">
                        <?php foreach($history as $h): ?>
                        <tr style="border-bottom: 1px solid rgba(250, 188, 63, 0.1);">
                            <td class="small font-ui text-white p-3"><?= date('d/m/Y', strtotime($h['payment_date'] ?: $h['created_at'])) ?></td>
                            <td>
                                <?php if($h['type']=='Renew'): ?>
                                    <span class="badge-premium bg-warning-subtle py-1 px-3">ต่อดอกเบี้ย</span>
                                <?php elseif($h['type']=='Redeem'): ?>
                                    <span class="badge-premium bg-success-subtle py-1 px-3">ไถ่ถอน</span>
                                <?php else: ?>
                                    <span class="badge-premium bg-info-subtle py-1 px-3">เปิดตั๋วครั้งแรก</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-warning font-ui"><?= number_format($h['interest_paid'], 2) ?></td>
                            <td class="text-end text-danger font-ui"><?= number_format($h['principal_paid'], 2) ?></td>
                            <td class="text-end fw-bold text-white font-ui">฿<?= number_format($h['total_paid'], 2) ?></td>
                            <td class="text-center font-ui"><?= date('d/m/Y', strtotime($h['due_date'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Sidebar: Controls -->
    <div class="col-lg-4">
        <?php if ($ticket['status'] === 'Normal'): ?>
        <div class="kpi-card p-4 border-gold border-opacity-25 mb-4">
            <h6 class="section-title mb-4"><i class="fas fa-calculator text-gold me-2"></i>เมนูทำรายการด่วน</h6>
            <div class="d-grid gap-3">
                <a href="pawn_transaction.php?id=<?= $id ?>&action=renew" class="btn btn-gold py-3 fw-bold fs-5 shadow">
                    <i class="fas fa-sync-alt me-2"></i>ต่อดอกเบี้ย / ลดต้น
                </a>
                <div class="alert alert-info bg-info bg-opacity-10 border-info border-opacity-25 text-info small py-2 mb-0">
                    <i class="fas fa-info-circle me-2"></i>ดอกเบี้ยรอบปัจจุบันคาดการณ์: ฿<?= number_format($renew_interest, 2) ?>
                </div>
                <a href="pawn_transaction.php?id=<?= $id ?>&action=redeem" class="btn btn-emerald border-0 py-3 fw-bold fs-5 shadow text-white" style="background:#10b981;">
                    <i class="fas fa-box-open me-2"></i>ทำรายการไถ่ถอนตั๋ว
                </a>
            </div>
        </div>
        <?php else: ?>
        <div class="kpi-card p-5 text-center border-secondary border-opacity-25">
            <i class="fas fa-check-circle text-success fs-1 mb-3 opacity-25"></i>
            <h5 class="fw-bold text-muted">ตั๋วใบนี้ทำรายการปิดไปแล้ว</h5>
            <p class="text-muted small mb-0">ไถ่คืนเมื่อวันที่ <?= date('d/m/Y', strtotime($ticket['redemption_date'])) ?></p>
        </div>
        <?php endif; ?>
        
        <div class="kpi-card p-4">
            <h6 class="section-title mb-2">ข้อมูลผู้จำนำอื่น</h6>
            <div class="text-muted small mb-3">เลขบัตรประชาชน: <?= htmlspecialchars($ticket['id_card'] ?: '-') ?></div>
            <div class="text-muted small mb-0">ที่อยู่: <?= htmlspecialchars($ticket['address'] ?: '-') ?></div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
