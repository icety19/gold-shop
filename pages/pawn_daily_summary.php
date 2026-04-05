<?php
require_once '../config/db.php';
if (!isLoggedIn()) { header('Location: ../login.php'); exit; }

$message = '';
$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$view_month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');

// ─── SAVE DATA ───
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $record_date = $_POST['record_date'] ?? date('Y-m-d');
    $new_count  = (int)($_POST['new_customer_count'] ?? 0);
    $new_amount = (float)($_POST['new_customer_amount'] ?? 0);
    $old_count  = (int)($_POST['old_customer_count'] ?? 0);
    $old_amount = (float)($_POST['old_customer_amount'] ?? 0);
    $interest   = (float)($_POST['interest_amount'] ?? 0);
    $add_amt    = (float)($_POST['add_amount'] ?? 0);
    $red_amt    = (float)($_POST['reduce_amount'] ?? 0);
    $note       = trim($_POST['note'] ?? '');
    
    if ($edit_id > 0) {
        $stmt = $pdo->prepare("UPDATE pawn_daily SET record_date=?, new_customer_count=?, new_customer_amount=?, old_customer_count=?, old_customer_amount=?, interest_amount=?, add_amount=?, reduce_amount=?, note=? WHERE id=?");
        $stmt->execute([$record_date, $new_count, $new_amount, $old_count, $old_amount, $interest, $add_amt, $red_amt, $note, $edit_id]);
        header("Location: pawn_daily_summary.php?msg=updated&month=".date('Y-m', strtotime($record_date)));
    } else {
        $stmt = $pdo->prepare("INSERT INTO pawn_daily (record_date, new_customer_count, new_customer_amount, old_customer_count, old_customer_amount, interest_amount, add_amount, reduce_amount, note, created_by) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$record_date, $new_count, $new_amount, $old_count, $old_amount, $interest, $add_amt, $red_amt, $note, $_SESSION['user_id']]);
        header("Location: pawn_daily_summary.php?msg=saved&month=".date('Y-m', strtotime($record_date)));
    }
    exit;
}

// ─── DELETE ───
if (isset($_GET['delete']) && $_SESSION['user_role'] === 'Admin') {
    $stmt = $pdo->prepare("DELETE FROM pawn_daily WHERE id = ?");
    $stmt->execute([(int)$_GET['delete']]);
    header("Location: pawn_daily_summary.php?msg=deleted&month=".$view_month);
    exit;
}

$edit_data = null;
if ($edit_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM pawn_daily WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_data = $stmt->fetch();
}

$stmt = $pdo->prepare("SELECT * FROM pawn_daily WHERE DATE_FORMAT(record_date, '%Y-%m') = ? ORDER BY record_date ASC");
$stmt->execute([$view_month]);
$daily_list = $stmt->fetchAll();

$stmt = $pdo->query("SELECT DATE_FORMAT(record_date, '%Y-%m') as ym, SUM(new_customer_amount) as new_amt, SUM(old_customer_amount) as old_amt, SUM(interest_amount) as int_amt, SUM(add_amount) as add_amt, SUM(reduce_amount) as red_amt FROM pawn_daily GROUP BY ym ORDER BY ym DESC");
$monthly_summary = $stmt->fetchAll();

$stmt = $pdo->query("SELECT YEAR(record_date) as yr, SUM(new_customer_amount) as new_amt, SUM(old_customer_amount) as old_amt, SUM(interest_amount) as int_amt, SUM(add_amount) as add_amt, SUM(reduce_amount) as red_amt FROM pawn_daily GROUP BY yr ORDER BY yr DESC");
$yearly_summary = $stmt->fetchAll();

$v = $edit_data ?? ['record_date'=>date('Y-m-d'), 'new_customer_count'=>0, 'new_customer_amount'=>0, 'old_customer_count'=>0, 'old_customer_amount'=>0, 'interest_amount'=>0, 'add_amount'=>0, 'reduce_amount'=>0, 'note'=>''];

$page_title = 'สรุปยอดจำนำรายวัน | GOLD SHOP';
include '../includes/header.php';
?>

