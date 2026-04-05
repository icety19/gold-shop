<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id > 0) {
    header("Location: pawn_renewal_detail.php?id=$id");
} else {
    header("Location: pawn_list.php");
}
exit;
?>
