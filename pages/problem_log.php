<?php
require_once '../config/db.php';
if (!isLoggedIn()) { header('Location: ../login.php'); exit; }

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['log_problem'])) {
    $title = trim($_POST['title']);
    $detail = trim($_POST['detail']);
    $priority = $_POST['priority'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO problem_logs (title, detail, priority, created_by) VALUES (?, ?, ?, ?)");
        $stmt->execute([$title, $detail, $priority, $_SESSION['user_id']]);
        $message = '<div class="alert alert-success border-0 shadow-sm"><i class="fas fa-check-circle me-2"></i>บันทึกรายงานปัญหาเรียบร้อยแล้ว ทีมงานจะเร่งตรวจสอบโดยเร็ว</div>';
    } catch (Exception $e) { $message = '<div class="alert alert-danger border-0">' . $e->getMessage() . '</div>'; }
}

// Fetch recent logs
$logs = $pdo->query("SELECT l.*, u.username FROM problem_logs l JOIN users u ON l.created_by = u.id ORDER BY l.created_at DESC LIMIT 20")->fetchAll();

$page_title = 'บันทึกปัญหา/รายงาน | GOLD SHOP';
include '../includes/header.php';
?>

<div class="row align-items-center mb-4">
    <div class="col-md-7">
        <h4 class="fw-bold text-white mb-1"><i class="fas fa-exclamation-circle text-gold me-2"></i>รายงานปัญหาและบันทึกข้อผิดพลาด</h4>
        <p class="text-muted small mb-0">แจ้งปัญหาการใช้งาน ระบบติดขัด หรือข้อเสนอแนะเพื่อการปรับปรุง</p>
    </div>
    <div class="col-md-5 text-md-end mt-4 mt-md-0">
        <button class="btn btn-gold px-4 fw-bold" data-bs-toggle="modal" data-bs-target="#logModal">
            <i class="fas fa-plus me-2"></i>แจ้งปัญหาใหม่
        </button>
    </div>
</div>

<?= $message ?>

<div class="row g-4">
    <div class="col-12">
        <div class="table-premium shadow-lg border-secondary border-opacity-10">
            <div class="table-responsive">
                <table class="table table-premium align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:180px;">วัน/เวลา</th>
                            <th>เรื่องที่แจ้ง</th>
                            <th class="text-center">ความสำคัญ</th>
                            <th class="text-center">ผู้แจ้ง</th>
                            <th class="text-center">สถานะ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($logs as $l): ?>
                        <tr>
                            <td class="small text-muted font-ui"><?= date('d/m/Y H:i', strtotime($l['created_at'])) ?></td>
                            <td>
                                <div class="fw-bold text-white mb-1"><?= htmlspecialchars($l['title']) ?></div>
                                <div class="small text-muted text-truncate" style="max-width: 400px;"><?= htmlspecialchars($l['detail']) ?></div>
                            </td>
                            <td class="text-center">
                                <span class="badge rounded-pill px-3 py-1 fw-bold <?= $l['priority']=='High'?'bg-danger':'bg-warning text-dark' ?>">
                                    <?= $l['priority'] ?>
                                </span>
                            </td>
                            <td class="text-center small text-white"><i class="fas fa-user-circle me-1 opacity-50"></i><?= htmlspecialchars($l['username']) ?></td>
                            <td class="text-center">
                                <span class="badge-premium bg-success-subtle px-3 py-1 border-0">รับเรื่องแล้ว</span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($logs)): ?>
                            <tr><td colspan="5" class="text-center py-5 text-muted">ยังไม่มีรายงานปัญหาในระบบ</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="logModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark border-secondary shadow-lg">
            <form method="POST">
                <input type="hidden" name="log_problem" value="1">
                <div class="modal-header border-secondary border-opacity-10 p-4">
                    <h5 class="modal-title fw-bold text-gold"><i class="fas fa-paper-plane me-2"></i>ส่งรายงานปัญหาใหม่</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label text-white opacity-75">หัวข้อปัญหา</label>
                        <input type="text" name="title" class="form-control" required placeholder="เช่น ยอดเงินไม่ตรง, พิมพ์ใบตั๋วไม่ได้...">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-white opacity-75">ความเร่งด่วน</label>
                        <select name="priority" class="form-select">
                            <option value="Normal">ปกติ (General)</option>
                            <option value="High">เร่งด่วน (Urgent)</option>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label text-white opacity-75">รายละเอียดเพิ่มเติม</label>
                        <textarea name="detail" class="form-control" rows="4" required placeholder="อธิบายขั้นตอนที่เกิดปัญหา..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-secondary border-opacity-10 p-4">
                    <button type="submit" class="btn btn-gold w-100 py-3 fw-bold shadow-lg">ส่งข้อมูลรายงาน</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
