<?php
function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
function redirect(string $url = 'index.php'): void {
    header('Location: ' . $url);
    exit;
}

function createLoan(
    mysqli $conn,
    int $idBuku,
    int $idPeminjam,
    ?int $idPetugas,
    string $tanggalJatuhTempo
): void {
    if ($idPetugas <= 0) {
        throw new RuntimeException('Pilih petugas yang melayani.');
    }
    $due = DateTime::createFromFormat('Y-m-d', $tanggalJatuhTempo);
    if (!$due || $due->format('Y-m-d') !== $tanggalJatuhTempo || $tanggalJatuhTempo < date('Y-m-d')) {
        throw new RuntimeException('Tanggal jatuh tempo tidak valid.');
    }
    $conn->begin_transaction();
    try {
        // Kunci stok agar dua peminjam tidak mengambil eksemplar terakhir bersamaan.
        $lock = $conn->prepare('SELECT stok FROM buku WHERE id=? FOR UPDATE');
        $lock->bind_param('i', $idBuku);
        $lock->execute();
        $book = $lock->get_result()->fetch_assoc();
        if (!$book) throw new RuntimeException('Buku tidak ditemukan.');
        if ((int)$book['stok'] < 1) throw new RuntimeException('Stok buku habis.');

        $active = $conn->prepare(
            'SELECT id FROM peminjaman WHERE id_buku=? AND id_peminjam=?
             AND tanggal_kembali IS NULL LIMIT 1'
        );
        $active->bind_param('ii', $idBuku, $idPeminjam);
        $active->execute();
        if ($active->get_result()->fetch_assoc()) {
            throw new RuntimeException('Buku ini masih tercatat dipinjam oleh akun Anda.');
        }

        $borrower = $conn->prepare(
            'SELECT nama, COALESCE(alamat, "") AS alamat, COALESCE(no_hp, "") AS no_hp
             FROM pengguna WHERE id=?'
        );
        $borrower->bind_param('i', $idPeminjam);
        $borrower->execute();
        $borrowerData = $borrower->get_result()->fetch_assoc();
        if (!$borrowerData) throw new RuntimeException('Peminjam tidak ditemukan.');

        $staff = $conn->prepare('SELECT id FROM users WHERE id=?');
        $staff->bind_param('i', $idPetugas);
        $staff->execute();
        if (!$staff->get_result()->fetch_assoc()) throw new RuntimeException('Petugas tidak ditemukan.');

        $insert = $conn->prepare(
            'INSERT INTO peminjaman (
                id_buku, id_peminjam, id_petugas, nama, alamat, no_hp,
                tanggal_pinjam, tanggal_jatuh_tempo, tanggal_kembali
             ) VALUES (?, ?, ?, ?, ?, ?, CURDATE(), ?, NULL)'
        );
        $insert->bind_param(
            'iiissss', $idBuku, $idPeminjam, $idPetugas,
            $borrowerData['nama'], $borrowerData['alamat'],
            $borrowerData['no_hp'], $tanggalJatuhTempo
        );
        $insert->execute();

        $stock = $conn->prepare('UPDATE buku SET stok=stok-1 WHERE id=? AND stok>0');
        $stock->bind_param('i', $idBuku);
        $stock->execute();
        if ($stock->affected_rows !== 1) throw new RuntimeException('Stok buku baru saja habis.');
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

function uploadCover(array $file, string $oldCover = ''): string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return $oldCover;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return $oldCover;

    $tmp = $file['tmp_name'];
    if (($file['size'] ?? 0) > 4 * 1024 * 1024) return $oldCover;

    $mime = mime_content_type($tmp);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) return $oldCover;

    $filename = 'cover_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($tmp, __DIR__ . '/../uploads/' . $filename)) return $oldCover;

    if ($oldCover !== '') {
        $oldPath = __DIR__ . '/../uploads/' . basename($oldCover);
        if (is_file($oldPath)) @unlink($oldPath);
    }
    return $filename;
}