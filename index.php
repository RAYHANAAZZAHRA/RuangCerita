<?php
require_once 'config.php';

// Wajib login untuk masuk ke Ruang Cerita
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'penyampai_lara';

$label_peran = 'Penyampai Lara';
if ($role === 'pelipur_lara') {
    $label_peran = 'Pelipur Lara';
} elseif ($role === 'admin') {
    $label_peran = 'Pengelola';
}

// Cek apakah Pelipur Lara memiliki tanggapan yang sedang dilaporkan
$ada_laporan = false;
if ($role === 'pelipur_lara') {
    $stmt_notif = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM laporan l
        JOIN tanggapan t ON l.target_id = t.id
        WHERE l.target_tipe = 'tanggapan'
          AND l.status = 'menunggu'
          AND t.user_id = ?
    ");
    $stmt_notif->bind_param("i", $user_id);
    $stmt_notif->execute();
    $jumlah_laporan = (int) ($stmt_notif->get_result()->fetch_assoc()['total'] ?? 0);
    $ada_laporan = $jumlah_laporan > 0;
    $stmt_notif->close();
}

// Atur filter privasi cerita berdasarkan peran
if ($role === 'admin' || $role === 'pelipur_lara') {
    $sql = "SELECT c.*, u.nama_samaran,
            (SELECT COUNT(*) FROM tanggapan t WHERE t.cerita_id = c.id) AS total_tanggapan
            FROM cerita c
            JOIN users u ON c.user_id = u.id
            ORDER BY c.created_at DESC";
    $result = $conn->query($sql);
} else {
    $stmt = $conn->prepare("SELECT c.*, u.nama_samaran,
            (SELECT COUNT(*) FROM tanggapan t WHERE t.cerita_id = c.id) AS total_tanggapan
            FROM cerita c
            JOIN users u ON c.user_id = u.id
            WHERE c.privasi = 'publik' OR c.user_id = ?
            ORDER BY c.created_at DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda - Ruang Cerita</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">

    <!-- Navbar -->
    <nav class="bg-white border-b border-slate-200 sticky top-0 z-10">
        <div class="max-w-4xl mx-auto px-4 py-3.5 flex items-center justify-between">
            <div>
                <a href="index.php" class="text-xl font-bold text-teal-700">Ruang Cerita</a>
                <p class="text-xs text-slate-400 hidden sm:block">Tempat segala kisah berlabuh dan setiap jiwa saling menguatkan</p>
            </div>
            <div class="flex items-center gap-3">
                <?php if ($role === 'admin'): ?>
                    <a href="admin/index.php" class="text-xs bg-slate-800 hover:bg-slate-700 text-white px-3 py-1.5 rounded-full font-medium transition">
                        Ruang Pengelola
                    </a>
                <?php endif; ?>
                <span class="text-xs bg-teal-50 text-teal-700 border border-teal-200 px-2.5 py-1 rounded-full font-medium">
                    <?= htmlspecialchars($_SESSION['nama_samaran']) ?>
                    (<?= $label_peran ?>)
                </span>
                <a href="logout.php" class="text-sm text-rose-600 hover:underline font-medium">Keluar</a>
            </div>
        </div>
    </nav>

    <!-- Konten Utama -->
    <main class="max-w-4xl mx-auto px-4 py-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Beranda Kisah</h1>
            </div>
            <?php if ($role === 'penyampai_lara'): ?>
                <a href="tambah_cerita.php"
                    class="inline-flex items-center justify-center bg-teal-600 hover:bg-teal-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition shadow-sm">
                    + Titipkan Cerita
                </a>
            <?php endif; ?>
        </div>

        <!-- Notifikasi Laporan untuk Pelipur Lara -->
        <?php if ($role === 'pelipur_lara' && $ada_laporan): ?>
            <div class="bg-amber-50 border border-amber-200 text-amber-900 rounded-2xl p-4 mb-6">
                <p class="text-sm font-medium">
                    Tanggapanmu sedang dalam peninjauan pengelola
                </p>
            </div>
        <?php endif; ?>

        <?php if ($result->num_rows === 0): ?>
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center">
                <p class="text-slate-500 mb-3">Belum ada kisah yang berlabuh di ruang ini</p>
                <?php if ($role === 'penyampai_lara'): ?>
                    <a href="tambah_cerita.php" class="text-teal-600 font-medium text-sm hover:underline">Jadilah yang pertama menitipkan cerita &rarr;</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php while ($row = $result->fetch_assoc()): ?>
                    <article class="bg-white rounded-2xl border border-slate-200 p-6 hover:border-teal-300 transition shadow-sm">
                        <div class="flex items-center justify-between text-xs text-slate-400 mb-2">
                            <div class="flex items-center gap-2">
                                <span class="font-medium text-slate-600"><?= htmlspecialchars($row['nama_samaran']) ?></span>
                                <?php if (($row['privasi'] ?? 'publik') === 'privat'): ?>
                                    <span class="bg-amber-50 text-amber-700 border border-amber-200 px-2 py-0.5 rounded-full text-[11px]">
                                        Privat
                                    </span>
                                <?php endif; ?>
                            </div>
                            <span><?= date('d M Y, H:i', strtotime($row['created_at'])) ?></span>
                        </div>
                        <h2 class="text-lg font-bold text-slate-800 mb-2">
                            <a href="detail_cerita.php?id=<?= $row['id'] ?>" class="hover:text-teal-700 transition">
                                <?= htmlspecialchars($row['judul']) ?>
                            </a>
                        </h2>
                        <p class="text-sm text-slate-600 leading-relaxed line-clamp-3 mb-4">
                            <?= nl2br(htmlspecialchars($row['isi'])) ?>
                        </p>
                        <div class="flex items-center justify-between pt-3 border-t border-slate-100 text-xs">
                            <span class="text-slate-500"><?= $row['total_tanggapan'] ?> pelukan kata (tanggapan)</span>
                            <div class="flex items-center gap-3">
                                <?php if ($role === 'admin' || (int) $row['user_id'] === $user_id): ?>
                                    <a href="hapus_cerita.php?id=<?= $row['id'] ?>"
                                       onclick="return confirm('Yakin ingin menghapus cerita ini?');"
                                       class="text-rose-600 font-medium hover:underline">
                                        Hapus
                                    </a>
                                <?php endif; ?>
                                <a href="detail_cerita.php?id=<?= $row['id'] ?>" class="text-teal-600 font-medium hover:underline">
                                    <?= $role === 'admin' ? 'Baca Cerita &rarr;' : 'Baca &amp; Tanggapi &rarr;' ?>
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </main>

</body>
</html>