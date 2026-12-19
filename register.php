<?php
require_once 'config.php';

$pesan = "";
$tipe_pesan = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $nama_samaran = trim($_POST['nama_samaran']);
    $role = $_POST['role'];
    $info_pelipur = ($role === 'pelipur_lara') ? trim($_POST['info_pelipur']) : null;
    
    // Penyampai Lara langsung aktif; Pelipur Lara menunggu verifikasi Admin
    $status_akun = ($role === 'pelipur_lara') ? 'menunggu' : 'aktif';

    // Cek apakah email sudah terdaftar
    $cek = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $cek->bind_param("s", $email);
    $cek->execute();
    $cek->store_result();

    if ($cek->num_rows > 0) {
        $pesan = "Email sudah terdaftar. Silakan gunakan email lain atau langsung masuk.";
        $tipe_pesan = "error";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (email, password, nama_samaran, role, info_pelipur, status_akun) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $email, $password, $nama_samaran, $role, $info_pelipur, $status_akun);

        if ($stmt->execute()) {
            if ($role === 'pelipur_lara') {
                $pesan = "Pendaftaran berhasil! Akun Pelipur Lara Anda sedang menunggu persetujuan Admin sebelum dapat menanggapi cerita.";
            } else {
                $pesan = "Pendaftaran berhasil! Silakan masuk menggunakan akun Anda.";
            }
            $tipe_pesan = "sukses";
        } else {
            $pesan = "Terjadi kesalahan saat mendaftar.";
            $tipe_pesan = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Ruang Cerita</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex items-center justify-center p-4">

    <div class="bg-white max-w-md w-full rounded-2xl shadow-sm border border-slate-200 p-8">
        <div class="text-center mb-6">
            <h1 class="text-2xl font-bold text-teal-700">Ruang Cerita</h1>
            <p class="text-sm text-slate-500 mt-1">Tempat segala kisah berlabuh dan setiap jiwa saling menguatkan</p>
        </div>

        <?php if ($pesan): ?>
            <div class="mb-4 p-3 rounded-lg text-sm <?= $tipe_pesan === 'sukses' ? 'bg-teal-50 text-teal-800 border border-teal-200' : 'bg-rose-50 text-rose-800 border border-rose-200' ?>">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                <input type="email" name="email" required placeholder="nama@email.com"
                    class="w-full px-3.5 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Kata Sandi</label>
                <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter"
                    class="w-full px-3.5 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Samaran (Anonim)</label>
                <input type="text" name="nama_samaran" required placeholder="Contoh: Senja Tenang, Langit Biru"
                    class="w-full px-3.5 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500">
                <p class="text-xs text-slate-400 mt-1">Nama asli Anda tidak akan pernah ditampilkan ke publik</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Daftar Sebagai</label>
                <select name="role" id="roleSelect" onchange="togglePelipur()" required
                    class="w-full px-3.5 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 bg-white">
                    <option value="penyampai_lara">Penyampai Lara (Ingin bercerita & didengarkan)</option>
                    <option value="pelipur_lara">Pelipur Lara (Relawan pendengar & pemberi dukungan)</option>
                </select>
            </div>

            <div id="infoPelipurBox" class="hidden">
                <label class="block text-sm font-medium text-slate-700 mb-1">Motivasi / Latar Belakang Singkat</label>
                <textarea name="info_pelipur" rows="2" placeholder="Ceritakan singkat mengapa Anda ingin menjadi Pelipur Lara..."
                    class="w-full px-3.5 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"></textarea>
                <p class="text-xs text-amber-600 mt-1">*Akun Pelipur Lara memerlukan verifikasi Admin terlebih dahulu</p>
            </div>

            <button type="submit"
                class="w-full bg-teal-600 hover:bg-teal-700 text-white font-medium py-2.5 rounded-lg transition">
                Buat Akun
            </button>
        </form>

        <p class="text-center text-sm text-slate-500 mt-6">
            Sudah punya akun? <a href="login.php" class="text-teal-600 font-medium hover:underline">Masuk di sini</a>
        </p>
    </div>

    <script>
        function togglePelipur() {
            const role = document.getElementById('roleSelect').value;
            const box = document.getElementById('infoPelipurBox');
            box.classList.toggle('hidden', role !== 'pelipur_lara');
        }
    </script>
</body>
</html>