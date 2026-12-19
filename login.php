<?php
require_once 'config.php';

// Jika sudah login, langsung arahkan ke halaman yang sesuai
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/index.php");
    } else {
        header("Location: index.php");
    }
    exit;
}

$pesan = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, password, nama_samaran, role, status_akun FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        if (password_verify($password, $user['password'])) {
            if ($user['status_akun'] === 'menunggu') {
                $pesan = "Akun Pelipur Lara Anda masih menunggu persetujuan Admin";
            } elseif ($user['status_akun'] === 'diblokir') {
                $pesan = "Akun Anda telah diblokir oleh Admin karena pelanggaran ketentuan.";
            } else {
                // Simpan data sesi login
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['nama_samaran'] = $user['nama_samaran'];
                $_SESSION['role'] = $user['role'];

                if ($user['role'] === 'admin') {
                    header("Location: admin/index.php");
                } else {
                    header("Location: index.php");
                }
                exit;
            }
        } else {
            $pesan = "Kata sandi yang Anda masukkan salah.";
        }
    } else {
        $pesan = "Email tidak ditemukan. Silakan daftar terlebih dahulu.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Ruang Cerita</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex items-center justify-center p-4">

    <div class="bg-white max-w-md w-full rounded-2xl shadow-sm border border-slate-200 p-8">
        <div class="text-center mb-6">
            <h1 class="text-2xl font-bold text-teal-700">Ruang Cerita</h1>
            <p class="text-sm text-slate-500 mt-1">Tempat segala kisah berlabuh dan setiap jiwa saling menguatkan</p>
        </div>

        <?php if ($pesan): ?>
            <div class="mb-4 p-3 rounded-lg text-sm bg-rose-50 text-rose-800 border border-rose-200">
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
                <input type="password" name="password" required placeholder="Masukkan kata sandi"
                    class="w-full px-3.5 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500">
            </div>

            <button type="submit"
                class="w-full bg-teal-600 hover:bg-teal-700 text-white font-medium py-2.5 rounded-lg transition">
                Masuk
            </button>
        </form>

        <p class="text-center text-sm text-slate-500 mt-6">
            Belum punya akun? <a href="register.php" class="text-teal-600 font-medium hover:underline">Daftar sekarang</a>
        </p>
    </div>

</body>
</html>