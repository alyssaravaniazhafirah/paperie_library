USE latihansql;
SELECT
    p.id AS id_peminjaman,
    p.id_buku,
    COALESCE(b.judul, 'Buku tidak ditemukan') AS judul_buku,
    p.id_peminjam,
    COALESCE(pg.nama, p.nama) AS nama_peminjam,
    p.tanggal_pinjam,
    p.tanggal_jatuh_tempo,
    p.tanggal_kembali,
    CASE
        WHEN p.tanggal_kembali IS NOT NULL THEN 'Sudah Dikembalikan'
        WHEN p.tanggal_jatuh_tempo < CURDATE() THEN 'Terlambat'
        ELSE 'Sedang Dipinjam'
    END AS status_peminjaman
FROM peminjaman p
LEFT JOIN buku b ON b.id = p.id_buku
LEFT JOIN pengguna pg ON pg.id = p.id_peminjam
ORDER BY p.id DESC;
