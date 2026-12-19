<?php
require_once '../config.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$pesan = $_SESSION['admin_pesan'] ?? '';
unset($_SESSION['admin_pesan']);

// 1. Proses menyetujui akun Pelipur Lara yang menunggu verifikasi
if (isset($_GET['setujui'])) {
    $target_id = (int) $_GET['setujui'];
    $stmt = mysqli_prepare($conn, "UPDATE users SET status_akun = 'aktif' WHERE id = ? AND role = 'pelipur_lara'");
    mysqli_stmt_bind_param($stmt, "i", $target_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $_SESSION['admin_pesan'] = "Akun Pelipur Lara berhasil disetujui dan kini sudah aktif.";
    header("Location: index.php");
    exit;
}

// 2. Proses mengangkat / menurunkan peran relawan dengan prepared statement
if (isset($_GET['angkat'])) {
    $target_id = (int) $_GET['angkat'];
    $stmt = mysqli_prepare($conn, "UPDATE users SET role = 'pelipur_lara', status_akun = 'aktif' WHERE id = ? AND role = 'penyampai_lara'");
    mysqli_stmt_bind_param($stmt, "i", $target_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $_SESSION['admin_pesan'] = "Pengguna berhasil diangkat menjadi relawan Pelipur Lara.";
    header("Location: index.php");
    exit;
}

if (isset($_GET['turunkan'])) {
    $target_id = (int) $_GET['turunkan'];
    $stmt = mysqli_prepare($conn, "UPDATE users SET role = 'penyampai_lara', status_akun = 'aktif' WHERE id = ? AND role = 'pelipur_lara'");
    mysqli_stmt_bind_param($stmt, "i", $target_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $_SESSION['admin_pesan'] = "Peran relawan dikembalikan menjadi Penyampai Lara.";
    header("Location: index.php");
    exit;
}

// 3. Proses menindaklanjuti laporan dengan prepared statement
if (isset($_GET['hapus_laporan'], $_GET['jenis'], $_GET['target_id'])) {
    $laporan_id = (int) $_GET['hapus_laporan'];
    $jenis = $_GET['jenis'];
    $target_id = (int) $_GET['target_id'];

    if ($jenis === 'cerita') {
        $stmt = mysqli_prepare($conn, "DELETE FROM cerita WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $target_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } elseif ($jenis === 'tanggapan') {
        $stmt = mysqli_prepare($conn, "DELETE FROM tanggapan WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $target_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    $stmt_lap = mysqli_prepare($conn, "UPDATE laporan SET status = 'selesai' WHERE id = ?");
    mysqli_stmt_bind_param($stmt_lap, "i", $laporan_id);
    mysqli_stmt_execute($stmt_lap);
    mysqli_stmt_close($stmt_lap);
    $_SESSION['admin_pesan'] = "Konten bermasalah dihapus dan laporan ditandai selesai.";
    header("Location: index.php");
    exit;
}

if (isset($_GET['abaikan_laporan'])) {
    $laporan_id = (int) $_GET['abaikan_laporan'];
    $stmt = mysqli_prepare($conn, "UPDATE laporan SET status = 'selesai' WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $laporan_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $_SESSION['admin_pesan'] = "Laporan ditandai selesai tanpa menghapus konten.";
    header("Location: index.php");
    exit;
}

// 4. Ambil statistik ringkas
$total_pengguna = (int) (mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role != 'admin'"))['total'] ?? 0);
$total_pelipur  = (int) (mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'pelipur_lara' AND status_akun = 'aktif'"))['total'] ?? 0);
$total_cerita   = (int) (mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM cerita"))['total'] ?? 0);
$total_laporan  = (int) (mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM laporan WHERE status = 'menunggu'"))['total'] ?? 0);

$users_result = mysqli_query($conn, "SELECT id, nama_samaran, email, role, status_akun, created_at FROM users WHERE role != 'admin' ORDER BY created_at DESC");
$laporan_result = mysqli_query($conn, "SELECT l.*, u.nama_samaran AS pelapor FROM laporan l LEFT JOIN users u ON l.pelapor_id = u.id WHERE l.status = 'menunggu' ORDER BY l.created_at DESC");
$riwayat_result = mysqli_query($conn, "SELECT l.*, u.nama_samaran AS pelapor FROM laporan l LEFT JOIN users u ON l.pelapor_id = u.id WHERE l.status = 'selesai' ORDER BY l.created_at DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ruang Kendali Pengelola - Ruang Cerita</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">

    <nav class="bg-white border-b border-slate-200 px-6 py-4">
        <div class="max-w-5xl mx-auto flex justify-between items-center">
            <div>
                <h1 class="text-lg text-teal-700 font-medium">Ruang Kendali Pengelola</h1>
                <p class="text-xs text-slate-500">Ruang Cerita — Area Administrasi</p>
            </div>
            <div class="flex items-center gap-4 text-sm">
                <a href="../index.php" class="text-slate-600 hover:text-teal-700">Lihat Beranda</a>
                <a href="../logout.php" class="text-rose-600 hover:text-rose-700">Keluar</a>
            </div>
        </div>
    </nav>

    <main class="max-w-5xl mx-auto px-6 py-8 space-y-8">
        <?php if ($pesan): ?>
            <div class="bg-teal-50 border border-teal-200 text-teal-800 px-4 py-3 rounded-xl text-sm">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <!-- Ringkasan Statistik -->
        <section class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <p class="text-xs text-slate-500 mb-1">Total Pengguna</p>
                <p class="text-2xl text-slate-800"><?= $total_pengguna ?></p>
                <p class="text-[11px] text-slate-400 mt-1">akun terdaftar</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <p class="text-xs text-slate-500 mb-1">Pelipur Lara</p>
                <p class="text-2xl text-teal-700"><?= $total_pelipur ?></p>
                <p class="text-[11px] text-slate-400 mt-1">relawan aktif</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <p class="text-xs text-slate-500 mb-1">Total Cerita</p>
                <p class="text-2xl text-slate-800"><?= $total_cerita ?></p>
                <p class="text-[11px] text-slate-400 mt-1">kisah berlabuh</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <p class="text-xs text-slate-500 mb-1">Laporan Menunggu</p>
                <p class="text-2xl <?= $total_laporan > 0 ? 'text-rose-600' : 'text-slate-800' ?>"><?= $total_laporan ?></p>
                <p class="text-[11px] text-slate-400 mt-1">perlu ditinjau</p>
            </div>
        </section>

        <!-- Daftar Pengguna & Relawan -->
        <section class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <h2 class="text-base font-medium text-slate-800 mb-1">Daftar Pengguna & Relawan</h2>
            <p class="text-xs text-slate-500 mb-4">Angkat pengguna terpercaya menjadi Pelipur Lara agar dapat menanggapi cerita.</p>

            <?php if (mysqli_num_rows($users_result) === 0): ?>
                <p class="text-sm text-slate-400 py-4">Belum ada pengguna lain yang terdaftar selain akun pengelola ini.</p>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 text-slate-500 text-xs">
                                <th class="py-2.5 px-3">Nama Samaran</th>
                                <th class="py-2.5 px-3">Email</th>
                                <th class="py-2.5 px-3">Peran Saat Ini</th>
                                <th class="py-2.5 px-3 text-right">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php while ($u = mysqli_fetch_assoc($users_result)): ?>
                                <?php $status_akun = $u['status_akun'] ?? 'aktif'; ?>
                                <tr>
                                    <td class="py-3 px-3"><?= htmlspecialchars($u['nama_samaran']) ?></td>
                                    <td class="py-3 px-3 text-slate-500"><?= htmlspecialchars($u['email']) ?></td>
                                    <td class="py-3 px-3">
                                        <?php if ($u['role'] === 'pelipur_lara'): ?>
                                            <span class="bg-teal-50 text-teal-700 px-2.5 py-1 rounded-full text-xs">Pelipur Lara</span>
                                            <?php if ($status_akun !== 'aktif'): ?>
                                                <span class="ml-1 bg-amber-50 text-amber-700 border border-amber-200 px-2 py-0.5 rounded-full text-[11px]">Menunggu</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="bg-slate-100 text-slate-600 px-2.5 py-1 rounded-full text-xs">Penyampai Lara</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-3 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <?php if ($u['role'] === 'penyampai_lara'): ?>
                                                <a href="?angkat=<?= (int)$u['id'] ?>" class="text-xs bg-teal-600 text-white px-3 py-1.5 rounded-lg hover:bg-teal-700">Angkat Jadi Pelipur Lara</a>
                                            <?php else: ?>
                                                <?php if ($status_akun !== 'aktif'): ?>
                                                    <a href="?setujui=<?= (int)$u['id'] ?>" class="text-xs bg-teal-600 text-white px-3 py-1.5 rounded-lg hover:bg-teal-700">Setujui Akun</a>
                                                <?php endif; ?>
                                                <a href="?turunkan=<?= (int)$u['id'] ?>" class="text-xs bg-slate-200 text-slate-700 px-3 py-1.5 rounded-lg hover:bg-slate-300">Kembalikan Peran</a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <!-- Laporan Masuk -->
        <section class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <h2 class="text-base font-medium text-slate-800 mb-1">Laporan Masuk</h2>
            <p class="text-xs text-slate-500 mb-4">Tinjau tanggapan yang dilaporkan oleh pengguna.</p>

            <?php if (mysqli_num_rows($laporan_result) === 0): ?>
                <p class="text-sm text-slate-400 py-4">Belum ada laporan yang menunggu tinjauan saat ini.</p>
            <?php else: ?>
                <div class="space-y-3">
                    <?php while ($lap = mysqli_fetch_assoc($laporan_result)): ?>
                        <div class="border border-slate-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <div class="text-xs text-slate-500 mb-1">
                                    Pelapor: <?= htmlspecialchars($lap['pelapor'] ?? 'Anonim') ?> • Target: <?= htmlspecialchars($lap['target_tipe']) ?> (ID #<?= (int)$lap['target_id'] ?>)
                                </div>
                                <p class="text-sm text-slate-700"><?= htmlspecialchars($lap['alasan']) ?></p>
                            </div>
                            <div class="flex flex-wrap gap-2 shrink-0">
                                <?php if ($lap['target_tipe'] === 'cerita'): ?>
                                    <a href="../detail_cerita.php?id=<?= (int)$lap['target_id'] ?>" target="_blank" class="text-xs border border-teal-200 text-teal-700 px-3 py-1.5 rounded-lg hover:bg-teal-50">Lihat Cerita</a>
                                <?php endif; ?>
                                <a href="?hapus_laporan=<?= (int)$lap['id'] ?>&jenis=<?= urlencode($lap['target_tipe']) ?>&target_id=<?= (int)$lap['target_id'] ?>" onclick="return confirm('Hapus konten ini secara permanen?')" class="text-xs bg-rose-600 text-white px-3 py-1.5 rounded-lg hover:bg-rose-700">Hapus Konten</a>
                                <a href="?abaikan_laporan=<?= (int)$lap['id'] ?>" class="text-xs bg-slate-100 text-slate-600 px-3 py-1.5 rounded-lg hover:bg-slate-200">Tandai Selesai</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Riwayat Laporan Selesai -->
        <section class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <h2 class="text-base font-medium text-slate-800 mb-1">Riwayat Laporan Selesai</h2>
            <p class="text-xs text-slate-500 mb-4">10 laporan terakhir yang sudah ditindaklanjuti.</p>

            <?php if (mysqli_num_rows($riwayat_result) === 0): ?>
                <p class="text-sm text-slate-400 py-4">Belum ada riwayat laporan yang selesai.</p>
            <?php else: ?>
                <div class="space-y-2.5">
                    <?php while ($riw = mysqli_fetch_assoc($riwayat_result)): ?>
                        <div class="border border-slate-100 bg-slate-50/70 rounded-xl px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <div class="text-xs text-slate-500">
                                    Pelapor: <?= htmlspecialchars($riw['pelapor'] ?? 'Anonim') ?> • Target: <?= htmlspecialchars($riw['target_tipe']) ?> (ID #<?= (int)$riw['target_id'] ?>)
                                </div>
                                <p class="text-sm text-slate-600"><?= htmlspecialchars($riw['alasan']) ?></p>
                            </div>
                            <span class="text-[11px] bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 rounded-full shrink-0">
                                Selesai
                            </span>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

</body>
</html>