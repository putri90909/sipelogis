<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__.'/database.php';
function e($value){ return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function current_user(){ return $_SESSION['user'] ?? null; }
function user_age_category($birthDate){
    if (!$birthDate) { return null; }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate);
    if (!$date || $date->format('Y-m-d') !== $birthDate) { return null; }
    $today = new DateTimeImmutable('today');
    if ($date > $today) { return null; }
    $age = $date->diff($today)->y;
    if ($age < 11) { return null; }
    if ($age <= 17) { return '11–17 tahun'; }
    if ($age <= 24) { return '18–24 tahun'; }
    if ($age <= 34) { return '25–34 tahun'; }
    if ($age <= 44) { return '35–44 tahun'; }
    return '45 tahun ke atas';
}
function require_login(){ if(!current_user()){ header('Location: '.base_url('login.php')); exit; } }
function require_role($roles){ require_login(); $roles=(array)$roles; if(!in_array(current_user()['role'],$roles,true)){ http_response_code(403); exit('Akses ditolak.'); } }
function base_url($path=''){
    static $base = null;
    if ($base === null) {
        $appRoot = realpath(dirname(__DIR__));
        $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
        if ($appRoot === false || $documentRoot === false) {
            throw new RuntimeException('Tidak dapat menentukan lokasi dasar aplikasi.');
        }

        $appRoot = str_replace('\\', '/', $appRoot);
        $documentRoot = rtrim(str_replace('\\', '/', $documentRoot), '/');
        if (strcasecmp($appRoot, $documentRoot) === 0) {
            $relativeRoot = '';
        } elseif (strncasecmp($appRoot, $documentRoot.'/', strlen($documentRoot) + 1) === 0) {
            $relativeRoot = substr($appRoot, strlen($documentRoot));
        } else {
            throw new RuntimeException('Lokasi aplikasi berada di luar document root.');
        }

        $base = rtrim('/'.trim($relativeRoot, '/'), '/').'/';
    }

    return $base.ltrim($path, '/');
}
function official_whatsapp_url(string $message){
    return 'https://api.whatsapp.com/send?phone=6285889285536&text=' . rawurlencode($message);
}
function redirect_dashboard(){ $role=current_user()['role']; $map=['admin'=>'admin/dashboard.php','user'=>'user/dashboard.php','counselor'=>'counselor/dashboard.php']; header('Location: '.base_url($map[$role])); exit; }
