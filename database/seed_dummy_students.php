<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

$pdo = db();

$students = [
    ['Alya Maharani', 'alymaharani', '0012345001', '3201234567890001', '2009-05-14', 'P', 'Jl. Melati No. 12, Jakarta', 'Budi Santoso', '081234560001', 'Zonasi', 'terverifikasi'],
    ['Rizky Pratama', 'rizkypratama', '0012345002', '3201234567890002', '2009-02-20', 'L', 'Jl. Mawar No. 8, Jakarta', 'Agus Pratama', '081234560002', 'Prestasi', 'diterima'],
    ['Nadia Putri', 'nadiaputri', '0012345003', '3201234567890003', '2009-08-03', 'P', 'Jl. Anggrek No. 21, Jakarta', 'Hendra Wijaya', '081234560003', 'Afirmasi', 'dikirim'],
    ['Dimas Saputra', 'dimassaputra', '0012345004', '3201234567890004', '2009-11-18', 'L', 'Jl. Kenanga No. 5, Jakarta', 'Sutrisno', '081234560004', 'Zonasi', 'diterima'],
    ['Salsabila Zahra', 'salsabilazahra', '0012345005', '3201234567890005', '2009-04-09', 'P', 'Jl. Flamboyan No. 17, Jakarta', 'Ahmad Fauzi', '081234560005', 'Afirmasi', 'terverifikasi'],
    ['Fajar Ramadhan', 'fajarramadhan', '0012345006', '3201234567890006', '2009-01-25', 'L', 'Jl. Dahlia No. 30, Jakarta', 'Ramadhan', '081234560006', 'Prestasi', 'ditolak'],
    ['Keisya Anindita', 'keisyaanindita', '0012345007', '3201234567890007', '2009-07-07', 'P', 'Jl. Teratai No. 3, Jakarta', 'Eko Nugroho', '081234560007', 'Zonasi', 'dikirim'],
    ['Bagas Setiawan', 'bagassetiawan', '0012345008', '3201234567890008', '2009-03-16', 'L', 'Jl. Kamboja No. 44, Jakarta', 'Setiawan', '081234560008', 'Zonasi', 'tidak_diterima'],
    ['Citra Lestari', 'citralestari', '0012345009', '3201234567890009', '2009-09-27', 'P', 'Jl. Cempaka No. 19, Jakarta', 'Dedi Kurniawan', '081234560009', 'Afirmasi', 'draft'],
    ['Muhammad Yusuf', 'muhammadyusuf', '0012345010', '3201234567890010', '2009-06-12', 'L', 'Jl. Sakura No. 11, Jakarta', 'Yusuf Hidayat', '081234560010', 'Prestasi', 'dikirim'],
];

$pdo->beginTransaction();

$period = $pdo->prepare(
    "INSERT INTO periode_pendaftaran (nama, mulai, selesai, status)
     VALUES ('PPDB Tahun Ajaran 2026/2027', '2026-09-01 00:00:00', '2026-12-31 23:59:59', 'aktif')
     ON DUPLICATE KEY UPDATE mulai=VALUES(mulai), selesai=VALUES(selesai), status='aktif'"
);
$period->execute();
$periodId = (int) $pdo->query(
    "SELECT id FROM periode_pendaftaran WHERE nama='PPDB Tahun Ajaran 2026/2027' LIMIT 1"
)->fetchColumn();

$tracks = $pdo->query("SELECT id, nama FROM jalur_pendaftaran")->fetchAll();
$trackIds = array_column($tracks, 'id', 'nama');

foreach ($trackIds as $trackId) {
    $quota = $pdo->prepare(
        "INSERT INTO kuota_pendaftaran (periode_id, jalur_id, kuota)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE kuota=VALUES(kuota)"
    );
    $quota->execute([$periodId, $trackId, 50]);
}