<div class="row align-items-center mb-4">
    <div class="col-8">
        <h4 class="fw-bold text-white mb-1"><i class="fas fa-handshake text-gold me-2"></i>สรุปยอดการเงินระบบจำนำ</h4>
        <p class="text-muted small mb-0">บันทึกยอดรวมรายวันและดูรายงานสรุปรายเดือน/ปี</p>
    </div>
    <div class="col-4 text-end">
        <a href="pawn_system.php" class="btn btn-outline-light border-secondary border-opacity-50 btn-sm">
            <i class="fas fa-arrow-left me-1"></i> กลับหน้าจำนำ
        </a>
    </div>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success border-0 rounded-3 d-flex align-items-center mb-4">
        <i class="fas fa-check-circle me-3 fs-4 text-success"></i>
        <span>บันทึกข้อมูลเรียบร้อยแล้ว</span>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Left: Entry Form -->
    <div class="col-lg-4">
        <div class="kpi-card p-4 shadow-lg border-secondary border-opacity-10" style="background: var(--surface-card);">
            <h6 class="section-title mb-4"><i class="fas fa-edit text-gold me-2"></i><?= $edit_id ? 'แก้ไขข้อมูล' : 'บันทึกยอดประจำวัน' ?></h6>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label text-white fw-bold small mb-1">วันที่ทำรายการ</label>
                    <input type="date" name="record_date" class="form-control bg-dark text-white" value="<?= $v['record_date'] ?>" required>
                </div>
                
                <div class="row g-2 mb-3">
                    <div class="col-8">
                        <label class="form-label text-info fw-bold small mb-1">ลูกค้าจำนำใหม่ (฿)</label>
                        <input type="number" step="0.01" name="new_customer_amount" class="form-control fw-bold font-ui bg-dark text-white" value="<?= $v['new_customer_amount'] ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label text-white fw-bold small mb-1">จำนวนตั๋ว</label>
                        <input type="number" name="new_customer_count" class="form-control text-center bg-dark text-white" value="<?= $v['new_customer_count'] ?>">
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-8">
                        <label class="form-label text-info fw-bold small mb-1">ยอดต่อฐานเดิม (฿)</label>
                        <input type="number" step="0.01" name="old_customer_amount" class="form-control fw-bold font-ui bg-dark text-white" value="<?= $v['old_customer_amount'] ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label text-white fw-bold small mb-1">จำนวนตั๋ว</label>
                        <input type="number" name="old_customer_count" class="form-control text-center bg-dark text-white" value="<?= $v['old_customer_count'] ?>">
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label text-success">เพิ่มยอด (+) ฿</label>
                        <input type="number" step="0.01" name="add_amount" class="form-control fw-bold text-success font-ui" value="<?= $v['add_amount'] ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label text-danger">ลดต้น/ไถ่ (-) ฿</label>
                        <input type="number" step="0.01" name="reduce_amount" class="form-control fw-bold text-danger font-ui" value="<?= $v['reduce_amount'] ?>">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label text-white fw-bold small mb-1" style="color: #EAB308 !important;">ยอดดอกเบี้ยรับรวม ฿</label>
                    <input type="number" step="0.01" name="interest_amount" class="form-control form-control-lg fw-bold fs-3 font-ui bg-dark text-white" style="color: #EAB308 !important;" value="<?= $v['interest_amount'] ?>">
                </div>

                <div class="mb-4">
                    <label class="form-label">หมายเหตุ</label>
                    <textarea name="note" class="form-control" rows="2"><?= $v['note'] ?></textarea>
                </div>

                <button type="submit" class="btn btn-gold w-100 py-3 fw-bold shadow-lg">
                    <i class="fas fa-save me-2"></i><?= $edit_id ? 'อัปเดตข้อมูล' : 'บันทึกรายการ' ?>
                </button>
                <?php if ($edit_id): ?>
                    <a href="pawn_daily_summary.php" class="btn btn-link text-muted w-100 mt-2 text-decoration-none small">ยกเลิกการแก้ไข</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Right: Summary Tabs -->
    <div class="col-lg-8">
        <div class="kpi-card p-0 overflow-hidden shadow-lg border-secondary border-opacity-10">
            <div class="p-4 border-bottom border-secondary border-opacity-10 bg-dark bg-opacity-25 d-flex justify-content-between align-items-center">
                <ul class="nav nav-pills gap-2" id="sumTabs">
                    <li class="nav-item">
                        <button class="nav-link rounded-pill py-2 px-4 active bg-gold text-dark fw-bold" onclick="showTab('daily', this)">รายวัน</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link rounded-pill py-2 px-4 text-muted" onclick="showTab('monthly', this)">รายเดือน</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link rounded-pill py-2 px-4 text-muted" onclick="showTab('yearly', this)">รายปี</button>
                    </li>
                </ul>
                <form id="filterForm" class="d-flex align-items-center">
                    <input type="month" name="month" class="form-control form-control-sm bg-dark text-white border-secondary border-opacity-50" value="<?= $view_month ?>" onchange="this.form.submit()">
                </form>
            </div>

            <div class="p-4">
                <!-- Daily Content -->
                <div id="dailyTab" class="tab-content-area">
                    <div class="table-premium">
                        <table class="table table-premium align-middle mb-0 small">
                            <thead>
                                <tr>
                                    <th>วันที่</th>
                                    <th class="text-end">ใหม่ ฿</th>
                                    <th class="text-end">ฐานเดิม ฿</th>
                                    <th class="text-end text-success">เพิ่ม (+)</th>
                                    <th class="text-end text-danger">ลด (-)</th>
                                    <th class="text-end text-warning">ดอกเบี้ย</th>
                                    <th class="text-center">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($daily_list as $d): ?>
                                <tr>
                                    <td class="fw-bold text-dark font-ui"><?= date('d/m/y', strtotime($d['record_date'])) ?></td>
                                    <td class="text-end font-ui"><?= number_format($d['new_customer_amount'], 2) ?></td>
                                    <td class="text-end font-ui"><?= number_format($d['old_customer_amount'], 2) ?></td>
                                    <td class="text-end text-success font-ui"><?= number_format($d['add_amount'], 2) ?></td>
                                    <td class="text-end text-danger font-ui"><?= number_format($d['reduce_amount'], 2) ?></td>
                                    <td class="text-end text-warning font-ui"><?= number_format($d['interest_amount'], 2) ?></td>
                                    <td class="text-center">
                                        <div class="btn-group">
                                            <a href="?edit=<?= $d['id'] ?>&month=<?= $view_month ?>" class="btn btn-sm btn-outline-info border-0"><i class="fas fa-edit"></i></a>
                                            <?php if ($_SESSION['user_role'] == 'Admin'): ?>
                                                <a href="?delete=<?= $d['id'] ?>&month=<?= $view_month ?>" class="btn btn-sm btn-outline-danger border-0" onclick="return confirm('ยืนยันการลบรายการ?')"><i class="fas fa-trash"></i></a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($daily_list)): ?>
                                    <tr><td colspan="7" class="text-center py-5 text-muted">ยังไม่มีข้อมูลในเดือนนี้</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Monthly Content -->
                <div id="monthlyTab" class="tab-content-area d-none">
                    <div class="table-premium">
                        <table class="table table-premium align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>เดือน/ปี</th>
                                    <th class="text-end">ยอดใหม่ ฿</th>
                                    <th class="text-end">ฐานเดิม ฿</th>
                                    <th class="text-end text-success">เพิ่มยอด</th>
                                    <th class="text-end text-danger">ลดต้น</th>
                                    <th class="text-end text-warning">ดอกเบี้ยรวม</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($monthly_summary as $m): ?>
                                <tr>
                                    <td class="fw-bold text-info font-ui"><?= date('m/Y', strtotime($m['ym'].'-01')) ?></td>
                                    <td class="text-end font-ui"><?= number_format($m['new_amt'], 2) ?></td>
                                    <td class="text-end font-ui"><?= number_format($m['old_amt'], 2) ?></td>
                                    <td class="text-end text-success font-ui"><?= number_format($m['add_amt'], 2) ?></td>
                                    <td class="text-end text-danger font-ui"><?= number_format($m['red_amt'], 2) ?></td>
                                    <td class="text-end text-warning font-ui">฿<?= number_format($m['int_amt'], 2) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Yearly Content -->
                <div id="yearlyTab" class="tab-content-area d-none">
                    <div class="table-premium">
                        <table class="table table-premium align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>ปีการเงิน</th>
                                    <th class="text-end">ยอดใหม่ ฿</th>
                                    <th class="text-end">ฐานเดิม ฿</th>
                                    <th class="text-end text-success">เพิ่มยอด</th>
                                    <th class="text-end text-danger">ลดต้น</th>
                                    <th class="text-end text-warning">ดอกเบี้ยรวม</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($yearly_summary as $y): ?>
                                <tr>
                                    <td class="fw-bold text-gold fs-4 font-ui"><?= $y['yr'] ?></td>
                                    <td class="text-end font-ui"><?= number_format($y['new_amt'], 2) ?></td>
                                    <td class="text-end font-ui"><?= number_format($y['old_amt'], 2) ?></td>
                                    <td class="text-end text-success font-ui"><?= number_format($y['add_amt'], 2) ?></td>
                                    <td class="text-end text-danger font-ui"><?= number_format($y['red_amt'], 2) ?></td>
                                    <td class="text-end text-warning font-ui">฿<?= number_format($y['int_amt'], 2) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function showTab(tabName, el) {
    document.querySelectorAll('.tab-content-area').forEach(el => el.classList.add('d-none'));
    document.getElementById(tabName + 'Tab').classList.remove('d-none');
    
    document.querySelectorAll('#sumTabs .nav-link').forEach(btn => {
        btn.classList.remove('active', 'bg-gold', 'text-dark', 'fw-bold');
        btn.classList.add('text-muted');
    });
    el.classList.add('active', 'bg-gold', 'text-dark', 'fw-bold');
    el.classList.remove('text-muted');
    
    const filterForm = document.getElementById('filterForm');
    filterForm.style.display = (tabName === 'daily') ? 'block' : 'none';
}
</script>

<?php include '../includes/footer.php'; ?>
