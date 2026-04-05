<?php
require_once '../config/db.php';
if (!isLoggedIn()) { header('Location: ../login.php'); exit; }

$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

// 1. รายงานยอดจำนำ (New Pawns)
$stmt = $pdo->prepare("SELECT ticket_number, customer_name, created_at as pawn_date, DATE_ADD(created_at, INTERVAL due_months MONTH) as due_date, principal_amount FROM pawn_tickets WHERE DATE(created_at) BETWEEN ? AND ? ORDER BY DATE(created_at) ASC, id ASC");
$stmt->execute([$start_date, $end_date]);
$new_pawns = $stmt->fetchAll();

// 2. รายงานรับดอกเบี้ย (Renewals)
$stmt = $pdo->prepare("
    SELECT pt.ticket_number, pt.customer_name, pt.principal_amount, tr.payment_date, tr.interest_paid 
    FROM pawn_transactions tr 
    JOIN pawn_tickets pt ON tr.ticket_id = pt.id 
    WHERE tr.type='Renew' AND tr.payment_date BETWEEN ? AND ? 
    ORDER BY tr.payment_date ASC, tr.id ASC
");
$stmt->execute([$start_date, $end_date]);
$renewals = $stmt->fetchAll();

// 3. รายการไถ่ถอน (Redemptions)
$stmt = $pdo->prepare("
    SELECT pt.ticket_number, pt.customer_name, pt.created_at as pawn_date, tr.payment_date as redeem_date, tr.principal_paid, tr.interest_paid 
    FROM pawn_transactions tr 
    JOIN pawn_tickets pt ON tr.ticket_id = pt.id 
    WHERE tr.type='Redeem' AND tr.payment_date BETWEEN ? AND ? 
    ORDER BY tr.payment_date ASC, tr.id ASC
");
$stmt->execute([$start_date, $end_date]);
$redemptions = $stmt->fetchAll();

$page_title = 'รายงานสรุปยอดจำนำ | GOLD SHOP';
include '../includes/header.php';
?>

<?php
$current_tab = $_GET['tab'] ?? 'pawn';
?>

<div class="row align-items-center mb-4 fade-in d-print-none">
    <div class="col-md-6">
        <h4 class="fw-bold text-white mb-1"><i class="fas fa-file-invoice text-gold me-2"></i>รายงานรายละเอียดจำนำ</h4>
        <div class="d-flex gap-3 mt-3">
             <a href="?tab=pawn&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" class="btn <?= $current_tab == 'pawn' ? 'btn-gold' : 'btn-outline-secondary' ?> btn-sm px-4 rounded-pill">จำนำใหม่</a>
             <a href="?tab=interest&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" class="btn <?= $current_tab == 'interest' ? 'btn-gold' : 'btn-outline-secondary' ?> btn-sm px-4 rounded-pill">ดอกเบี้ยรับ</a>
             <a href="?tab=redeem&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" class="btn <?= $current_tab == 'redeem' ? 'btn-gold' : 'btn-outline-secondary' ?> btn-sm px-4 rounded-pill">ไถ่ถอน</a>
        </div>
    </div>
    <div class="col-md-6 mt-4 mt-md-0 d-flex justify-content-md-end gap-2 align-items-end">
        <form method="GET" class="d-flex gap-2">
            <input type="hidden" name="tab" value="<?= $current_tab ?>">
            <div class="text-start">
                <label class="text-muted small mb-1 d-block">ตั้งแต่วันที่</label>
                <input type="date" name="start_date" class="form-control bg-dark text-white border-secondary border-opacity-25 form-control-sm" value="<?= $start_date ?>">
            </div>
            <div class="text-start">
                <label class="text-muted small mb-1 d-block">ถึงวันที่</label>
                <input type="date" name="end_date" class="form-control bg-dark text-white border-secondary border-opacity-25 form-control-sm" value="<?= $end_date ?>">
            </div>
            <button type="submit" class="btn btn-primary btn-sm px-3 fw-bold align-self-end" style="height:31px;">ดึงข้อมูล</button>
        </form>
        <button onclick="window.print()" class="btn btn-outline-light btn-sm px-3 align-self-end" style="height:31px;"><i class="fas fa-print me-1"></i> พิมพ์</button>
    </div>
</div>

<div class="print-container mt-4">
    
    <!-- Table 1: New Pawns -->
    <div class="legacy-report-box mb-5 fade-in <?= $current_tab !== 'pawn' ? 'd-none d-print-block' : '' ?>">
        <div class="report-header">
            <h4>รายงานยอดจำนำ (คัดเฉพาะรายการจำนำใหม่)</h4>
            <p>ระหว่างวันที่ : <?= date('d/m/Y', strtotime($start_date)) ?> ถึง <?= date('d/m/Y', strtotime($end_date)) ?></p>
        </div>
        
        <table class="legacy-table">
            <thead>
                <tr>
                    <th class="text-center" style="width:60px;">ลำดับ</th>
                    <th>เล่มที่</th>
                    <th>เลขที่จำนำ</th>
                    <th class="text-center">วันนำเข้า</th>
                    <th>ลูกค้า</th>
                    <th class="text-center">วันครบกำหนด</th>
                    <th class="text-end">จำนวนเงิน</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                    $total_pawn = 0;
                    foreach($new_pawns as $index => $row): 
                        $total_pawn += $row['principal_amount'];
                ?>
                <tr>
                    <td class="text-center"><?= $index + 1 ?></td>
                    <td>-</td>
                    <td><?= htmlspecialchars($row['ticket_number']) ?></td>
                    <td class="text-center"><?= date('d/m/Y', strtotime($row['pawn_date'])) ?></td>
                    <td><?= htmlspecialchars($row['customer_name'] ?: 'ลูกค้าทั่วไป') ?></td>
                    <td class="text-center"><?= date('d/m/Y', strtotime($row['due_date'])) ?></td>
                    <td class="text-end"><?= number_format($row['principal_amount'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($new_pawns)): ?>
                <tr><td colspan="7" class="text-center py-4">ไม่มีรายการจำนำใหม่ในช่วงเวลานี้</td></tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="6" class="text-end pe-4 text-dark">รวมยอดรับจำนำใหม่สุทธิ</th>
                    <th class="text-end pb-1"><span class="double-underline"><?= number_format($total_pawn, 2) ?></span></th>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Table 2: Renewals (Interest Focus) -->
    <div class="legacy-report-box mb-5 fade-in <?= $current_tab !== 'interest' ? 'd-none d-print-block' : '' ?>">
        <div class="report-header">
            <h4>รายงานสรุปรายได้ดอกเบี้ย (ต่อสัญญา)</h4>
            <p>ระหว่างวันที่ : <?= date('d/m/Y', strtotime($start_date)) ?> ถึง <?= date('d/m/Y', strtotime($end_date)) ?></p>
        </div>
        
        <table class="legacy-table">
            <thead>
                <tr>
                    <th class="text-center" style="width:60px;">ลำดับ</th>
                    <th class="text-center">วันที่รับชำระ</th>
                    <th>เลขที่จำนำ</th>
                    <th>ลูกค้า</th>
                    <th class="text-end">ยอดเงินต้น</th>
                    <th class="text-end">ดอกเบี้ยรับ</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                    $total_renew_pawn = 0;
                    $total_renew_interest = 0;
                    foreach($renewals as $index => $row): 
                        $total_renew_pawn += $row['principal_amount'];
                        $total_renew_interest += $row['interest_paid'];
                ?>
                <tr>
                    <td class="text-center"><?= $index + 1 ?></td>
                    <td class="text-center"><?= date('d/m/Y', strtotime($row['payment_date'])) ?></td>
                    <td><?= htmlspecialchars($row['ticket_number']) ?></td>
                    <td><?= htmlspecialchars($row['customer_name'] ?: 'ลูกค้าทั่วไป') ?></td>
                    <td class="text-end"><?= number_format($row['principal_amount'], 2) ?></td>
                    <td class="text-end fw-bold"><?= number_format($row['interest_paid'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($renewals)): ?>
                <tr><td colspan="6" class="text-center py-4">ยังไม่พบรายการรับดอกเบี้ยในช่วงเวลานี้</td></tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="4" class="text-end pe-4 text-dark">รวมยอดเงินต้น / รวมดอกเบี้ยรับ</th>
                    <th class="text-end pe-4"><span class="double-underline"><?= number_format($total_renew_pawn, 2) ?></span></th>
                    <th class="text-end"><span class="double-underline text-success"><?= number_format($total_renew_interest, 2) ?></span></th>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Table 3: Redemptions -->
    <div class="legacy-report-box mb-5 fade-in <?= $current_tab !== 'redeem' ? 'd-none d-print-block' : '' ?>">
        <div class="report-header">
            <h4>รายงานสรุปการไถ่ถอน (รับสินค้าคืน)</h4>
            <p>ระหว่างวันที่ : <?= date('d/m/Y', strtotime($start_date)) ?> ถึง <?= date('d/m/Y', strtotime($end_date)) ?></p>
        </div>
        
        <table class="legacy-table">
            <thead>
                <tr>
                    <th class="text-center" style="width:60px;">ลำดับ</th>
                    <th>เลขที่จำนำ</th>
                    <th class="text-center">วันไถ่ถอน</th>
                    <th class="text-center">วันนำเข้า</th>
                    <th>ลูกค้า</th>
                    <th class="text-end">เงินต้นที่รับคืน</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                    $total_redeem_amount = 0;
                    foreach($redemptions as $index => $row): 
                        $total_redeem_amount += $row['principal_paid'];
                ?>
                <tr>
                    <td class="text-center"><?= $index + 1 ?></td>
                    <td><?= htmlspecialchars($row['ticket_number']) ?></td>
                    <td class="text-center"><?= date('d/m/Y', strtotime($row['redeem_date'])) ?></td>
                    <td class="text-center"><?= date('d/m/Y', strtotime($row['pawn_date'])) ?></td>
                    <td><?= htmlspecialchars($row['customer_name'] ?: 'ลูกค้าทั่วไป') ?></td>
                    <td class="text-end"><?= number_format($row['principal_paid'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($redemptions)): ?>
                <tr><td colspan="6" class="text-center py-4">ไม่มีรายการไถ่ถอนใหม่ในช่วงเวลานี้</td></tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="5" class="text-end pe-4 text-dark">รวมยอดเงินต้นที่รับคืนสุทธิ</th>
                    <th class="text-end"><span class="double-underline"><?= number_format($total_redeem_amount, 2) ?></span></th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<style>
/* Legacy Report Styles completely overriding the dark theme for these specific boxes */
.legacy-report-box {
    background-color: #ffffff;
    color: #000000;
    padding: 30px;
    border: 1px dashed #000;
    border-radius: 0;
    font-family: 'Sarabun', 'Tahoma', sans-serif;
    margin: 0 auto;
    max-width: 1000px;
}

.report-header {
    text-align: center;
    margin-bottom: 20px;
}

.report-header h4 {
    color: #000;
    font-weight: bold;
    font-size: 20px;
    margin-bottom: 5px;
}

.report-header p {
    color: #000;
    font-weight: bold;
    font-size: 16px;
    margin: 0;
}

.legacy-table {
    width: 100%;
    border-collapse: collapse;
}

.legacy-table th, .legacy-table td {
    padding: 8px 10px;
    font-size: 14px;
    color: #000;
}

.legacy-table thead th {
    border-top: 1px solid #000;
    border-bottom: 1px solid #000;
    font-weight: bold;
}

.legacy-table tbody td {
    border-bottom: 1px dotted #ccc;
}

.legacy-table tfoot th {
    border-top: 1px solid #000;
    font-weight: bold;
    padding-top: 15px;
}

.double-underline {
    border-bottom: 3px double #000;
    display: inline-block;
    padding-bottom: 2px;
}

@media print {
    body * {
        visibility: hidden;
    }
    .print-container, .print-container * {
        visibility: visible;
    }
    .print-container {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }
    .legacy-report-box {
        border: none;
        padding: 0;
        margin-bottom: 40px !important;
        page-break-after: always;
    }
    /* Don't page break the last box */
    .legacy-report-box:last-child {
        page-break-after: auto;
    }
    @page { margin: 15mm; }
}
</style>

<?php include '../includes/footer.php'; ?>
