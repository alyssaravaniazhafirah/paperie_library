<?php
require __DIR__ . '/../koneksipaperielibrary.php';

function tableExists(mysqli $conn, string $table): bool {
    $safe = $conn->real_escape_string($table);
    return $conn->query("SHOW TABLES LIKE '{$safe}'")->num_rows > 0;
}

function columnExists(mysqli $conn, string $table, string $column): bool {
    $safeTable = $conn->real_escape_string($table);
    $safeColumn = $conn->real_escape_string($column);
    return $conn->query("SHOW COLUMNS FROM `{$safeTable}` LIKE '{$safeColumn}'")->num_rows > 0;
}

function indexExists(mysqli $conn, string $table, string $index): bool {
    $safeTable = $conn->real_escape_string($table);
    $safeIndex = $conn->real_escape_string($index);
    return $conn->query("SHOW INDEX FROM `{$safeTable}` WHERE Key_name='{$safeIndex}'")->num_rows > 0;
}

function constraintExists(mysqli $conn, string $table, string $constraint): bool {
    $safeTable = $conn->real_escape_string($table);
    $safeConstraint = $conn->real_escape_string($constraint);
    $row = $conn->query("SHOW CREATE TABLE `{$safeTable}`")->fetch_assoc();
    return str_contains(
        (string)($row['Create Table'] ?? ''),
        "CONSTRAINT `{$safeConstraint}`"
    );
}

function columnType(mysqli $conn, string $table, string $column): string {
    $safeTable = $conn->real_escape_string($table);
    $safeColumn = $conn->real_escape_string($column);
    $row = $conn->query("SHOW COLUMNS FROM `{$safeTable}` LIKE '{$safeColumn}'")->fetch_assoc();
    return strtolower((string)($row['Type'] ?? ''));
}

if (!columnExists($conn, 'users', 'created_at')) {
    if (columnExists($conn, 'users', 'update')) {
        $conn->query('UPDATE users SET `update`=CURRENT_TIMESTAMP WHERE `update` IS NULL');
        $conn->query(
            'ALTER TABLE users CHANGE COLUMN `update` created_at
             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP'
        );
    } else {
        $conn->query(
            'ALTER TABLE users ADD COLUMN created_at
             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP'
        );
    }
}

if (!columnExists($conn, 'users', 'kode')) {
    $conn->query('ALTER TABLE users ADD COLUMN kode VARCHAR(50) NULL');
}

$conn->query(
    'ALTER TABLE users
     MODIFY id INT NOT NULL AUTO_INCREMENT,
     MODIFY nama VARCHAR(100) NULL,
     MODIFY username VARCHAR(50) NULL,
     MODIFY email VARCHAR(100) NULL,
     MODIFY password VARCHAR(255) NULL'
);

if (!indexExists($conn, 'users', 'users_username_unique')) {
    $conn->query('ALTER TABLE users ADD UNIQUE KEY users_username_unique (username)');
}
if (!indexExists($conn, 'users', 'users_email_unique')) {
    $conn->query('ALTER TABLE users ADD UNIQUE KEY users_email_unique (email)');
}

if (tableExists($conn, 'peminjam') && !tableExists($conn, 'pengguna')) {
    $conn->query('RENAME TABLE peminjam TO pengguna');
}

if (!tableExists($conn, 'pengguna')) {
    $conn->query(
        'CREATE TABLE pengguna (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(100) NOT NULL,
            username VARCHAR(50) UNIQUE,
            password VARCHAR(255),
            alamat TEXT NULL,
            no_hp VARCHAR(15) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB'
    );
}

if (tableExists($conn, 'peminjam') && tableExists($conn, 'pengguna')) {
    $conn->query(
        'ALTER TABLE pengguna
         MODIFY id INT NOT NULL AUTO_INCREMENT,
         MODIFY nama VARCHAR(100) NOT NULL,
         MODIFY username VARCHAR(50) NULL,
         MODIFY password VARCHAR(255) NULL,
         MODIFY alamat TEXT NULL,
         MODIFY no_hp VARCHAR(15) NULL'
    );
    if (!columnExists($conn, 'pengguna', 'created_at')) {
        $conn->query(
            'ALTER TABLE pengguna
             ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP'
        );
    }
    $conn->query(
        'INSERT IGNORE INTO pengguna (
            id, nama, username, password, alamat, no_hp, created_at
         )
         SELECT
            id, nama, username, password, alamat, no_hp, created_at
         FROM peminjam'
    );
    $conn->query('DROP TABLE peminjam');
}

