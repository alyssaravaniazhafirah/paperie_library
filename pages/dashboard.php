<?php
$pageTitle = 'Dashboard';
$user = currentUser();
$bookCount = (int)$conn->query('SELECT COUNT(*) AS total FROM buku')->fetch_assoc()['total'];
$activeCount = (int)$conn->query("SELECT COUNT(*) AS total FROM peminjaman WHERE tanggal_kembali IS NULL")->fetch_assoc()['total'];
$staffCount = count(staffUserIds());

if (isStaff()) {
    $firstStat = ['Total Eksemplar', $bookCount];
    $secondStat = ['Pinjaman Aktif', $activeCount];
    $thirdStat = ['Petugas Dikonfigurasi', $staffCount];
} else {
    $stmt = $conn->prepare('SELECT COUNT(*) AS total FROM peminjaman WHERE id_peminjam=?');
    $stmt->bind_param('i', $user['id']);
    $stmt->execute();
    $historyCount = (int)$stmt->get_result()->fetch_assoc()['total'];

    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM peminjaman WHERE id_peminjam=? AND tanggal_kembali IS NULL");
    $stmt->bind_param('i', $user['id']);
    $stmt->execute();
    $myActiveCount = (int)$stmt->get_result()->fetch_assoc()['total'];

    $firstStat = ['Katalog Tersedia', $bookCount];
    $secondStat = ['Pinjaman Aktif Saya', $myActiveCount];
    $thirdStat = ['Riwayat Saya', $historyCount];
}

require __DIR__ . '/../includes/header.php';
?>
<div class="rounded-3xl bg-[#e6e9df] p-8 md:p-12 mb-7">
 <p class="text-xs tracking-[.25em] text-[#8a6e4e]">YOUR KNOWLEDGE SPACE</p>
 <h2 class="text-4xl font-serif mt-3 max-w-xl">Setiap buku membuka jendela dunia.</h2>
 <p class="text-stone-600 mt-3">Lihat katalog, pinjam eksemplar, dan pantau riwayat peminjaman.</p>
 <a href="index.php?page=buku" class="inline-block mt-6 bg-[#243d35] text-white rounded-xl px-5 py-3 text-sm">Buka Katalog →</a>
</div>
<div class="grid sm:grid-cols-3 gap-5">
 <div class="stat-card"><p><?=e($firstStat[0])?></p><strong><?=e($firstStat[1])?></strong></div>
 <div class="stat-card"><p><?=e($secondStat[0])?></p><strong><?=e($secondStat[1])?></strong></div>
 <div class="stat-card"><p><?=e($thirdStat[0])?></p><strong><?=e($thirdStat[1])?></strong></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>