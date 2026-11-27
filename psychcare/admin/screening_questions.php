<?php
require __DIR__.'/../config/app.php'; require_role('admin');
$categories=['Depresi','Kecemasan','Stres']; $error='';$success='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $action=$_POST['action']??'';
 if($action==='add'){
  $cat=$_POST['category']??'';$q=trim($_POST['question_text']??'');$ord=max(1,(int)($_POST['question_order']??21));
  if(!in_array($cat,$categories,true)||$q==='')$error='Kategori dan pertanyaan wajib diisi.';
  else{$s=$pdo->prepare("SELECT COUNT(*) FROM screening_questions WHERE category=? AND is_active=1");$s->execute([$cat]);
   if((int)$s->fetchColumn()>=20)$error='Kategori sudah memiliki 20 soal aktif. Nonaktifkan satu soal terlebih dahulu.';
   else{$s=$pdo->prepare("INSERT INTO screening_questions(category,question_text,question_order,is_active) VALUES(?,?,?,1)");$s->execute([$cat,$q,$ord]);$success='Pertanyaan ditambahkan.';}
  }
 }elseif($action==='edit'){
  $id=(int)($_POST['id']??0);$q=trim($_POST['question_text']??'');$ord=max(1,(int)($_POST['question_order']??1));
  if($q==='')$error='Pertanyaan tidak boleh kosong.';else{$s=$pdo->prepare("UPDATE screening_questions SET question_text=?,question_order=? WHERE id=?");$s->execute([$q,$ord,$id]);$success='Pertanyaan diperbarui.';}
 }elseif($action==='toggle'){
  $id=(int)($_POST['id']??0);$s=$pdo->prepare("SELECT * FROM screening_questions WHERE id=?");$s->execute([$id]);$item=$s->fetch();
  if($item){if(!(int)$item['is_active']){$s=$pdo->prepare("SELECT COUNT(*) FROM screening_questions WHERE category=? AND is_active=1");$s->execute([$item['category']]);if((int)$s->fetchColumn()>=20)$error='Kategori sudah memiliki 20 soal aktif.';}
   if($error===''){$s=$pdo->prepare("UPDATE screening_questions SET is_active=? WHERE id=?");$s->execute([1-(int)$item['is_active'],$id]);$success='Status diperbarui.';}
  }
 }
}
$filter=$_GET['category']??'';if(!in_array($filter,$categories,true))$filter='';
if($filter){$s=$pdo->prepare("SELECT * FROM screening_questions WHERE category=? ORDER BY question_order,id");$s->execute([$filter]);$questions=$s->fetchAll();}
else $questions=$pdo->query("SELECT * FROM screening_questions ORDER BY category,question_order,id")->fetchAll();
$pageTitle='Kelola Soal Screening';require __DIR__.'/../includes/header.php';
?>
<div class="app-layout"><?php require __DIR__.'/../includes/sidebar.php';?><main class="app-main"><div class="page-head"><div><span class="eyebrow">ADMINISTRATOR</span><h1>Kelola soal screening</h1><p>Tambah, edit, dan aktifkan/nonaktifkan pertanyaan.</p></div></div>
<?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?><?php if($success):?><div class="notice"><?=e($success)?></div><?php endif;?>
<section class="panel" style="margin-bottom:24px"><h3>Jumlah soal aktif</h3><?php foreach($categories as $cat):$s=$pdo->prepare("SELECT COUNT(*) FROM screening_questions WHERE category=? AND is_active=1");$s->execute([$cat]);?><p><b><?=e($cat)?>:</b> <?=$s->fetchColumn()?>/20</p><?php endforeach;?><small class="muted">Form screening menggunakan maksimal 20 soal aktif pertama sesuai urutan.</small></section>
<section class="panel" style="margin-bottom:24px"><h3>Tambah pertanyaan</h3><form method="post" class="stack-form"><input type="hidden" name="action" value="add"><label>Kategori</label><select name="category"><?php foreach($categories as $cat):?><option><?=e($cat)?></option><?php endforeach;?></select><label>Pertanyaan</label><textarea name="question_text" rows="3" maxlength="500" required></textarea><label>Urutan</label><input type="number" name="question_order" min="1" value="21"><button class="btn">Tambah pertanyaan</button></form></section>
<section class="panel"><h3>Daftar pertanyaan</h3><form method="get" class="stack-form" style="margin-bottom:20px"><label>Filter kategori</label><select name="category"><option value="">Semua kategori</option><?php foreach($categories as $cat):?><option value="<?=e($cat)?>" <?=$filter===$cat?'selected':''?>><?=e($cat)?></option><?php endforeach;?></select><button class="btn btn-light">Filter</button></form>
<?php foreach($questions as $q):?><div style="border-top:1px solid #f1dce8;padding:16px 0"><form method="post" class="stack-form"><input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?=(int)$q['id']?>"><p><b><?=e($q['category'])?></b> · urutan <?=(int)$q['question_order']?> · <?=((int)$q['is_active']?'Aktif':'Nonaktif')?></p><label>Teks pertanyaan</label><textarea name="question_text" rows="2" maxlength="500" required><?=e($q['question_text'])?></textarea><label>Urutan</label><input type="number" name="question_order" min="1" value="<?=(int)$q['question_order']?>"><button class="btn btn-light">Simpan perubahan</button></form><form method="post" style="margin-top:8px"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?=(int)$q['id']?>"><button class="btn btn-small"><?=((int)$q['is_active']?'Nonaktifkan':'Aktifkan')?></button></form></div><?php endforeach;?></section></main></div><?php require __DIR__.'/../includes/footer.php';?>
