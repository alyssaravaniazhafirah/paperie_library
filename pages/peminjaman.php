<?php
$pageTitle = isStaff() ? 'Pengembalian Buku' : 'Riwayat Peminjaman';
$user = currentUser();

if (isset($_POST['borrow_book'])) {
    $idBuku = (int)($_POST['id_buku'] ?? 0);
    $idPeminjam = (int)$user['id'];
    $idPetugas = (int)($_POST['id_petugas'] ?? 0);
    $tanggalJatuhTempo = trim($_POST['tanggal_jatuh_tempo'] ?? '');
    try {
        createLoan($conn, $idBuku, $idPeminjam, $idPetugas, $tanggalJatuhTempo);
        redirect('index.php?page=peminjaman&borrowed=1');
    } catch (Throwable $e) {
        redirect('index.php?page=peminjaman&error=' . urlencode($e->getMessage()));
    }
}

if (isset($_POST['return_book'])) {
    $idPeminjaman = (int)($_POST['id_peminjaman'] ?? 0);

    $conn->begin_transaction();
    try {
        // Peminjam hanya boleh mengembalikan pinjamannya sendiri.
        // Petugas dapat mencatat pengembalian untuk semua peminjam.
        $sql = 'SELECT id_buku FROM peminjaman
                WHERE id=? AND tanggal_kembali IS NULL';
        if (!isStaff()) $sql .= ' AND id_peminjam=?';
        $sql .= ' FOR UPDATE';
        $select = $conn->prepare($sql);
        if (isStaff()) {
            $select->bind_param('i', $idPeminjaman);
        } else {
            $select->bind_param('ii', $idPeminjaman, $user['id']);
        }
        $select->execute();
        $loan = $select->get_result()->fetch_assoc();
        if (!$loan) {
            throw new RuntimeException('Pinjaman aktif tidak ditemukan atau sudah dikembalikan.');
        }

        // Tanggal aktual diambil otomatis dari tanggal server saat tombol ditekan.
        $update = $conn->prepare(
            'UPDATE peminjaman SET tanggal_kembali=CURDATE()
             WHERE id=? AND tanggal_kembali IS NULL'
        );
        $update->bind_param('i', $idPeminjaman);
        $update->execute();
        if ($update->affected_rows !== 1) {
            throw new RuntimeException('Transaksi sudah diproses.');
        }

        $restore = $conn->prepare('UPDATE buku SET stok=stok+1 WHERE id=?');
        $restore->bind_param('i', $loan['id_buku']);
        $restore->execute();
        $conn->commit();
        redirect('index.php?page=peminjaman&returned=1');
    } catch (Throwable $e) {
        $conn->rollback();
        redirect('index.php?page=peminjaman&error=' . urlencode($e->getMessage()));
    }
}

