<?php
// includes/pawn_nav.php
// Get urgent counts for badge
$urgent_count = $pdo->query("SELECT COUNT(*) FROM pawn_tickets WHERE status='Normal' AND (SELECT due_date FROM pawn_transactions WHERE ticket_id=pawn_tickets.id ORDER BY id DESC LIMIT 1) < CURDATE()")->fetchColumn();
$near_count   = $pdo->query("SELECT COUNT(*) FROM pawn_tickets WHERE status='Normal' AND (SELECT due_date FROM pawn_transactions WHERE ticket_id=pawn_tickets.id ORDER BY id DESC LIMIT 1) BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)")->fetchColumn();
$total_urgent = $urgent_count + $near_count;
?>
<nav class="navbar navbar-expand-lg sticky-top" style="background: rgba(9,9,11,0.95) !important; backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); border-bottom: 1px solid rgba(196,140,52,0.2);">
    <div class="container-fluid px-3 px-lg-4">
        <a class="navbar-brand d-flex align-items-center gap-2" href="pawn_system.php">
            <i class="fas fa-hand-holding-usd text-gold"></i>
            <span class="fw-bold tracking-tight text-white" style="font-size:1rem;">
                ระบบจำนำ <span class="text-gold">GOLD</span>
            </span>
        </a>

        <!-- Hamburger: shown on tablet/mobile, hidden on desktop -->
        <button class="navbar-toggler border-0 shadow-none d-flex d-lg-none align-items-center justify-content-center"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#pawnNav"
                aria-controls="pawnNav"
                aria-expanded="false"
                aria-label="เปิดเมนู"
                style="width:44px;height:44px;color:var(--gold-primary);background:rgba(196,140,52,0.1);border-radius:12px;">
            <i class="fas fa-bars fs-5"></i>
        </button>

        <div class="collapse navbar-collapse" id="pawnNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4 gap-lg-1 mt-2 mt-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= ($active_page??'')=='hub'?'active':'' ?>" href="pawn_system.php">
                        <i class="fas fa-th-large me-1 small"></i> หน้าหลัก
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($active_page??'')=='add'?'active':'' ?>" href="pawn_add.php">
                        <i class="fas fa-plus-circle me-1 small"></i> บันทึกตั๋วใหม่
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($active_page??'')=='list'?'active':'' ?>" href="pawn_list.php">
                        <i class="fas fa-list-ul me-1 small"></i> รายการตั๋ว
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($active_page??'')=='history'?'active':'' ?>" href="pawn_history.php">
                        <i class="fas fa-user-clock me-1 small"></i> ประวัติลูกค้า
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= ($active_page??'')=='report'?'active':'' ?>" href="pawn_report.php">
                        <i class="fas fa-chart-bar me-1 small"></i> รายงาน
                    </a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2 mt-2 mt-lg-0 mb-2 mb-lg-0 flex-wrap">
                <?php if ($total_urgent > 0): ?>
                <div class="user-chip px-3 py-1">
                    <i class="fas fa-exclamation-circle text-warning me-1"></i>
                    <span class="small fw-bold">เร่งด่วน: <span class="text-gold"><?= $total_urgent ?></span></span>
                </div>
                <?php endif; ?>
                <a href="../index.php" class="btn btn-sm rounded-pill px-3 border border-secondary border-opacity-50 text-white">
                    <i class="fas fa-home me-1"></i> กลับหน้าแรก
                </a>
            </div>
        </div>
    </div>
</nav>
