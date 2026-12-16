<?php
require __DIR__ . '/includes/bootstrap.php';
$u = current_user();
redirect($u ? role_home($u['role']) : 'login.php');
