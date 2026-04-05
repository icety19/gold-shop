<?php
require_once '../config/db.php';
if (!isLoggedIn()) { header('Location: ../login.php'); exit; }

$page_title = 'ศูนย์กลางรายงาน | GOLD SHOP';
include '../includes/header.php';
?>

<div class="container-fluid py-4">
    <!-- Header Section -->
    <div class="row justify-content-center mb-5">
        <div class="col-12 text-center">
            <div class="d-inline-block p-1 rounded-circle bg-gold bg-opacity-10 mb-3">
                <div class="p-3 bg-dark rounded-circle shadow-lg border border-gold border-opacity-20">
                    <i class="fas fa-chart-pie text-gold fs-2"></i>
                </div>
            </div>
            <h1 class="fw-bold text-white mb-2 font-ui">ศูนย์กลางรายงาน</h1>
            <p class="text-muted">เลือกประเภทรายงานที่ต้องการตรวจสอบ หรือสรุปยอดบัญชี</p>
            <div class="mx-auto mt-3" style="width:50px; height:3px; background:var(--gold-gradient); border-radius:10px;"></div>
        </div>
    </div>

    <!-- Main Report Menu Section -->
    <div class="row g-4 justify-content-center">
        <!-- Pawn Report Card -->
        <div class="col-12 col-md-4 col-lg-3">
            <a href="pawn_report.php?tab=pawn" class="report-box bg-info">
                <div class="report-box-content">
                    <div class="icon"><i class="fas fa-file-invoice"></i></div>
                    <div class="title">รายงานจำนำใหม่</div>
                    <div class="desc">ตรวจสอบการออกตั๋วรายใบ</div>
                </div>
                <div class="report-box-arrow"><i class="fas fa-arrow-right"></i></div>
            </a>
        </div>

        <!-- Interest Report Card -->
        <div class="col-12 col-md-4 col-lg-3">
            <a href="pawn_report.php?tab=interest" class="report-box bg-warning">
                <div class="report-box-content">
                    <div class="icon"><i class="fas fa-hand-holding-usd"></i></div>
                    <div class="title">รายงานดอกเบี้ยรับ</div>
                    <div class="desc">สรุปกำไรจากการต่อดอก</div>
                </div>
                <div class="report-box-arrow"><i class="fas fa-arrow-right"></i></div>
            </a>
        </div>

        <!-- Redeem Report Card -->
        <div class="col-12 col-md-4 col-lg-3">
            <a href="pawn_report.php?tab=redeem" class="report-box bg-success">
                <div class="report-box-content">
                    <div class="icon"><i class="fas fa-box-open"></i></div>
                    <div class="title">รายงานการไถ่ถอน</div>
                    <div class="desc">ตรวจสอบการปิดตั๋วรับคืนของ</div>
                </div>
                <div class="report-box-arrow"><i class="fas fa-arrow-right"></i></div>
            </a>
        </div>
    <!-- Service Shortcut Menu Section (ADDED as requested) -->
    <div class="row justify-content-center mt-5">
        <div class="col-12 col-md-10 col-lg-9">
            <div class="shortcut-menu-container p-4 rounded-4 border border-secondary border-opacity-25" style="background:#111217;">
                <div class="d-flex align-items-center mb-4 text-white">
                    <i class="fas fa-bolt text-warning me-2 fs-5"></i>
                    <h6 class="mb-0 fw-bold font-ui small text-uppercase tracking-wider">เมนูลัดบริการ</h6>
                </div>
                
                <div class="d-flex flex-column gap-3">
                    <a href="pawn_list.php" class="shortcut-btn anim-hover">
                        <div class="d-flex align-items-center gap-3">
                            <i class="fas fa-sync-alt text-warning"></i>
                            <span> รายการตั๋วที่ใกล้ครบกำหนด</span>
                        </div>
                    </a>
                    
                    <a href="customer.php" class="shortcut-btn anim-hover">
                        <div class="d-flex align-items-center gap-3">
                            <i class="fas fa-users text-warning"></i>
                            <span> จัดการฐานข้อมูลลูกค้า</span>
                        </div>
                    </a>
                    
                    <a href="pawn_daily_entry.php" class="shortcut-btn anim-hover active-shortcut">
                        <div class="d-flex align-items-center gap-3">
                            <i class="fas fa-file-signature text-warning"></i>
                            <span> รายงานสรุปยอดจำนำ</span>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.shortcut-menu-container {
    box-shadow: 0 15px 50px rgba(0,0,0,0.3);
}

.shortcut-btn {
    display: block;
    padding: 18px 25px;
    border: 1px solid rgba(255,183,3,0.15);
    border-radius: 12px;
    color: #E2E8F0;
    text-decoration: none;
    font-weight: 600;
    font-size: 1.05rem;
    transition: all 0.3s ease;
    background: transparent;
}

.shortcut-btn i { font-size: 1.2rem; }

.shortcut-btn:hover {
    background: rgba(255,183,3,0.05);
    border-color: rgba(255,183,3,0.5);
    color: #FFB703;
    transform: translateX(5px);
}

.shortcut-btn.active-shortcut {
    border-color: #FFB703;
    background: rgba(255,183,3,0.05);
    color: #FFB703;
    box-shadow: 0 0 20px rgba(255,183,3,0.1);
}

.anim-hover:active { transform: scale(0.98); }


<style>
:root {
    --clr-info: #00b4d8;
    --clr-warning: #ffb703;
    --clr-success: #2a9d8f;
}

.report-box {
    display: block;
    text-decoration: none;
    height: 100%;
    min-height: 180px;
    border-radius: 20px;
    padding: 30px;
    position: relative;
    overflow: hidden;
    transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    border: 1px solid rgba(255,255,255,0.1);
}

.report-box.bg-info { background: linear-gradient(135deg, #028090 0%, #00b4d8 100%); }
.report-box.bg-warning { background: linear-gradient(135deg, #fb8500 0%, #ffb703 100%); }
.report-box.bg-success { background: linear-gradient(135deg, #006d77 0%, #2a9d8f 100%); }

.report-box-content {
    position: relative;
    z-index: 2;
}

.report-box .icon {
    font-size: 2.5rem;
    color: rgba(255,255,255,0.9);
    margin-bottom: 15px;
    transition: transform 0.3s ease;
}

.report-box .title {
    font-size: 1.4rem;
    font-weight: 700;
    color: #fff;
    margin-bottom: 5px;
    font-family: var(--font-ui);
}

.report-box .desc {
    font-size: 0.9rem;
    color: rgba(255,255,255,0.8);
    font-weight: 300;
}

.report-box-arrow {
    position: absolute;
    bottom: 20px;
    right: 25px;
    font-size: 1.2rem;
    color: #fff;
    opacity: 0.5;
    transition: all 0.3s ease;
}

.report-box:hover {
    transform: translateY(-8px);
    box-shadow: 0 15px 40px rgba(0,0,0,0.4);
    filter: brightness(1.1);
}

.report-box:hover .icon {
    transform: scale(1.1) rotate(-5deg);
}

.report-box:hover .report-box-arrow {
    opacity: 1;
    transform: translateX(5px);
}

@media (max-width: 768px) {
    .report-box { min-height: 150px; padding: 20px; }
}
</style>

<?php include '../includes/footer.php'; ?>
