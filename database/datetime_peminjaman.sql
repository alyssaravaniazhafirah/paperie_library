-- Ubah kedua tanggal menjadi DATE (tanpa jam).
ALTER TABLE peminjaman
  MODIFY tanggal_pinjam DATE NOT NULL,
  MODIFY tanggal_kembali DATE NULL DEFAULT NULL;
