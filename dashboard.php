<?php
// dashboard.php - redirects to main dashboard (index.php)
// Login goes to index.php which is the actual main dashboard
require_once 'config/db.php';
header('Location: index.php');
exit;
