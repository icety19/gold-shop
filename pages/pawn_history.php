<?php
require_once '../config/db.php';
if (!isLoggedIn()) { header('Location: ../login.php'); exit; }

$search = $_GET['search'] ?? '';
$customer_name = $_GET['customer_name'] ?? '';

$cond = "";
$p = [];
if ($search) {
    $cond = "WHERE customer_name LIKE ? OR ticket_number LIKE ?";
    $p[] = "%$search%";
    $p[] = "%$search%";
}
$stmt_list = $pdo->prepare("
    SELECT customer_name, COUNT(CASE WHEN status != 'Redeemed' THEN 1 END) as active_tickets 
    FROM pawn_tickets 
    $cond
    GROUP BY customer_name 
    ORDER BY customer_name ASC
");
$stmt_list->execute($p);
$customers_list = $stmt_list->fetchAll(PDO::FETCH_ASSOC);

$ticket_count_msg = '';
if ($customer_name) {
    $stmt_count = $pdo->prepare("SELECT COUNT(id) FROM pawn_tickets WHERE customer_name = ? AND status != 'Redeemed'");
    $stmt_count->execute([$customer_name]);
    $active_count = $stmt_count->fetchColumn();
    $ticket_count_msg = "<tr><td colspan='7' class='bg-gold bg-opacity-10 text-center py-3 border-bottom border-gold'><span class='text-gold fw-bold fs-5'><i class='fas fa-user-tag me-2'></i>ลูกค้า: ".htmlspecialchars($customer_name)."</span><span class='badge bg-gold text-dark ms-3 fs-6 px-3 py-2 rounded-pill'><i class='fas fa-ticket-alt me-2'></i>กำลังถือตั๋วจำนำ (Active) จำนวน $active_count ใบ</span></td></tr>";
} else if ($search && count($customers_list) == 1) {
    $c = $customers_list[0];
    $ticket_count_msg = "<tr><td colspan='7' class='bg-gold bg-opacity-10 text-center py-3 border-bottom border-gold'><span class='text-gold fw-bold fs-5'><i class='fas fa-user-tag me-2'></i>ลูกค้า: ".htmlspecialchars($c['customer_name'])."</span><span class='badge bg-gold text-dark ms-3 fs-6 px-3 py-2 rounded-pill'><i class='fas fa-ticket-alt me-2'></i>กำลังถือตั๋วจำนำ (Active) จำนวน ".$c['active_tickets']." ใบ</span></td></tr>";
}

$query = "
    SELECT tr.*, pt.ticket_number, pt.customer_name, pt.item_type, pt.item_detail, pt.principal_amount
    FROM pawn_transactions tr
    JOIN pawn_tickets pt ON tr.ticket_id = pt.id
    WHERE 1=1
";
$params = [];
if ($search) {
    $query .= " AND (pt.ticket_number LIKE ? OR pt.customer_name LIKE ? OR tr.doc_number LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
if ($customer_name) {
    $query .= " AND pt.customer_name = ?";
    $params[] = $customer_name;
}
$query .= " ORDER BY tr.created_at DESC LIMIT 50";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$history = $stmt->fetchAll();

$page_title = 'ประวัติลูกค้า | GOLD SHOP';
include '../includes/header.php';
?>

<div class="row align-items-center mb-4">
    <div class="col-8">
        <h4 class="fw-bold text-white mb-1"><i class="fas fa-user-clock text-gold me-2"></i>ประวัติการทำรายการลูกค้า</h4>
        <p class="text-muted small mb-0">ตรวจสอบการ ต่อดอก/ไถ่ถอน ย้อนหลังแยกตามรายชื่อลูกค้า</p>
    </div>
    <div class="col-4 text-end">
        <a href="pawn_history.php" class="btn btn-outline-light border-secondary border-opacity-50 btn-sm">ล้างการค้นหา</a>
    </div>
</div>

<!-- Search Box -->
<div class="kpi-card p-4 mb-4 shadow-sm border-secondary border-opacity-10">
    <form method="GET" class="row g-3">
        <div class="col-md-9">
            <div class="input-group">
                <span class="input-group-text bg-dark border-secondary border-opacity-50 text-muted"><i class="fas fa-search"></i></span>
                <input type="text" name="search" class="form-control form-control-lg bg-dark text-white border-secondary border-opacity-50" 
                       placeholder="ค้นหาด้วย เลขตั๋ว, ชื่อลูกค้า, หรือเลขเอกสาร..." value="<?= htmlspecialchars($search) ?>">
            </div>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-gold w-100 py-2 fw-bold shadow">ค้นหาข้อมูล</button>
        </div>
    </form>

    <?php if(!empty($customers_list)): ?>
    <div class="mt-4">
        <div class="section-title mb-3" style="font-size:0.65rem;"><i class="fas fa-tags me-1"></i> รายชื่อลูกค้าล่าสุด (คลิกเพื่อกรอง)</div>
        <div class="d-flex flex-wrap gap-2">
            <?php foreach($customers_list as $c): ?>
                <a href="pawn_history.php?customer_name=<?= urlencode($c['customer_name']) ?>" 
                   class="user-chip text-decoration-none transition px-3 py-2 <?= $customer_name===$c['customer_name']?'border-gold text-gold':'' ?>"
                   style="font-size:0.8rem;">
                    <?= htmlspecialchars($c['customer_name']) ?> <span class="badge bg-secondary ms-1"><?= $c['active_tickets'] ?> ใบ</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<div class="table-premium shadow-lg">
    <div class="table-responsive">
        <table class="table table-premium align-middle mb-0">
            <thead>
                <?php if($ticket_count_msg): ?>
                <?= $ticket_count_msg ?>
                <?php endif; ?>
                <tr>
                    <th style="width:110px;">วันที่</th>
                    <th class="text-center">ประเภท</th>
                    <th>เลขตั๋ว / ลูกค้า</th>
                    <th class="text-end">ดอกเบี้ย ฿</th>
                    <th class="text-end">ลดต้น ฿</th>
                    <th class="text-end fw-bold text-gold">รวมจ่ายสุทธิ</th>
                    <th class="text-center">เลขเอกสาร</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($history as $h): ?>
                <tr>
                    <td class="text-muted small font-ui"><?= date('d/m/Y', strtotime($h['payment_date'] ?: $h['created_at'])) ?></td>
                    <td class="text-center">
                        <?php if($h['type']=='Renew'): ?>
                            <span class="badge-premium bg-warning-subtle px-3 py-1">ต่อดอกเบี้ย</span>
                        <?php elseif($h['type']=='Redeem'): ?>
                            <span class="badge-premium bg-success-subtle px-3 py-1">ไถ่ถอนตั๋ว</span>
                        <?php else: ?>
                            <span class="badge-premium bg-info-subtle px-3 py-1">เปิดตั๋วใหม่</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="pawn_renewal_detail.php?id=<?= $h['ticket_id'] ?>" class="fw-bold text-info font-ui text-decoration-none" style="border-bottom: 1px dashed var(--bs-info);">#<?= htmlspecialchars($h['ticket_number']) ?> <i class="fas fa-external-link-alt small ms-1" style="font-size:0.7rem;"></i></a>
                        <div class="small text-white mt-1 fw-bold"><?= htmlspecialchars($h['customer_name']) ?></div>
                        <div class="small text-muted" style="font-size: 0.75rem;"><i class="fas fa-box-open opacity-50 me-1"></i><?= htmlspecialchars($h['item_type']) ?><?= !empty($h['item_detail']) ? ' - '.htmlspecialchars($h['item_detail']) : '' ?> (ต้น: ฿<?= number_format($h['principal_amount'] ?? 0, 2) ?>)</div>
                    </td>
                    <td class="text-end text-warning font-ui"><?= number_format($h['interest_paid'], 2) ?></td>
                    <td class="text-end text-danger font-ui"><?= number_format($h['principal_paid'], 2) ?></td>
                    <td class="text-end fw-bold text-gold font-ui">฿<?= number_format($h['total_paid'], 2) ?></td>
                    <td class="text-center small font-ui text-muted"><?= htmlspecialchars($h['doc_number'] ?: '-') ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($history)): ?>
                    <tr><td colspan="7" class="text-center py-5 text-muted">ไม่พบข้อมูลประวัติลูกค้า</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
