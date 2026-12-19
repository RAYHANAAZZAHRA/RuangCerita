<?php
require 'config.php';

// Wajib login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Hanya Penyampai Lara yang boleh menitipkan cerita
if (($_SESSION['role'] ?? '') !== 'penyampai_lara') {
    header("Location: " . (($_SESSION['role'] ?? '') === 'admin' ? 'admin/index.php' : 'index.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul   = trim($_POST['judul'] ?? '');
    $isi     = trim($_POST['isi'] ?? '');
    $privasi = ($_POST['privasi'] ?? 'publik') === 'privat' ? 'privat' : 'publik';
    $user_id = $_SESSION['user_id'];

    if ($judul === '' || $isi === '') {
        $error = 'Judul dan isi cerita tidak boleh kosong.';
    } else {
        $stmt = $conn->prepare("INSERT INTO cerita (user_id, judul, isi, privasi) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $user_id, $judul, $isi, $privasi);

        if ($stmt->execute()) {
            header("Location: index.php");
            exit;
        } else {
            $error = 'Gagal menyimpan cerita. Silakan coba lagi.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Titipkan Cerita - Ruang Cerita</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">

    <!-- Navbar -->
    <nav class="bg-white border-b border-slate-200">
        <div class="max-w-4xl mx-auto px-4 py-4 flex items-center justify-between">
            <div>
                <a href="index.php" class="text-xl font-bold text-teal-700">Ruang Cerita</a>
                <p class="text-xs text-slate-500">Tempat segala kisah berlabuh dan setiap jiwa saling menguatkan</p>
            </div>
            <div class="flex items-center gap-3 text-sm">
                <span class="bg-teal-50 text-teal-700 border border-teal-200 px-3 py-1 rounded-full font-medium">
                    <?= htmlspecialchars($_SESSION['nama_samaran']) ?>
                </span>
                <a href="index.php" class="text-slate-600 hover:text-teal-700 font-medium">Kembali</a>
            </div>
        </div>
    </nav>

    <!-- Form Titipkan Cerita -->
    <main class="max-w-2xl mx-auto px-4 py-10">
        <div class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-sm">
            <h1 class="text-2xl font-bold text-slate-800 mb-1">Titipkan Ceritamu</h1>
            <p class="text-sm text-slate-500 mb-6">Tuliskan apa pun yang sedang memberatkan langkahmu</p>

            <?php if ($error): ?>
                <div class="bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl text-sm mb-5">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-5">
                <div>
                    <label for="judul" class="block text-sm font-medium text-slate-700 mb-1">Judul Kisah</label>
                    <input type="text" id="judul" name="judul" required
                           placeholder="Misal: Lelah yang tak sempat terucap"
                           value="<?= htmlspecialchars($_POST['judul'] ?? '') ?>"
                           class="w-full px-4 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500">
                </div>

                <div>
                    <label for="isi" class="block text-sm font-medium text-slate-700 mb-1">Isi Cerita</label>
                    <textarea id="isi" name="isi" rows="7" required
                              placeholder="Tuangkan semuanya di sini perlahan"
                              class="w-full px-4 py-3 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500"><?= htmlspecialchars($_POST['isi'] ?? '') ?></textarea>
                </div>

                <div>
                    <span class="block text-sm font-medium text-slate-700 mb-2">Siapa yang boleh membaca?</span>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <label class="flex items-start gap-2.5 p-3 border border-slate-200 rounded-xl cursor-pointer hover:border-teal-300 transition">
                            <input type="radio" name="privasi" value="publik" class="mt-0.5 accent-teal-600"
                                <?= (($_POST['privasi'] ?? 'publik') === 'publik') ? 'checked' : '' ?>>
                            <span>
                                <span class="block text-sm font-medium text-slate-800">Publik</span>
                                <span class="block text-xs text-slate-500">Tampil di beranda untuk semua pengguna</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2.5 p-3 border border-slate-200 rounded-xl cursor-pointer hover:border-amber-300 transition">
                            <input type="radio" name="privasi" value="privat" class="mt-0.5 accent-amber-600"
                                <?= (($_POST['privasi'] ?? '') === 'privat') ? 'checked' : '' ?>>
                            <span>
                                <span class="block text-sm font-medium text-slate-800">Privat</span>
                                <span class="block text-xs text-slate-500">Berlabuh dengan tenang di antara dirimu dan Pelipur Lara</span>
                            </span>
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <a href="index.php" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-50 text-sm font-medium">
                        Batal
                    </a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-medium shadow-sm transition">
                        Labuhkan Cerita
                    </button>
                </div>
            </form>
        </div>
    </main>

</body>
</html>