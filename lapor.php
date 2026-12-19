<?php
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Khusus Penyampai Lara saja yang boleh mengakses halaman pelaporan
if (($_SESSION['role'] ?? '') !== 'penyampai_lara') {
    header("Location: index.php");
    exit;
}

$tipe = $_GET['tipe'] ?? '';
$target_id = intval($_GET['id'] ?? 0);

// Khusus pelaporan tanggapan saja
if ($tipe !== 'tanggapan' || $target_id <= 0) {
    header("Location: index.php");
    exit;
}

$pelapor_id = (int) $_SESSION['user_id'];
$batas_laporan = 3;

// Hitung berapa kali pengguna ini sudah melaporkan tanggapan yang sama
$stmt_cek = $conn->prepare("SELECT COUNT(*) AS total FROM laporan WHERE pelapor_id = ? AND target_tipe = ? AND target_id = ?");
$stmt_cek->bind_param("isi", $pelapor_id, $tipe, $target_id);
$stmt_cek->execute();
$jumlah_laporan = (int) ($stmt_cek->get_result()->fetch_assoc()['total'] ?? 0);
$stmt_cek->close();

$batas_tercapai = $jumlah_laporan >= $batas_laporan;

$error = '';
$sukses = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $alasan = trim($_POST['alasan'] ?? '');

    if ($batas_tercapai) {
        $error = 'Batas pelaporan telah tercapai (3/3).';
    } elseif ($alasan === '') {
        $error = 'Mohon tuliskan alasan pelaporan.';
    } else {
        $stmt = $conn->prepare("INSERT INTO laporan (pelapor_id, target_tipe, target_id, alasan) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isis", $pelapor_id, $tipe, $target_id, $alasan);

        if ($stmt->execute()) {
            $sukses = true;
            $jumlah_laporan++;
            $batas_tercapai = $jumlah_laporan >= $batas_laporan;
        } else {
            $error = 'Gagal mengirim laporan. Silakan coba lagi.';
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
    <title>Laporkan Tanggapan - Ruang Cerita</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">

    <nav class="bg-white border-b border-slate-200">
        <div class="max-w-4xl mx-auto px-4 py-4 flex items-center justify-between">
            <div>
                <a href="index.php" class="text-xl font-medium text-teal-700">Ruang Cerita</a>
                <p class="text-xs text-slate-500">Tempat segala kisah berlabuh dan setiap jiwa saling menguatkan</p>
            </div>
            <a href="index.php" class="text-sm text-slate-600 hover:text-teal-700">&larr; Kembali ke Beranda</a>
        </div>
    </nav>

    <main class="max-w-lg mx-auto px-4 py-12">
        <div class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-sm">
            <h1 class="text-xl font-medium text-slate-800 mb-1">
                Laporkan Tanggapan
            </h1>
            <p class="text-sm text-slate-500 mb-6">
                Bantu kami menjaga Ruang Cerita tetap aman, hangat, dan bebas dari penghakiman
            </p>

            <?php if ($sukses): ?>
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-4 rounded-xl text-sm space-y-3">
                    <p>Terima kasih, laporanmu telah diterima.</p>
                    <p class="text-xs">Pengelola akan segera meninjau tanggapan ini demi keamanan bersama.</p>
                    <a href="index.php" class="inline-block mt-2 px-4 py-2 bg-teal-600 text-white rounded-lg text-xs hover:bg-teal-700">
                        Kembali ke Beranda
                    </a>
                </div>
            <?php elseif ($batas_tercapai): ?>
                <div class="bg-amber-50 border border-amber-200 text-amber-800 px-4 py-4 rounded-xl text-sm space-y-3">
                    <p>Batas pelaporan telah tercapai (3/3)</p>
                    <p class="text-xs">Laporanmu untuk tanggapan ini sudah tercatat dalam antrean Pengelola. Terima kasih sudah ikut merawat kenyamanan Ruang Cerita.</p>
                    <a href="index.php" class="inline-block mt-2 px-4 py-2 bg-teal-600 text-white rounded-lg text-xs hover:bg-teal-700">
                        Kembali ke Beranda
                    </a>
                </div>
            <?php else: ?>
                <?php if ($error): ?>
                    <div class="bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl text-sm mb-4">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-4">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="alasan" class="block text-sm text-slate-700">Alasan Pelaporan</label>
                            <span class="text-xs text-slate-400">Laporan <?= $jumlah_laporan ?>/<?= $batas_laporan ?></span>
                        </div>
                        <textarea id="alasan" name="alasan" rows="4" required
                                  placeholder="Jelaskan mengapa tanggapan ini perlu ditinjau..."
                                  class="w-full px-4 py-3 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-rose-500 text-sm"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <a href="javascript:history.back()" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-50 text-sm">
                            Batal
                        </a>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-sm transition">
                            Kirim Laporan
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </main>

</body>
</html>