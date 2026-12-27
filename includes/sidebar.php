<?php
$u=current_user();
$role=$u['role']??'user';
$currentPage=basename($_SERVER['SCRIPT_NAME']??'');
$whatsappAdminUrl=$role==='user' ? official_whatsapp_url('Halo Admin PUSPAGA Kota Bekasi, saya ingin berkonsultasi melalui PsychCare') : '';
$menus=['admin'=>[['admin/dashboard.php','grid-2x2','Dashboard'],['admin/users.php?view=responden','users','Responden'],['admin/users.php?view=psikolog','users','Psikolog'],['admin/chat_sessions.php','messages-square','Sesi Curhat'],['counselor/followups.php','calendar-days','Jadwal Lanjutan'],['admin/appointments.php','calendar-days','Kehadiran Psikolog'],['admin/screening_questions.php','list-checks','Instrumen Screening'],['admin/screening_results.php','clipboard-list','Hasil Screening'],['admin/articles.php','book-open','Edukasi'],['admin/settings.php','settings','Pengaturan Layanan']], 'user'=>[['user/dashboard.php','grid-2x2','Dashboard'],['user/chat.php','message-circle','Ruang Curhat'],['whatsapp-admin','whatsapp','Chat Admin WhatsApp'],['user/appointments.php','calendar-days','Jadwal Konsultasi Saya'],['user/education.php','book-open','Edukasi']], 'counselor'=>[['counselor/dashboard.php','grid-2x2','Dashboard'],['counselor/requests.php','messages-square','Permintaan Curhat'],['counselor/followups.php','calendar-days','Jadwal Lanjutan'],['counselor/screening_history.php','history','Riwayat Screening']]];
$icons=[
  'grid-2x2'=>'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
  'users'=>'<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
  'messages-square'=>'<path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z"/>',
  'calendar-days'=>'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18M8 15h.01M12 15h.01M16 15h.01M8 18h.01M12 18h.01"/>',
  'list-checks'=>'<path d="m3 6 2 2 4-4M3 12l2 2 4-4M3 18l2 2 4-4M13 6h8M13 12h8M13 18h8"/>',
  'clipboard-list'=>'<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4.5h6a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1ZM9 11h6M9 15h6"/>',
  'book-open'=>'<path d="M12 7v14M3 18V5a1 1 0 0 1 1-1h3a5 5 0 0 1 5 5 5 5 0 0 1 5-5h3a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-4a4 4 0 0 0-4 2 4 4 0 0 0-4-2H4a1 1 0 0 1-1-1Z"/>',
  'settings'=>'<circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.6a8 8 0 0 1-1.6.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.6-.9l-1.7.6-1.4-2.4 1.4-1.1a7 7 0 0 1 0-1.9l-1.4-1.1 1.4-2.4 1.7.6a8 8 0 0 1 1.6-.9l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.6.9l1.7-.6 1.4 2.4-1.4 1.1a7 7 0 0 1-.1 1.8Z"/>',
  'message-circle'=>'<path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z"/>',
  'whatsapp'=>'<path d="M20.5 3.5a11.8 11.8 0 0 0-18 14.2L1 23l5.5-1.4a11.8 11.8 0 0 0 14-18.1Z"/><path d="M8.5 7.5c-.3-.6-.6-.6-.9-.6h-.7c-.2 0-.6.1-.9.4-.3.4-1.2 1.2-1.2 2.8s1.2 3.3 1.4 3.5c.2.2 2.3 3.7 5.7 5 2.8 1.1 3.4.9 4 .8.6-.1 2-.8 2.3-1.6.3-.8.3-1.5.2-1.6-.1-.2-.3-.3-.7-.5l-2.1-1c-.3-.1-.5-.2-.7.2-.2.3-.8 1-1 1.2-.2.2-.4.2-.7.1-.3-.2-1.3-.5-2.5-1.6-.9-.8-1.6-1.8-1.8-2.1-.2-.3 0-.5.1-.7l.5-.6c.2-.2.2-.4.3-.6.1-.2 0-.4 0-.6l-1-2.2Z"/>',
  'history'=>'<path d="M3 12a9 9 0 1 0 2.6-6.4L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>',
  'logout'=>'<path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>',
];
?>
<aside class="sidebar" id="app-sidebar" aria-label="Navigasi utama">
  <button class="sidebar-toggle" type="button" aria-label="Tutup sidebar" aria-expanded="true" aria-controls="app-sidebar">
    <svg class="sidebar-toggle-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="m15 18-6-6 6-6"/>
    </svg>
  </button>
  <?php
    $profilePhoto = $u['profile_photo'] ?? '';
    if (!is_string($profilePhoto) || !preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/i', $profilePhoto)) {
        $profilePhoto = '';
    }
    $profileUserTag = $role === 'user' ? 'a' : 'div';
    $profileUserAttributes = $role === 'user'
        ? ' href="' . e(base_url('user/profile.php')) . '" class="side-user side-user-link" aria-label="Edit profil ' . e($u['name']) . '" title="Edit profil"'
        : ' class="side-user"';
  ?>
  <<?=$profileUserTag?><?=$profileUserAttributes?>>
    <div class="avatar"><?php if ($profilePhoto): ?><img src="<?=e(base_url('user/profile_photo.php'))?>" alt=""><?php else: ?><?=e(mb_substr($u['name'],0,1))?><?php endif; ?></div>
    <div><b><?=e($u['name'])?></b><small><?=e(ucfirst($role==='user'?'Responden':($role==='counselor'?'Psikolog/Konselor':'Admin')))?></small></div>
  </<?=$profileUserTag?>>
  <?php foreach($menus[$role] as $m):?>
    <?php
      $isExternal=$m[0]==='whatsapp-admin';
      $menuPath=strtok($m[0], '?');
      $menuView=$m[0]!==$menuPath ? parse_url($m[0], PHP_URL_QUERY) : null;
      $isActive=!$isExternal && $currentPage===basename($menuPath);
      if ($isActive && $menuView) {
          parse_str($menuView, $menuQuery);
          $isActive=(($_GET['view'] ?? 'responden')===($menuQuery['view'] ?? null));
      }
    ?>
    <a class="side-link<?= $isActive ? ' active' : '' ?>" href="<?=e($isExternal ? $whatsappAdminUrl : base_url($m[0]))?>"<?= $isActive ? ' aria-current="page"' : '' ?><?= $isExternal ? ' target="_blank" rel="noopener noreferrer" aria-label="Chat Admin WhatsApp, buka di tab baru"' : '' ?> title="<?=e($m[2])?>">
      <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?=$icons[$m[1]]?></svg><span class="side-link-label"><?=e($m[2])?></span>
    </a>
  <?php endforeach;?>
  <a class="side-link logout" href="<?=base_url('logout.php')?>" title="Keluar"><svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?=$icons['logout']?></svg><span class="side-link-label">Keluar</span></a>
</aside>
    