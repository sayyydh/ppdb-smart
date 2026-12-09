USE ppdb_smart;

ALTER TABLE users
  MODIFY role ENUM('siswa','admin','pegawai','pengurus') NOT NULL DEFAULT 'siswa';
