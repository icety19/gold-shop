<?php
require_once '../config/db.php';
if (!isLoggedIn()) { header('Location: ../login.php'); exit; }

$id_param = isset($_GET['id']) ? trim($_GET['id']) : '';
$action = isset($_GET['action']) ? $_GET['action'] : 'renew';

$ticket = null;
$history = [];
$id = 0;
$error_msg = '';

if ($id_param !== '') {
    $stmt = $pdo->prepare("SELECT * FROM pawn_tickets WHERE id = ? OR ticket_number = ?");
    $stmt->execute([$id_param, $id_param]);
    $ticket = $stmt->fetch();
    
    if (!$ticket) { 
        $error_msg = 'ไม่พบเลขที่ตั๋วนี้ในระบบ'; 
    } else {
        $id = $ticket['id'];
        if ($ticket['status'] === 'Redeemed') {
            header('Location: pawn_renewal_detail.php?id='.$id); exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM pawn_transactions WHERE ticket_id = ? ORDER BY created_at ASC, id ASC");
        $stmt->execute([$id]);
        $history = $stmt->fetchAll();
    }
}

// Dates logic
$current_due_date = ($ticket && !empty($history)) ? end($history)['due_date'] : ($ticket ? $ticket['due_date'] : date('Y-m-d'));
$last_payment_date = ($ticket && !empty($history)) ? end($history)['payment_date'] : ($ticket ? ($ticket['pawn_date'] ?: $ticket['created_at']) : date('Y-m-d')); 

$rate = $ticket ? ($ticket['interest_rate'] ?: 2.0) : 0;

$date1 = new DateTime(date('Y-m-d', strtotime($last_payment_date)));
$date2 = new DateTime(date('Y-m-d'));
$diff = $date1->diff($date2);
$months_passed = ($diff->y * 12) + $diff->m;
$days_passed = $diff->d;

if ($months_passed == 0 && $days_passed == 0) $months_passed = 1;

$principal_amount = $ticket ? $ticket['principal_amount'] : 0;
$base_interest = ($principal_amount * ($rate / 100)) * ($months_passed > 0 ? $months_passed : 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $txn_action = $_POST['txn_action'];
    $interest       = (float)$_POST['interest'];
    $doc_num        = $_POST['doc_number'];
    $payment_date   = $_POST['payment_date'];

    if ($txn_action === 'renew') {
        $change_ticket_check = isset($_POST['change_ticket_check']) ? 1 : 0;
        $new_ticket_number = trim($_POST['new_ticket_number'] ?? '');
        
        $reduce_principal_check = isset($_POST['reduce_principal_check']) ? 1 : 0;
        $principal_paid = $reduce_principal_check ? (float)$_POST['reduce_principal'] : 0;
        
        $total = $interest + $principal_paid;
        $new_due_date = $_POST['new_due_date'];
        
        if ($change_ticket_check && !empty($new_ticket_number) && $new_ticket_number !== $ticket['ticket_number']) {
             $stmt = $pdo->prepare("UPDATE pawn_tickets SET ticket_number = ? WHERE id = ?");
             $stmt->execute([$new_ticket_number, $id]);
        }
        
        if ($principal_paid > 0) {
            $stmt = $pdo->prepare("UPDATE pawn_tickets SET principal_amount = principal_amount - ? WHERE id = ?");
            $stmt->execute([$principal_paid, $id]);
        }
        $stmt = $pdo->prepare("INSERT INTO pawn_transactions (ticket_id, due_date, payment_date, doc_number, interest_paid, principal_paid, total_paid, type) VALUES (?, ?, ?, ?, ?, ?, ?, 'Renew')");
        $stmt->execute([$id, $new_due_date, $payment_date, $doc_num, $interest, $principal_paid, $total]);
        
        $stmt = $pdo->prepare("INSERT INTO pawn_daily (record_date, interest_amount, reduce_amount, created_by) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE interest_amount = interest_amount + ?, reduce_amount = reduce_amount + ?");
        $stmt->execute([$payment_date, $interest, $principal_paid, $_SESSION['user_id'], $interest, $principal_paid]);
        
        // Sync to Main Ledger (daily_finance)
        $stmt = $pdo->prepare("SELECT SUM(new_customer_amount + old_customer_amount + add_amount) as total_out, SUM(reduce_amount) as total_in, SUM(interest_amount) as total_int FROM pawn_daily WHERE record_date = ?");
        $stmt->execute([$payment_date]);
        $daily_totals = $stmt->fetch();
        
        $pawn_out = (float)$daily_totals['total_out'];
        $pawn_in  = (float)$daily_totals['total_in'];
        $pawn_int = (float)$daily_totals['total_int'];
        
        $stmt = $pdo->prepare("INSERT INTO daily_finance (record_date, pawn, redemption, renew_interest, created_by) 
            VALUES (?, ?, ?, ?, ?) 
            ON DUPLICATE KEY UPDATE 
            pawn = ?, redemption = ?, renew_interest = ?");
        $stmt->execute([$payment_date, $pawn_out, $pawn_in, $pawn_int, $_SESSION['user_id'], $pawn_out, $pawn_in, $pawn_int]);

        header("Location: pawn_renewal_detail.php?id=$id&msg=success"); exit;
    }
    
    if ($txn_action === 'redeem') {
        $principal = $ticket['principal_amount'];
        $stmt = $pdo->prepare("UPDATE pawn_tickets SET principal_amount = 0, status = 'Redeemed', redemption_date = ? WHERE id = ?");
        $stmt->execute([$payment_date, $id]);
        $stmt = $pdo->prepare("INSERT INTO pawn_transactions (ticket_id, due_date, payment_date, doc_number, interest_paid, principal_paid, total_paid, type) VALUES (?, ?, ?, ?, ?, ?, ?, 'Redeem')");
        $stmt->execute([$id, $payment_date, $payment_date, $doc_num, $interest, $principal, $interest + $principal]);
        
        $stmt = $pdo->prepare("INSERT INTO pawn_daily (record_date, old_customer_count, old_customer_amount, interest_amount, created_by) VALUES (?, 1, ?, ?, ?) ON DUPLICATE KEY UPDATE old_customer_count = old_customer_count + 1, old_customer_amount = old_customer_amount + ?, interest_amount = interest_amount + ?");
        $stmt->execute([$payment_date, $principal, $interest, $_SESSION['user_id'], $principal, $interest]);

        // Sync to Main Ledger (daily_finance)
        $stmt = $pdo->prepare("SELECT SUM(new_customer_amount + old_customer_amount + add_amount) as total_out, SUM(reduce_amount) as total_in, SUM(interest_amount) as total_int FROM pawn_daily WHERE record_date = ?");
        $stmt->execute([$payment_date]);
        $daily_totals = $stmt->fetch();
        
        $pawn_out = (float)$daily_totals['total_out'];
        $pawn_in  = (float)$daily_totals['total_in'];
        $pawn_int = (float)$daily_totals['total_int'];
        
        $stmt = $pdo->prepare("INSERT INTO daily_finance (record_date, pawn, redemption, redemption_interest, created_by) 
            VALUES (?, ?, ?, ?, ?) 
            ON DUPLICATE KEY UPDATE 
            pawn = ?, redemption = ?, redemption_interest = ?"); 
        $stmt->execute([$payment_date, $pawn_out, $pawn_in, $pawn_int, $_SESSION['user_id'], $pawn_out, $pawn_in, $pawn_int]);

        header("Location: pawn_renewal_detail.php?id=$id&msg=redeemed"); exit;
    }
}

$page_title = 'ทำรายการจำนำ | GOLD SHOP';
include '../includes/header.php';
?>

<div class="row align-items-center mb-4 fade-in">
    <div class="col-8">
        <h4 class="fw-bold text-white mb-1"><i class="fas fa-desktop text-gold me-2"></i>หน้าบันทึกรายการ (POS)</h4>
        <p class="text-muted small mb-0">ลูกค้า: <strong class="text-info"><?= $ticket ? htmlspecialchars($ticket['customer_name_table'] ?? $ticket['customer_name'] ?? 'ไม่มีชื่อ') : '-' ?></strong> | รายการ: <?= $ticket ? htmlspecialchars($ticket['item_type']) : '-' ?></p>
    </div>
    <div class="col-4 text-end">
        <a href="pawn_system.php" class="btn btn-outline-light border-secondary btn-sm rounded-pill px-3">
            <i class="fas fa-times me-1"></i> ปิด (ESC)
        </a>
    </div>
</div>

<?php if ($error_msg): ?>
<div class="alert alert-danger border-0 rounded-3 d-flex align-items-center mb-4 fade-in">
    <i class="fas fa-exclamation-circle me-3 fs-4"></i>
    <span><?= $error_msg ?></span>
</div>
<?php endif; ?>

<form method="POST" id="posForm" class="row g-3 fade-in fade-in-delay-1">
    <!-- Main Form Area -->
    <div class="col-lg-8">
        <div class="kpi-card p-4 h-100 border-gold border-opacity-25" style="border-width: 2px;">
            <!-- Top Controls -->
            <div class="d-flex flex-wrap gap-4 mb-4 pb-3 border-bottom border-secondary border-opacity-50 align-items-center bg-dark bg-opacity-50 p-3 rounded-3">
                <div class="fw-bold fs-5 me-3 text-gold"><i class="fas fa-exchange-alt me-2"></i>รายการ</div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="txn_action" id="radioRenew" value="renew" <?= $action == 'renew' ? 'checked' : '' ?> onchange="updateUI()">
                    <label class="form-check-label ms-2 fs-5 text-white" for="radioRenew" style="cursor:pointer;">ต่อดอกเบี้ย</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="txn_action" id="radioRedeem" value="redeem" <?= $action == 'redeem' ? 'checked' : '' ?> onchange="updateUI()">
                    <label class="form-check-label ms-2 fs-5 text-white" for="radioRedeem" style="cursor:pointer;">ไถ่คืนตั๋ว</label>
                </div>
            </div>

            <!-- Date Math -->
            <div class="row g-3 align-items-center mb-3">
                <div class="col-md-3 text-md-end text-muted fw-bold">ตั้งแต่วันที่</div>
                <div class="col-md-4">
                    <input type="date" class="form-control form-control-sm bg-dark text-muted border-secondary" id="fromDate" value="<?= date('Y-m-d', strtotime($last_payment_date)) ?>" readonly>
                </div>
                <div class="col-md-1 text-center text-muted">- ถึง -</div>
                <div class="col-md-4">
                    <input type="date" name="payment_date" id="toDate" class="form-control form-control-sm bg-secondary bg-opacity-25 text-white border-secondary fw-bold" value="<?= date('Y-m-d') ?>" onchange="calcDuration()">
                </div>
            </div>

            <div class="row g-3 align-items-center mb-4">
                <div class="col-md-3 text-md-end text-muted fw-bold">ระยะเวลาที่ผ่าน</div>
                <div class="col-md-4 d-flex align-items-center gap-2">
                    <input type="number" id="calcMonths" class="form-control form-control-sm bg-dark text-info border-secondary text-center fw-bold" value="<?= $months_passed ?>" readonly>
                    <span class="text-white small">เดือน</span>
                </div>
                <div class="col-md-1"></div>
                <div class="col-md-4 d-flex align-items-center gap-2">
                    <input type="number" id="calcDays" class="form-control form-control-sm bg-dark text-info border-secondary text-center fw-bold" value="<?= $days_passed ?>" readonly>
                    <span class="text-white small">วัน</span>
                </div>
            </div>

            <!-- Ticket Core -->
            <div class="row g-3 align-items-center mb-3">
                <div class="col-md-3 text-md-end text-muted fw-bold">เลขที่ใบตั๋ว</div>
                <div class="col-md-4">
                    <?php if ($ticket): ?>
                        <input type="text" class="form-control form-control-sm bg-dark text-white border-secondary fw-bold" value="<?= htmlspecialchars($ticket['ticket_number']) ?>" readonly tabindex="-1">
                    <?php else: ?>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-gold text-dark border-gold"><i class="fas fa-search"></i></span>
                            <input type="text" id="search_ticket" class="form-control bg-dark text-white fw-bold border-gold" placeholder="พิมพ์เลขตั๋ว แล้วกด Enter..." onkeypress="if(event.key === 'Enter') { event.preventDefault(); window.location.href = '?action=<?= $action ?>&id=' + this.value.trim(); }">
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-1 text-md-end text-muted small">เอกสาร</div>
                <div class="col-md-4">
                    <input type="text" name="doc_number" id="doc_number" class="form-control form-control-sm bg-dark text-white border-secondary" value="<?= ($action=='renew'?'RN-':'RD-').date('YmdHis') ?>" required>
                </div>
            </div>

            <div class="row g-3 align-items-center mb-3">
                <div class="col-md-3 text-md-end text-muted fw-bold">จำนวนเงินต้น</div>
                <div class="col-md-4">
                    <div class="input-group input-group-sm">
                        <input type="number" id="principal" class="form-control bg-dark text-gold border-secondary text-end fw-bold" value="<?= $principal_amount ?>" readonly tabindex="-1">
                        <span class="input-group-text bg-dark border-secondary text-muted">฿</span>
                    </div>
                </div>
                <div class="col-md-1 text-md-end text-muted small">ด/บ</div>
                <div class="col-md-4 d-flex align-items-center gap-2">
                    <input type="number" step="0.01" id="rate" class="form-control form-control-sm bg-dark text-white border-secondary text-center" value="<?= $rate ?>" readonly tabindex="-1">
                    <span class="text-muted small">%</span>
                </div>
            </div>

            <div id="renewDueSection" class="row g-3 align-items-center mb-4 pt-2 border-top border-secondary border-opacity-25 mt-2">
                <div class="col-md-3 text-md-end text-muted fw-bold">วันครบกำหนดใหม่</div>
                <div class="col-md-4">
                    <?php 
                        $next_due = new DateTime($current_due_date);
                        $next_due->modify("+1 month");
                    ?>
                    <input type="date" name="new_due_date" id="new_due_date" class="form-control form-control-sm bg-secondary bg-opacity-25 text-white border-secondary fw-bold" value="<?= $next_due->format('Y-m-d') ?>">
                </div>
            </div>

            <!-- Interest Row -->
            <div class="row g-3 align-items-center mb-3">
                <div class="col-md-3 text-md-end text-muted fw-bold">ดอกเบี้ยคำนวณ</div>
                <div class="col-md-4">
                    <input type="number" id="calcInterest" class="form-control form-control-sm bg-dark text-muted border-secondary text-end" value="<?= $base_interest ?>" readonly tabindex="-1">
                </div>
                <div class="col-md-1 text-md-end text-muted small">ส่วนลด</div>
                <div class="col-md-4">
                    <input type="number" id="discount" class="form-control form-control-sm bg-secondary bg-opacity-25 text-warning border-secondary text-end fw-bold" value="0" oninput="updatePayment()">
                </div>
            </div>

            <div class="row g-3 align-items-center mb-4 pb-4 border-bottom border-secondary border-opacity-50">
                <div class="col-md-3 text-md-end text-gold fw-bold">ดอกเบี้ยสุทธิ</div>
                <div class="col-md-4">
                    <input type="number" step="0.01" name="interest" id="finalInterest" class="form-control border-gold bg-gold bg-opacity-10 text-gold fs-5 fw-bold text-end" value="<?= $base_interest ?>" required oninput="updatePayment()">
                </div>
                <div class="col-md-5 text-danger small mt-2 mt-md-0 fw-bold">
                    *สามารถแก้ไขดอกเบี้ยขั้นต่ำได้
                </div>
            </div>

            <!-- Renew Specifically: Change Ticket / Reduce Principal -->
            <div id="renewExtraSection">
                <h6 class="text-white mb-3"><i class="fas fa-edit text-info me-2"></i>ออปชั่นเสริม (ต่อดอก)</h6>
                <div class="p-3 bg-dark bg-opacity-50 border border-secondary border-opacity-50 rounded-3">
                    
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="form-check form-switch pt-1">
                            <input class="form-check-input" type="checkbox" id="change_ticket_check" name="change_ticket_check" onchange="toggleChangeTicket()">
                        </div>
                        <label class="fw-bold text-white small" for="change_ticket_check">เปลี่ยนใบตั๋วขายฝาก (ออกใบใหม่)</label>
                    </div>
                    
                    <div class="row g-3 align-items-center mb-3 d-none" id="changeTicketRow">
                        <div class="col-md-3 text-md-end text-muted small">เลขที่ใบใหม่</div>
                        <div class="col-md-6">
                            <input type="text" name="new_ticket_number" id="new_ticket_number" class="form-control form-control-sm bg-dark text-info border-info fw-bold">
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 mb-3 mt-3 border-top border-secondary border-opacity-25 pt-3">
                        <div class="form-check form-switch pt-1">
                            <input class="form-check-input" type="checkbox" id="reduce_principal_check" name="reduce_principal_check" onchange="toggleReducePrincipal()">
                        </div>
                        <label class="fw-bold text-white small" for="reduce_principal_check">ลูกค้าต้องการลดเงินต้น (จ่ายต้นทิ้ง)</label>
                    </div>
                    
                    <div class="row g-3 align-items-center mb-1 d-none" id="reducePrincipalRow">
                        <div class="col-md-3 text-md-end text-muted small">จำนวนเงินที่ลด</div>
                        <div class="col-md-4">
                             <div class="input-group input-group-sm">
                                <input type="number" name="reduce_principal" id="reduce_principal" class="form-control bg-dark text-info border-info text-end fw-bold" value="0" oninput="updatePayment()">
                                <span class="input-group-text bg-dark border-info text-info">฿</span>
                            </div>
                        </div>
                        <div class="col-md-2 text-md-end text-muted small">ยอดเหลือ</div>
                        <div class="col-md-3">
                            <input type="text" id="new_principal_amount" class="form-control form-control-sm bg-dark text-muted border-secondary text-end" readonly value="<?= $principal_amount ?>">
                        </div>
                    </div>
                </div>
            </div>
            
        </div>
    </div>

    <!-- Right Payment Sidebar -->
    <div class="col-lg-4">
        <div class="kpi-card p-4 h-100 d-flex flex-column border-gold border-opacity-50" style="background: rgba(26,26,26,0.95); border-width:2px;">
            
            <h5 class="fw-bold text-white border-bottom border-secondary border-opacity-50 pb-3 mb-4 text-center"><i class="fas fa-cash-register text-gold me-2"></i>เครื่องคิดเงิน</h5>
            
            <div class="mb-4">
                <label class="text-muted small d-block mb-1">วันที่รับชำระ</label>
                <div class="fs-5 text-white font-ui bg-dark px-3 py-2 rounded-3 border border-secondary border-opacity-25 text-center" id="displayPaymentDate"><?= date('d/m/Y') ?></div>
            </div>
            
            <div class="mb-5 bg-dark p-3 rounded-4 border border-secondary border-opacity-25 shadow-inner">
                <label class="text-muted small d-block mb-1 text-center">ราคารวม (บาท)</label>
                <input type="text" id="totalPrice" class="form-control bg-transparent border-0 text-white fs-1 fw-bold font-ui text-center p-0" value="0.00" readonly tabindex="-1">
            </div>
            
            <div class="mb-4">
                <label class="text-gold small d-block mb-2 fw-bold text-center fs-6">รับเงินสดลูกค้า (บาท)</label>
                <input type="number" id="receiveMoney" class="form-control border-gold bg-dark text-white fs-1 fw-bold font-ui text-center py-3 shadow-sm" style="border-width:2px;" value="" placeholder="0.00" oninput="calculateChange()">
            </div>
            
            <div class="mb-4 flex-grow-1">
                <label class="text-info small d-block mb-2 fw-bold text-center fs-6">เงินทอน (บาท)</label>
                <input type="text" id="changeMoney" class="form-control bg-dark border-info text-info fs-1 fw-bold font-ui text-center py-3" value="0.00" readonly tabindex="-1">
            </div>

            <div class="d-grid mt-auto">
                <button type="submit" class="btn btn-gold py-3 fw-bold fs-4 shadow-lg text-uppercase tracking-wider" id="btnSubmit">
                    <i class="fas fa-save me-2"></i> บันทึก (F10)
                </button>
            </div>
        </div>
    </div>
</form>

<script>
// Logic variables
const ticketPrincipal = parseFloat(<?= $principal_amount ?>);
const rate = parseFloat(<?= $rate ?>);

function updateUI() {
    const action = document.querySelector('input[name="txn_action"]:checked').value;
    const renewExtra = document.getElementById('renewExtraSection');
    const renewDueSection = document.getElementById('renewDueSection');
    const docInput = document.getElementById('doc_number');
    
    if (action === 'redeem') {
        renewExtra.classList.add('d-none');
        renewDueSection.classList.add('d-none');
        docInput.value = 'RD-<?= date("YmdHis") ?>';
        document.getElementById('reduce_principal_check').checked = false;
        toggleReducePrincipal();
    } else {
        renewExtra.classList.remove('d-none');
        renewDueSection.classList.remove('d-none');
        docInput.value = 'RN-<?= date("YmdHis") ?>';
    }
    updatePayment();
    document.getElementById('receiveMoney').focus();
}

function toggleChangeTicket() {
    const chk = document.getElementById('change_ticket_check');
    const row = document.getElementById('changeTicketRow');
    if (chk.checked) {
        row.classList.remove('d-none');
        document.getElementById('new_ticket_number').required = true;
        document.getElementById('new_ticket_number').focus();
    } else {
        row.classList.add('d-none');
        document.getElementById('new_ticket_number').required = false;
        document.getElementById('new_ticket_number').value = '';
    }
}

function toggleReducePrincipal() {
    const chk = document.getElementById('reduce_principal_check');
    const row = document.getElementById('reducePrincipalRow');
    if (chk.checked) {
        row.classList.remove('d-none');
        document.getElementById('reduce_principal').focus();
        document.getElementById('reduce_principal').select();
    } else {
        row.classList.add('d-none');
        document.getElementById('reduce_principal').value = '0';
    }
    updatePayment();
}

function parseDate(str) {
    var parts = str.split('-');
    return new Date(parts[0], parts[1]-1, parts[2]);
}

function calcDuration() {
    const fromVal = document.getElementById('fromDate').value;
    const toVal = document.getElementById('toDate').value;
    if (!fromVal || !toVal) return;
    
    const tParts = toVal.split('-');
    document.getElementById('displayPaymentDate').innerHTML = tParts[2]+'/'+tParts[1]+'/'+tParts[0];

    const d1 = parseDate(fromVal);
    const d2 = parseDate(toVal);
    let diffms = d2 - d1;
    if (diffms < 0) diffms = 0;
    
    const daysDiff = Math.floor(diffms / (1000 * 60 * 60 * 24));
    const m = Math.floor(daysDiff / 30);
    const d = daysDiff % 30;
    
    document.getElementById('calcMonths').value = m;
    document.getElementById('calcDays').value = d;
    
    let calcMonthsEff = m;
    if (m === 0 && d >= 0) calcMonthsEff = 1; 
    else if (d > 15) calcMonthsEff += 1; 
    
    if (calcMonthsEff == 0) calcMonthsEff = 1;
    
    const baseInterest = ticketPrincipal * (rate/100) * calcMonthsEff;
    document.getElementById('calcInterest').value = parseFloat(baseInterest).toFixed(2);
    
    const discount = parseFloat(document.getElementById('discount').value || 0);
    let finalInt = baseInterest - discount;
    if (finalInt < 0) finalInt = 0;
    document.getElementById('finalInterest').value = finalInt.toFixed(2);
    
    updatePayment();
}

function updatePayment() {
    const calcInt = parseFloat(document.getElementById('calcInterest').value || 0);
    const discount = parseFloat(document.getElementById('discount').value || 0);
    
    const finalIntInput = document.getElementById('finalInterest');
    if (document.activeElement === document.getElementById('discount')) {
        let finalInt = calcInt - discount;
        if(finalInt < 0) finalInt = 0;
        finalIntInput.value = finalInt.toFixed(2);
    }
    
    const finalInt = parseFloat(finalIntInput.value || 0);
    
    const action = document.querySelector('input[name="txn_action"]:checked').value;
    let totalPrice = 0;
    
    if (action === 'redeem') {
        totalPrice = ticketPrincipal + finalInt;
    } else {
        const reducePrin = parseFloat(document.getElementById('reduce_principal').value || 0);
        const newPrin = ticketPrincipal - reducePrin;
        document.getElementById('new_principal_amount').value = newPrin > 0 ? parseFloat(newPrin).toFixed(2) : 0;
        totalPrice = finalInt + reducePrin;
    }
    
    document.getElementById('totalPrice').value = parseFloat(totalPrice).toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2});
    calculateChange();
}

function calculateChange() {
    const totalStr = document.getElementById('totalPrice').value.replace(/,/g, '');
    const totalPrice = parseFloat(totalStr || 0);
    const receive = parseFloat(document.getElementById('receiveMoney').value || 0);
    const change = receive - totalPrice;
    
    const changeEl = document.getElementById('changeMoney');
    if (receive > 0 && change >= 0) {
        changeEl.value = parseFloat(change).toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2});
        changeEl.classList.remove('text-danger', 'border-danger');
        changeEl.classList.add('text-info', 'border-info');
    } else {
        changeEl.value = '0.00';
    }
}

document.addEventListener('keydown', function(event) {
    if (event.key === 'F10') {
        event.preventDefault();
        document.getElementById('btnSubmit').click();
    }
    if (event.key === 'Escape') {
        window.location.href = 'pawn_system.php';
    }
});

updateUI();
calcDuration();

<?php if (!$ticket): ?>
    document.getElementById('search_ticket').focus();
<?php else: ?>
    setTimeout(() => { document.getElementById('receiveMoney').focus(); }, 400);
<?php endif; ?>

</script>

<style>
.shadow-inner { box-shadow: inset 0 2px 10px rgba(0,0,0,0.5); }
.font-ui { font-family: 'Courier New', Courier, monospace; letter-spacing: 0px; }
input[type=number]::-webkit-inner-spin-button, 
input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
</style>

<?php include '../includes/footer.php'; ?>
