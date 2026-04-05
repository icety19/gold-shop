<?php
require_once '../config/db.php';
if (!isLoggedIn()) { header('Location: ../login.php'); exit; }

// ─── QUERY TICKETS ───
$query = "
    SELECT pt.*, tr.due_date as current_due_date,
    CASE 
        WHEN pt.status = 'Redeemed' THEN 'dark'
        WHEN tr.due_date < CURDATE() THEN 'danger'
        WHEN tr.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 'warning'
        ELSE 'success'
    END as due_status,
    CASE 
        WHEN pt.status = 'Redeemed' THEN 'ไถ่ถอนแล้ว'
        WHEN tr.due_date < CURDATE() THEN 'เกินกำหนด'
        WHEN tr.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 'ใกล้ครบกำหนด'
        ELSE 'ปกติ'
    END as status_label
    FROM pawn_tickets pt
    JOIN (
        SELECT ticket_id, MAX(due_date) as due_date 
        FROM pawn_transactions 
        GROUP BY ticket_id
    ) tr ON pt.id = tr.ticket_id
    ORDER BY pt.created_at DESC, pt.id DESC
";
$tickets = $pdo->query($query)->fetchAll();

// Stats
$total_active = 0; $total_overdue = 0; $total_near = 0; $total_redeemed = 0;
foreach($tickets as $t) {
    if($t['status'] === 'Redeemed') $total_redeemed++;
    elseif($t['due_status'] === 'danger') $total_overdue++;
    elseif($t['due_status'] === 'warning') $total_near++;
    else $total_active++;
}

$page_title = 'รายการตั๋วจำนำ | GOLD SHOP';
include '../includes/header.php';
?>

<div class="row align-items-center mb-4 fade-in">
    <div class="col-md-7">
        <h4 class="mb-1 text-white fw-bold"><i class="fas fa-list-ul text-gold me-2"></i>รายการตั๋วจำนำทั้งหมด</h4>
        <p class="text-muted small mb-0">ค้นหาและจัดการตั๋วจำนำที่บันทึกไว้ในระบบ</p>
    </div>
    <div class="col-md-5 text-md-end mt-3 mt-md-0">
        <a href="pawn_add.php" class="btn btn-gold rounded-pill px-4 fw-bold"><i class="fas fa-plus me-2"></i>เพิ่มตั๋วใหม่</a>
    </div>
</div>

<!-- Status Filter -->
<div class="kpi-card p-3 mb-4 d-flex flex-wrap gap-2 fade-in fade-in-delay-1" style="background: rgba(0,0,0,0.15);">
    <button class="badge-premium bg-gold bg-opacity-10 text-gold border border-gold border-opacity-25 py-2 px-3 transition" onclick="filterTable('all', this)">
        <i class="fas fa-layer-group me-1"></i> ทั้งหมด (<?= count($tickets) ?>)
    </button>
    <button class="badge-premium bg-success-subtle py-2 px-3 transition" onclick="filterTable('success', this)">
        <i class="fas fa-check-circle me-1"></i> ปกติ (<?= $total_active ?>)
    </button>
    <button class="badge-premium bg-warning-subtle py-2 px-3 transition" onclick="filterTable('warning', this)">
        <i class="fas fa-clock me-1"></i> ใกล้กำหนด (<?= $total_near ?>)
    </button>
    <button class="badge-premium bg-danger-subtle py-2 px-3 transition" onclick="filterTable('danger', this)">
        <i class="fas fa-exclamation-circle me-1"></i> เกินกำหนด (<?= $total_overdue ?>)
    </button>
    <button class="badge-premium bg-info-subtle py-2 px-3 transition" onclick="filterTable('dark', this)">
        <i class="fas fa-archive me-1"></i> ไถ่ถอนแล้ว (<?= $total_redeemed ?>)
    </button>
</div>

