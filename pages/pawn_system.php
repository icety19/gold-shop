<?php
require_once '../config/db.php';
if (!isLoggedIn()) { header('Location: ../login.php'); exit; }

$pawn_stats = $pdo->query("SELECT
    COUNT(*) as total,
    SUM(CASE WHEN status='Normal' THEN 1 ELSE 0 END) as active,
    SUM(CASE WHEN status='Overdue' THEN 1 ELSE 0 END) as overdue
    FROM pawn_tickets")->fetch();

$page_title = 'ระบบจัดการจำนำ | GOLD SHOP';
include '../includes/header.php';
?>

<div class="row align-items-center mb-5 fade-in">
    <div class="col-md-7">
        <h3 class="fw-bold text-white mb-1"><i class="fas fa-hand-holding-usd text-gold me-2"></i>ศูนย์จัดการงานจำนำทอง</h3>
        <p class="text-muted small mb-0">เมนูรวมหัวใจหลักของงานจำนำ: ออกใบตั๋ว, ต่อสัญญา และสรุปรายการ</p>
</div>
<style>
/* Ultra-Premium Pawn Dashboard */
.hero-pawn-card {
    background: radial-gradient(circle at 80% 20%, rgba(250, 188, 63, 0.12) 0%, rgba(0,0,0,0) 60%),
                linear-gradient(135deg, rgba(15,15,18,0.9) 0%, rgba(5,6,8,0.95) 100%);
    border: 1px solid rgba(250, 188, 63, 0.3);
    border-radius: 28px;
    box-shadow: 0 20px 50px rgba(0,0,0,0.6), inset 0 2px 5px rgba(255,255,255,0.05);
    overflow: hidden;
    position: relative;
    padding: 3rem 4rem;
    transition: all 0.5s cubic-bezier(0.16, 1, 0.3, 1);
}
.hero-pawn-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 30px 60px rgba(0,0,0,0.8), inset 0 2px 5px rgba(255,255,255,0.1);
    border-color: rgba(250, 188, 63, 0.6);
}
.hero-glow {
    position: absolute;
    width: 400px; height: 400px;
    background: var(--gold-primary);
    filter: blur(120px);
    opacity: 0.15;
    top: -150px; right: -100px;
    pointer-events: none;
    border-radius: 50%;
}

.action-split-card {
    background: rgba(18, 20, 26, 0.7);
    backdrop-filter: blur(20px);
    border-radius: 24px;
    padding: 3rem;
    position: relative;
    overflow: hidden;
    transition: all 0.4s ease;
    border: 1px solid rgba(255,255,255,0.05);
    height: 100%;
    display: flex;
    flex-direction: column;
}
.action-split-card:hover {
    background: rgba(25, 28, 36, 0.9);
    border-color: rgba(255,255,255,0.15);
    transform: translateY(-4px);
    box-shadow: 0 25px 50px rgba(0,0,0,0.5);
}
.action-split-card.renew-card:hover { border-color: rgba(251, 191, 36, 0.4); }
.action-split-card.redeem-card:hover { border-color: rgba(16, 185, 129, 0.4); }

.huge-icon-text {
    font-size: 4rem;
    background: -webkit-linear-gradient(45deg, var(--gold-vibrant), var(--gold-light));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    filter: drop-shadow(0 5px 15px rgba(250, 188, 63, 0.4));
    line-height: 1;
}

.input-premium {
    background: rgba(0,0,0,0.5) !important;
    border: 1px solid rgba(255,255,255,0.1) !important;
    color: white !important;
    font-size: 1.15rem !important;
    padding: 1.25rem 1.75rem !important;
    border-radius: 20px 0 0 20px !important;
    transition: all 0.3s ease;
    font-family: 'Courier New', Courier, monospace;
    font-weight: 600;
    letter-spacing: 2px;
}
.input-premium:focus {
    background: rgba(0,0,0,0.8) !important;
}
.btn-premium-search {
    border-radius: 0 20px 20px 0 !important;
    padding: 0 2.5rem !important;
    font-size: 1.15rem !important;
    font-weight: 800 !important;
    letter-spacing: 1px;
    border: none;
    text-transform: uppercase;
}

.watermark-bg {
    position: absolute;
    bottom: -10%;
    right: -5%;
    font-size: 15rem;
    opacity: 0.03;
    pointer-events: none;
    transform: rotate(-15deg);
    transition: transform 0.5s ease;
}
.action-split-card:hover .watermark-bg {
    transform: rotate(0deg) scale(1.1);
    opacity: 0.06;
}

