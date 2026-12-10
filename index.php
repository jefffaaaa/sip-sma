<?php
require 'config/koneksi.php';

if (isset($_SESSION['id_user'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';
$selected_role = $_POST['role_login'] ?? 'siswa';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role_map = ['siswa' => 'siswa', 'guru' => 'guru_bk', 'admin' => 'admin'];
    $target_role = $role_map[$selected_role] ?? 'siswa';

    if ($username === '' || $password === '') {
        $error = "Username dan kata sandi wajib diisi.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id_user, username, password, nama_lengkap, kelas, role FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($row = mysqli_fetch_assoc($res)) {
            if (password_verify($password, $row['password'])) {
                if ($row['role'] !== $target_role) {
                    $error = "Akun ini bukan untuk tab yang dipilih. Silakan pindah tab peran.";
                } else {
                    $_SESSION['id_user'] = $row['id_user'];
                    $_SESSION['username'] = $row['username'];
                    $_SESSION['nama_lengkap'] = $row['nama_lengkap'];
                    $_SESSION['kelas'] = $row['kelas'];
                    $_SESSION['role'] = $row['role'];
                    header("Location: dashboard.php");
                    exit;
                }
            } else {
                $error = "Kata sandi salah.";
            }
        } else {
            $error = "Username/NISN/NIP tidak terdaftar.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Peminatan SMA</title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: Arial, Helvetica, sans-serif; background: #e9edf5; color: #20202b; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
.phone { width: 304px; height: 690px; min-height: 600px; position: relative; margin: 15px auto; overflow: hidden; background: #fbfaff; border: 5px solid #202a3c; border-radius: 25px; box-shadow: 0 8px 30px rgba(0,0,0,.15); }
#splash { position: absolute; inset: 0; background: #07349b; color: white; display: flex; flex-direction: column; justify-content: center; align-items: center; z-index: 10; }
.splash-content { position: absolute; top: 44%; width: 100%; text-align: center; padding: 0 15px; }
.splash-content h1 { font-size: 22px; font-weight: 700; margin-bottom: 13px; }
.splash-content p { font-size: 10px; margin-bottom: 12px; }
.splash-line { width: 94px; height: 3px; border-radius: 10px; background: white; margin: auto; }
#login { display: <?= $error ? 'block' : 'none' ?>; width: 100%; height: 100%; background: #fbfaff; padding: 1px 13px 20px; overflow-y: auto; scrollbar-width: none; }
#login::-webkit-scrollbar { display: none; }
.school-name { text-align: center; font-size: 9px; margin-top: 24px; margin-bottom: 24px; color: #353541; }
.brand { text-align: center; margin-bottom: 16px; }
.logo { width: 50px; height: 50px; background: #07349b; border-radius: 13px; display: flex; justify-content: center; align-items: center; margin: auto auto 10px; }
.logo svg { width: 30px; height: 30px; fill: white; }
.brand h1 { font-size: 20px; font-weight: bold; margin-bottom: 5px; }
.brand p { color: #777783; font-size: 10px; line-height: 1.5; }
.login-card { background: white; border: 1px solid #e8e6ed; border-radius: 14px; padding: 18px 16px 18px; box-shadow: 0 3px 10px rgba(0,0,0,.035); }
.login-card h2 { font-size: 15px; margin-bottom: 6px; }
.description { color: #777783; font-size: 10px; line-height: 1.5; margin-bottom: 12px; }
.alert-err { background: #feecec; color: #c62828; padding: 8px 10px; border-radius: 8px; font-size: 10px; margin-bottom: 10px; font-weight: bold; }
.roles { display: flex; background: #f0eff6; border-radius: 9px; padding: 3px; margin-bottom: 14px; }
.role { width: 33.33%; height: 34px; border: none; border-radius: 7px; background: transparent; color: #555565; font-size: 10px; cursor: pointer; }
.role.active { background: white; color: #07349b; font-weight: bold; box-shadow: 0 2px 5px rgba(0,0,0,.08); }
.field { margin-bottom: 12px; }
.field label { display: block; font-size: 10px; font-weight: bold; margin-bottom: 6px; }
.input-box { display: flex; align-items: center; height: 38px; border: 1px solid #d9d8df; border-radius: 9px; padding: 0 9px; }
.input-box:focus-within { border-color: #07349b; }
.input-box svg { width: 15px; height: 15px; margin-right: 8px; flex-shrink: 0; stroke: #555; fill: none; stroke-width: 1.7; }
.input-box input { width: 100%; min-width: 0; height: 100%; border: none; outline: none; background: transparent; font-size: 10px; }
.show-password { border: none; background: transparent; color: #333; font-size: 10px; cursor: pointer; }
.submit { width: 100%; height: 39px; border: none; border-radius: 9px; background: #07349b; color: white; font-size: 11px; font-weight: bold; cursor: pointer; margin-top: 2px; }
.submit:hover { background: #052b80; }
.demo-box { margin-top: 12px; background: #f0f4ff; border-radius: 8px; padding: 8px; font-size: 9px; color: #24416f; line-height: 1.5; }
.forgot { display: block; text-align: center; color: #07349b; text-decoration: none; font-size: 10px; font-weight: bold; margin-top: 12px; padding-top: 10px; border-top: 1px solid #eeeeee; }
@media(max-width: 500px) {
    body { background: #fbfaff; }
    .phone { width: 100%; height: 100dvh; margin: 0; border: none; border-radius: 0; }
}
</style>
</head>
<body>
<div class="phone">
    <?php if (!$error): ?>
    <section id="splash">
        <div class="splash-content">
            <h1>Peminatan SMA</h1>
            <p>Pilih mapel sesuai minat dan kemampuanmu</p>
            <div class="splash-line"></div>
        </div>
    </section>
    <?php endif; ?>

    <section id="login">
        <div class="school-name">SMA Negeri · Panduan Pemilihan Mapel Pilihan</div>
        <div class="brand">
            <div class="logo">
                <svg viewBox="0 0 24 24">
                    <path d="M12 3 1 9l11 6 11-6-11-6Z"/>
                    <path d="M5 11.2V16c4.2 3.1 9.8 3.1 14 0v-4.8l-7 3.8-7-3.8Z"/>
                    <path d="M22 9v7" stroke="white" stroke-width="1.5" fill="none"/>
                    <circle cx="22" cy="17.5" r="1"/>
                </svg>
            </div>
            <h1>Peminatan SMA</h1>
            <p>Sistem pemilihan mata<br>pelajaran pilihan Fase E</p>
        </div>

        <div class="login-card">
            <h2>Masuk ke Sistem</h2>
            <p class="description">Username dan kata sandi seluruh akun dibuatkan oleh admin sekolah.</p>

            <?php if ($error): ?>
                <div class="alert-err"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="roles">
                <button class="role <?= $selected_role=='siswa'?'active':'' ?>" type="button" onclick="changeRole('siswa',this)">Siswa</button>
                <button class="role <?= $selected_role=='guru'?'active':'' ?>" type="button" onclick="changeRole('guru',this)">Guru BK</button>
                <button class="role <?= $selected_role=='admin'?'active':'' ?>" type="button" onclick="changeRole('admin',this)">Admin</button>
            </div>

            <form method="POST" action="">
                <input type="hidden" name="role_login" id="roleLogin" value="<?= htmlspecialchars($selected_role) ?>">
                <div class="field">
                    <label id="usernameLabel">NISN (siswa)</label>
                    <div class="input-box">
                        <svg viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="15" rx="2"/><path d="M9 5V3h6v2M8 10h8M8 14h5"/></svg>
                        <input type="text" name="username" id="username" placeholder="Masukkan NISN" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="field">
                    <label>Kata Sandi</label>
                    <div class="input-box">
                        <svg viewBox="0 0 24 24"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                        <input type="password" name="password" id="password" placeholder="Masukkan kata sandi" required>
                        <button type="button" class="show-password" onclick="togglePassword()" id="showButton">Lihat</button>
                    </div>
                </div>

                <button type="submit" class="submit" id="submitButton">Masuk</button>
            </form>

            <a href="#" class="forgot" onclick="event.preventDefault();alert('Silakan hubungi admin sekolah untuk bantuan akun.')">Lupa username atau kata sandi?</a>
        </div>
    </section>
</div>

<script>
window.addEventListener("load", function() {
    const splash = document.getElementById("splash");
    if (splash) {
        setTimeout(function() {
            splash.style.display = "none";
            document.getElementById("login").style.display = "block";
        }, 1600);
    }
});

function changeRole(role, button) {
    document.getElementById("roleLogin").value = role;
    document.querySelectorAll(".role").forEach(item => item.classList.remove("active"));
    button.classList.add("active");

    const label = document.getElementById("usernameLabel");
    const username = document.getElementById("username");
    const submit = document.getElementById("submitButton");

    if (role === "siswa") {
        label.textContent = "NISN (siswa)";
        username.placeholder = "Masukkan NISN (0081234567)";
        submit.textContent = "Masuk";
    } else if (role === "guru") {
        label.textContent = "NIP / Username Guru BK";
        username.placeholder = "Masukkan NIP (198501012010011001)";
        submit.textContent = "Masuk sebagai Guru BK";
    } else {
        label.textContent = "Username Admin";
        username.placeholder = "Masukkan username (admin)";
        submit.textContent = "Masuk sebagai Admin";
    }
}

function togglePassword() {
    const password = document.getElementById("password");
    const button = document.getElementById("showButton");
    if (password.type === "password") {
        password.type = "text";
        button.textContent = "Sembunyi";
    } else {
        password.type = "password";
        button.textContent = "Lihat";
    }
}
</script>
</body>
</html>
