<?php
require __DIR__ . '/config/app.php';

if (current_user()) {
    redirect_dashboard();
}

header('Location: ' . base_url('login.php'));
exit;
