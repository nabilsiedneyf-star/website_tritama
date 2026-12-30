<?php
session_start();

header("Cache-Control: no-store, no-cache, must-revalidate");

if (isset($_GET["logout"])) {
    $_SESSION = [];
    session_destroy();
    header("Location: login.php");
    exit;
}

if (empty($_SESSION["username"])) {
    header("Location: login.php");
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$koneksi = mysqli_connect("localhost", "root", "", "admin_tritama");
mysqli_set_charset($koneksi, "utf8mb4");

function e($teks) { return htmlspecialchars((string) $teks); }
function rp($angka) { return ($angka < 0 ? "-" : "") . "Rp " . number_format(abs($angka), 0, ",", "."); }

$upesan = "";
$pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["simpan_produksi"])) {
        $username = $_SESSION["username"];
        $tanggal  = $_POST["date"] ?? "";
        $ayam     = filter_input(INPUT_POST, "ayam", FILTER_VALIDATE_INT);
        $butir    = filter_input(INPUT_POST, "butir", FILTER_VALIDATE_INT);
        $kg       = filter_input(INPUT_POST, "kg", FILTER_VALIDATE_FLOAT);
        $retak    = filter_input(INPUT_POST, "retak", FILTER_VALIDATE_INT);

        if ($tanggal === "" || !is_int($ayam) || $ayam <= 0 || !is_int($butir) || $butir < 0 ||
            !is_float($kg) || $kg < 0 || !is_int($retak) || $retak < 0 || $retak > $butir) {
            $pesan = "Periksa isian. Telur retak tidak boleh melebihi jumlah telur.";
        } else {
            $date = $tanggal . " 00:00:00";
            $stmt = mysqli_prepare($koneksi,
                "INSERT INTO produksi_telur (username, `date`, ayam, butir, kg, retak) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssiidi", $username, $date, $ayam, $butir, $kg, $retak);
            mysqli_stmt_execute($stmt);
            header("Location: dashboard.php?produksi=1");
            exit;
        }
    }

    if (isset($_POST["catat"])) {
        $username = $_SESSION["username"];
        $tanggal  = $_POST["date"] ?? "";
        $type     = $_POST["type"] ?? "";
        $info     = trim($_POST["information"] ?? "");
        $amount   = filter_input(INPUT_POST, "amount", FILTER_VALIDATE_INT);

        if ($tanggal === "" || $info === "" ||
            !in_array($type, ["Pemasukan", "Pengeluaran"], true) ||
            !is_int($amount) || $amount <= 0) {
            $upesan = "Lengkapi semua isian dengan benar.";
        } else {
            $date = $tanggal . " 00:00:00";
            $stmt = mysqli_prepare($koneksi,
                "INSERT INTO keuangan (username, `date`, `type`, information, amount) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssssi", $username, $date, $type, $info, $amount);
            mysqli_stmt_execute($stmt);
            header("Location: dashboard.php?sukses=1");
            exit;
        }
    }
}

if (isset($_GET["sukses"])) $upesan = "Transaksi berhasil disimpan.";

if (isset($_GET["produksi"])) $pesan = "Produksi berhasil disimpan.";

$produksi = mysqli_fetch_all(
    mysqli_query($koneksi, "SELECT * FROM produksi_telur ORDER BY `date` DESC, id DESC"),
    MYSQLI_ASSOC
);
$totalButir = array_sum(array_column($produksi, "butir"));
$totalKg = array_sum(array_column($produksi, "kg"));
$totalAyam = array_sum(array_column($produksi, "ayam"));
function hdp($butir, $ayam) { return $ayam ? number_format($butir / $ayam * 100, 1, ",", ".") . "%" : "-"; }

$data = mysqli_fetch_all(
    mysqli_query($koneksi, "SELECT * FROM keuangan ORDER BY `date` DESC, id DESC"),
    MYSQLI_ASSOC
);

