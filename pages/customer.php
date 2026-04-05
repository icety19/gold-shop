<?php
require_once '../config/db.php';
if (!isLoggedIn()) { header('Location: ../login.php'); exit; }

$search = $_GET['search'] ?? '';
$query = "
    SELECT customer_name, phone, id_card, 
           MAX(created_at) as last_visit, 
           COUNT(id) as total_tickets, 
           COUNT(CASE WHEN status != 'Redeemed' THEN id END) as active_tickets,
           SUM(CASE WHEN status != 'Redeemed' THEN principal_amount ELSE 0 END) as active_amount 
    FROM pawn_tickets 
    WHERE customer_name LIKE ? OR phone LIKE ? OR id_card LIKE ? 
    GROUP BY customer_name, phone, id_card 
    ORDER BY MAX(created_at) DESC
";
$stmt = $pdo->prepare($query);
$stmt->execute(["%$search%", "%$search%", "%$search%"]);
$customers = $stmt->fetchAll();

$page_title = 'รายชื่อลูกค้า | GOLD SHOP';
include '../includes/header.php';
?>

<div class="row align-items-center mb-4 fade-in">
    <div class="col-md-7">
        <h4 class="fw-bold text-dark mb-1"><i class="fas fa-users text-gold me-2"></i>ระบบประวัติและฐานลูกค้าจำนำ</h4>
        <p class="text-secondary small mb-0">ตรวจสอบข้อมูลติดต่อและวันที่เข้าใช้บริการล่าสุดของลูกค้าทั้งหมดในฐานข้อมูล</p>
    </div>
    <div class="col-md-5 text-md-end mt-4 mt-md-0">
        <div class="input-group">
            <span class="input-group-text border-0" style="background: rgba(0,0,0,0.05);"><i class="fas fa-search text-gold"></i></span>
            <input type="text" id="custSearch" class="form-control" style="background: rgba(0,0,0,0.05) !important; color: #1E293B !important;" placeholder="ชื่อ, เบอร์โทร, เลขบัตร..." value="<?= htmlspecialchars($search) ?>">
            <button class="btn btn-gold px-4 fw-bold" onclick="doSearch()">ค้นหา</button>
        </div>
    </div>
</div>

<div class="table-premium shadow-lg fade-in fade-in-delay-1">
    <div class="table-responsive">
        <table class="table table-premium align-middle mb-0">
            <thead>
                <tr>
                    <th>บัตรประชาชน</th>
                    <th>ชื่อ - นามสกุล / เบอร์โทร</th>
                    <th class="text-center">ถือตั๋ว/ทั้งหมด</th>
                    <th class="text-end">ยอดเงิน(Active)</th>
                    <th class="text-center">ใช้งานล่าสุด</th>
                    <th class="text-end" style="width: 120px;">จัดการ</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($customers as $c): ?>
                <tr class="transition">
                    <td class="text-muted small font-ui"><?= htmlspecialchars($c['id_card'] ?: '1XXXXXXXXXXXX') ?></td>
                    <td>
                        <div class="fw-bold text-white fs-6 mb-1"><?= htmlspecialchars($c['customer_name']) ?></div>
                        <div class="text-muted font-ui small opacity-75"><i class="fas fa-phone-alt me-1 text-gold"></i><?= htmlspecialchars($c['phone'] ?: 'ไม่ได้ระบุ') ?></div>
                    </td>
                    <td class="text-center font-ui text-white fw-bold">
                        <span class="fs-5 text-gold-gradient-text"><?= $c['active_tickets'] ?></span> <span class="text-muted fw-normal small">/ <?= $c['total_tickets'] ?> ใบ</span>
                    </td>
                    <td class="text-end font-ui fw-bold fs-5 text-gold-gradient-text">
                        ฿<?= number_format($c['active_amount'], 2) ?>
                    </td>
                    <td class="text-center">
                        <div class="small text-white opacity-75 font-ui"><?= date('d/m/Y', strtotime($c['last_visit'])) ?></div>
                    </td>
                    <td class="text-end">
                        <a href="pawn_history.php?customer_name=<?= urlencode($c['customer_name']) ?>" class="btn btn-sm btn-outline-dark rounded-pill px-3 transition">
                            <i class="fas fa-history me-1"></i> ประวัติ
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($customers)): ?>
                    <tr><td colspan="6" class="text-center py-5 text-muted">ไม่พบข้อมูลลูกค้าที่บันทึกไว้</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function doSearch() {
    const val = document.getElementById('custSearch').value;
    window.location.href = 'customer.php?search=' + encodeURIComponent(val);
}
document.getElementById('custSearch').addEventListener('keydown', function(e) { if(e.key==='Enter') doSearch(); });
</script>

<?php include '../includes/footer.php'; ?>
