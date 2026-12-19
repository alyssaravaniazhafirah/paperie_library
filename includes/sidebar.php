<?php
$currentPage = $_GET['page'] ?? 'dashboard';
?>
<aside class="md:w-64 bg-[#243d35] text-white px-5 py-6 md:min-h-screen flex flex-col">
  <div>
    <a href="index.php" class="text-2xl font-serif tracking-wide">✦ PAPERIE</a>
    <div class="text-[10px] tracking-[.25em] text-emerald-100 mt-1">LIBRARY MANAGEMENT</div>
    <div class="border-t border-white/15 my-7"></div>
    <p class="text-xs uppercase tracking-widest text-emerald-100/60 mb-3">Menu utama</p>
    <nav class="space-y-2">
      <?php if(isStaff()): ?>
      <a class="sidebar-link <?= $currentPage==='dashboard'?'active':'' ?>" href="index.php">⌂　Dashboard</a>
      <a class="sidebar-link <?= $currentPage==='buku'?'active':'' ?>" href="index.php?page=buku">▤　Data Buku</a>
      <a class="sidebar-link <?= $currentPage==='peminjaman'?'active':'' ?>" href="index.php?page=peminjaman">↩　Pengembalian</a>
      <?php else: ?>
      <a class="sidebar-link <?= $currentPage==='buku'?'active':'' ?>" href="index.php?page=buku">▤　Katalog Buku</a>
      <a class="sidebar-link <?= $currentPage==='peminjaman'?'active':'' ?>" href="index.php?page=peminjaman">▤　Riwayat Saya</a>
      <?php endif; ?>
    </nav>
  </div>

  <div class="mt-auto pt-10">
    <div class="sidebar-account-card">
      <div class="flex items-center gap-3 min-w-0">
        <div class="sidebar-avatar" aria-hidden="true"><?=e(mb_strtoupper(mb_substr(currentUser()['nama'] ?? 'U',0,1)))?></div>
        <div class="min-w-0">
          <p class="text-sm font-semibold truncate"><?=e(currentUser()['nama'] ?? '')?></p>
          <p class="text-[11px] text-emerald-100/65 mt-0.5"><?=isStaff()?'Petugas':'Peminjam'?></p>
        </div>
      </div>
      <div class="border-t border-white/15 my-4"></div>
      <a href="index.php?logout=1" class="sidebar-logout">
        <span class="text-base" aria-hidden="true">↪</span><span>Keluar dari akun</span>
      </a>
    </div>
    <div class="mt-5 text-[10px] tracking-[.2em] text-emerald-100/45">PAPERIE LIBRARY</div>
  </div>
</aside>

<dialog id="logout-dialog" class="modal-dialog w-[min(92vw,420px)] rounded-3xl p-0 shadow-2xl backdrop:bg-black/50">
 <div class="p-6 md:p-7">
  <div class="w-12 h-12 rounded-2xl bg-[#f4eee6] text-[#8a6542] flex items-center justify-center text-2xl">↗</div>
  <h2 class="text-2xl font-serif mt-4">Keluar dari akun?</h2>
  <p class="text-sm text-stone-500 mt-2">Sesi PAPERIE LIBRARY akan diakhiri. Kamu perlu masuk kembali untuk mengakses perpustakaan.</p>
  <div class="flex justify-end gap-3 mt-6"><button type="button" data-close-logout class="btn-secondary">Batal</button><a href="index.php?logout=1" class="btn-primary">Ya, keluar</a></div>
 </div>
</dialog>