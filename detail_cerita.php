<?php
require 'config.php';

// Wajib login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id   = (int) $_SESSION['user_id'];
$role      = $_SESSION['role'] ?? 'penyampai_lara';
$cerita_id = intval($_GET['id'] ?? 0);

if ($cerita_id <= 0) {
    header("Location: index.php");
    exit;
}

// Ambil detail cerita & penulis (cek dulu sebelum proses apa pun)
$stmt = $conn->prepare("
    SELECT c.id, c.user_id, c.judul, c.isi, c.privasi, c.created_at, u.nama_samaran 
    FROM cerita c 
    JOIN users u ON c.user_id = u.id 
    WHERE c.id = ?
");
$stmt->bind_param("i", $cerita_id);
$stmt->execute();
$result = $stmt->get_result();
$cerita = $result->fetch_assoc();
$stmt->close();

if (!$cerita) {
    header("Location: index.php");
    exit;
}

// Kunci akses cerita privat: hanya penulis, Pelipur Lara, dan Pengelola (admin) yang boleh membuka
$privasi = $cerita['privasi'] ?? 'publik';
if (
    $privasi === 'privat' &&
    $role !== 'admin' &&
    $role !== 'pelipur_lara' &&
    (int) $cerita['user_id'] !== $user_id
) {
    header("Location: index.php");
    exit;
}

// Cek aturan untuk Pelipur Lara: jeda 1 jam & batas 1 tanggapan per cerita
$sedang_jeda      = false;
$sisa_menit       = 0;
$sudah_menanggapi = false;

if ($role === 'pelipur_lara') {
    $stmt_cek_t = $conn->prepare("SELECT COUNT(*) AS total FROM tanggapan WHERE cerita_id = ? AND user_id = ?");
    $stmt_cek_t->bind_param("ii", $cerita_id, $user_id);
    $stmt_cek_t->execute();
    $sudah_menanggapi = ((int) ($stmt_cek_t->get_result()->fetch_assoc()['total'] ?? 0)) > 0;
    $stmt_cek_t->close();

    $stmt_jeda = $conn->prepare("
        SELECT GREATEST(0, 3600 - TIMESTAMPDIFF(SECOND, l.created_at, NOW())) AS sisa_detik
        FROM laporan l
        JOIN tanggapan t ON l.target_id = t.id
        WHERE l.target_tipe = 'tanggapan'
          AND l.status = 'menunggu'
          AND t.user_id = ?
        ORDER BY l.created_at DESC
        LIMIT 1
    ");
    $stmt_jeda->bind_param("i", $user_id);
    $stmt_jeda->execute();
    $row_jeda = $stmt_jeda->get_result()->fetch_assoc();
    $stmt_jeda->close();

    if ($row_jeda && (int) $row_jeda['sisa_detik'] > 0) {
        $sedang_jeda = true;
        $sisa_menit  = (int) ceil(((int) $row_jeda['sisa_detik']) / 60);
    }
}

$error = '';
$sukses = '';

// Proses kirim tanggapan (Khusus Pelipur Lara)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_tanggapan'])) {
    if ($role === 'pelipur_lara') {
        if ($sedang_jeda) {
            $error = "Kamu belum dapat mengirim tanggapan sementara waktu. Silakan coba lagi dalam sekitar {$sisa_menit} menit.";
        } elseif ($sudah_menanggapi) {
            $error = 'Kamu sudah mengirimkan tanggapan untuk kisah ini.';
        } else {
            $isi_tanggapan = trim($_POST['isi_tanggapan'] ?? '');

            if ($isi_tanggapan === '') {
                $error = 'Tanggapan tidak boleh kosong.';
            } else {
                $stmt = $conn->prepare("INSERT INTO tanggapan (cerita_id, user_id, isi) VALUES (?, ?, ?)");
                $stmt->bind_param("iis", $cerita_id, $user_id, $isi_tanggapan);
                if ($stmt->execute()) {
                    header("Location: detail_cerita.php?id=" . $cerita_id . "&status=terkirim");
                    exit;
                } else {
                    $error = 'Gagal mengirim tanggapan.';
                }
                $stmt->close();
            }
        }
    } else {
        $error = 'Hanya Pelipur Lara yang dapat menuliskan tanggapan.';
    }
}

if (isset($_GET['status']) && $_GET['status'] === 'terkirim') {
    $sukses = 'Tanggapanmu telah dikirim untuk menguatkan';
}

// Ambil semua tanggapan untuk cerita ini
$stmt_t = $conn->prepare("
    SELECT t.id, t.isi, t.created_at, u.nama_samaran, u.role 
    FROM tanggapan t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.cerita_id = ? 
    ORDER BY t.created_at ASC
");
$stmt_t->bind_param("i", $cerita_id);
$stmt_t->execute();
$daftar_tanggapan = $stmt_t->get_result();
$stmt_t->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($cerita['judul']) ?> - Ruang Cerita</title>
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
                <a href="index.php" class="text-slate-600 hover:text-teal-700 font-medium">&larr; Beranda</a>
            </div>
        </div>
    </nav>

    <main class="max-w-3xl mx-auto px-4 py-8 space-y-8">

        <!-- Kartu Cerita Utama -->
        <article class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-sm">
            <div class="flex items-center justify-between text-xs text-slate-500 mb-3">
                <div class="flex items-center gap-2">
                    <span>Dititipkan oleh <span class="text-slate-700"><?= htmlspecialchars($cerita['nama_samaran']) ?></span></span>
                    <?php if ($privasi === 'privat'): ?>
                        <span class="bg-amber-50 text-amber-700 border border-amber-200 px-2 py-0.5 rounded-full text-[11px]">
                            Privat
                        </span>
                    <?php endif; ?>
                </div>
                <span><?= date('d M Y, H:i', strtotime($cerita['created_at'])) ?></span>
            </div>

            <h1 class="text-2xl font-bold text-slate-800 mb-4"><?= htmlspecialchars($cerita['judul']) ?></h1>

            <div class="text-slate-700 leading-relaxed whitespace-pre-line">
                <?= htmlspecialchars($cerita['isi']) ?>
            </div>
        </article>

        <!-- Bagian Tanggapan Pelipur Lara -->
        <section class="space-y-4">
            <h2 class="text-lg font-bold text-slate-800">
                Pelukan Kata dari Pelipur Lara (<?= $daftar_tanggapan->num_rows ?>)
            </h2>

            <?php if ($sukses): ?>
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl text-sm">
                    <?= htmlspecialchars($sukses) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl text-sm">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- Form Tanggapan (Hanya tampil jika role Pelipur Lara, belum menanggapi & tidak sedang jeda) -->
            <?php if ($role === 'pelipur_lara'): ?>
                <?php if ($sedang_jeda): ?>
                    <div class="bg-amber-50 border border-amber-200 text-amber-900 rounded-2xl p-5 space-y-1">
                        <p class="text-sm font-medium">Tanggapanmu sedang dalam peninjauan pengelola</p>
                        <p class="text-xs text-amber-800">Silakan coba kembali dalam sekitar <?= $sisa_menit ?> menit.</p>
                    </div>
                <?php elseif ($sudah_menanggapi): ?>
                    <div class="bg-slate-100 border border-slate-200 text-slate-600 px-4 py-3 rounded-xl text-xs">
                        Kamu sudah mengirimkan tanggapan untuk kisah ini.
                    </div>
                <?php else: ?>
                    <form method="POST" class="bg-white border border-teal-200 rounded-2xl p-5 shadow-sm space-y-3">
                        <label for="isi_tanggapan" class="block text-sm font-medium text-teal-800">
                            Tuliskan penguatan sebagai Pelipur Lara
                        </label>
                        <textarea id="isi_tanggapan" name="isi_tanggapan" rows="4" required
                                  placeholder="Dengarkan tanpa menghakimi, kuatkan dengan ketulusan..."
                                  class="w-full px-4 py-3 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500 text-sm"></textarea>
                        <div class="flex justify-end">
                            <button type="submit" name="kirim_tanggapan"
                                    class="px-5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-sm font-medium transition">
                                Kirim Tanggapan
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            <?php elseif ($role === 'penyampai_lara'): ?>
                <div class="bg-slate-100 border border-slate-200 text-slate-600 px-4 py-3 rounded-xl text-xs">
                    Ruang tanggapan khusus diisi oleh relawan Pelipur Lara terverifikasi agar setiap kisah disambut dengan empati
                </div>
            <?php endif; ?>

            <!-- Daftar Tanggapan -->
            <?php if ($daftar_tanggapan->num_rows > 0): ?>
                <div class="space-y-3 pt-2">
                    <?php while ($t = $daftar_tanggapan->fetch_assoc()): ?>
                        <div class="bg-white border border-slate-200 rounded-2xl p-5">
                            <div class="flex items-center justify-between text-xs text-slate-500 mb-2">
                                <span class="font-semibold text-teal-700">
                                    <?= htmlspecialchars($t['nama_samaran']) ?>
                                    <span class="ml-1.5 bg-teal-50 text-teal-700 border border-teal-200 px-2 py-0.5 rounded-full text-[11px] font-normal">
                                        Pelipur Lara
                                    </span>
                                </span>
                                <span><?= date('d M Y, H:i', strtotime($t['created_at'])) ?></span>
                            </div>
                            <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line"><?= htmlspecialchars($t['isi']) ?></p>
                            <?php if ($role === 'penyampai_lara'): ?>
                                <div class="mt-3 flex justify-end">
                                    <a href="lapor.php?tipe=tanggapan&id=<?= $t['id'] ?>" class="text-[11px] text-slate-400 hover:text-rose-600">
                                        Laporkan tanggapan
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="bg-white border border-dashed border-slate-300 rounded-2xl p-6 text-center text-sm text-slate-500">
                    Belum ada tanggapan dari Pelipur Lara untuk kisah ini
                </div>
            <?php endif; ?>
        </section>

    </main>

</body>
</html>