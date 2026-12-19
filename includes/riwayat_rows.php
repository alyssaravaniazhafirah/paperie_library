<?php if (!isset($loans) || !is_array($loans)) $loans = []; ?>
 <tbody id="loan-history-body">
 <?php foreach($loans as $loan): ?>
 <tr class="border-t border-stone-100">
  <td class="p-4"><b><?=e($loan['judul'] ?? 'Buku tidak ditemukan')?></b><br><span class="text-stone-500"><?=e($loan['penulis'] ?? '-')?></span></td>
  <td class="p-4">
   <?php if(isStaff()): ?>
   <button type="button" class="text-left font-semibold text-[#426653] hover:underline" data-open-borrower-detail
    data-borrower-name="<?=e($loan['peminjam'] ?? ($loan['nama'] ?? 'Peminjam'))?>"
    data-borrower-username="<?=e($loan['username_peminjam'] ?? '-')?>"
    data-borrower-address="<?=e(($loan['alamat_akun_peminjam'] ?? '') ?: ($loan['alamat'] ?? ''))?>"
    data-borrower-phone="<?=e(($loan['no_hp_akun_peminjam'] ?? '') ?: ($loan['no_hp'] ?? ''))?>"
    data-borrower-id="<?=e($loan['id_peminjam'])?>"> <?=e($loan['peminjam'] ?? ($loan['nama'] ?? 'Peminjam'))?> <span class="text-xs">↗ Detail</span></button>
   <?php else: ?><?=e($loan['peminjam'] ?? ($loan['nama'] ?? 'Peminjam'))?><?php endif; ?>
  </td>
  <td class="p-4"><?=e($loan['petugas'] ?? '-')?></td>
  <td class="p-4"><?=e(date('d-m-Y', strtotime($loan['tanggal_pinjam'])))?></td>
  <td class="p-4"><?=!empty($loan['tanggal_jatuh_tempo']) ? e(date('d-m-Y', strtotime($loan['tanggal_jatuh_tempo']))) : '-'?></td>
  <td class="p-4">
   <?php if (!empty($loan['tanggal_kembali'])): ?>
    <span class="text-emerald-700"><?=e(date('d-m-Y', strtotime($loan['tanggal_kembali'])))?></span>
   <?php else: ?>
    <span class="text-stone-400">Belum dikembalikan</span>
   <?php endif; ?>
  </td>
  <td class="p-4 font-semibold">
   <?php if (!empty($loan['tanggal_kembali'])): ?>
    <span class="text-emerald-700">Sudah Dikembalikan</span>
   <?php elseif (!empty($loan['tanggal_jatuh_tempo']) && $loan['tanggal_jatuh_tempo'] < date('Y-m-d')): ?>
    <span class="text-red-600">Terlambat</span>
   <?php else: ?>
    <span class="text-amber-700">Sedang Dipinjam</span>
   <?php endif; ?>
  </td>
  <td class="p-4">
   <?php if(empty($loan['tanggal_kembali'])): ?>
   <form method="post" class="min-w-[150px]">
    <input type="hidden" name="id_peminjaman" value="<?=$loan['id']?>">
    <button type="submit" name="return_book" class="btn-primary py-2"
     onclick="return confirm('Konfirmasi bahwa buku ini benar-benar sudah dikembalikan hari ini?')">
     <?=isStaff() ? 'Catat pengembalian' : 'Kembalikan buku'?>
    </button>
   </form>
   <?php else: ?>
   <span class="text-emerald-700 font-semibold">Selesai</span>
   <?php endif; ?>
  </td>
 </tr>
 <?php endforeach; ?>
 </tbody>