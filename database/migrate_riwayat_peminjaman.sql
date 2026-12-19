
ALTER TABLE peminjaman
  ADD COLUMN tanggal_jatuh_tempo DATE NULL AFTER tanggal_pinjam;

UPDATE peminjaman
SET tanggal_jatuh_tempo = DATE_ADD(tanggal_pinjam, INTERVAL 7 DAY)
WHERE tanggal_jatuh_tempo IS NULL;

ALTER TABLE peminjaman
  MODIFY tanggal_jatuh_tempo DATE NOT NULL;

CREATE INDEX idx_peminjaman_peminjam ON peminjaman (id_peminjam);
