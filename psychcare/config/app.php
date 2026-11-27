<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__.'/database.php';
function e($value){ return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function current_user(){ return $_SESSION['user'] ?? null; }
function require_login(){ if(!current_user()){ header('Location: '.base_url('login.php')); exit; } }
function require_role($roles){ require_login(); $roles=(array)$roles; if(!in_array(current_user()['role'],$roles,true)){ http_response_code(403); exit('Akses ditolak.'); } }
function base_url($path=''){ $base='/psychcare/'; return $base.ltrim($path,'/'); }
function redirect_dashboard(){ $role=current_user()['role']; $map=['admin'=>'admin/dashboard.php','user'=>'user/dashboard.php','counselor'=>'counselor/dashboard.php']; header('Location: '.base_url($map[$role])); exit; }