<div class="table-premium shadow-lg fade-in fade-in-delay-2" style="background: rgba(11, 14, 20, 0.4); border-radius:12px; border: 1px solid rgba(250, 188, 63, 0.2); overflow:hidden;">
    <div class="table-responsive">
        <table class="table table-dark table-hover align-middle mb-0" id="pawnTable" style="--bs-table-bg: transparent;">
            <thead style="background: rgba(0,0,0,0.6);">
                <tr>
                    <th style="width: 120px; color:var(--gold-primary); font-weight:600;">เลขที่ตั๋ว</th>
                    <th style="color:var(--gold-primary); font-weight:600;">ชื่อลูกค้า / รายการ</th>
                    <th class="text-end" style="color:var(--gold-primary); font-weight:600;">ยอดเงินต้น</th>
                    <th class="text-center" style="color:var(--gold-primary); font-weight:600;">ครบกำหนด</th>
                    <th class="text-center" style="color:var(--gold-primary); font-weight:600;">สถานะ</th>
                    <th class="text-end" style="width: 150px; color:var(--gold-primary); font-weight:600;">จัดการ</th>
                </tr>
            </thead>
            <tbody style="border-top: none;">
                <?php foreach ($tickets as $t): ?>
                <tr class="ticket-row" data-status="<?= $t['due_status'] ?>" style="border-bottom: 1px solid rgba(250, 188, 63, 0.1);">
                    <td class="fw-bold text-info font-ui">#<?= htmlspecialchars($t['ticket_number']) ?></td>
                    <td>
                        <div class="fw-bold text-white fs-6"><?= htmlspecialchars($t['customer_name'] ?: 'ลูกค้าทั่วไป') ?></div>
                        <div class="small text-muted" style="font-size:0.8rem;"><?= htmlspecialchars($t['item_type']) ?> - <?= htmlspecialchars($t['item_detail']) ?></div>
                    </td>
                    <td class="text-end fw-bold text-gold font-ui" style="font-size: 1.1rem; letter-spacing: 0.5px;">฿<?= number_format($t['principal_amount'], 2) ?></td>
                    <td class="text-center">
                        <div class="fw-bold font-ui <?= $t['due_status']==='danger'?'text-danger':($t['due_status']==='warning'?'text-warning':'text-white') ?>">
                            <?= date('d/m/Y', strtotime($t['current_due_date'])) ?>
                        </div>
                        <div class="small text-muted" style="font-size: 0.75rem;"><?= $t['status'] === 'Redeemed' ? 'ไถ่คืนเมื่อ '.date('d/m/Y', strtotime($t['redemption_date'])) : (floor((strtotime($t['current_due_date']) - time()) / 86400) . ' วัน') ?></div>
                    </td>
                    <td class="text-center">
                        <?php if($t['status'] == 'Redeemed'): ?>
                            <span class="badge-premium bg-info-subtle opacity-75">ไถ่ถอนแล้ว</span>
                        <?php elseif($t['due_status'] == 'success'): ?>
                            <span class="badge-premium bg-success-subtle">ปกติ</span>
                        <?php elseif($t['due_status'] == 'warning'): ?>
                            <span class="badge-premium bg-warning-subtle">ใกล้ครบกำหนด</span>
                        <?php elseif($t['due_status'] == 'danger'): ?>
                            <span class="badge-premium bg-danger-subtle">เกินกำหนด</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end">
                        <a href="pawn_renewal_detail.php?id=<?= $t['id'] ?>" class="btn btn-outline-light btn-sm rounded-pill px-3 transition hover-gold" style="border-color: rgba(255,255,255,0.15);">
                            ดูข้อมูล
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($tickets)): ?>
                    <tr><td colspan="6" class="text-center py-5 text-muted">ยังไม่มีข้อมูลในระบบ</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
.hover-gold:hover { color: var(--gold-primary) !important; border-color: var(--gold-primary) !important; background: var(--gold-light) !important; }
.badge-premium { border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 5px; }
.badge-premium:hover { transform: translateY(-1px); filter: brightness(1.2); }
</style>

<script>
function filterTable(status, el) {
    document.querySelectorAll('.badge-premium').forEach(p => p.classList.remove('border-gold', 'border-opacity-25'));
    el.classList.add('border-gold', 'border-opacity-25');
    const rows = document.querySelectorAll('.ticket-row');
    rows.forEach(row => {
        if (status === 'all' || row.dataset.status === status) row.style.display = '';
        else row.style.display = 'none';
    });
}
</script>

<?php include '../includes/footer.php'; ?>
