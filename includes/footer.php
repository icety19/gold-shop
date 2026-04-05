</div> <!-- end container -->

<footer class="footer mt-auto py-4 text-center text-muted border-top" style="border-color: var(--border-color) !important;">
    <div class="container mb-5 mb-md-0"> <!-- Extra bottom margin on mobile so text isn't hidden by nav -->
        <span class="small opacity-50">&copy; <?= date('Y') ?> Gold Shop Management & Pawn System | Luminous Mobile Edition</span>
    </div>
</footer>

<!-- Mobile Bottom Navigation (Appears only on small screens via CSS) -->
<nav class="mobile-bottom-nav">
    <?php $current_page = basename($_SERVER['PHP_SELF']); ?>
    <div class="nav-item">
        <a href="<?= (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '../' : '' ?>index.php" class="nav-link <?= ($current_page == 'index.php') ? 'active' : '' ?>">
            <i class="fas fa-th-large"></i>
            <span>หน้าหลัก</span>
        </a>
    </div>
    <div class="nav-item">
        <a href="<?= (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '' : 'pages/' ?>pawn_system.php" class="nav-link <?= (strpos($current_page, 'pawn_') !== false && $current_page != 'pawn_daily_entry.php') ? 'active' : '' ?>">
            <i class="fas fa-hand-holding-usd"></i>
            <span>งานจำนำ</span>
        </a>
    </div>
    <div class="nav-item">
        <a href="<?= (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '' : 'pages/' ?>daily_finance.php" class="nav-link <?= ($current_page == 'daily_finance.php' || $current_page == 'pawn_daily_entry.php') ? 'active' : '' ?>">
            <i class="fas fa-calculator"></i>
            <span>สรุปยอด</span>
        </a>
    </div>
    <div class="nav-item">
        <a href="<?= (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '' : 'pages/' ?>gold_stock.php" class="nav-link <?= ($current_page == 'gold_stock.php') ? 'active' : '' ?>">
            <i class="fas fa-boxes"></i>
            <span>คลังทอง</span>
        </a>
    </div>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
