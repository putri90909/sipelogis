<?php
require __DIR__ . '/../config/app.php';
require_role('user');

header('Location: ' . base_url('user/dashboard.php'));
exit;