if (isStaff()) {
    $loans = $conn->query(
        'SELECT p.*, b.judul, b.penulis, pengguna.nama AS peminjam, pengguna.username AS username_peminjam,
         pengguna.alamat AS alamat_akun_peminjam, pengguna.no_hp AS no_hp_akun_peminjam,
         staff.nama AS petugas
         FROM peminjaman p
         LEFT JOIN buku b ON b.id=p.id_buku
         LEFT JOIN pengguna ON pengguna.id=p.id_peminjam
         LEFT JOIN users staff ON staff.id=p.id_petugas
         ORDER BY p.id DESC'
    )->fetch_all(MYSQLI_ASSOC);
} else {
    $stmt = $conn->prepare(
        'SELECT p.*, b.judul, b.penulis, pengguna.nama AS peminjam, pengguna.username AS username_peminjam,
         pengguna.alamat AS alamat_akun_peminjam, pengguna.no_hp AS no_hp_akun_peminjam,
         staff.nama AS petugas
         FROM peminjaman p
         LEFT JOIN buku b ON b.id=p.id_buku
         LEFT JOIN pengguna ON pengguna.id=p.id_peminjam
         LEFT JOIN users staff ON staff.id=p.id_petugas
         WHERE p.id_peminjam=?
         ORDER BY p.id DESC'
    );
    $stmt->bind_param('i', $user['id']);
    $stmt->execute();
    $loans = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Endpoint ringan untuk memperbarui isi tabel riwayat tanpa memuat ulang seluruh halaman.
if (isset($_GET['partial']) && $_GET['partial'] === '1') {
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    require __DIR__ . '/../includes/riwayat_rows.php';
    exit;
}

require __DIR__ . '/../includes/header.php';
?>
<?php if(isset($_GET['borrowed'])): ?><div class="notice-success">Buku berhasil dipinjam.</div><?php endif; ?>
<?php if(isset($_GET['returned'])): ?><div class="notice-success">Pengembalian berhasil dicatat.</div><?php endif; ?>
<?php if(isset($_GET['error'])): ?><div class="notice-error"><?=e($_GET['error'])?></div><?php endif; ?>
<div class="bg-white border border-stone-200 rounded-2xl overflow-hidden">
<div class="overflow-x-auto">
<table class="w-full text-sm">
 <thead class="bg-[#e9ece5]"><tr><th class="text-left p-4">Buku</th><th class="text-left p-4">Peminjam</th><th class="text-left p-4">Petugas yang Melayani</th><th class="text-left p-4">Tanggal Pinjam</th><th class="text-left p-4">Jatuh Tempo</th><th class="text-left p-4">Tanggal Pengembalian Aktual</th><th class="text-left p-4">Status</th><th class="text-left p-4">Aksi</th></tr></thead>
 <?php require __DIR__ . '/../includes/riwayat_rows.php'; ?>
</table>
</div>
</div>
<?php if(!$loans): ?><p class="text-stone-500 mt-5">Belum ada riwayat peminjaman.</p><?php endif; ?>
<?php if(isStaff()): ?>
<dialog id="borrower-detail-dialog" class="modal-dialog w-[min(92vw,520px)] rounded-3xl p-0 shadow-2xl backdrop:bg-black/50">
 <div class="p-6 md:p-7">
  <div class="flex items-start justify-between gap-4">
   <div><p class="text-xs tracking-[.2em] text-[#98744f] font-semibold">PROFIL PEMINJAM</p><h2 id="borrower-detail-name" class="text-2xl font-serif mt-2">Detail peminjam</h2><p class="text-sm text-stone-500 mt-1">Data profil peminjam yang terdaftar pada aplikasi.</p></div>
   <button type="button" data-close-borrower-detail class="modal-close" aria-label="Tutup">&times;</button>
  </div>
  <div class="grid sm:grid-cols-2 gap-3 mt-6">
   <div class="rounded-xl bg-[#f5f3ed] p-4"><p class="text-[11px] uppercase tracking-widest text-stone-500">ID Peminjam</p><p id="borrower-detail-id" class="font-semibold mt-1">-</p></div>
   <div class="rounded-xl bg-[#f5f3ed] p-4"><p class="text-[11px] uppercase tracking-widest text-stone-500">Username</p><p id="borrower-detail-username" class="font-semibold mt-1 break-words">-</p></div>
   <div class="rounded-xl bg-[#f5f3ed] p-4 sm:col-span-2"><p class="text-[11px] uppercase tracking-widest text-stone-500">Nomor HP</p><p id="borrower-detail-phone" class="font-semibold mt-1">-</p></div>
   <div class="rounded-xl bg-[#f5f3ed] p-4 sm:col-span-2"><p class="text-[11px] uppercase tracking-widest text-stone-500">Alamat</p><p id="borrower-detail-address" class="font-semibold mt-1 whitespace-pre-line">-</p></div>
  </div>
  <div class="flex justify-end mt-6"><button type="button" data-close-borrower-detail class="btn-secondary">Tutup</button></div>
 </div>
</dialog>
<?php endif; ?>

<script>
(() => {
    const tableBody = document.getElementById('loan-history-body');
    if (!tableBody) return;

    let refreshing = false;
    const refreshHistory = async () => {
        if (refreshing || document.hidden) return;
        refreshing = true;
        try {
            const url = new URL(window.location.href);
            url.searchParams.set('page', 'peminjaman');
            url.searchParams.set('partial', '1');
            url.searchParams.set('_', Date.now().toString());

            const response = await fetch(url.toString(), {
                method: 'GET',
                cache: 'no-store',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!response.ok) return;

            const html = await response.text();
            const parsed = new DOMParser().parseFromString(html, 'text/html');
            const freshBody = parsed.querySelector('#loan-history-body');
            const currentBody = document.getElementById('loan-history-body');
            if (freshBody && currentBody) {
                currentBody.replaceWith(freshBody);
            }
        } catch (error) {
            // Jika koneksi sesaat terputus, polling berikutnya akan mencoba lagi.
        } finally {
            refreshing = false;
        }
    };

    window.setInterval(refreshHistory, 3000);
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>