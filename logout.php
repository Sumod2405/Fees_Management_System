<?php
/**
 * Logout — Fees Management System
 */
session_start();
session_unset();
session_destroy();
header('Location: login.php');
exit();
?>
