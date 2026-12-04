<?php
// ============ LOGOUT ============
// Menghapus seluruh data session, lalu kembali ke beranda.
session_start();
session_destroy();
header('Location: index.php');
exit;