if (tableExists($conn, 'pengguna') && tableExists($conn, 'users')) {
    if (
        columnExists($conn, 'users', 'alamat')
        && columnExists($conn, 'users', 'no_hp')
    ) {
        $conn->query(
            'INSERT IGNORE INTO pengguna (
                id, nama, username, password, alamat, no_hp, created_at
             )
             SELECT
                id, nama, username, password, alamat, no_hp, created_at
             FROM users
             WHERE username LIKE "peminjam_%"
                OR (alamat IS NOT NULL AND no_hp IS NOT NULL)'
        );
    }

    if (constraintExists($conn, 'peminjaman', 'peminjaman_ibfk_2')) {
        $conn->query('ALTER TABLE peminjaman DROP FOREIGN KEY peminjaman_ibfk_2');
    }
    $conn->query('DELETE FROM users WHERE username LIKE "peminjam_%"');
    if (columnExists($conn, 'users', 'alamat')) {
        $conn->query('ALTER TABLE users DROP COLUMN alamat');
    }
    if (columnExists($conn, 'users', 'no_hp')) {
        $conn->query('ALTER TABLE users DROP COLUMN no_hp');
    }
    if (constraintExists($conn, 'peminjaman', 'fk_peminjaman_peminjam')) {
        $conn->query(
            'ALTER TABLE peminjaman
             DROP FOREIGN KEY fk_peminjaman_peminjam'
        );
    }
    if (!constraintExists($conn, 'peminjaman', 'fk_peminjaman_pengguna')) {
        $conn->query(
            'ALTER TABLE peminjaman
             ADD CONSTRAINT fk_peminjaman_pengguna
             FOREIGN KEY (id_peminjam) REFERENCES pengguna(id)'
        );
    }
}

if (tableExists($conn, 'buku') && columnExists($conn, 'buku', 'petugas')) {
    $conn->query(
        'CREATE TABLE IF NOT EXISTS buku_pdf (
            id INT AUTO_INCREMENT PRIMARY KEY,
            judul VARCHAR(150) NOT NULL,
            penulis VARCHAR(100) NOT NULL,
            id_petugas INT NOT NULL,
            kategori VARCHAR(50) NULL,
            tahun_terbit YEAR NOT NULL,
            `update` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            penerbit VARCHAR(150) NULL,
            isbn VARCHAR(30) NULL,
            stok INT NOT NULL DEFAULT 1,
            lokasi_rak VARCHAR(50) NULL,
            deskripsi TEXT NULL,
            cover VARCHAR(255) NULL,
            FOREIGN KEY (id_petugas) REFERENCES users(id)
        ) ENGINE=InnoDB'
    );
    $conn->query(
        'INSERT INTO buku_pdf (
            id, judul, penulis, id_petugas, kategori, tahun_terbit, `update`,
            penerbit, isbn, stok, lokasi_rak, deskripsi, cover
         )
         SELECT
            b.id, b.judul, b.penulis, u.id, b.kategori, b.tahun_terbit, b.`update`,
            b.penerbit, b.isbn, b.stok, b.lokasi_rak, b.deskripsi, b.cover
         FROM buku b
         JOIN petugas p ON p.id_petugas=b.petugas
         JOIN users u ON u.nama=p.nama_petugas'
    );
    $conn->query('RENAME TABLE buku TO buku_legacy, buku_pdf TO buku');
    $conn->query('DROP TABLE buku_legacy');
}

if (tableExists($conn, 'peminjaman') && !indexExists($conn, 'peminjaman', 'idx_buku_kembali')) {
    $conn->query('ALTER TABLE peminjaman ADD INDEX idx_buku_kembali (id_buku, tanggal_kembali)');
}

