<?php
$page_title = 'คลังสินค้าทอง | GOLD SHOP';
require_once __DIR__ . '/../includes/header.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date   = $_POST['transaction_date'] ?? date('Y-m-d');
    $type   = $_POST['type'] ?? '';
    $weight = (float)($_POST['weight_gram'] ?? 0);
    $desc   = $_POST['description'] ?? '';

    $stmt = $pdo->prepare("INSERT INTO gold_stock (transaction_date, type, weight_gram, description, created_by) VALUES (?,?,?,?,?)");
    if ($stmt->execute([$date, $type, $weight, $desc, $_SESSION['user_id']])) {
        $message = '<div class="alert alert-success border-0 rounded-3 d-flex align-items-center mb-4"><i class="fas fa-check-circle me-3 fs-4 text-success"></i><span>บันทึกธุรกรรมทองเรียบร้อยแล้ว!</span></div>';
    }
}

$total_remaining = $pdo->query("SELECT SUM(CASE WHEN type IN ('Add','Buy_Old') THEN weight_gram ELSE -weight_gram END) FROM gold_stock")->fetchColumn() ?? 0;
$records = $pdo->query("SELECT g.*, u.username FROM gold_stock g JOIN users u ON g.created_by = u.id ORDER BY g.transaction_date DESC, g.id DESC LIMIT 40")->fetchAll();
?>

<div class="row align-items-center mb-5 fade-in">
    <div class="col-md-7">
        <h3 class="fw-bold text-white mb-1"><i class="fas fa-boxes text-gold me-2"></i>ระบบจัดการคลังสต๊อกทอง</h3>
        <p class="text-muted small mb-0">บันทึกความเคลื่อนไหวทองเข้า-ออกในสต๊อกกลางประจำร้าน</p>
    </div>
    <div class="col-md-5 text-md-end mt-4 mt-md-0">
        <div class="kpi-card d-inline-block py-3 px-4 text-center">
            <div class="text-muted small fw-bold text-uppercase tracking-wider mb-1">น้ำหนักทองสะสมสุทธิ</div>
            <div class="fs-1 fw-bold text-emerald font-ui"><?= number_format($total_remaining, 2) ?> <small class="fs-6 text-muted fw-normal">กรัม</small></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Form -->
    <div class="col-lg-4 fade-in fade-in-delay-1">
        <div class="kpi-card p-4">
            <div class="d-flex align-items-center gap-3 mb-4">
                <div class="p-3 rounded-3" style="background:rgba(226,192,99,0.15); border: 1px solid rgba(226,192,99,0.3);">
                    <i class="fas fa-plus text-gold fs-5"></i>
                </div>
                <h6 class="fw-bold mb-0 text-white">บันทึกรายการทองใหม่</h6>
            </div>
            <?= $message ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">วันที่ทำรายการ</label>
                    <input type="date" class="form-control" name="transaction_date" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">ประเภทความเคลื่อนไหว</label>
                    <select class="form-select" name="type" required>
                        <option value="Add">เพิ่มสต๊อก (ของใหม่)</option>
                        <option value="Buy_Old">รับซื้อ / คืนเทิร์น</option>
                        <option value="Sell">ขายออก / ลดสต๊อก (-)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">น้ำหนักสุทธิ (กรัม)</label>
                    <div class="input-group">
                        <input type="number" step="0.01" class="form-control form-control-lg fw-bold fs-4 py-3" name="weight_gram" required placeholder="0.00">
                        <span class="input-group-text">กรัม</span>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label">บันทึกรายละเอียด / หมายเหตุ</label>
                    <textarea class="form-control" name="description" rows="3" placeholder="ระบุประเภททองดีเทล..."></textarea>
                </div>
                <button type="submit" class="btn btn-gold w-100 py-3 fw-bold rounded-3">
                    <i class="fas fa-save me-2"></i>บันทึกเข้าคลัง
                </button>
            </form>
        </div>
    </div>

    <!-- History Table -->
    <div class="col-lg-8 fade-in fade-in-delay-2">
        <div class="table-premium">
            <div class="p-4 border-bottom border-secondary border-opacity-25 d-flex justify-content-between align-items-center" style="background: rgba(0,0,0,0.15);">
                <h6 class="fw-bold mb-0 text-white"><i class="fas fa-history text-muted me-2"></i>บันทึกความเคลื่อนไหวล่าสุด</h6>
                <span class="text-muted small">แสดง 40 รายการล่าสุด</span>
            </div>
            <div class="table-responsive">
                <table class="table table-premium align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:120px;">วันที่ทำรายการ</th>
                            <th>ประเภทรายการ</th>
                            <th class="text-end" style="width:140px;">น้ำหนักทอง</th>
                            <th>รายละเอียด</th>
                            <th class="text-center">ผู้ทำรายการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($records as $r): ?>
                        <tr>
                            <td class="text-muted small font-ui"><?= date('d/m/Y', strtotime($r['transaction_date'])) ?></td>
                            <td>
                                <?php if($r['type']=='Add'): ?>
                                    <span class="badge-premium bg-success-subtle">เพิ่มสต๊อกใหม่</span>
                                <?php elseif($r['type']=='Buy_Old'): ?>
                                    <span class="badge-premium bg-info-subtle">รับซื้อของเก่า</span>
                                <?php else: ?>
                                    <span class="badge-premium bg-danger-subtle">ขายออก (-)</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end fw-bold fs-5 font-ui <?= $r['type']=='Sell' ? 'text-danger' : 'text-success' ?>">
                                <?= $r['type']=='Sell' ? '-' : '+' ?><?= number_format($r['weight_gram'], 2) ?>
                            </td>
                            <td class="text-muted small"><?= htmlspecialchars($r['description']) ?: '-' ?></td>
                            <td class="text-center small">
                                <i class="fas fa-user-circle text-gold me-1"></i><?= htmlspecialchars($r['username']) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($records)): ?>
                            <tr><td colspan="5" class="text-center py-5 text-muted">ยังไม่มีรายการเคลื่อนไหว</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
