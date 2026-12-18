<?php
session_start();
require __DIR__.'/config.php';

function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function go($page='dashboard'){ header("Location: index.php?page=".$page); exit; }
function user(){ return $_SESSION['user'] ?? null; }
function need_login(){ if(!user()) go('login'); }
function allow_roles($roles){ need_login(); if(!in_array(user()['role'],$roles,true)){ http_response_code(403); exit('403 - Anda tidak memiliki hak akses untuk halaman ini. <a href="index.php">Kembali</a>'); } }
function flash($msg,$type='success'){ $_SESSION['flash']=['msg'=>$msg,'type'=>$type]; }
function csrf(){ if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function check_csrf(){ if(!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')) exit('Permintaan tidak valid. Silakan kembali dan coba lagi.'); }
$page=$_GET['page']??(user()?'dashboard':'login');

if($page==='login' && $_SERVER['REQUEST_METHOD']==='POST'){
  $q=$pdo->prepare("SELECT * FROM users WHERE username=?"); $q->execute([trim($_POST['username']??'')]); $u=$q->fetch();
  if($u && password_verify($_POST['password']??'', $u['password'])){
    session_regenerate_id(true); $_SESSION['user']=['id'=>$u['id'],'nama'=>$u['nama'],'username'=>$u['username'],'role'=>$u['role']]; go('dashboard');
  } else { $login_error='Username atau password salah.'; }
}
if($page==='logout'){ session_destroy(); header('Location: index.php?page=login'); exit; }

if($page==='menu-save' && $_SERVER['REQUEST_METHOD']==='POST'){
  allow_roles(['Owner','Admin']); check_csrf();
  $id=(int)($_POST['id']??0); $nama=trim($_POST['nama_menu']??''); $kategori=$_POST['kategori']??''; $harga=(int)($_POST['harga']??0); $stok=(int)($_POST['stok']??0);
  if($nama==='' || !in_array($kategori,['Kopi','Non-Kopi','Makanan'],true) || $harga<1 || $stok<0){ flash('Data menu tidak valid.','error'); go('menus'); }
  $gambar=null;
  $gambar_url=trim($_POST['gambar_url']??'');
  if($gambar_url!==''){
    $url_ok=filter_var($gambar_url,FILTER_VALIDATE_URL);
    $scheme=strtolower((string)parse_url($gambar_url,PHP_URL_SCHEME));
    if(!$url_ok || !in_array($scheme,['http','https'],true) || strlen($gambar_url)>255){
      flash('Link gambar harus URL gambar http:// atau https:// yang valid (maksimal 255 karakter).','error'); go('menus'.($id?'&edit='.$id:''));
    }
    $gambar=$gambar_url;
  } elseif(!empty($_FILES['gambar']['name'])){
    $ext=strtolower(pathinfo($_FILES['gambar']['name'],PATHINFO_EXTENSION));
    if(!in_array($ext,['jpg','jpeg','png','webp']) || $_FILES['gambar']['size']>2*1024*1024){ flash('Gambar harus JPG/PNG/WEBP maksimal 2 MB.','error'); go('menus'.($id?'&edit='.$id:'')); }
    if(!is_dir(__DIR__.'/uploads')) mkdir(__DIR__.'/uploads',0775,true);
    $gambar=bin2hex(random_bytes(8)).'.'.$ext;
    if(!move_uploaded_file($_FILES['gambar']['tmp_name'],__DIR__.'/uploads/'.$gambar)){ flash('Gagal mengunggah gambar.','error'); go('menus'.($id?'&edit='.$id:'')); }
  }
  if($id){
    $old=$pdo->prepare("SELECT stok,gambar FROM menus WHERE id=?"); $old->execute([$id]); $prev=$old->fetch();
    if(!$prev){ flash('Menu tidak ditemukan.','error'); go('menus'); }
    $sql="UPDATE menus SET nama_menu=?,kategori=?,harga=?,stok=?".($gambar?",gambar=?":"")." WHERE id=?";
    $args=[$nama,$kategori,$harga,$stok]; if($gambar)$args[]=$gambar; $args[]=$id; $pdo->prepare($sql)->execute($args);
    if($stok!=$prev['stok']){ $pdo->prepare("INSERT INTO stock_logs(menu_id,user_id,perubahan,stok_sebelum,stok_sesudah,keterangan) VALUES(?,?,?,?,?,?)")->execute([$id,user()['id'],$stok-$prev['stok'],$prev['stok'],$stok,'Penyesuaian stok oleh admin']); }
  } else {
    $pdo->prepare("INSERT INTO menus(nama_menu,kategori,harga,stok,gambar) VALUES(?,?,?,?,?)")->execute([$nama,$kategori,$harga,$stok,$gambar]);
  }
  flash('Data menu berhasil disimpan.'); go('menus');
}
if($page==='menu-delete' && $_SERVER['REQUEST_METHOD']==='POST'){
  allow_roles(['Owner','Admin']); check_csrf();
  try{$pdo->prepare("DELETE FROM menus WHERE id=?")->execute([(int)$_POST['id']]); flash('Menu berhasil dihapus.');}
  catch(PDOException $ex){flash('Menu tidak dapat dihapus karena sudah tercatat dalam transaksi.','error');}
  go('menus');
}
if($page==='transaction-save' && $_SERVER['REQUEST_METHOD']==='POST'){
  allow_roles(['Owner','Kasir']); check_csrf();
  $nama=trim($_POST['nama_pelanggan']??''); $ids=$_POST['menu_id']??[]; $qtys=$_POST['jumlah']??[];
  if($nama==='' || count($ids)<1 || count($ids)!==count($qtys)){flash('Nama pelanggan dan minimal satu item wajib diisi.','error');go('cashier');}
  $items=[];
  foreach($ids as $i=>$mid){$mid=(int)$mid;$qty=(int)($qtys[$i]??0); if($mid>0 && $qty>0)$items[$mid]=($items[$mid]??0)+$qty;}
  if(!$items){flash('Item transaksi tidak valid.','error');go('cashier');}
  try{
    $pdo->beginTransaction(); $rows=[]; $total=0;
    $lock=$pdo->prepare("SELECT id,nama_menu,harga,stok FROM menus WHERE id=? FOR UPDATE");
    foreach($items as $mid=>$qty){$lock->execute([$mid]);$m=$lock->fetch();if(!$m)throw new Exception('Menu tidak ditemukan.');if($qty>$m['stok'])throw new Exception('Stok '.$m['nama_menu'].' tidak mencukupi. Tersedia '.$m['stok'].', diminta '.$qty.'.');$sub=$m['harga']*$qty;$total+=$sub;$rows[]=[$m,$qty,$sub];}
    $kode='TRX-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
    $pdo->prepare("INSERT INTO transaksis(kode_transaksi,nama_pelanggan,user_id,total_bayar) VALUES(?,?,?,?)")->execute([$kode,$nama,user()['id'],$total]);
    $tid=(int)$pdo->lastInsertId();
    foreach($rows as [$m,$qty,$sub]){
      $pdo->prepare("INSERT INTO detail_transaksis(transaksi_id,menu_id,harga_satuan,jumlah,subtotal) VALUES(?,?,?,?,?)")->execute([$tid,$m['id'],$m['harga'],$qty,$sub]);
      $pdo->prepare("UPDATE menus SET stok=stok-? WHERE id=?")->execute([$qty,$m['id']]);
      $pdo->prepare("INSERT INTO stock_logs(menu_id,user_id,perubahan,stok_sebelum,stok_sesudah,keterangan) VALUES(?,?,?,?,?,?)")->execute([$m['id'],user()['id'],-$qty,$m['stok'],$m['stok']-$qty,'Penjualan '.$kode]);
    }
    $pdo->commit(); go('receipt&id='.$tid);
  }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();flash($ex->getMessage(),'error');go('cashier');}
}

if($page==='login'){
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login | Kedai Kopi Senja</title><link rel="stylesheet" href="assets/style.css"></head><body class="login-bg"><form class="login-card" method="post"><div class="brand-mark">☕</div><h1>Kedai Kopi Senja</h1><p class="muted">Silakan masuk ke sistem kasir</p><?php if(!empty($login_error)):?><div class="alert error"><?=e($login_error)?></div><?php endif;?><label>Username</label><input name="username" required autofocus><label>Password</label><input type="password" name="password" required><button class="btn primary full">Masuk</button><small>Demo: owner / admin / kasir — password: password</small></form></body></html><?php exit; }

need_login();
$u=user();
$flash=$_SESSION['flash']??null; unset($_SESSION['flash']);
function header_html($title){global $u,$flash;?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#173d69"><title><?=e($title)?> | Kedai Kopi Senja</title><link rel="stylesheet" href="assets/style.css"></head><body>
<header class="site-header">
  <div class="nav-inner">
    <a class="brand" href="index.php" aria-label="Kedai Kopi Senja - Dashboard">
      <img src="assets/logo.svg" alt="Logo Kedai Kopi Senja">
      <span class="brand-name"><b>Kedai Kopi Senja</b><small>SISTEM KASIR</small></span>
    </a>
    <button class="nav-toggle" id="nav-toggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="main-nav"><span></span><span></span><span></span></button>
    <nav class="main-nav" id="main-nav">
      <a class="<?=($title==='Dashboard'?'active':'')?>" href="index.php">Dashboard</a>
      <?php if(in_array($u['role'],['Owner','Admin'])):?><a class="<?=($title==='Manajemen Menu'?'active':'')?>" href="index.php?page=menus">Manajemen Menu</a><?php endif;?>
      <?php if(in_array($u['role'],['Owner','Kasir'])):?><a class="<?=($title==='Transaksi Kasir'?'active':'')?>" href="index.php?page=cashier">Transaksi Kasir</a><?php endif;?>
      <a class="<?=($title==='Riwayat Transaksi'?'active':'')?>" href="index.php?page=history">Riwayat Transaksi</a>
      <?php if($u['role']==='Owner'):?><a class="<?=($title==='Laporan Penjualan'?'active':'')?>" href="index.php?page=reports">Laporan</a><a class="<?=($title==='Manajemen Pengguna'?'active':'')?>" href="index.php?page=users">Pengguna</a><?php endif;?>
    </nav>
    <div class="nav-account"><span class="account-name"><?=e($u['nama'])?></span><span class="account-role"><?=e($u['role'])?></span><a href="index.php?page=logout">Keluar</a></div>
  </div>
</header>
<main class="main">
  <header class="topbar"><div><span class="muted">Sistem Informasi Kasir</span><h2><?=e($title)?></h2></div><div class="user-chip"><?=e($u['nama'])?> · <?=e($u['role'])?></div></header>
  <?php if($flash):?><div class="alert <?=e($flash['type'])?>"><?=e($flash['msg'])?></div><?php endif;?>
<?php }
function footer_html(){?></main><script src="assets/app.js"></script></body></html><?php }

if($page==='dashboard'){
  $count=(int)$pdo->query("SELECT COUNT(*) FROM menus")->fetchColumn();$today=(int)$pdo->query("SELECT COALESCE(SUM(total_bayar),0) FROM transaksis WHERE DATE(tanggal_transaksi)=CURDATE()")->fetchColumn();$trx=(int)$pdo->query("SELECT COUNT(*) FROM transaksis WHERE DATE(tanggal_transaksi)=CURDATE()")->fetchColumn();$low=(int)$pdo->query("SELECT COUNT(*) FROM menus WHERE stok<=5")->fetchColumn();
  header_html('Dashboard');?><section class="welcome"><div><span class="eyebrow">SELAMAT DATANG</span><h1>Halo, <?=e($u['nama'])?> 👋</h1><p>Kelola operasional Kedai Kopi Senja dengan mudah.</p></div><div class="cup">☕</div></section><div class="stats"><article><span>Total Menu</span><strong><?=$count?></strong><small>Menu terdaftar</small></article><article><span>Transaksi Hari Ini</span><strong><?=$trx?></strong><small>Nota tersimpan</small></article><article><span>Penjualan Hari Ini</span><strong>Rp <?=number_format($today,0,',','.')?></strong><small>Total omzet hari ini</small></article><article><span>Stok Menipis</span><strong><?=$low?></strong><small>Menu dengan stok ≤ 5</small></article></div><section class="panel"><h3>Aktivitas Terbaru</h3><?php $recent=$pdo->query("SELECT t.*,u.nama kasir FROM transaksis t JOIN users u ON u.id=t.user_id ORDER BY t.id DESC LIMIT 5")->fetchAll();?><div class="table-wrap"><table><tr><th>Kode</th><th>Pelanggan</th><th>Kasir</th><th>Total</th><th>Tanggal</th><th></th></tr><?php foreach($recent as $r):?><tr><td><?=e($r['kode_transaksi'])?></td><td><?=e($r['nama_pelanggan'])?></td><td><?=e($r['kasir'])?></td><td>Rp <?=number_format($r['total_bayar'],0,',','.')?></td><td><?=e($r['tanggal_transaksi'])?></td><td><a class="link" href="index.php?page=receipt&id=<?=$r['id']?>">Detail</a></td></tr><?php endforeach;?></table><?php if(!$recent):?><p class="muted">Belum ada transaksi.</p><?php endif;?></div></section><?php footer_html();exit;
}
if($page==='menus'){
  allow_roles(['Owner','Admin']);$edit=null;if(isset($_GET['edit'])){$s=$pdo->prepare("SELECT * FROM menus WHERE id=?");$s->execute([(int)$_GET['edit']]);$edit=$s->fetch();}
  $menus=$pdo->query("SELECT * FROM menus ORDER BY kategori,nama_menu")->fetchAll();header_html('Manajemen Menu');?><div class="two-col"><section class="panel"><h3><?=$edit?'Edit Menu':'Tambah Menu Baru'?></h3><form method="post" action="index.php?page=menu-save" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="id" value="<?=e($edit['id']??'')?>"><label>Nama Menu</label><input name="nama_menu" required value="<?=e($edit['nama_menu']??'')?>"><label>Kategori</label><select name="kategori" required><?php foreach(['Kopi','Non-Kopi','Makanan'] as $c):?><option <?=$c===($edit['kategori']??'Kopi')?'selected':''?>><?=$c?></option><?php endforeach;?></select><div class="form-row"><div><label>Harga (Rp)</label><input type="number" name="harga" min="1" required value="<?=e($edit['harga']??'')?>"></div><div><label>Stok</label><input type="number" name="stok" min="0" required value="<?=e($edit['stok']??'')?>"></div></div><label>Link Gambar (URL)</label><input type="url" name="gambar_url" placeholder="https://contoh.com/foto-menu.jpg" value="<?=!empty($edit['gambar']) && preg_match('~^https?://~i',$edit['gambar'])?e($edit['gambar']):''?>"><small>Tempel link gambar langsung dari internet (harus diawali http:// atau https://).</small><label>Atau Upload Gambar dari Komputer</label><input type="file" name="gambar" accept=".jpg,.jpeg,.png,.webp"><small>Format JPG/PNG/WEBP, maksimal 2 MB. Jika link dan file diisi, link akan digunakan.</small><?php if(!empty($edit['gambar']) && !preg_match('~^https?://~i',$edit['gambar'])):?><small>Gambar saat ini tersimpan di folder uploads.</small><?php endif;?><button class="btn primary full">Simpan Menu</button><?php if($edit):?><a class="btn light full" href="index.php?page=menus">Batal Edit</a><?php endif;?></form></section><section class="panel"><div class="panel-heading"><h3>Daftar Menu</h3><span class="pill"><?=count($menus)?> menu</span></div><div class="table-wrap"><table><tr><th>Menu</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr><?php foreach($menus as $m):?><tr><td><div class="menu-cell"><?php if(!empty($m['gambar']) && preg_match('~^https?://~i',$m['gambar'])):?><img src="<?=e($m['gambar'])?>" alt="<?=e($m['nama_menu'])?>" onerror="this.style.display='none'"><?php elseif($m['gambar'] && file_exists(__DIR__.'/uploads/'.$m['gambar'])):?><img src="uploads/<?=e($m['gambar'])?>" alt="<?=e($m['nama_menu'])?>"><?php else:?><span class="thumb">☕</span><?php endif;?><b><?=e($m['nama_menu'])?></b></div></td><td><?=e($m['kategori'])?></td><td>Rp <?=number_format($m['harga'],0,',','.')?></td><td><span class="<?=$m['stok']<=5?'low-stock':''?>"><?=$m['stok']?></span></td><td><a class="link" href="index.php?page=menus&edit=<?=$m['id']?>">Edit</a><form class="inline" method="post" action="index.php?page=menu-delete" onsubmit="return confirm('Hapus menu ini?')"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="id" value="<?=$m['id']?>"><button class="link danger">Hapus</button></form></td></tr><?php endforeach;?></table></div></section></div><?php footer_html();exit;
}
if($page==='cashier'){
  allow_roles(['Owner','Kasir']);
  $menus=$pdo->query("SELECT * FROM menus WHERE stok>0 ORDER BY nama_menu")->fetchAll();
  header_html('Transaksi Kasir');
  $photoCoffee='https://wrapperscafe.com/assets/images/flat.webp';
  $photoIced='https://images.presentationgo.com/2025/06/iced-coffee-metal-straw.jpg';
  $photoMatcha='https://image.pobo.cz/images/k6o6tm5xcf9p/8888osswwq3qzzckn7r4-md.jpeg';
  $photoFood='https://i.fbcd.co/products/resized/resized-750-500/c-1000-designbundle-italian-panini-07-07-9524780c48fd1a9f24231a028a0a5788b0d5f190f3c91fbe612d34c429ab1237.jpg';
  $photoCake='https://snapcalorie-webflow-website.s3.us-east-2.amazonaws.com/media/food_pics_v2/medium/small_slice_of_chocolate_cake.jpg';
  ?>
  <div class="pos-page">
    <section class="pos-catalog">
      <div class="pos-toolbar">
        <div><h3>Pilih Menu</h3><p class="muted">Pilih produk untuk memasukkan ke pesanan.</p></div>
        <span class="pill">Kasir: <?=e($u['nama'])?></span>
      </div>
      <div class="pos-filters">
        <input type="search" id="menu-search" placeholder="Cari nama menu..." aria-label="Cari menu">
        <div class="category-tabs">
          <button type="button" class="category-tab active" data-category="Semua">Semua</button>
          <button type="button" class="category-tab" data-category="Kopi">Kopi</button>
          <button type="button" class="category-tab" data-category="Non-Kopi">Non-Kopi</button>
          <button type="button" class="category-tab" data-category="Makanan">Makanan</button>
        </div>
      </div>
      <div class="pos-products" id="pos-products">
        <?php foreach($menus as $m):
          $nameLower=strtolower($m['nama_menu']);
          if(!empty($m['gambar'])) $photo=preg_match('~^https?://~i',$m['gambar']) ? $m['gambar'] : 'uploads/'.rawurlencode($m['gambar']);
          elseif($m['kategori']==='Non-Kopi') $photo=$photoMatcha;
          elseif($m['kategori']==='Makanan') $photo=(strpos($nameLower,'cake')!==false || strpos($nameLower,'kue')!==false) ? $photoCake : $photoFood;
          else $photo=(strpos($nameLower,'ice')!==false || strpos($nameLower,'es ')!==false || strpos($nameLower,'iced')!==false) ? $photoIced : $photoCoffee;
        ?>
        <button type="button" class="pos-product" data-id="<?=$m['id']?>" data-name="<?=e($m['nama_menu'])?>" data-price="<?=$m['harga']?>" data-stock="<?=$m['stok']?>" data-category="<?=e($m['kategori'])?>" data-search="<?=e(strtolower($m['nama_menu']))?>">
          <img src="<?=e($photo)?>" alt="<?=e($m['nama_menu'])?>" loading="lazy" onerror="this.onerror=null;this.src='assets/no-image.svg'">
          <span class="pos-product-info"><b><?=e($m['nama_menu'])?></b><strong>Rp <?=number_format($m['harga'],0,',','.')?></strong><small>Stok: <?=$m['stok']?></small></span>
        </button>
        <?php endforeach;?>
        <?php if(!$menus):?><p class="muted">Belum ada menu dengan stok tersedia. Tambahkan menu terlebih dahulu.</p><?php endif;?>
      </div>
      <p class="pos-empty" id="pos-empty" hidden>Menu tidak ditemukan.</p>
    </section>
    <aside class="pos-cart">
      <div class="pos-cart-heading"><div><h3>Pesanan</h3><p class="muted">Daftar item yang dipilih</p></div><span class="cart-count" id="cart-count">0 item</span></div>
      <form method="post" action="index.php?page=transaction-save" id="pos-cart-form">
        <input type="hidden" name="csrf" value="<?=csrf()?>">
        <label for="customer-name">Nama Pelanggan</label>
        <input id="customer-name" name="nama_pelanggan" placeholder="Nama pelanggan" required>
        <div class="cart-items" id="pos-cart-items"><div class="cart-placeholder">Belum ada item.<br>Pilih menu di sebelah kiri.</div></div>
        <div class="pos-cart-bottom">
          <div class="pos-total"><span>Total Pembayaran</span><strong id="pos-grand-total">Rp 0</strong></div>
          <button class="btn primary full pos-submit" type="submit" id="pos-submit" disabled>Simpan Transaksi</button>
          <small class="pos-note">Stok akan divalidasi kembali sebelum transaksi disimpan.</small>
        </div>
      </form>
    </aside>
  </div>
  <script>
  (function(){
    const cart = new Map();
    const fmt = n => 'Rp ' + Number(n||0).toLocaleString('id-ID');
    const itemsEl = document.getElementById('pos-cart-items');
    const totalEl = document.getElementById('pos-grand-total');
    const countEl = document.getElementById('cart-count');
    const submitEl = document.getElementById('pos-submit');
    const searchEl = document.getElementById('menu-search');
    let category = 'Semua';

    function renderCart(){
      itemsEl.innerHTML = '';
      let total=0, count=0;
      cart.forEach((item,id)=>{
        total += item.price*item.qty; count += item.qty;
        const row=document.createElement('div'); row.className='pos-cart-row';
        row.innerHTML = '<div class="pos-cart-item-name"></div><div class="pos-cart-item-price"></div><div class="pos-qty-control"><button type="button" data-action="minus" aria-label="Kurangi">−</button><span></span><button type="button" data-action="plus" aria-label="Tambah">+</button><button type="button" class="pos-remove" data-action="remove" aria-label="Hapus item">×</button></div><input type="hidden" name="menu_id[]" value="'+id+'"><input type="hidden" name="jumlah[]" value="'+item.qty+'">';
        row.querySelector('.pos-cart-item-name').textContent=item.name;
        row.querySelector('.pos-cart-item-price').textContent=fmt(item.price*item.qty);
        row.querySelector('.pos-qty-control span').textContent=item.qty;
        row.querySelector('[data-action="minus"]').disabled=item.qty<=1;
        row.querySelector('[data-action="plus"]').disabled=item.qty>=item.stock;
        row.querySelector('[data-action="minus"]').addEventListener('click',()=>{item.qty--;if(item.qty<1)cart.delete(id);renderCart();});
        row.querySelector('[data-action="plus"]').addEventListener('click',()=>{if(item.qty<item.stock)item.qty++;renderCart();});
        row.querySelector('[data-action="remove"]').addEventListener('click',()=>{cart.delete(id);renderCart();});
        itemsEl.appendChild(row);
      });
      if(!cart.size) itemsEl.innerHTML='<div class="cart-placeholder">Belum ada item.<br>Pilih menu di sebelah kiri.</div>';
      totalEl.textContent=fmt(total);
      countEl.textContent=count+' item';
      submitEl.disabled=!cart.size;
    }
    function filterProducts(){
      const q=searchEl.value.toLowerCase().trim(); let visible=0;
      document.querySelectorAll('.pos-product').forEach(card=>{
        const okCat=category==='Semua'||card.dataset.category===category;
        const okText=card.dataset.search.includes(q);
        card.hidden=!(okCat&&okText); if(!card.hidden)visible++;
      });
      document.getElementById('pos-empty').hidden=visible>0;
    }
    document.querySelectorAll('.category-tab').forEach(btn=>btn.addEventListener('click',()=>{
      category=btn.dataset.category;
      document.querySelectorAll('.category-tab').forEach(b=>b.classList.toggle('active',b===btn));
      filterProducts();
    }));
    searchEl.addEventListener('input',filterProducts);
    document.querySelectorAll('.pos-product').forEach(card=>card.addEventListener('click',()=>{
      const id=card.dataset.id;
      if(!cart.has(id))cart.set(id,{name:card.dataset.name,price:Number(card.dataset.price),stock:Number(card.dataset.stock),qty:0});
      const item=cart.get(id); if(item.qty<item.stock)item.qty++;
      renderCart();
    }));
    document.getElementById('pos-cart-form').addEventListener('submit',e=>{
      if(!cart.size){e.preventDefault();alert('Pilih minimal satu menu.');}
    });
    renderCart();
  })();
  </script>
  <?php footer_html();exit;
}
if($page==='history'){
  $rows=$pdo->query("SELECT t.*,u.nama kasir FROM transaksis t JOIN users u ON u.id=t.user_id ORDER BY t.tanggal_transaksi DESC")->fetchAll();header_html('Riwayat Transaksi');?><section class="panel"><h3>Semua Transaksi</h3><div class="table-wrap"><table><tr><th>Kode Transaksi</th><th>Pelanggan</th><th>Kasir</th><th>Total Bayar</th><th>Tanggal</th><th>Detail</th></tr><?php foreach($rows as $r):?><tr><td><b><?=e($r['kode_transaksi'])?></b></td><td><?=e($r['nama_pelanggan'])?></td><td><?=e($r['kasir'])?></td><td>Rp <?=number_format($r['total_bayar'],0,',','.')?></td><td><?=e($r['tanggal_transaksi'])?></td><td><a class="link" href="index.php?page=receipt&id=<?=$r['id']?>">Lihat Detail</a></td></tr><?php endforeach;?></table><?php if(!$rows):?><p class="muted">Belum ada riwayat transaksi.</p><?php endif;?></div></section><?php footer_html();exit;
}
if($page==='receipt'){
  $s=$pdo->prepare("SELECT t.*,u.nama kasir FROM transaksis t JOIN users u ON u.id=t.user_id WHERE t.id=?");$s->execute([(int)($_GET['id']??0)]);$t=$s->fetch();if(!$t){flash('Nota tidak ditemukan.','error');go('history');}$d=$pdo->prepare("SELECT dt.*,m.nama_menu FROM detail_transaksis dt JOIN menus m ON m.id=dt.menu_id WHERE dt.transaksi_id=?");$d->execute([$t['id']]);$details=$d->fetchAll();header_html('Detail Nota');?><div class="receipt-actions"><a class="btn light" href="index.php?page=history">← Kembali</a><button class="btn primary" onclick="window.print()">Cetak Struk</button></div><section class="receipt"><div class="receipt-head"><div class="brand-mark">☕</div><h2>KEDAI KOPI SENJA</h2><p>Terima kasih telah berkunjung</p></div><hr><div class="receipt-meta"><span>Kode</span><b><?=e($t['kode_transaksi'])?></b><span>Pelanggan</span><b><?=e($t['nama_pelanggan'])?></b><span>Kasir</span><b><?=e($t['kasir'])?></b><span>Tanggal</span><b><?=e($t['tanggal_transaksi'])?></b></div><hr><table><tr><th>Item</th><th>Qty</th><th>Subtotal</th></tr><?php foreach($details as $it):?><tr><td><?=e($it['nama_menu'])?><small>Rp <?=number_format($it['harga_satuan'],0,',','.')?> / item</small></td><td><?=$it['jumlah']?></td><td>Rp <?=number_format($it['subtotal'],0,',','.')?></td></tr><?php endforeach;?></table><hr><div class="receipt-total"><span>TOTAL</span><b>Rp <?=number_format($t['total_bayar'],0,',','.')?></b></div><p class="receipt-thanks">Semoga harimu sehangat kopi kami ☕</p></section><?php footer_html();exit;
}
if($page==='reports'){
  allow_roles(['Owner']);$from=$_GET['from']??date('Y-m-01');$to=$_GET['to']??date('Y-m-d');$q=$pdo->prepare("SELECT COUNT(*) jumlah_nota,COALESCE(SUM(total_bayar),0) omzet FROM transaksis WHERE DATE(tanggal_transaksi) BETWEEN ? AND ?");$q->execute([$from,$to]);$sum=$q->fetch();$q=$pdo->prepare("SELECT DATE(tanggal_transaksi) tanggal,COUNT(*) nota,SUM(total_bayar) omzet FROM transaksis WHERE DATE(tanggal_transaksi) BETWEEN ? AND ? GROUP BY DATE(tanggal_transaksi) ORDER BY tanggal DESC");$q->execute([$from,$to]);$daily=$q->fetchAll();header_html('Laporan Penjualan');?><section class="panel"><form class="filter" method="get"><input type="hidden" name="page" value="reports"><div><label>Dari tanggal</label><input type="date" name="from" value="<?=e($from)?>"></div><div><label>Sampai tanggal</label><input type="date" name="to" value="<?=e($to)?>"></div><button class="btn primary">Tampilkan</button></form><div class="stats report-stats"><article><span>Total Nota</span><strong><?=$sum['jumlah_nota']?></strong></article><article><span>Total Omzet</span><strong>Rp <?=number_format($sum['omzet'],0,',','.')?></strong></article></div><h3>Rekap Harian</h3><div class="table-wrap"><table><tr><th>Tanggal</th><th>Jumlah Nota</th><th>Omzet</th></tr><?php foreach($daily as $r):?><tr><td><?=e($r['tanggal'])?></td><td><?=$r['nota']?></td><td>Rp <?=number_format($r['omzet'],0,',','.')?></td></tr><?php endforeach;?></table><?php if(!$daily):?><p class="muted">Tidak ada transaksi pada rentang tanggal ini.</p><?php endif;?></div></section><?php footer_html();exit;
}
if($page==='users'){
  allow_roles(['Owner']);
  if($_SERVER['REQUEST_METHOD']==='POST'){check_csrf();$nama=trim($_POST['nama']??'');$username=trim($_POST['username']??'');$password=$_POST['password']??'';$role=$_POST['role']??'';if($nama===''||$username===''||strlen($password)<6||!in_array($role,['Owner','Admin','Kasir'],true)){flash('Lengkapi data. Password minimal 6 karakter.','error');go('users');}try{$pdo->prepare("INSERT INTO users(nama,username,password,role) VALUES(?,?,?,?)")->execute([$nama,$username,password_hash($password,PASSWORD_DEFAULT),$role]);flash('Pengguna berhasil ditambahkan.');}catch(PDOException $ex){flash('Username sudah digunakan.','error');}go('users');}
  $users=$pdo->query("SELECT id,nama,username,role,created_at FROM users ORDER BY id")->fetchAll();header_html('Manajemen Pengguna');?><div class="two-col"><section class="panel"><h3>Tambah Pengguna</h3><form method="post"><input type="hidden" name="csrf" value="<?=csrf()?>"><label>Nama</label><input name="nama" required><label>Username</label><input name="username" required><label>Password (min. 6 karakter)</label><input type="password" name="password" minlength="6" required><label>Role</label><select name="role"><option>Kasir</option><option>Admin</option><option>Owner</option></select><button class="btn primary full">Tambah Pengguna</button></form></section><section class="panel"><h3>Daftar Pengguna</h3><div class="table-wrap"><table><tr><th>Nama</th><th>Username</th><th>Role</th></tr><?php foreach($users as $a):?><tr><td><?=e($a['nama'])?></td><td><?=e($a['username'])?></td><td><span class="pill"><?=e($a['role'])?></span></td></tr><?php endforeach;?></table></div></section></div><?php footer_html();exit;
}
header_html('Halaman Tidak Ditemukan');?><section class="panel">Halaman tidak ditemukan. <a href="index.php">Kembali ke dashboard</a></section><?php footer_html();