if (tableExists($conn, 'peminjaman') && !columnExists($conn, 'peminjaman', 'id_petugas')) {
    $conn->query('ALTER TABLE peminjaman ADD COLUMN id_petugas INT NULL');
}
if (tableExists($conn, 'peminjaman') && !indexExists($conn, 'peminjaman', 'idx_peminjaman_petugas')) {
    $conn->query('ALTER TABLE peminjaman ADD INDEX idx_peminjaman_petugas (id_petugas)');
}
if (
    tableExists($conn, 'peminjaman')
    && !constraintExists($conn, 'peminjaman', 'fk_peminjaman_petugas')
) {
    $conn->query(
        'ALTER TABLE peminjaman
         ADD CONSTRAINT fk_peminjaman_petugas
         FOREIGN KEY (id_petugas) REFERENCES users(id)'
    );
}

if (tableExists($conn, 'petugas')) {
    $conn->query('DROP TABLE petugas');
}


// Kedua kolom tanggal menggunakan DATE.
if (tableExists($conn, 'peminjaman')) {
    $conn->query('ALTER TABLE peminjaman MODIFY tanggal_pinjam DATE NOT NULL');
    $conn->query('ALTER TABLE peminjaman MODIFY tanggal_kembali DATE NULL DEFAULT NULL');
}

// Stok menyatakan jumlah eksemplar yang saat ini tersedia untuk dipinjam.
// Kurangi sekali untuk transaksi aktif yang sudah ada sebelum fitur stok otomatis.
$conn->query(
    'CREATE TABLE IF NOT EXISTS app_migrations (
        migration_key VARCHAR(100) PRIMARY KEY,
        applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
     ) ENGINE=InnoDB'
);
$migrationKey = '20261218_stock_tracks_active_loans';
$checkMigration = $conn->prepare('SELECT migration_key FROM app_migrations WHERE migration_key=?');
$checkMigration->bind_param('s', $migrationKey);
$checkMigration->execute();
if (!$checkMigration->get_result()->fetch_assoc()) {
    $conn->begin_transaction();
    try {
        $conn->query(
            'UPDATE buku b
             LEFT JOIN (
                SELECT id_buku, COUNT(*) AS active_loans
                FROM peminjaman WHERE tanggal_kembali IS NULL GROUP BY id_buku
             ) p ON p.id_buku=b.id
             SET b.stok=GREATEST(0, b.stok-COALESCE(p.active_loans,0))'
        );
        $mark = $conn->prepare('INSERT INTO app_migrations (migration_key) VALUES (?)');
        $mark->bind_param('s', $migrationKey);
        $mark->execute();
        $conn->commit();
    } catch (Throwable $migrationError) {
        $conn->rollback();
        throw $migrationError;
    }
}


// Riwayat peminjaman: simpan tanggal jatuh tempo terpisah dari tanggal aktual kembali.
if (tableExists($conn, 'peminjaman')) {
    if (!columnExists($conn, 'peminjaman', 'tanggal_jatuh_tempo')) {
        $conn->query('ALTER TABLE peminjaman ADD COLUMN tanggal_jatuh_tempo DATE NULL AFTER tanggal_pinjam');
    }
    // Transaksi lama tetap dipertahankan; tanggal jatuh tempo lama diisi 7 hari setelah pinjam.
    $conn->query(
        'UPDATE peminjaman
         SET tanggal_jatuh_tempo=DATE_ADD(tanggal_pinjam, INTERVAL 7 DAY)
         WHERE tanggal_jatuh_tempo IS NULL'
    );
    $conn->query('ALTER TABLE peminjaman MODIFY tanggal_jatuh_tempo DATE NOT NULL');
    if (!indexExists($conn, 'peminjaman', 'idx_peminjaman_peminjam')) {
        $conn->query('ALTER TABLE peminjaman ADD INDEX idx_peminjaman_peminjam (id_peminjam)');
    }
    if (!indexExists($conn, 'peminjaman', 'idx_peminjaman_petugas')) {
        $conn->query('ALTER TABLE peminjaman ADD INDEX idx_peminjaman_petugas (id_petugas)');
    }
}