$masuk = 0;
$keluar = 0;
foreach ($data as $row) {
    if ($row["type"] === "Pemasukan") $masuk += $row["amount"];
    else $keluar += $row["amount"];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TRITAMA</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <img src="img/Logo.png" alt="logo" height="100px">
        <h1>TRITAMA</h1>
        <a href="#Beranda">Beranda</a>
        <a href="dashboard.php?logout=1">Logout</a>
    </header>

    <main>
        <section>
            <h2>PRODUKSI TELUR HARI INI</h2>
            <form method="POST" action="dashboard.php">
                <div class="grid">
                    <label>Tanggal<input type="date" name="date" required></label>
                    <label>Ayam hidup (ekor)<input type="number" min="1" name="ayam" required></label>
                    <label>Telur (butir)<input type="number" min="0" name="butir" required></label>
                    <label>Berat telur (kg)<input type="number" min="0" step="0.1" name="kg" required></label>
                    <label>Telur retak (butir)<input type="number" min="0" name="retak" value="0" required></label>
                </div>
                <button type="submit" name="simpan_produksi">Simpan produksi</button>
            </form>
            <p role="status"><?= e($pesan) ?></p>
            <div class="grid">
                <div>Total telur<span class="angka"> <?= number_format($totalButir, 0, ",", ".") ?> butir</span></div>
                <div>Total berat<span class="angka"> <?= number_format($totalKg, 1, ",", ".") ?> kg</span></div>
                <div>Rata-rata produksi (HDP)<span class="angka"> <?= hdp($totalButir, $totalAyam) ?></span></div>
            </div>
            <div class="gulir">
                <table border="1">
                    <thead><tr><th>Tanggal</th><th>Ayam</th><th>Butir</th><th>Kg</th><th>Retak</th><th>HDP</th></tr></thead>
                    <tbody>
                    <?php foreach ($produksi as $p): ?>
                        <tr>
                            <td><?= e(date("d-m-Y", strtotime($p["date"]))) ?></td>
                            <td><?= (int) $p["ayam"] ?></td>
                            <td><?= (int) $p["butir"] ?></td>
                            <td><?= number_format($p["kg"], 1, ",", ".") ?></td>
                            <td><?= (int) $p["retak"] ?></td>
                            <td><?= hdp($p["butir"], $p["ayam"]) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="keuangan">
            <h2>Pemasukan dan pengeluaran</h2>
            <form method="POST" action="dashboard.php">
                <div class="grid">
                    <label>Tanggal<input type="date" name="date" required></label>
                    <label>Jenis<select name="type"><option>Pemasukan</option><option>Pengeluaran</option></select></label>
                    <label>Keterangan<input name="information" maxlength="500" placeholder="mis. jual telur, beli pakan" required></label>
                    <label>Jumlah (Rp)<input type="number" min="1" name="amount" required></label>
                </div>
                <button type="submit" name="catat">Simpan transaksi</button>
            </form>
            <p role="status"><?= e($upesan) ?></p>
            <div class="grid">
                <div>Total pemasukan<span class="angka"> <?= rp($masuk) ?></span></div>
                <div>Total pengeluaran<span class="angka"> <?= rp($keluar) ?></span></div>
                <div>Selisih<span class="angka"> <?= rp($masuk - $keluar) ?></span></div>
            </div>
            <div class="gulir">
                <table border="1">
                    <thead><tr><th>Tanggal</th><th>Jenis</th><th>Keterangan</th><th>Jumlah</th></tr></thead>
                    <tbody>
                    <?php foreach ($data as $row): ?>
                        <tr>
                            <td><?= e(date("d-m-Y", strtotime($row["date"]))) ?></td>
                            <td class="<?= $row["type"] === "Pemasukan" ? "hijau" : "merah" ?>"><?= e($row["type"]) ?></td>
                            <td><?= e($row["information"]) ?></td>
                            <td class="<?= $row["type"] === "Pemasukan" ? "hijau" : "merah" ?>"><?= rp($row["amount"]) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

<script>
window.addEventListener("pageshow", function (e) {
    var nav = performance.getEntriesByType("navigation")[0];
    if (e.persisted || (nav && nav.type === "back_forward")) {
        document.body.style.display = "none";
        location.reload();
    }
});
</script>

</body>
</html>