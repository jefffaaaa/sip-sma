<?php
require 'config/koneksi.php';
cek_login();

$role = $_SESSION['role'];
$id_user = $_SESSION['id_user'];
$nama_user = $_SESSION['nama_lengkap'];
$kelas_user = $_SESSION['kelas'] ?? 'X-4';
$username_user = $_SESSION['username'];
$inisial = strtoupper(substr($nama_user, 0, 2));
$flash_msg = '';

// ================== PROSES FORM SISWA ==================
if ($role === 'siswa' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_siswa'])) {
    if ($_POST['aksi_siswa'] === 'simpan_pilihan') {
        $utama = trim($_POST['pilihan_utama_str'] ?? '');
        $cadangan = trim($_POST['pilihan_cadangan_str'] ?? '');
        $nama_ortu = trim($_POST['nama_ortu'] ?? 'Wali Murid');
        $kode_riasec = trim($_POST['kode_riasec'] ?? 'I · R · A');
        $cita_cita = trim($_POST['cita_cita'] ?? 'Teknik Informatika');
        $nilai_ipa = floatval($_POST['nilai_ipa'] ?? 85);
        $nilai_ips = floatval($_POST['nilai_ips'] ?? 82);

        $arr_u = array_filter(explode(', ', $utama));
        if (count($arr_u) === 4 && $nama_ortu !== '') {
            $rekom = "4 Mapel Utama (20 JP) Sesuai Profil " . $kode_riasec;
            $cek = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id_daftar FROM pendaftaran WHERE id_user=$id_user"));
            if ($cek) {
                $stmt = mysqli_prepare($conn, "UPDATE pendaftaran SET nilai_ipa=?, nilai_ips=?, kode_riasec=?, cita_cita=?, pilihan_utama=?, pilihan_cadangan=?, nama_ortu=?, rekomendasi_sistem=?, status_bk='Menunggu' WHERE id_user=?");
                mysqli_stmt_bind_param($stmt, "ddssssssi", $nilai_ipa, $nilai_ips, $kode_riasec, $cita_cita, $utama, $cadangan, $nama_ortu, $rekom, $id_user);
            } else {
                $stmt = mysqli_prepare($conn, "INSERT INTO pendaftaran (id_user, nilai_ipa, nilai_ips, kode_riasec, cita_cita, pilihan_utama, pilihan_cadangan, nama_ortu, rekomendasi_sistem) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "iddssssss", $id_user, $nilai_ipa, $nilai_ips, $kode_riasec, $cita_cita, $utama, $cadangan, $nama_ortu, $rekom);
            }
            mysqli_stmt_execute($stmt);
            $flash_msg = "Pendaftaran 4 mapel utama & 4 cadangan berhasil disimpan ke database!";
        }
    }
}

// ================== PROSES FORM GURU BK ==================
if ($role === 'guru_bk' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_bk'])) {
    if ($_POST['aksi_bk'] === 'validasi_siswa') {
        $id_daftar = intval($_POST['id_daftar']);
        $status_bk = $_POST['status_bk'];
        $catatan_bk = trim($_POST['catatan_bk']);
        $stmt = mysqli_prepare($conn, "UPDATE pendaftaran SET status_bk=?, catatan_bk=? WHERE id_daftar=?");
        mysqli_stmt_bind_param($stmt, "ssi", $status_bk, $catatan_bk, $id_daftar);
        mysqli_stmt_execute($stmt);
        $flash_msg = "Keputusan validasi Guru BK berhasil disimpan!";
    } elseif ($_POST['aksi_bk'] === 'simpan_mapel') {
        $id_m = intval($_POST['id_peminatan'] ?? 0);
        $nama_m = trim($_POST['nama_peminatan']);
        $rumpun_m = trim($_POST['rumpun']);
        $desk_m = trim($_POST['deskripsi']);
        $mapel_m = trim($_POST['mapel_utama']);
        $karier_m = trim($_POST['prospek_karier']);
        if ($id_m > 0) {
            $stmt = mysqli_prepare($conn, "UPDATE peminatan SET nama_peminatan=?, rumpun=?, deskripsi=?, mapel_utama=?, prospek_karier=? WHERE id_peminatan=?");
            mysqli_stmt_bind_param($stmt, "sssssi", $nama_m, $rumpun_m, $desk_m, $mapel_m, $karier_m, $id_m);
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO peminatan (nama_peminatan, rumpun, deskripsi, mapel_utama, prospek_karier) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sssss", $nama_m, $rumpun_m, $desk_m, $mapel_m, $karier_m);
        }
        mysqli_stmt_execute($stmt);
        $flash_msg = "Informasi mata pelajaran berhasil diperbarui!";
    }
}

// ================== PROSES FORM ADMIN ==================
if ($role === 'admin' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_admin'])) {
    if ($_POST['aksi_admin'] === 'tambah_user') {
        $u_name = trim($_POST['username']);
        $u_nama = trim($_POST['nama_lengkap']);
        $u_kelas = trim($_POST['kelas']) ?: null;
        $u_role = $_POST['role'];
        $u_pass = password_hash($_POST['password'] ?: '123456', PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, "INSERT INTO users (username, password, nama_lengkap, kelas, role) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssss", $u_name, $u_pass, $u_nama, $u_kelas, $u_role);
        if (@mysqli_stmt_execute($stmt)) {
            $flash_msg = "Akun baru ($u_nama) berhasil dibuat!";
        } else {
            $flash_msg = "Gagal: Username/NISN sudah terdaftar.";
        }
    } elseif ($_POST['aksi_admin'] === 'hapus_user') {
        $del_id = intval($_POST['id_user']);
        if ($del_id !== $id_user) {
            mysqli_query($conn, "DELETE FROM users WHERE id_user=$del_id");
            $flash_msg = "Akun pengguna berhasil dihapus.";
        }
    } elseif ($_POST['aksi_admin'] === 'tambah_mapel') {
        $nama_m = trim($_POST['nama_peminatan']);
        $rumpun_m = trim($_POST['rumpun']);
        $jp_m = intval($_POST['beban_jp'] ?? 5);
        $riasec_m = trim($_POST['riasec_kode'] ?? 'I,C');
        $desk_m = trim($_POST['deskripsi'] ?? 'Mata pelajaran pilihan Fase F.');
        $mapel_m = trim($_POST['mapel_utama'] ?? 'Program Studi Terkait');
        $karier_m = trim($_POST['prospek_karier'] ?? 'Karier Profesional');
        $stmt = mysqli_prepare($conn, "INSERT INTO peminatan (nama_peminatan, rumpun, beban_jp, riasec_kode, deskripsi, mapel_utama, prospek_karier) VALUES (?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssissss", $nama_m, $rumpun_m, $jp_m, $riasec_m, $desk_m, $mapel_m, $karier_m);
        mysqli_stmt_execute($stmt);
        $flash_msg = "Mata pelajaran ($nama_m) berhasil ditambahkan!";
    } elseif ($_POST['aksi_admin'] === 'hapus_mapel') {
        $del_m = intval($_POST['id_peminatan']);
        mysqli_query($conn, "DELETE FROM peminatan WHERE id_peminatan=$del_m");
        $flash_msg = "Mata pelajaran berhasil dihapus.";
    }
}

// Ambil Data Master Mapel untuk Semua Role
$mapel_list = [];
$q_mapel = mysqli_query($conn, "SELECT * FROM peminatan ORDER BY id_peminatan ASC");
while ($m = mysqli_fetch_assoc($q_mapel)) {
    $mapel_list[] = $m;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sistem Pemilihan Peminatan SMA</title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, sans-serif; }
body { background: #e9edf5; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 15px; color: #263550; }
.phone { width: 304px; height: 690px; background: #f8faff; border: 5px solid #202a3c; border-radius: 25px; overflow: hidden; position: relative; box-shadow: 0 8px 30px rgba(0,0,0,.15); }
.content { height: 100%; overflow-y: auto; padding: 18px 15px 85px; scrollbar-width: none; }
.content::-webkit-scrollbar { display: none; }
.page { display: none; }
.page.active { display: block; }
.top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; }
.school, .eyebrow { font-size: 10px; color: #71809a; margin-bottom: 5px; }
.greeting { font-size: 20px; color: #173b83; }
.avatar { width: 38px; height: 38px; border-radius: 50%; background: #dce9ff; display: flex; justify-content: center; align-items: center; color: #17469e; font-weight: bold; font-size: 13px; flex-shrink: 0; }
.flash-banner { background: #dcfce7; color: #166534; border: 1px solid #86efac; padding: 9px 11px; border-radius: 10px; font-size: 10px; margin-bottom: 12px; font-weight: bold; }
.status { background: #07349b; color: white; padding: 16px; border-radius: 15px; margin-bottom: 14px; }
.status-label { font-size: 11px; opacity: .85; }
.status-time { font-size: 21px; font-weight: bold; margin: 4px 0 10px; }
.status-desc { font-size: 11px; line-height: 1.5; }
.progress { display: flex; justify-content: space-between; margin-top: 15px; position: relative; }
.progress::before { content: ""; position: absolute; top: 12px; left: 15px; right: 15px; height: 2px; background: #829bcf; }
.step { position: relative; z-index: 1; text-align: center; font-size: 9px; width: 52px; }
.circle { width: 24px; height: 24px; border-radius: 50%; background: white; color: #07349b; display: flex; align-items: center; justify-content: center; font-weight: bold; margin: 0 auto 5px; }
.step.active .circle { background: #bcd5ff; }
.step span { color: white; }
.riasec, .mapel, .quick-item, .card-box { background: white; border: 1px solid #e1e9f6; border-radius: 13px; padding: 13px; margin-bottom: 11px; }
.riasec-label { font-size: 11px; color: #75829a; margin-bottom: 5px; }
.riasec-code { font-size: 18px; font-weight: bold; color: #07349b; }
.primary-btn { width: 100%; border: none; border-radius: 10px; background: #07349b; color: white; padding: 12px; font-size: 11px; font-weight: bold; cursor: pointer; margin-bottom: 10px; }
.secondary-btn { width: 100%; border: 1px solid #2360c5; color: #2360c5; background: white; border-radius: 10px; padding: 11px; font-size: 11px; font-weight: bold; cursor: pointer; margin-bottom: 10px; }
.danger-btn { width: 100%; border: none; background: #feecec; color: #c62828; border-radius: 10px; padding: 11px; font-size: 11px; font-weight: bold; cursor: pointer; }
.section-title { font-size: 14px; color: #183b7c; margin: 12px 0 10px; }
.quick-menu { display: grid; grid-template-columns: 1fr 1fr; gap: 9px; margin-bottom: 16px; }
.quick-item { margin-bottom: 0; padding: 12px 10px; cursor: pointer; }
.quick-icon { font-size: 18px; margin-bottom: 6px; }
.quick-item h4 { font-size: 11px; color: #24416f; margin-bottom: 3px; }
.quick-item p { font-size: 9px; color: #8792a5; }
.summary { display: grid; grid-template-columns: 1fr 1fr; gap: 9px; margin-bottom: 16px; }
.summary-item { background: #eaf1ff; padding: 12px 10px; border-radius: 11px; }
.summary-number { font-size: 18px; font-weight: bold; color: #07349b; margin-bottom: 3px; }
.summary-text { font-size: 10px; color: #667995; }
.back { color: #07349b; font-size: 11px; margin-bottom: 14px; display: inline-block; cursor: pointer; border: none; background: none; font-weight: bold; }
.page-title { font-size: 20px; color: #173b83; margin-bottom: 12px; }
.search, .form-control { width: 100%; padding: 10px; border: 1px solid #dce5f3; border-radius: 9px; outline: none; font-size: 11px; background: white; margin-bottom: 12px; color: #263550; }
.form-label { display: block; font-size: 11px; font-weight: bold; color: #24416f; margin: 8px 0 5px; }
.category, .tag { display: inline-block; background: #eaf1ff; color: #2458a8; padding: 4px 8px; border-radius: 20px; font-size: 9px; margin-top: 6px; font-weight: bold; }
.priority-card { background: white; border: 1px solid #e1e9f6; border-radius: 12px; padding: 11px; display: flex; align-items: center; gap: 9px; margin-bottom: 9px; cursor: pointer; }
.priority-number { width: 25px; height: 25px; flex: 0 0 25px; border-radius: 50%; background: #eaf1ff; color: #1553b2; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: bold; }
.priority-info { flex: 1; min-width: 0; }
.priority-info strong { display: block; font-size: 11px; color: #183b7c; margin-bottom: 3px; }
.priority-info span { font-size: 9px; color: #7b879a; }
.priority-empty { border: 1px dashed #b9cbe8; background: #f5f8ff; }
.priority-action { border: 0; background: #eaf1ff; color: #2360c5; border-radius: 7px; padding: 6px 8px; font-size: 9px; font-weight: bold; }
.info-note { background: #eaf1ff; color: #2458a8; padding: 10px; border-radius: 9px; font-size: 10px; line-height: 1.5; margin-bottom: 12px; }
.tabs { display: flex; gap: 5px; margin-bottom: 12px; }
.tabs button { flex: 1; padding: 8px 4px; border-radius: 8px; border: 1px solid #dce5f3; background: white; color: #526078; font-size: 10px; cursor: pointer; }
.tabs button.selected { background: #07349b; color: white; border-color: #07349b; font-weight: bold; }
.item-row { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
.small-btn { padding: 6px 10px; border-radius: 7px; background: #edf2ff; color: #07349b; font-size: 10px; border: none; font-weight: bold; cursor: pointer; }
.bottom-nav { position: absolute; bottom: 0; left: 0; width: 100%; height: 62px; background: white; border-top: 1px solid #e5eaf2; display: flex; justify-content: space-around; align-items: center; }
.nav-item { color: #8793a8; text-align: center; font-size: 9px; flex: 1; border: none; background: none; cursor: pointer; }
.nav-icon { font-size: 16px; display: block; margin-bottom: 3px; }
.nav-item.active { color: #07349b; font-weight: bold; }
.header-bar { background: #07349b; color: white; padding: 15px; margin: -18px -15px 15px; }
.header-bar small { font-size: 9px; opacity: 0.85; }
.header-bar h3 { font-size: 16px; margin-top: 3px; }
.parent-check { display: flex; gap: 8px; align-items: flex-start; color: #53627b; font-size: 10px; line-height: 1.5; margin: 10px 0; }
@media(max-width:400px) {
    body { padding: 0; background: #f8faff; }
    .phone { width: 100%; height: 100vh; border: none; border-radius: 0; }
}
</style>
</head>
<body>
<div class="phone">

<?php if ($role === 'siswa'): 
    $daftar = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM pendaftaran WHERE id_user=$id_user"));
    $u_saved = $daftar ? explode(', ', $daftar['pilihan_utama']) : ['Matematika Tingkat Lanjut', 'Informatika', '', ''];
    $c_saved = $daftar ? explode(', ', $daftar['pilihan_cadangan']) : ['Ekonomi', 'Bahasa Jepang', 'Informatika', 'Biologi'];
?>
<main class="content">
    <?php if ($flash_msg): ?><div class="flash-banner"><?= htmlspecialchars($flash_msg) ?></div><?php endif; ?>

    <!-- BERANDA SISWA -->
    <section id="dashboard" class="page active">
        <header class="top">
            <div>
                <p class="school">Kelas <?= htmlspecialchars($kelas_user) ?> · Fase F</p>
                <h1 class="greeting">Halo, <?= htmlspecialchars(explode(' ', $nama_user)[0]) ?></h1>
            </div>
            <div class="avatar"><?= $inisial ?></div>
        </header>

        <section class="status">
            <p class="status-label">Status Pemilihan</p>
            <div class="status-time"><?= $daftar ? htmlspecialchars($daftar['status_bk']) : '5 hari lagi' ?></div>
            <p class="status-desc"><?= $daftar ? 'Pilihan 4 mapel utama & cadangan sudah terkirim.' : 'Tahap 2: Pilih 4 mapel utama & cadangan' ?></p>
            <div class="progress">
                <div class="step"><div class="circle">1</div><span>Minat</span></div>
                <div class="step active"><div class="circle">2</div><span>Pilih</span></div>
                <div class="step <?= $daftar?'active':'' ?>"><div class="circle">3</div><span>Dikirim</span></div>
                <div class="step <?= ($daftar && $daftar['status_bk']!='Menunggu')?'active':'' ?>"><div class="circle">4</div><span>Hasil</span></div>
            </div>
        </section>

        <section class="riasec">
            <p class="riasec-label">Kode RIASEC kamu:</p>
            <div class="riasec-code"><?= htmlspecialchars($daftar['kode_riasec'] ?? 'I · R · A') ?></div>
        </section>

        <button class="primary-btn" onclick="showPage('pilih')">Lanjutkan Pilih Mapel →</button>

        <h2 class="section-title">Menu Cepat</h2>
        <section class="quick-menu">
            <div class="quick-item" onclick="showPage('pilih')">
                <div class="quick-icon">🎯</div>
                <h4>Pilih Peminatan</h4>
                <p><?= $daftar ? '4 dari 4 utama' : '2 dari 4 utama' ?></p>
            </div>
            <div class="quick-item" onclick="showPage('info')">
                <div class="quick-icon">📚</div>
                <h4>Info Peminatan</h4>
                <p><?= count($mapel_list) ?> mapel pilihan</p>
            </div>
            <div class="quick-item" onclick="showPage('hasil')">
                <div class="quick-icon">💡</div>
                <h4>Rekomendasi</h4>
                <p><?= $daftar ? htmlspecialchars($daftar['status_bk']) : 'Belum dikirim' ?></p>
            </div>
            <div class="quick-item" onclick="showPage('profil')">
                <div class="quick-icon">👤</div>
                <h4>Profil Saya</h4>
                <p>Akun & keluar</p>
            </div>
        </section>

        <h2 class="section-title">Ringkasan Pemilihan</h2>
        <section class="summary">
            <div class="summary-item">
                <div class="summary-number"><?= $daftar ? '4 dari 4' : '2 dari 4' ?></div>
                <div class="summary-text">Mapel utama</div>
            </div>
            <div class="summary-item">
                <div class="summary-number"><?= $daftar ? 'Sudah' : 'Belum' ?></div>
                <div class="summary-text">Status Kirim</div>
            </div>
        </section>
    </section>

    <!-- INFO MAPEL -->
    <section id="info" class="page">
        <button class="back" onclick="showPage('dashboard')">← Kembali</button>
        <p class="eyebrow">Katalog Fase F · <?= count($mapel_list) ?> Mapel</p>
        <h1 class="page-title">Info Mapel</h1>
        <input type="text" class="search" id="searchMapel" placeholder="Cari mata pelajaran..." oninput="filterMapel()">
        <div id="listInfoMapel">
            <?php foreach ($mapel_list as $idx => $m): ?>
            <div class="mapel item-mapel" onclick="bukaDetailMapel(<?= $idx ?>)" style="cursor:pointer;">
                <h3 style="font-size:13px;color:#183b7c;margin-bottom:4px;"><?= htmlspecialchars($m['nama_peminatan']) ?></h3>
                <p style="font-size:10px;color:#7b879a;"><?= htmlspecialchars($m['rumpun']) ?> · <?= $m['beban_jp'] ?> JP</p>
                <span class="category"><?= htmlspecialchars($m['rumpun']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- DETAIL MAPEL -->
    <section id="detail" class="page">
        <button class="back" onclick="showPage('info')">← Kembali ke Info Mapel</button>
        <span class="category" id="detRumpun">Sains dan Teknologi</span>
        <h1 class="page-title" id="detNama" style="margin-top:8px;">Informatika</h1>
        <p style="font-size:11px;color:#68778f;line-height:1.6;margin-bottom:14px;" id="detDesk"></p>
        <div class="card-box">
            <h4 style="font-size:12px;color:#173b83;margin-bottom:5px;">Jurusan Kuliah Terkait</h4>
            <p style="font-size:11px;color:#65748d;" id="detJurusan"></p>
        </div>
        <div class="card-box">
            <h4 style="font-size:12px;color:#173b83;margin-bottom:5px;">Prospek Karier</h4>
            <p style="font-size:11px;color:#65748d;" id="detKarier"></p>
        </div>
    </section>

    <!-- PILIH MAPEL UTAMA -->
    <section id="pilih" class="page">
        <button class="back" onclick="showPage('dashboard')">← Kembali</button>
        <p class="eyebrow">Tahap 2 Pemilihan</p>
        <h1 class="page-title">Pilih Mapel Utama</h1>
        <div class="status">
            <p class="status-label">Pilihan mapel utama</p>
            <div class="status-time" id="jumlahUtamaText">2 dari 4 terisi</div>
            <p class="status-desc" id="totalJPText">10 / 20 JP · Urutkan prioritas 1–4</p>
        </div>

        <div id="wadahPrioritas"></div>

        <button class="primary-btn" style="margin-top:10px;" onclick="lanjutReview()">Lanjut ke Review & Kirim →</button>
    </section>

    <!-- KATALOG PILIH SLOT -->
    <section id="katalogSlot" class="page">
        <button class="back" onclick="showPage('pilih')">← Kembali</button>
        <h1 class="page-title" id="judulSlot">Pilih Mapel Prioritas</h1>
        <?php foreach ($mapel_list as $m): ?>
        <div class="card-box" style="cursor:pointer;" onclick="setSlotMapel('<?= htmlspecialchars(addslashes($m['nama_peminatan'])) ?>')">
            <h4 style="font-size:12px;color:#183b7c;"><?= htmlspecialchars($m['nama_peminatan']) ?></h4>
            <p style="font-size:10px;color:#7b879a;"><?= htmlspecialchars($m['rumpun']) ?> · <?= $m['beban_jp'] ?> JP</p>
        </div>
        <?php endforeach; ?>
    </section>

    <!-- REVIEW DAN KIRIM KE DATABASE -->
    <section id="review" class="page">
        <button class="back" onclick="showPage('pilih')">← Kembali</button>
        <p class="eyebrow">Tahap Akhir Pendaftaran</p>
        <h1 class="page-title">Review dan Kirim</h1>

        <form method="POST" action="">
            <input type="hidden" name="aksi_siswa" value="simpan_pilihan">
            <input type="hidden" name="pilihan_utama_str" id="inputUtamaStr">
            <input type="hidden" name="pilihan_cadangan_str" id="inputCadanganStr" value="Ekonomi, Bahasa Jepang, Informatika, Biologi">

            <div class="card-box">
                <h4 style="font-size:12px;color:#173b83;margin-bottom:8px;">4 Mapel Utama (20 JP)</h4>
                <div id="listReviewUtama" style="font-size:11px;line-height:1.8;"></div>
            </div>

            <div class="card-box">
                <h4 style="font-size:12px;color:#173b83;margin-bottom:8px;">Data Nilai & Cita-cita</h4>
                <label class="form-label">Rata-rata Nilai IPA & Mat</label>
                <input type="number" step="0.1" name="nilai_ipa" class="form-control" value="<?= htmlspecialchars($daftar['nilai_ipa'] ?? '86.5') ?>" required>
                <label class="form-label">Rata-rata Nilai IPS & Bahasa</label>
                <input type="number" step="0.1" name="nilai_ips" class="form-control" value="<?= htmlspecialchars($daftar['nilai_ips'] ?? '84.0') ?>" required>
                <label class="form-label">Kode RIASEC</label>
                <input type="text" name="kode_riasec" class="form-control" value="<?= htmlspecialchars($daftar['kode_riasec'] ?? 'I · R · A') ?>" required>
                <label class="form-label">Cita-cita Program Studi</label>
                <input type="text" name="cita_cita" class="form-control" value="<?= htmlspecialchars($daftar['cita_cita'] ?? 'Teknik Informatika') ?>" required>
            </div>

            <div class="card-box">
                <h4 style="font-size:12px;color:#173b83;margin-bottom:6px;">Persetujuan Orang Tua / Wali</h4>
                <label class="form-label">Nama Orang Tua / Wali</label>
                <input type="text" name="nama_ortu" class="form-control" value="<?= htmlspecialchars($daftar['nama_ortu'] ?? 'Budi Santoso') ?>" required>
                <label class="parent-check"><input type="checkbox" required> Orang tua/wali sudah mengetahui pilihan ini</label>
                <label class="parent-check"><input type="checkbox" required> Saya yakin dengan pilihan ini</label>
            </div>

            <button type="submit" class="primary-btn">Kirim Pendaftaran ke Database</button>
        </form>
    </section>

    <!-- HASIL REKOMENDASI & VALIDASI BK -->
    <section id="hasil" class="page">
        <button class="back" onclick="showPage('dashboard')">← Beranda</button>
        <p class="eyebrow"><?= htmlspecialchars($nama_user) ?> · <?= htmlspecialchars($kelas_user) ?></p>
        <h1 class="page-title">Status & Hasil BK</h1>

        <?php if ($daftar): ?>
        <div class="status">
            <p class="status-label">Status Keputusan Guru BK</p>
            <div class="status-time"><?= htmlspecialchars($daftar['status_bk']) ?></div>
            <p class="status-desc"><?= htmlspecialchars($daftar['rekomendasi_sistem']) ?></p>
        </div>

        <div class="card-box">
            <h4 style="font-size:12px;color:#173b83;margin-bottom:8px;">4 Mapel Utama Terdaftar</h4>
            <p style="font-size:11px;line-height:1.7;color:#263550;"><strong><?= htmlspecialchars($daftar['pilihan_utama']) ?></strong></p>
            <p style="font-size:10px;color:#7b879a;margin-top:6px;">Cadangan: <?= htmlspecialchars($daftar['pilihan_cadangan']) ?></p>
            <p style="font-size:10px;color:#7b879a;margin-top:4px;">Wali Mengetahui: <?= htmlspecialchars($daftar['nama_ortu']) ?></p>
        </div>

        <?php if (!empty($daftar['catatan_bk'])): ?>
        <div class="info-note">
            <strong>Catatan Guru BK:</strong><br><?= htmlspecialchars($daftar['catatan_bk']) ?>
        </div>
        <?php endif; ?>

        <button class="secondary-btn" onclick="showPage('pilih')">Ubah Pilihan Mapel</button>
        <?php else: ?>
        <div class="info-note">Anda belum mengirimkan pilihan mata pelajaran. Silakan lengkapi 4 mapel utama terlebih dahulu.</div>
        <button class="primary-btn" onclick="showPage('pilih')">Mulai Pilih Mapel</button>
        <?php endif; ?>
    </section>

    <!-- PROFIL SISWA -->
    <section id="profil" class="page">
        <button class="back" onclick="showPage('dashboard')">← Kembali</button>
        <h1 class="page-title">Profil Saya</h1>
        <div class="status" style="display:flex;align-items:center;gap:12px;">
            <div class="avatar"><?= $inisial ?></div>
            <div>
                <h3 style="font-size:14px;"><?= htmlspecialchars($nama_user) ?></h3>
                <p style="font-size:10px;opacity:0.85;">NISN <?= htmlspecialchars($username_user) ?> · <?= htmlspecialchars($kelas_user) ?></p>
            </div>
        </div>
        <a href="logout.php" style="text-decoration:none;"><button type="button" class="danger-btn">↪ Keluar dari Akun</button></a>
    </section>
</main>

<nav class="bottom-nav">
    <button class="nav-item active" data-page="dashboard" onclick="showPage('dashboard')"><span class="nav-icon">⌂</span>Beranda</button>
    <button class="nav-item" data-page="info" onclick="showPage('info')"><span class="nav-icon">▤</span>Info Mapel</button>
    <button class="nav-item" data-page="pilih" onclick="showPage('pilih')"><span class="nav-icon">＋</span>Pilih</button>
    <button class="nav-item" data-page="hasil" onclick="showPage('hasil')"><span class="nav-icon">▣</span>Hasil</button>
    <button class="nav-item" data-page="profil" onclick="showPage('profil')"><span class="nav-icon">♙</span>Profil</button>
</nav>

<script>
const dataMapel = <?= json_encode($mapel_list) ?>;
let pilihanUtama = <?= json_encode(array_pad($u_saved, 4, '')) ?>;
let slotAktif = 0;

function showPage(id) {
    document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
    document.getElementById(id).classList.add('active');
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    const nav = document.querySelector('.nav-item[data-page="' + id + '"]');
    if (nav) nav.classList.add('active');
    if (id === 'pilih') renderPrioritas();
}

function bukaDetailMapel(idx) {
    const m = dataMapel[idx];
    document.getElementById('detRumpun').textContent = m.rumpun + ' · ' + m.beban_jp + ' JP';
    document.getElementById('detNama').textContent = m.nama_peminatan;
    document.getElementById('detDesk').textContent = m.deskripsi;
    document.getElementById('detJurusan').textContent = m.mapel_utama;
    document.getElementById('detKarier').textContent = m.prospek_karier;
    showPage('detail');
}

function filterMapel() {
    const q = document.getElementById('searchMapel').value.toLowerCase();
    document.querySelectorAll('.item-mapel').forEach(el => {
        el.style.display = el.innerText.toLowerCase().includes(q) ? 'block' : 'none';
    });
}

function renderPrioritas() {
    const wadah = document.getElementById('wadahPrioritas');
    wadah.innerHTML = '';
    let terisi = 0;
    pilihanUtama.forEach((nama, i) => {
        if (nama) terisi++;
        wadah.innerHTML += `
            <div class="priority-card ${nama ? '' : 'priority-empty'}" onclick="bukaKatalogSlot(${i})">
                <div class="priority-number">${i + 1}</div>
                <div class="priority-info">
                    <strong>${nama || 'Pilih Mapel Prioritas ' + (i + 1)}</strong>
                    <span>${nama ? '5 JP · Ketuk untuk ganti' : 'Ketuk untuk memilih dari katalog'}</span>
                </div>
                <button type="button" class="priority-action">${nama ? 'Ubah' : 'Pilih'}</button>
            </div>
        `;
    });
    document.getElementById('jumlahUtamaText').textContent = terisi + ' dari 4 terisi';
    document.getElementById('totalJPText').textContent = (terisi * 5) + ' / 20 JP · Urutkan prioritas 1–4';
}

function bukaKatalogSlot(idx) {
    slotAktif = idx;
    document.getElementById('judulSlot').textContent = 'Pilih Mapel Prioritas ' + (idx + 1);
    showPage('katalogSlot');
}

function setSlotMapel(nama) {
    if (pilihanUtama.some((m, i) => m === nama && i !== slotAktif)) {
        alert('Mapel ini sudah dipilih di prioritas lain!');
        return;
    }
    pilihanUtama[slotAktif] = nama;
    showPage('pilih');
}

function lanjutReview() {
    const valid = pilihanUtama.filter(Boolean);
    if (valid.length < 4) {
        alert('Lengkapi 4 mapel utama terlebih dahulu (saat ini baru ' + valid.length + ').');
        return;
    }
    document.getElementById('inputUtamaStr').value = valid.join(', ');
    document.getElementById('listReviewUtama').innerHTML = valid.map((m, i) => `<div>${i+1}. <strong>${m}</strong> (5 JP)</div>`).join('');
    showPage('review');
}
renderPrioritas();
</script>

<?php elseif ($role === 'guru_bk'): 
    $q_daftar = mysqli_query($conn, "SELECT p.*, u.nama_lengkap, u.username, u.kelas FROM pendaftaran p JOIN users u ON p.id_user=u.id_user ORDER BY p.tanggal_daftar DESC");
    $list_pendaftaran = [];
    while ($row = mysqli_fetch_assoc($q_daftar)) { $list_pendaftaran[] = $row; }
    $total_siswa = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM users WHERE role='siswa'"))['c'];
?>
<main class="content">
    <div class="header-bar">
        <small>Guru BK · Periode Fase F</small>
        <h3 id="bkHeaderTitle">Beranda Guru BK</h3>
    </div>
    <?php if ($flash_msg): ?><div class="flash-banner"><?= htmlspecialchars($flash_msg) ?></div><?php endif; ?>

    <!-- BERANDA BK -->
    <section id="bk_beranda" class="page active">
        <h1 class="page-title">Selamat Datang, <?= htmlspecialchars(explode(' ', $nama_user)[0]) ?>!</h1>
        <p class="eyebrow" style="margin-bottom:14px;">Pantau & validasi pilihan peminatan siswa kelas X.</p>

        <div class="summary">
            <div class="summary-item"><div class="summary-number"><?= $total_siswa ?></div><div class="summary-text">Total Siswa</div></div>
            <div class="summary-item"><div class="summary-number"><?= count($list_pendaftaran) ?></div><div class="summary-text">Sudah Mengisi</div></div>
        </div>

        <div class="card-box">
            <h4 style="font-size:12px;color:#173b83;margin-bottom:6px;">Akses Cepat</h4>
            <button class="primary-btn" onclick="showPageBK('bk_penilaian', 'Validasi Siswa')">Tinjau & Validasi Pilihan Siswa</button>
            <button class="secondary-btn" onclick="showPageBK('bk_mapel', 'Info Peminatan')">Kelola Info Mapel</button>
        </div>
    </section>

    <!-- PENILAIAN & VALIDASI BK -->
    <section id="bk_penilaian" class="page">
        <h1 class="page-title">Validasi Peminatan</h1>
        <p class="eyebrow" style="margin-bottom:12px;"><?= count($list_pendaftaran) ?> pendaftaran siswa tercatat.</p>

        <?php if (empty($list_pendaftaran)): ?>
            <div class="info-note">Belum ada siswa yang mengirimkan formulir peminatan.</div>
        <?php endif; ?>

        <?php foreach ($list_pendaftaran as $p): ?>
        <div class="card-box">
            <div class="item-row">
                <div>
                    <h4 style="font-size:12px;color:#183b7c;"><?= htmlspecialchars($p['nama_lengkap']) ?></h4>
                    <p style="font-size:10px;color:#7b879a;">Kelas <?= htmlspecialchars($p['kelas']) ?> · NISN <?= htmlspecialchars($p['username']) ?></p>
                </div>
                <span class="tag"><?= htmlspecialchars($p['status_bk']) ?></span>
            </div>
            <p style="font-size:10px;margin-top:8px;color:#263550;"><strong>4 Mapel Utama:</strong> <?= htmlspecialchars($p['pilihan_utama']) ?></p>
            <p style="font-size:10px;color:#65748d;margin-top:3px;">Nilai IPA: <?= $p['nilai_ipa'] ?> | IPS: <?= $p['nilai_ips'] ?> | RIASEC: <?= htmlspecialchars($p['kode_riasec']) ?></p>

            <form method="POST" action="" style="margin-top:10px;border-top:1px solid #edf0f5;padding-top:8px;">
                <input type="hidden" name="aksi_bk" value="validasi_siswa">
                <input type="hidden" name="id_daftar" value="<?= $p['id_daftar'] ?>">
                <select name="status_bk" class="form-control" style="margin-bottom:7px;">
                    <option value="Disetujui" <?= $p['status_bk']=='Disetujui'?'selected':'' ?>>Disetujui</option>
                    <option value="Disetujui dengan Perubahan" <?= $p['status_bk']=='Disetujui dengan Perubahan'?'selected':'' ?>>Disetujui dengan Perubahan</option>
                    <option value="Perlu Konseling" <?= $p['status_bk']=='Perlu Konseling'?'selected':'' ?>>Perlu Konseling</option>
                </select>
                <input type="text" name="catatan_bk" class="form-control" placeholder="Catatan bimbingan untuk siswa..." value="<?= htmlspecialchars($p['catatan_bk'] ?? '') ?>">
                <button type="submit" class="primary-btn" style="margin-bottom:0;">Simpan Keputusan</button>
            </form>
        </div>
        <?php endforeach; ?>
    </section>

    <!-- KELOLA INFO MAPEL BK -->
    <section id="bk_mapel" class="page">
        <h1 class="page-title">Kelola Info Mapel</h1>
        <?php foreach ($mapel_list as $m): ?>
        <div class="card-box">
            <h4 style="font-size:12px;color:#183b7c;"><?= htmlspecialchars($m['nama_peminatan']) ?></h4>
            <p style="font-size:10px;color:#7b879a;"><?= htmlspecialchars($m['rumpun']) ?> · <?= htmlspecialchars($m['prospek_karier']) ?></p>
        </div>
        <?php endforeach; ?>
    </section>

    <!-- PROFIL BK -->
    <section id="bk_profil" class="page">
        <h1 class="page-title">Profil Guru BK</h1>
        <div class="card-box">
            <h4 style="font-size:13px;color:#173b83;"><?= htmlspecialchars($nama_user) ?></h4>
            <p style="font-size:10px;color:#7b879a;margin-top:4px;">NIP: <?= htmlspecialchars($username_user) ?></p>
            <span class="tag">Guru Bimbingan Konseling</span>
        </div>
        <a href="logout.php" style="text-decoration:none;"><button type="button" class="danger-btn">↪ Keluar dari Akun</button></a>
    </section>
</main>

<nav class="bottom-nav">
    <button class="nav-item active" onclick="showPageBK('bk_beranda', 'Beranda Guru BK', this)"><span class="nav-icon">⌂</span>Beranda</button>
    <button class="nav-item" onclick="showPageBK('bk_penilaian', 'Validasi Siswa', this)"><span class="nav-icon">✓</span>Validasi</button>
    <button class="nav-item" onclick="showPageBK('bk_mapel', 'Info Peminatan', this)"><span class="nav-icon">▤</span>Mapel</button>
    <button class="nav-item" onclick="showPageBK('bk_profil', 'Profil Guru BK', this)"><span class="nav-icon">◎</span>Profil</button>
</nav>

<script>
function showPageBK(id, title, btn) {
    document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
    document.getElementById(id).classList.add('active');
    document.getElementById('bkHeaderTitle').textContent = title;
    if (btn) {
        document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
        btn.classList.add('active');
    }
}
</script>

<?php else: // ================== ROLE ADMIN ==================
    $q_users = mysqli_query($conn, "SELECT * FROM users ORDER BY role, nama_lengkap");
    $all_users = [];
    while ($u = mysqli_fetch_assoc($q_users)) { $all_users[] = $u; }
?>
<main class="content">
    <div class="header-bar">
        <small>Administrator · SMA Negeri</small>
        <h3 id="admHeaderTitle">Dashboard Admin</h3>
    </div>
    <?php if ($flash_msg): ?><div class="flash-banner"><?= htmlspecialchars($flash_msg) ?></div><?php endif; ?>

    <!-- BERANDA ADMIN -->
    <section id="adm_beranda" class="page active">
        <h1 class="page-title">Dashboard Admin</h1>
        <p class="eyebrow" style="margin-bottom:14px;">Kelola akun pengguna dan master mata pelajaran.</p>

        <div class="summary">
            <div class="summary-item"><div class="summary-number"><?= count($all_users) ?></div><div class="summary-text">Total Akun</div></div>
            <div class="summary-item"><div class="summary-number"><?= count($mapel_list) ?></div><div class="summary-text">Mapel Pilihan</div></div>
        </div>

        <div class="card-box">
            <h4 style="font-size:12px;color:#173b83;margin-bottom:8px;">Akses Cepat</h4>
            <button class="primary-btn" onclick="showPageAdm('adm_pengguna', 'Kelola Pengguna')">Kelola Akun Pengguna</button>
            <button class="secondary-btn" onclick="showPageAdm('adm_master', 'Master Mapel')">Kelola Master Mapel</button>
        </div>
    </section>

    <!-- KELOLA PENGGUNA ADMIN -->
    <section id="adm_pengguna" class="page">
        <h1 class="page-title">Kelola Pengguna</h1>
        <button class="primary-btn" onclick="showPageAdm('adm_buat_user', 'Buat Akun Baru')">+ Buat Akun Pengguna</button>

        <?php foreach ($all_users as $u): ?>
        <div class="card-box">
            <div class="item-row">
                <div>
                    <h4 style="font-size:12px;color:#183b7c;"><?= htmlspecialchars($u['nama_lengkap']) ?></h4>
                    <p style="font-size:10px;color:#7b879a;"><?= htmlspecialchars($u['username']) ?> · <?= strtoupper($u['role']) ?></p>
                </div>
                <?php if ($u['id_user'] !== $id_user): ?>
                <form method="POST" action="" onsubmit="return confirm('Hapus akun ini?');">
                    <input type="hidden" name="aksi_admin" value="hapus_user">
                    <input type="hidden" name="id_user" value="<?= $u['id_user'] ?>">
                    <button type="submit" class="small-btn" style="background:#feecec;color:#c62828;">Hapus</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </section>

    <!-- FORM BUAT AKUN ADMIN -->
    <section id="adm_buat_user" class="page">
        <button class="back" onclick="showPageAdm('adm_pengguna', 'Kelola Pengguna')">← Kembali</button>
        <h1 class="page-title">Buat Akun Baru</h1>
        <form method="POST" action="">
            <input type="hidden" name="aksi_admin" value="tambah_user">
            <label class="form-label">Peran (Role)</label>
            <select name="role" class="form-control">
                <option value="siswa">Siswa</option>
                <option value="guru_bk">Guru BK</option>
                <option value="admin">Admin</option>
            </select>
            <label class="form-label">Nama Lengkap</label>
            <input type="text" name="nama_lengkap" class="form-control" required placeholder="Contoh: Rafi Nugraha">
            <label class="form-label">NISN / NIP / Username</label>
            <input type="text" name="username" class="form-control" required placeholder="Contoh: 0084912348">
            <label class="form-label">Kelas (Khusus Siswa)</label>
            <input type="text" name="kelas" class="form-control" placeholder="Contoh: X-4">
            <label class="form-label">Kata Sandi</label>
            <input type="text" name="password" class="form-control" value="123456" required>
            <button type="submit" class="primary-btn">Simpan Akun</button>
        </form>
    </section>

    <!-- MASTER MAPEL ADMIN -->
    <section id="adm_master" class="page">
        <h1 class="page-title">Master Mapel</h1>
        <button class="primary-btn" onclick="showPageAdm('adm_tambah_mapel', 'Tambah Mapel')">+ Tambah Mata Pelajaran</button>

        <?php foreach ($mapel_list as $m): ?>
        <div class="card-box">
            <div class="item-row">
                <div>
                    <h4 style="font-size:12px;color:#183b7c;"><?= htmlspecialchars($m['nama_peminatan']) ?></h4>
                    <p style="font-size:10px;color:#7b879a;"><?= htmlspecialchars($m['rumpun']) ?> · RIASEC <?= htmlspecialchars($m['riasec_kode']) ?> · <?= $m['beban_jp'] ?> JP</p>
                </div>
                <form method="POST" action="" onsubmit="return confirm('Hapus mapel ini?');">
                    <input type="hidden" name="aksi_admin" value="hapus_mapel">
                    <input type="hidden" name="id_peminatan" value="<?= $m['id_peminatan'] ?>">
                    <button type="submit" class="small-btn" style="background:#feecec;color:#c62828;">Hapus</button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </section>

    <!-- TAMBAH MAPEL ADMIN -->
    <section id="adm_tambah_mapel" class="page">
        <button class="back" onclick="showPageAdm('adm_master', 'Master Mapel')">← Kembali</button>
        <h1 class="page-title">Tambah Mapel</h1>
        <form method="POST" action="">
            <input type="hidden" name="aksi_admin" value="tambah_mapel">
            <label class="form-label">Nama Mata Pelajaran</label>
            <input type="text" name="nama_peminatan" class="form-control" required placeholder="Contoh: Antropologi">
            <label class="form-label">Rumpun</label>
            <select name="rumpun" class="form-control">
                <option>Sains dan Teknologi</option>
                <option>Sosial</option>
                <option>Bahasa</option>
            </select>
            <label class="form-label">Kode RIASEC</label>
            <input type="text" name="riasec_kode" class="form-control" value="S,A">
            <label class="form-label">Deskripsi</label>
            <textarea name="deskripsi" class="form-control" required placeholder="Deskripsi mata pelajaran..."></textarea>
            <label class="form-label">Jurusan Kuliah Terkait</label>
            <input type="text" name="mapel_utama" class="form-control" required placeholder="Antropologi, Sosiologi">
            <label class="form-label">Prospek Karier</label>
            <input type="text" name="prospek_karier" class="form-control" required placeholder="Peneliti Budaya, Kurator">
            <button type="submit" class="primary-btn">Simpan Mata Pelajaran</button>
        </form>
    </section>

    <!-- PROFIL ADMIN -->
    <section id="adm_profil" class="page">
        <h1 class="page-title">Profil Admin</h1>
        <div class="card-box">
            <h4 style="font-size:13px;color:#173b83;"><?= htmlspecialchars($nama_user) ?></h4>
            <p style="font-size:10px;color:#7b879a;margin-top:4px;">Username: <?= htmlspecialchars($username_user) ?></p>
            <span class="tag">Administrator Sekolah</span>
        </div>
        <a href="logout.php" style="text-decoration:none;"><button type="button" class="danger-btn">↪ Keluar dari Akun</button></a>
    </section>
</main>

<nav class="bottom-nav">
    <button class="nav-item active" onclick="showPageAdm('adm_beranda', 'Dashboard Admin', this)"><span class="nav-icon">⌂</span>Beranda</button>
    <button class="nav-item" onclick="showPageAdm('adm_pengguna', 'Kelola Pengguna', this)"><span class="nav-icon">♙</span>Pengguna</button>
    <button class="nav-item" onclick="showPageAdm('adm_master', 'Master Mapel', this)"><span class="nav-icon">▤</span>Master</button>
    <button class="nav-item" onclick="showPageAdm('adm_profil', 'Profil Admin', this)"><span class="nav-icon">◎</span>Profil</button>
</nav>

<script>
function showPageAdm(id, title, btn) {
    document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
    document.getElementById(id).classList.add('active');
    document.getElementById('admHeaderTitle').textContent = title;
    if (btn) {
        document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
        btn.classList.add('active');
    }
}
</script>
<?php endif; ?>

</div>
</body>
</html>
