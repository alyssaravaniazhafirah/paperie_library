<?php
$pageTitle = 'Katalog Buku';

if (isset($_POST['save_book'])) {
    requireStaff();
    $id = (int)($_POST['id'] ?? 0);
    $judul = trim($_POST['judul'] ?? '');
    $penulis = trim($_POST['penulis'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $tahun = (int)($_POST['tahun_terbit'] ?? 0);
    $penerbit = trim($_POST['penerbit'] ?? '');
    $isbn = trim($_POST['isbn'] ?? '');
    $stok = max(0, (int)($_POST['stok'] ?? 1));
    $rak = trim($_POST['lokasi_rak'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $cover = uploadCover($_FILES['cover'] ?? [], trim($_POST['old_cover'] ?? ''));

    if ($judul === '' || $penulis === '' || $kategori === '' || $tahun < 1000 || $tahun > 2155) {
        redirect('index.php?page=buku&error=validasi');
    }

    if ($id > 0) {
        $stmt = $conn->prepare(
            'UPDATE buku SET judul=?, penulis=?, kategori=?, tahun_terbit=?, penerbit=?,
             isbn=?, stok=?, lokasi_rak=?, deskripsi=?, cover=? WHERE id=?'
        );
        $stmt->bind_param('sssississsi', $judul, $penulis, $kategori, $tahun, $penerbit, $isbn, $stok, $rak, $deskripsi, $cover, $id);
    } else {
        $idPetugas = (int)currentUser()['id'];
        $stmt = $conn->prepare(
            'INSERT INTO buku (
                judul, penulis, id_petugas, kategori, tahun_terbit, penerbit,
                isbn, stok, lokasi_rak, deskripsi, cover
             ) VALUES (?,?,?,?,?,?,?,?,?,?,?)'
        );
        $stmt->bind_param('ssisississs', $judul, $penulis, $idPetugas, $kategori, $tahun, $penerbit, $isbn, $stok, $rak, $deskripsi, $cover);
    }
    $stmt->execute();
    redirect('index.php?page=buku&saved=1');
}

if (isset($_POST['delete_book'])) {
    requireStaff();
    $id = (int)$_POST['id'];
    $stmt = $conn->prepare('SELECT cover FROM buku WHERE id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    try {
        $del = $conn->prepare('DELETE FROM buku WHERE id=?');
        $del->bind_param('i', $id);
        $del->execute();
    } catch (mysqli_sql_exception $e) {
        redirect('index.php?page=buku&error=dipinjam');
    }

    if (!empty($row['cover'])) {
        $path = __DIR__ . '/../uploads/' . basename($row['cover']);
        if (is_file($path)) @unlink($path);
    }
    redirect('index.php?page=buku&deleted=1');
}

$totalBooks = (int)$conn->query('SELECT COUNT(*) AS total FROM buku')->fetch_assoc()['total'];
$selectedRack = trim($_GET['rak'] ?? '');
$rackResult = $conn->query("SELECT COALESCE(NULLIF(TRIM(lokasi_rak), ''), 'Belum ditempatkan') AS nama_rak, COUNT(*) AS jumlah FROM buku GROUP BY COALESCE(NULLIF(TRIM(lokasi_rak), ''), 'Belum ditempatkan') ORDER BY nama_rak");
$racks = $rackResult->fetch_all(MYSQLI_ASSOC);

if ($selectedRack !== '') {
    if ($selectedRack === 'Belum ditempatkan') {
        $stmt = $conn->prepare("SELECT b.*, (b.stok <= 0) AS sedang_dipinjam FROM buku b WHERE lokasi_rak IS NULL OR TRIM(lokasi_rak)='' ORDER BY b.judul");
        $stmt->execute();
    } else {
        $stmt = $conn->prepare("SELECT b.*, (b.stok <= 0) AS sedang_dipinjam FROM buku b WHERE lokasi_rak=? ORDER BY b.judul");
        $stmt->bind_param('s', $selectedRack);
        $stmt->execute();
    }
    $books = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $books = [];
}
$staffUsers = array_values(array_filter(
    $conn->query('SELECT id, nama FROM users ORDER BY nama')->fetch_all(MYSQLI_ASSOC),
    static fn(array $staff): bool => isStaffUserId((int)$staff['id'])
));
$edit = null;
if (isStaff() && isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM buku WHERE id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc();
}

require __DIR__ . '/../includes/header.php';
?>
<div class="flex flex-wrap justify-between gap-4 items-center mb-6">
 <div><h2 class="text-xl font-semibold">Daftar koleksi</h2><p class="text-sm text-stone-500 mt-1"><?=$totalBooks?> eksemplar terdaftar</p></div>
 <?php if(isStaff()): ?><a href="index.php?page=buku&add=1" class="btn-primary">＋ Tambah Buku</a><?php endif; ?>
</div>
<?php if(isset($_GET['saved'])): ?><div class="notice-success">Data buku berhasil disimpan.</div><?php endif; ?>
<?php if(isset($_GET['deleted'])): ?><div class="notice-success">Data buku berhasil dihapus.</div><?php endif; ?>
<?php if(isset($_GET['error'])): ?><div class="notice-error"><?=e($_GET['error'])?></div><?php endif; ?>
<?php if(isStaff() && (isset($_GET['add']) || $edit)): ?>
<form method="post" enctype="multipart/form-data" class="bg-white border border-stone-200 rounded-2xl p-6 mb-7 grid md:grid-cols-2 gap-4">
<input type="hidden" name="id" value="<?=e($edit['id']??'')?>"><input type="hidden" name="old_cover" value="<?=e($edit['cover']??'')?>">
<h3 class="md:col-span-2 text-xl font-serif"><?= $edit?'Edit data buku':'Tambah buku baru'?></h3>
<?php $fields=['judul'=>'Judul buku','penulis'=>'Penulis / Pengarang','tahun_terbit'=>'Tahun terbit','penerbit'=>'Penerbit','isbn'=>'ISBN','stok'=>'Jumlah stok','lokasi_rak'=>'Lokasi rak'];
foreach($fields as $key=>$label): ?>
<label class="text-sm font-medium"><?=$label?><input name="<?=$key?>" <?=in_array($key,['judul','penulis','tahun_terbit','stok'])?'required':''?> type="<?=in_array($key,['tahun_terbit','stok'])?'number':'text'?>" value="<?=e($edit[$key]??($key==='stok'?'1':''))?>" class="field-input"></label>
<?php endforeach; ?>
<label class="text-sm font-medium">Jenis / Kategori buku
<select name="kategori" required class="field-input"><option value="">Pilih kategori</option><?php foreach(['Novel','Sejarah','Sastra','Fiksi','Nonfiksi','Pendidikan','Fantasi','Romansa','Fiksi Sejarah','Referensi','Komik','Biografi','Lainnya'] as $opt): ?><option value="<?=e($opt)?>" <?=($edit['kategori']??'')===$opt?'selected':''?>><?=e($opt)?></option><?php endforeach; ?></select></label>
<label class="text-sm font-medium">Cover buku (JPG/PNG/WEBP, maks. 4 MB)<input type="file" name="cover" accept=".jpg,.jpeg,.png,.webp" class="mt-2 block w-full text-sm"><?php if(!empty($edit['cover'])): ?><span class="text-xs text-stone-500">Cover saat ini: <?=e($edit['cover'])?></span><?php endif; ?></label>
<label class="md:col-span-2 text-sm font-medium">Deskripsi<textarea name="deskripsi" rows="3" class="field-input"><?=e($edit['deskripsi']??'')?></textarea></label>
<div class="md:col-span-2 flex gap-3"><button name="save_book" class="btn-primary">Simpan Buku</button><a href="index.php?page=buku" class="btn-secondary">Batal</a></div>
</form>
<?php endif; ?>
<?php if ($selectedRack === ''): ?>
<div class="mb-5">
 <h2 class="text-xl font-semibold">Jelajahi berdasarkan rak</h2>
 <p class="text-sm text-stone-500 mt-1">Pilih rak untuk melihat buku yang ditempatkan di sana.</p>
</div>
<div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-5">
 <?php foreach($racks as $rack): ?>
 <a href="index.php?page=buku&rak=<?=urlencode($rack['nama_rak'])?>" class="bg-white border border-stone-200 rounded-2xl p-6 hover:shadow-md hover:border-[#9aaf9f] transition">
  <div class="w-14 h-14 rounded-2xl bg-[#e8eee8] flex items-center justify-center text-3xl mb-4">📚</div>
  <p class="text-xs uppercase tracking-widest text-[#98744f]">PAPERIE LIBRARY</p>
  <h3 class="text-2xl font-serif mt-1">Rak <?=e($rack['nama_rak'])?></h3>
  <p class="text-sm text-stone-500 mt-2"><?=e($rack['jumlah'])?> judul buku</p>
  <span class="inline-block text-sm font-semibold text-[#426653] mt-5">Lihat isi rak →</span>
 </a>
 <?php endforeach; ?>
 <?php if(!$racks): ?><p class="text-stone-500">Belum ada rak atau buku terdaftar.</p><?php endif; ?>
</div>
<?php else: ?>
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
 <div><p class="text-xs uppercase tracking-widest text-[#98744f]">Lokasi koleksi</p><h2 class="text-2xl font-serif mt-1">Rak <?=e($selectedRack)?></h2><p class="text-sm text-stone-500 mt-1"><?=count($books)?> buku pada rak ini</p></div>
 <a href="index.php?page=buku" class="btn-secondary">← Kembali ke daftar rak</a>
</div>
<div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-5">
<?php foreach($books as $b): ?>
<article class="bg-white border border-stone-200 rounded-2xl overflow-hidden flex min-h-48">
 <div class="w-36 h-56 shrink-0 bg-[#e9e6dd] flex items-center justify-center overflow-hidden">
  <?php if(!empty($b['cover']) && is_file(__DIR__.'/../uploads/'.basename($b['cover']))): ?>
  <img src="<?=e('uploads/'.basename($b['cover']))?>" alt="Cover <?=e($b['judul'])?>" class="w-full h-full object-cover">
  <?php else: ?><div class="text-center text-stone-500"><div class="text-4xl">📖</div><span class="text-[10px]">Belum ada cover</span></div><?php endif; ?>
 </div>
 <div class="p-4 min-w-0 flex-1">
  <span class="text-[10px] uppercase tracking-widest text-[#98744f]"><?=e($b['kategori'])?></span>
  <h3 class="font-semibold mt-1 leading-snug"><?=e($b['judul'])?></h3>
  <p class="text-xs text-stone-500 mt-1"><?=e($b['penulis'])?></p>
  <p class="text-xs text-stone-500 mt-1"><?=e($b['penerbit']??'')?><?=!empty($b['penerbit'])?' · ':''?><?=e($b['tahun_terbit'])?></p>
  <p class="text-xs text-stone-500 mt-2">Stok: <?=e($b['stok']??1)?></p>
  <p class="<?= (int)$b['stok'] > 0 ? 'text-emerald-700' : 'text-red-600' ?> text-xs font-semibold mt-2"><?= (int)$b['stok'] > 0 ? 'Tersedia' : 'Stok habis' ?></p>
  <div class="flex flex-wrap gap-3 mt-3 text-xs font-semibold">
   <button type="button" class="text-[#426653]" data-open-book-detail="<?=$b['id']?>"
    data-book-title="<?=e($b['judul'])?>" data-book-author="<?=e($b['penulis'])?>"
    data-book-category="<?=e($b['kategori'])?>" data-book-year="<?=e($b['tahun_terbit'])?>"
    data-book-publisher="<?=e($b['penerbit'])?>" data-book-isbn="<?=e($b['isbn'])?>"
    data-book-stock="<?=e($b['stok'])?>" data-book-rack="<?=e($b['lokasi_rak'])?>"
    data-book-description="<?=e($b['deskripsi'] ?? '')?>"
    data-book-cover="<?=e($b['cover'] ?? '')?>">Lihat katalog</button>
   <?php if(isStaff()): ?>
   <a class="text-[#426653]" href="index.php?page=buku&edit=<?=$b['id']?>">Edit</a>
   <form method="post" data-confirm-submit="Hapus buku ini?"><input type="hidden" name="id" value="<?=$b['id']?>"><button name="delete_book" class="text-red-600">Hapus</button></form>
   <?php elseif((int)$b['stok'] > 0): ?>
   <button type="button" class="text-[#426653]" data-open-borrow="<?=$b['id']?>" data-book-title="<?=e($b['judul'])?>" data-book-author="<?=e($b['penulis'])?>">Pinjam</button>
   <?php endif; ?>
  </div>
 </div>
</article>
<?php endforeach; ?>
<?php if(!$books): ?><p class="text-stone-500">Belum ada buku pada rak ini.</p><?php endif; ?>
</div>
<?php endif; ?>
<dialog id="book-detail-dialog" aria-labelledby="book-detail-title" class="modal-dialog book-detail-dialog w-[min(94vw,820px)] rounded-2xl p-0 shadow-2xl backdrop:bg-black/50">
 <div class="book-detail-content p-5 sm:p-7">
  <div class="flex items-start justify-between gap-4 border-b border-stone-200 pb-4">
   <div><p class="text-xs tracking-[.2em] text-[#98744f]">KATALOG BUKU LENGKAP</p><h2 id="book-detail-title" class="text-2xl font-serif mt-2"></h2></div>
   <button type="button" data-close-book-detail class="text-2xl leading-none text-stone-500 hover:text-stone-900" aria-label="Tutup">&times;</button>
  </div>
  <div class="grid grid-cols-[112px_minmax(0,1fr)] sm:grid-cols-[170px_minmax(0,1fr)] gap-5 sm:gap-7 mt-5 items-start">
   <div class="bg-[#eeeae1] rounded-xl overflow-hidden h-44 sm:h-60 flex items-center justify-center">
    <img id="book-detail-cover" src="" alt="Cover buku" class="w-full h-full object-contain hidden">
    <span id="book-detail-no-cover" class="text-4xl">📖</span>
   </div>
   <div class="grid grid-cols-1 sm:grid-cols-2 content-start gap-x-6 gap-y-3 text-sm sm:text-[15px]">
    <p><b>Penulis:</b> <span id="book-detail-author"></span></p>
    <p><b>Kategori:</b> <span id="book-detail-category"></span></p>
    <p><b>Tahun terbit:</b> <span id="book-detail-year"></span></p>
    <p><b>Penerbit:</b> <span id="book-detail-publisher"></span></p>
    <p><b>ISBN:</b> <span id="book-detail-isbn"></span></p>
    <p><b>Stok:</b> <span id="book-detail-stock"></span></p>
    <p><b>Lokasi rak:</b> <span id="book-detail-rack"></span></p>
   </div>
  </div>
  <section class="book-detail-description mt-5 border-t border-stone-200 pt-4">
   <p class="text-xs font-semibold uppercase tracking-widest text-[#98744f]">Deskripsi</p>
   <p id="book-detail-description" class="text-sm text-stone-600 mt-2 leading-relaxed text-justify"></p>
  </section>
  <div class="book-detail-actions mt-5 border-t border-stone-200 pt-4">
   <?php if(!isStaff()): ?>
   <button type="button" id="book-detail-borrow" class="btn-primary">Pinjam Buku</button>
   <?php endif; ?>
   <button type="button" data-close-book-detail class="btn-secondary book-detail-back">Kembali</button>
  </div>
 </div>
</dialog>

<?php if(!isStaff()): ?>
<dialog id="borrow-dialog" class="modal-dialog w-[min(92vw,520px)] rounded-3xl p-0 shadow-2xl backdrop:bg-black/50">
 <form method="post" action="index.php?page=peminjaman" class="p-6 md:p-7">
  <!-- Penanda aksi dibuat sebagai hidden input agar tetap terkirim saat tombol submit dinonaktifkan oleh JavaScript. -->
  <input type="hidden" name="borrow_book" value="1">
  <div class="flex items-start justify-between gap-4">
   <div><p class="text-xs tracking-[.2em] text-[#98744f] font-semibold">FORM PEMINJAMAN</p><h2 class="text-2xl font-serif mt-2">Konfirmasi pinjam</h2><p class="text-sm text-stone-500 mt-1">Pastikan buku dan petugas yang melayani sudah benar.</p></div>
   <button type="button" data-close-borrow class="modal-close" aria-label="Tutup">&times;</button>
  </div>
  <input type="hidden" name="id_buku" id="borrow-book-id">
  <div class="rounded-2xl bg-[#f5f3ed] p-4 mt-5">
   <p id="borrow-book-title" class="font-semibold"></p><p id="borrow-book-author" class="text-sm text-stone-500 mt-1"></p>
  </div>
  <label class="block text-sm font-medium mt-4">Petugas yang melayani <span class="text-red-600">*</span>
   <select name="id_petugas" required class="field-input mt-1">
    <option value="">Pilih petugas</option>
    <?php foreach($staffUsers as $staff): ?><option value="<?=$staff['id']?>"><?=e($staff['nama'])?></option><?php endforeach; ?>
   </select>
  </label>
  <label class="block text-sm font-medium mt-4">Tanggal jatuh tempo <span class="text-red-600">*</span>
   <input type="date" name="tanggal_jatuh_tempo" required min="<?=e(date('Y-m-d'))?>" value="<?=e(date('Y-m-d', strtotime('+7 days')) )?>" class="field-input mt-1">
  </label>
  <p class="text-xs text-stone-500 mt-2">Tanggal pinjam otomatis dicatat hari ini. Pilih batas pengembalian buku; tanggal pengembalian aktual akan dicatat saat buku dikembalikan.</p>
  <div class="flex justify-end gap-3 mt-6"><button type="button" data-close-borrow class="btn-secondary">Batal</button><button type="submit" class="btn-primary">Konfirmasi pinjam</button></div>
 </form>
</dialog>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>