/* Beautiful custom button */
.btn-hero-gold {
    background: linear-gradient(135deg, #F3C356 0%, #D49320 100%);
    color: #000 !important;
    border: none;
    padding: 1.25rem 3rem;
    border-radius: 50px;
    font-size: 1.2rem;
    font-weight: 800;
    letter-spacing: 1px;
    box-shadow: 0 10px 25px rgba(212, 147, 32, 0.4), inset 0 2px 0 rgba(255,255,255,0.3);
    transition: all 0.3s ease;
    text-transform: uppercase;
    display: inline-flex;
    align-items: center;
    gap: 12px;
}
.btn-hero-gold:hover {
    transform: translateY(-3px) scale(1.02);
    box-shadow: 0 15px 35px rgba(212, 147, 32, 0.6), inset 0 2px 0 rgba(255,255,255,0.4);
    background: linear-gradient(135deg, #FAD67B 0%, #E8A222 100%);
}
</style>

<div class="row g-5 mb-5 pt-1 fade-in">
    
    <!-- Hero Banner: NEW PAWN -->
    <div class="col-12">
        <div class="hero-pawn-card">
            <div class="hero-glow"></div>
            <i class="fas fa-gem watermark-bg" style="color: var(--gold-primary);"></i>
            
            <div class="row align-items-center position-relative z-1">
                <div class="col-lg-8 ps-lg-4">
                    <div class="badge bg-gold bg-opacity-10 text-gold border border-gold border-opacity-25 px-3 py-2 rounded-pill mb-4 fw-bold tracking-wider float-animation" style="letter-spacing: 2px;">
                        <i class="fas fa-star me-2"></i>บริการหลัก
                    </div>
                    <h1 class="fw-black text-white mb-3" style="font-size: 3rem; letter-spacing: -1px;">รับจำนำทรัพย์สินใหม่</h1>
                    <p class="text-muted fs-5 mb-5" style="max-width: 600px; line-height: 1.6;">
                        เข้าสู่ระบบเพื่อบันทึกข้อมูลลูกค้าใหม่ ประเมินราคาทรัพย์สิน และออกตั๋วจำนำเข้าระบบอย่างเป็นทางการ 
                    </p>
                    <a href="pawn_add.php" class="btn-hero-gold">
                        <i class="fas fa-file-invoice-dollar fs-4"></i> เริ่มทำรายการออกใบตั๋ว
                    </a>
                </div>
                <div class="col-lg-4 text-center d-none d-lg-block">
                    <i class="fas fa-file-signature huge-icon-text"></i>
                </div>
            </div>
        </div>
    </div>
    
</div>

<div class="row g-5 mb-5 fade-in fade-in-delay-1">
    
    <!-- Renew Search -->
    <div class="col-lg-6">
        <div class="action-split-card renew-card">
            <i class="fas fa-sync-alt watermark-bg text-warning"></i>
            
            <div class="d-flex justify-content-between align-items-start mb-5 position-relative z-1">
                <div>
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <div class="bg-warning bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; border: 1px solid rgba(251, 191, 36, 0.3);">
                            <i class="fas fa-sync-alt text-warning fs-4"></i>
                        </div>
                        <h3 class="fw-bold text-white mb-0">ต่อดอกเบี้ย</h3>
                    </div>
                    <p class="text-muted fs-6 ms-1 mb-0 mt-3">ค้นหาด้วยเลขที่ตั๋วเพื่อบันทึกการชำระดอกเบี้ย</p>
                </div>
            </div>
            
            <div class="mt-auto position-relative z-1">
                <div class="input-group input-group-lg shadow">
                    <span class="input-group-text glass-input text-warning border-end-0 px-4"><i class="fas fa-hashtag"></i></span>
                    <input type="text" id="searchRenewInput" class="form-control glass-input border-start-0 ps-0" placeholder="รหัสตั๋ว เช่น hy000">
                    <button class="btn btn-warning btn-premium-search text-dark" onclick="searchTicket('renew')"><i class="fas fa-arrow-right"></i></button>
                </div>
            </div>
        </div>
    </div>

    <!-- Redeem Search -->
    <div class="col-lg-6">
        <div class="action-split-card redeem-card">
            <i class="fas fa-box-open watermark-bg text-success"></i>
            
            <div class="d-flex justify-content-between align-items-start mb-5 position-relative z-1">
                <div>
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <div class="bg-success bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; border: 1px solid rgba(16, 185, 129, 0.3);">
                            <i class="fas fa-check-double text-success fs-4"></i>
                        </div>
                        <h3 class="fw-bold text-white mb-0">ไถ่ถอนตั๋ว</h3>
                    </div>
                    <p class="text-muted fs-6 ms-1 mb-0 mt-3">ค้นหาด้วยเลขที่ตั๋วเพื่อปิดบัญชีและคืนทรัพย์สิน</p>
                </div>
            </div>
            
            <div class="mt-auto position-relative z-1">
                <div class="input-group input-group-lg shadow">
                    <span class="input-group-text glass-input text-success border-end-0 px-4"><i class="fas fa-hashtag"></i></span>
                    <input type="text" id="searchRedeemInput" class="form-control glass-input border-start-0 ps-0" placeholder="รหัสตั๋ว เช่น hy000">
                    <button class="btn btn-success btn-premium-search text-white" style="background:#10b981;" onclick="searchTicket('redeem')"><i class="fas fa-arrow-right"></i></button>
                </div>
            </div>
        </div>
    </div>

</div>



<script>
function searchTicket(type) {
    let val = '';
    if (type === 'renew') val = document.getElementById('searchRenewInput').value.trim();
    if (type === 'redeem') val = document.getElementById('searchRedeemInput').value.trim();
    
    if (val) {
        window.location.href = 'pawn_transaction.php?id=' + encodeURIComponent(val) + '&action=' + type;
    } else {
        alert('กรุณาระบุเลขที่ตั๋ว');
    }
}
document.getElementById('searchRenewInput').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') searchTicket('renew');
});
document.getElementById('searchRedeemInput').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') searchTicket('redeem');
});
</script>

<?php include '../includes/footer.php'; ?>
