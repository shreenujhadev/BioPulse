<?php
require_once __DIR__ . '/includes/bootstrap.php';
bp_destroy_session();
header('Location: login.php?logged_out=1');
exit;
