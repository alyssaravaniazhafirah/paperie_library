<?php
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';
    $role = $_POST['role'] ?? 'peminjam';
    $account = null;

    if ($action === 'register') {
        try {
            $account = createBorrowerAccount(
                $conn,
                trim($_POST['nama_baru'] ?? ''),
                (string)($_POST['password_baru'] ?? ''),
                trim($_POST['alamat'] ?? ''),
                trim($_POST['no_hp'] ?? '')
            );
            loginUser($account, 'peminjam');
            redirect('index.php?page=buku');
        } catch (Throwable $e) {
            $message = $e->getMessage();
        }
    } else {
        $name = trim($_POST['nama'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $account = authenticateUser($conn, $name, $password, $role);

        if ($account && ($role !== 'petugas' || isStaffUserId((int)$account['id']))) {
            loginUser($account, $role);
            redirect($role === 'petugas' ? 'index.php' : 'index.php?page=buku');
        }
        if ($message === '') {
            $message = 'Nama atau username atau password tidak sesuai.';
        }
    }
}


?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login | PAPERIE LIBRARY</title><script src="https://cdn.tailwindcss.com"></script><link rel="stylesheet" href="assets/css/style.css"></head>
<body class="min-h-screen bg-[#f6f3ed] flex flex-col items-center justify-center p-5">
<div class="grid md:grid-cols-2 max-w-4xl w-full bg-white rounded-3xl overflow-hidden shadow-xl">
 <div class="bg-[#243d35] text-white p-10 flex flex-col justify-between min-h-[520px]">
  <div><div class="text-4xl">✦</div><p class="tracking-[.28em] text-xs mt-8 text-emerald-100">A PLACE FOR EVERY STORY</p><h1 class="text-4xl font-serif mt-3 leading-tight">PAPERIE<br>LIBRARY</h1><p class="mt-5 text-emerald-50/80 leading-relaxed">Ruang untuk menemukan pengetahuan, cerita, dan inspirasi.</p></div>
  <div class="text-sm text-emerald-100/80">PAPERIE LIBRARY</div>
 </div>
 <div class="p-8 md:p-12 flex flex-col justify-center">
  <p class="text-xs tracking-[.2em] text-[#9a7854] font-semibold">PORTAL PERPUSTAKAAN</p><h2 class="text-3xl font-serif text-[#243d35] mt-3">Selamat datang</h2><p class="text-slate-500 mt-2 mb-8">Masuk untuk mengakses katalog buku dan layanan peminjaman.</p>
  <?php if($message): ?><div class="bg-red-50 text-red-700 rounded-xl p-3 mb-4 text-sm"><?=e($message)?></div><?php endif; ?>
  <form method="post" class="space-y-5" id="login-form">
   <input type="hidden" name="action" value="login">
   <div class="flex gap-5 text-sm">
    <label><input type="radio" name="role" value="peminjam" checked> Peminjam</label>
    <label><input type="radio" name="role" value="petugas"> Petugas</label>
   </div>
   <label class="block text-sm font-medium">Nama atau username<input name="nama" required autocomplete="username" class="mt-2 w-full border border-stone-200 rounded-xl px-4 py-3" placeholder="Nama atau username"></label>
   <label class="block text-sm font-medium">Password<input name="password" type="password" required autocomplete="current-password" class="mt-2 w-full border border-stone-200 rounded-xl px-4 py-3" placeholder="Password"></label>
   <button class="w-full bg-[#243d35] text-white rounded-xl py-3 font-semibold">Masuk →</button>
  </form>
  <div class="text-center mt-5">
   <button type="button" id="show-register" class="text-sm font-semibold text-[#426653] underline underline-offset-4">Belum punya akun? Buat akun peminjam</button>
  </div>
  <form method="post" class="space-y-4 mt-5 hidden" id="register-form">
   <input type="hidden" name="action" value="register">
   <h3 class="text-xl font-serif text-[#243d35]">Pendaftaran Peminjam</h3>
   <label class="block text-sm font-medium">Nama lengkap<input name="nama_baru" required autocomplete="name" class="field-input mt-2" placeholder="Nama lengkap"></label>
   <label class="block text-sm font-medium">Password<input name="password_baru" type="password" required minlength="6" autocomplete="new-password" class="field-input mt-2" placeholder="Buat password (min. 6 karakter)"></label>
   <label class="block text-sm font-medium">Alamat<textarea name="alamat" required rows="2" class="field-input mt-2" placeholder="Alamat lengkap"></textarea></label>
   <label class="block text-sm font-medium">Nomor HP<input name="no_hp" required inputmode="tel" class="field-input mt-2" placeholder="08xxxxxxxxxx"></label>
   <button class="w-full bg-[#243d35] text-white rounded-xl py-3 font-semibold">Buat Akun & Masuk →</button>
   <button type="button" id="show-login" class="w-full border border-stone-300 rounded-xl py-3">Kembali ke Login</button>
  </form>
  <script>
   document.getElementById('show-register').addEventListener('click', function () {
     document.getElementById('login-form').classList.add('hidden');
     this.classList.add('hidden');
     document.getElementById('register-form').classList.remove('hidden');
   });
   document.getElementById('show-login').addEventListener('click', function () {
     document.getElementById('register-form').classList.add('hidden');
     document.getElementById('login-form').classList.remove('hidden');
     document.getElementById('show-register').classList.remove('hidden');
   });
  </script>
 </div>
</div>
<script src="assets/js/app.js?v=20261219" defer></script>
</body></html>