$passwordHash = password_hash('DummySiswa123!', PASSWORD_DEFAULT);
$userStmt = $pdo->prepare(
    "INSERT INTO users (nama, email, password, role)
     VALUES (?, ?, ?, 'siswa')
     ON DUPLICATE KEY UPDATE nama=VALUES(nama), password=VALUES(password), role='siswa'"
);
$studentStmt = $pdo->prepare(
    "INSERT INTO calon_siswa
     (user_id, periode_id, jalur_id, nomor_pendaftaran, nama_lengkap, nisn, nik, tanggal_lahir,
      jenis_kelamin, alamat, nama_wali, telepon_wali, status)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE
      periode_id=VALUES(periode_id), jalur_id=VALUES(jalur_id), nomor_pendaftaran=VALUES(nomor_pendaftaran),
      nama_lengkap=VALUES(nama_lengkap), nisn=VALUES(nisn), nik=VALUES(nik),
      tanggal_lahir=VALUES(tanggal_lahir), jenis_kelamin=VALUES(jenis_kelamin),
      alamat=VALUES(alamat), nama_wali=VALUES(nama_wali), telepon_wali=VALUES(telepon_wali),
      status=VALUES(status)"
);
$docStmt = $pdo->prepare(
    "INSERT IGNORE INTO dokumen_pendaftaran
     (calon_siswa_id, jenis, nama_file, path_file, mime_type, ukuran, status)
     VALUES (?, ?, ?, ?, 'application/pdf', 102400, ?)"
);
$resultStmt = $pdo->prepare(
    "INSERT INTO hasil_seleksi (calon_siswa_id, hasil, diumumkan, diumumkan_pada)
     VALUES (?, ?, 1, NOW())
     ON DUPLICATE KEY UPDATE hasil=VALUES(hasil), diumumkan=VALUES(diumumkan), diumumkan_pada=NOW()"
);

foreach ($students as $index => $student) {
    [$name, $emailName, $nisn, $nik, $birthDate, $gender, $address, $guardian, $phone, $trackName, $status] = $student;
    $email = $emailName . '@dummy.test';
    $userStmt->execute([$name, $email, $passwordHash]);
    $userId = (int) $pdo->query("SELECT id FROM users WHERE email=" . $pdo->quote($email))->fetchColumn();
    $trackId = (int) $trackIds[$trackName];
    $registrationNumber = 'PPDB-2026-' . str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT);

    $studentStmt->execute([
        $userId, $periodId, $trackId, $registrationNumber, $name, $nisn, $nik, $birthDate,
        $gender, $address, $guardian, $phone, $status,
    ]);
    $studentId = (int) $pdo->query(
        "SELECT id FROM calon_siswa WHERE nomor_pendaftaran=" . $pdo->quote($registrationNumber)
    )->fetchColumn();

    if ($status !== 'draft') {
        $docStatus = $status === 'ditolak' ? 'ditolak' : ($status === 'dikirim' ? 'menunggu' : 'disetujui');
        foreach ([
            'akta' => 'akta-kelahiran.pdf',
            'kk' => 'kartu-keluarga.pdf',
            'foto' => 'pas-foto.jpg',
        ] as $type => $filename) {
            $docStmt->execute([$studentId, $type, $filename, 'dummy/' . $filename, $docStatus]);
        }
    }

    if (in_array($status, ['diterima', 'tidak_diterima'], true)) {
        $resultStmt->execute([$studentId, $status]);
    }
}

$pdo->commit();

fwrite(STDOUT, "Data dummy berhasil dibuat: " . count($students) . " siswa, 1 periode aktif.\n");
fwrite(STDOUT, "Email dummy: @dummy.test | Password bersama: DummySiswa123!\n");
fwrite(STDOUT, "Jumlah pendaftar saat ini: " . $pdo->query('SELECT COUNT(*) FROM calon_siswa')->fetchColumn() . "\n");
fwrite(STDOUT, "Jumlah dokumen saat ini: " . $pdo->query('SELECT COUNT(*) FROM dokumen_pendaftaran')->fetchColumn() . "\n");
fwrite(STDOUT, "Jumlah hasil seleksi saat ini: " . $pdo->query('SELECT COUNT(*) FROM hasil_seleksi')->fetchColumn() . "\n");
