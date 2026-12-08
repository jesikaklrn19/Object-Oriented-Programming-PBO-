<?php
session_start();

class Wishlist
{
    private $id;
    protected $nama;
    protected $kategori;
    protected $status;
    protected $userId;
    protected $pemilik;

    public function __construct($id, $nama, $kategori, $userId, $pemilik, $status = "Belum tercapai")
    {
        $this->id = $id;
        $this->nama = $nama;
        $this->kategori = $kategori;
        $this->userId = $userId;
        $this->pemilik = $pemilik;
        $this->status = $status;
    }

    public function getId()
    {
        return $this->id;
    }

    public static function daftarStatus()
    {
        return ["Belum tercapai", "Sudah tercapai"];
    }
}

class WishlistItem extends Wishlist
{
    public function edit($nama, $kategori)
    {
        $this->nama = $nama;
        $this->kategori = $kategori;
    }

    public function ubahStatus($status)
    {
        $this->status = $status;
    }

    public function tampilkan()
    {
        return [
            "id" => $this->getId(),
            "nama" => $this->nama,
            "kategori" => $this->kategori,
            "status" => $this->status,
            "user_id" => $this->userId,
            "pemilik" => $this->pemilik
        ];
    }
}

class Auth
{
    public function __construct()
    {
        if (!isset($_SESSION['users']) || !is_array($_SESSION['users'])) {
            $_SESSION['users'] = [];
        }

        if (empty($_SESSION['users'])) {
            $_SESSION['users'][] = [
                "id" => 1,
                "username" => "admin",
                "password" => password_hash("admin123", PASSWORD_DEFAULT),
                "role" => "admin"
            ];
        }
    }

    public function register($username, $password)
    {
        $username = trim($username);

        if (strlen($username) < 3) {
            return "Username minimal 3 karakter.";
        }

        if (strlen($password) < 4) {
            return "Password minimal 4 karakter.";
        }

        $id = 1;

        foreach ($_SESSION['users'] as $u) {
            if (strtolower($u['username']) == strtolower($username)) {
                return "Username sudah dipakai.";
            }
            if ($u['id'] >= $id) {
                $id = $u['id'] + 1;
            }
        }

        $_SESSION['users'][] = [
            "id" => $id,
            "username" => $username,
            "password" => password_hash($password, PASSWORD_DEFAULT),
            "role" => "user"
        ];

        return null;
    }

    public function login($username, $password)
    {
        foreach ($_SESSION['users'] as $u) {
            if ($u['username'] == trim($username) && password_verify($password, $u['password'])) {
                session_regenerate_id(true);

                $_SESSION['user'] = [
                    "id" => $u['id'],
                    "username" => $u['username'],
                    "role" => $u['role']
                ];

                return true;
            }
        }

        return false;
    }

    public function logout()
    {
        unset($_SESSION['user']);
    }

    public function cek()
    {
        return isset($_SESSION['user']);
    }

    public function user()
    {
        return $_SESSION['user'] ?? null;
    }
}

class Authorization
{
    private $user;

    public function __construct($user)
    {
        $this->user = $user;
    }

    public function isAdmin()
    {
        return $this->user && $this->user['role'] == 'admin';
    }

    public function bolehTambah()
    {
        return $this->user && $this->user['role'] == 'user';
    }

    public function bolehLihat($item)
    {
        return $this->isAdmin() || $item['user_id'] == $this->user['id'];
    }

    public function bolehKelola($item)
    {
        return !$this->isAdmin() && $item['user_id'] == $this->user['id'];
    }
}

class Manager
{
    private $kategori = ["Tempat", "Barang", "Pengalaman", "Lainnya"];

    public function ambilKategori()
    {
        return $this->kategori;
    }

    public function tambah($nama, $kategori, $user, $auth)
    {
        if (!$auth->bolehTambah()) {
            return;
        }

        $id = 1;

        foreach ($_SESSION['wishlist'] as $data) {
            if ($data['id'] >= $id) {
                $id = $data['id'] + 1;
            }
        }

        $item = new WishlistItem($id, $nama, $kategori, $user['id'], $user['username']);

        $_SESSION['wishlist'][] = $item->tampilkan();
    }

    public function tampilkanSemua($auth)
    {
        $hasil = [];

        foreach ($_SESSION['wishlist'] as $data) {
            if ($auth->bolehLihat($data)) {
                $hasil[] = $data;
            }
        }

        return array_reverse($hasil);
    }

    public function cari($id)
    {
        foreach ($_SESSION['wishlist'] as $data) {
            if ($data['id'] == $id) {
                return $data;
            }
        }

        return null;
    }

    public function edit($id, $nama, $kategori, $auth)
    {
        foreach ($_SESSION['wishlist'] as $key => $data) {
            if ($data['id'] == $id && $auth->bolehKelola($data)) {
                $item = new WishlistItem(
                    $data['id'],
                    $data['nama'],
                    $data['kategori'],
                    $data['user_id'],
                    $data['pemilik'],
                    $data['status']
                );

                $item->edit($nama, $kategori);

                $_SESSION['wishlist'][$key] = $item->tampilkan();
            }
        }
    }

    public function ubahStatus($id, $status, $auth)
    {
        if (!in_array($status, Wishlist::daftarStatus())) {
            return;
        }

        foreach ($_SESSION['wishlist'] as $key => $data) {
            if ($data['id'] == $id && $auth->bolehKelola($data)) {
                $item = new WishlistItem(
                    $data['id'],
                    $data['nama'],
                    $data['kategori'],
                    $data['user_id'],
                    $data['pemilik'],
                    $data['status']
                );

                $item->ubahStatus($status);

                $_SESSION['wishlist'][$key] = $item->tampilkan();
            }
        }
    }

    public function hapus($id, $auth)
    {
        foreach ($_SESSION['wishlist'] as $key => $data) {
            if ($data['id'] == $id && $auth->bolehKelola($data)) {
                unset($_SESSION['wishlist'][$key]);
            }
        }

        $_SESSION['wishlist'] = array_values($_SESSION['wishlist']);
    }

    public function ringkasan()
    {
        $total = count($_SESSION['wishlist']);
        $tercapai = 0;

        foreach ($_SESSION['wishlist'] as $data) {
            if ($data['status'] == 'Sudah tercapai') {
                $tercapai++;
            }
        }

        $jumlahUser = 0;

        foreach ($_SESSION['users'] as $u) {
            if ($u['role'] == 'user') {
                $jumlahUser++;
            }
        }

        return [
            "user" => $jumlahUser,
            "total" => $total,
            "tercapai" => $tercapai,
            "belum" => $total - $tercapai
        ];
    }
}

function e($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

if (!isset($_SESSION['wishlist']) || !is_array($_SESSION['wishlist'])) {
    $_SESSION['wishlist'] = [];
}

$auth = new Auth();
$manager = new Manager();
$url = $_SERVER['PHP_SELF'];
$pesan = "";
$error = "";

if (isset($_POST['register'])) {
    $hasil = $auth->register($_POST['username'], $_POST['password']);

    if ($hasil === null) {
        $_SESSION['pesan'] = "Registrasi berhasil, silakan login.";
        header("Location: $url?page=login");
        exit;
    }

    $error = $hasil;
    $_GET['page'] = 'register';
}

if (isset($_POST['login'])) {
    if ($auth->login($_POST['username'], $_POST['password'])) {
        header("Location: $url");
        exit;
    }

    $error = "Username atau password salah.";
    $_GET['page'] = 'login';
}

if (isset($_GET['logout'])) {
    $auth->logout();
    header("Location: $url?page=login");
    exit;
}

$page = $_GET['page'] ?? '';

if (!$auth->cek()) {
    if ($page != 'register') {
        $page = 'login';
    }

    if (isset($_SESSION['pesan'])) {
        $pesan = $_SESSION['pesan'];
        unset($_SESSION['pesan']);
    }
    ?>

    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?php echo $page == 'register' ? 'Daftar' : 'Masuk'; ?> - Wishlist Saya</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&family=Pacifico&display=swap" rel="stylesheet">

        <style>
            * { box-sizing: border-box; }

            body {
                font-family: 'Poppins', Arial, sans-serif;
                background: linear-gradient(135deg, #ffe3ec, #ffd1df);
                min-height: 100vh;
                margin: 0;
                display: flex;
                align-items: center;
                justify-content: center;
                color: #5a3a45;
            }

            .auth-box {
                background: #fff;
                width: 90%;
                max-width: 390px;
                padding: 34px 30px;
                border-radius: 22px;
                box-shadow: 0 12px 30px rgba(232, 138, 165, 0.25);
            }

            .auth-box h1 {
                font-family: 'Pacifico', cursive;
                font-weight: 400;
                font-size: 30px;
                color: #e0789a;
                margin: 0 0 4px;
                text-align: center;
            }

            .auth-box p.sub {
                color: #b58a98;
                margin: 0 0 24px;
                text-align: center;
                font-size: 14px;
            }

            label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 500; }

            input {
                width: 100%;
                padding: 12px 14px;
                border: 1.5px solid #f8d3de;
                border-radius: 12px;
                margin-bottom: 16px;
                font-family: inherit;
                background: #fffafc;
                color: #5a3a45;
            }

            input:focus { outline: none; border-color: #f08fb0; background: #fff; }

            button {
                width: 100%;
                padding: 12px;
                border: none;
                border-radius: 12px;
                background: #f4a6bd;
                color: white;
                font-family: inherit;
                font-size: 15px;
                font-weight: 500;
                cursor: pointer;
                transition: background 0.2s;
            }

            button:hover { background: #ec8aa9; }

            .alert-error {
                background: #ffe3e3; color: #c0392b;
                padding: 10px 14px; border-radius: 12px; margin-bottom: 16px; font-size: 13px;
            }

            .alert-ok {
                background: #e6f7ea; color: #2f7d46;
                padding: 10px 14px; border-radius: 12px; margin-bottom: 16px; font-size: 13px;
            }

            .ganti { text-align: center; margin-top: 18px; font-size: 13px; color: #a07d89; }
            .ganti a { color: #e0789a; text-decoration: none; font-weight: 500; }
            .info { text-align: center; font-size: 12px; color: #c4a2ae; margin-top: 12px; }
        </style>
    </head>

    <body>
        <div class="auth-box">

            <h1>Wishlist Saya</h1>
            <p class="sub"><?php echo $page == 'register' ? 'Buat akun barumu' : 'Masuk untuk melanjutkan'; ?></p>

            <?php if ($error) : ?>
                <div class="alert-error"><?php echo e($error); ?></div>
            <?php endif; ?>

            <?php if ($pesan) : ?>
                <div class="alert-ok"><?php echo e($pesan); ?></div>
            <?php endif; ?>

            <form method="POST">
                <label>Username</label>
                <input type="text" name="username" required>

                <label>Password</label>
                <input type="password" name="password" required>

                <?php if ($page == 'register') : ?>
                    <button name="register">Daftar</button>
                    <div class="ganti">Sudah punya akun? <a href="<?php echo e($url); ?>?page=login">Masuk</a></div>
                <?php else : ?>
                    <button name="login">Masuk</button>
                    <div class="ganti">Belum punya akun? <a href="<?php echo e($url); ?>?page=register">Daftar</a></div>
                    <div class="info">Akun admin: admin / admin123</div>
                <?php endif; ?>
            </form>

        </div>
    </body>
    </html>
    <?php
    exit;
}

$user = $auth->user();
$authz = new Authorization($user);

if (isset($_POST['tambah'])) {
    $manager->tambah($_POST['nama'], $_POST['kategori'], $user, $authz);

    header("Location: $url");
    exit;
}

if (isset($_POST['edit'])) {
    $manager->edit(
        (int) $_POST['id'],
        $_POST['nama'],
        $_POST['kategori'],
        $authz
    );

    header("Location: $url");
    exit;
}

if (isset($_POST['ubah_status'])) {
    $manager->ubahStatus(
        (int) $_POST['id'],
        $_POST['status'],
        $authz
    );

    header("Location: $url");
    exit;
}

if (isset($_POST['hapus'])) {
    $manager->hapus((int) $_POST['id'], $authz);

    header("Location: $url");
    exit;
}

$editData = null;

if (isset($_GET['edit'])) {
    $cari = $manager->cari((int) $_GET['edit']);

    if ($cari && $authz->bolehKelola($cari)) {
        $editData = $cari;
    }
}

$dataWishlist = $manager->tampilkanSemua($authz);

$perHalaman = 6;
$totalData = count($dataWishlist);
$totalHalaman = max(1, (int) ceil($totalData / $perHalaman));
$halaman = isset($_GET['hal']) ? (int) $_GET['hal'] : 1;
$halaman = max(1, min($halaman, $totalHalaman));
$dataTampil = array_slice($dataWishlist, ($halaman - 1) * $perHalaman, $perHalaman);
$ringkasan = $manager->ringkasan();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Wishlist Saya</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&family=Pacifico&display=swap" rel="stylesheet">

    <style>
        * { box-sizing: border-box; }

        body {
            font-family: 'Poppins', Arial, sans-serif;
            background: #fff0f5;
            color: #5a3a45;
            margin: 0;
        }

        .navbar {
            background: #f9c6d5;
            padding: 14px 0;
            box-shadow: 0 2px 10px rgba(232, 138, 165, 0.2);
        }

        .navbar-isi {
            width: 90%;
            max-width: 900px;
            margin: auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .brand {
            font-family: 'Pacifico', cursive;
            font-size: 22px;
            color: #c94f78;
        }

        .user-info { display: flex; align-items: center; gap: 10px; font-size: 14px; }

        .role-badge {
            background: #fff;
            color: #d6648a;
            padding: 3px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .logout {
            color: #c94f78;
            text-decoration: none;
            border: 1.5px solid #c94f78;
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
        }

        .logout:hover { background: #c94f78; color: white; }

        .container {
            width: 90%;
            max-width: 900px;
            margin: 30px auto;
        }

        .subtitle { color: #a07d89; margin: 0 0 22px; }

        .card {
            background: white;
            border-radius: 20px;
            padding: 26px;
            margin-bottom: 24px;
            box-shadow: 0 6px 18px rgba(232, 138, 165, 0.15);
        }

        .card h2 { margin-top: 0; font-size: 18px; color: #c94f78; }

        label { display: block; margin-bottom: 8px; font-size: 14px; font-weight: 500; }

        input, select {
            width: 100%;
            padding: 12px 14px;
            border: 1.5px solid #f8d3de;
            border-radius: 12px;
            margin-bottom: 18px;
            background: #fffafc;
            font-family: inherit;
            color: #5a3a45;
        }

        input:focus, select:focus { outline: none; border-color: #f08fb0; background: #fff; }

        button, .btn {
            padding: 9px 16px;
            border: 1.5px solid #f8d3de;
            border-radius: 12px;
            background: white;
            color: #b0607c;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-family: inherit;
            font-size: 14px;
            transition: background 0.2s;
        }

        button:hover, .btn:hover { background: #fff0f5; }

        .btn-utama {
            background: #f4a6bd;
            color: white;
            border-color: #f4a6bd;
        }

        .btn-utama:hover { background: #ec8aa9; }

        .btn-hapus { color: #d9534f; border-color: #f5c6c4; }
        .btn-hapus:hover { background: #fff1f0; }

        .stat-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
            margin-bottom: 24px;
        }

        .stat {
            background: white;
            border-radius: 18px;
            padding: 18px;
            text-align: center;
            box-shadow: 0 6px 18px rgba(232, 138, 165, 0.15);
        }

        .stat .angka { font-size: 26px; font-weight: 600; color: #e0789a; }
        .stat .teks { font-size: 12px; color: #a07d89; }

        .grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }

        .wishlist-card {
            border: 1.5px solid #fbe0e8;
            padding: 20px;
            border-radius: 16px;
            background: #fffafc;
        }

        .wishlist-card h3 { margin: 0 0 10px; font-size: 16px; }

        .kategori {
            display: inline-block;
            background: #ffe3ec;
            color: #d6648a;
            font-size: 12px;
            padding: 3px 12px;
            border-radius: 20px;
            margin-bottom: 12px;
        }

        .pemilik { color: #a07d89; font-size: 13px; margin: 0 0 10px; }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            margin-bottom: 12px;
        }

        .badge-belum { background: #fff3d6; color: #9a7208; }
        .badge-sudah { background: #dff5e5; color: #2f7d46; }

        .status-form { display: flex; gap: 8px; }
        .status-form select { margin: 0; }

        .aksi { display: flex; gap: 8px; margin-top: 15px; }
        .aksi form { margin: 0; }

        .kosong {
            text-align: center;
            padding: 30px;
            color: #b58a98;
            border: 2px dashed #f8d3de;
            border-radius: 16px;
        }

        .readonly-note {
            font-size: 12px;
            color: #b58a98;
            font-style: italic;
        }

        .pagination {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 24px;
        }

        @media (max-width: 600px) {
            .grid { grid-template-columns: 1fr; }
            .stat-grid { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>

<body>

<div class="navbar">
    <div class="navbar-isi">
        <div class="brand">Wishlist Saya</div>

        <div class="user-info">
            <span><?php echo e($user['username']); ?></span>
            <span class="role-badge"><?php echo e($user['role']); ?></span>
            <a class="logout" href="<?php echo e($url); ?>?logout=1">Keluar</a>
        </div>
    </div>
</div>

<div class="container">

    <?php if ($authz->isAdmin()) : ?>

        <p class="subtitle">Hi admin! disini kamu dapat memantau semua wishlist milik user (hanya lihat).</p>

        <div class="stat-grid">
            <div class="stat">
                <div class="angka"><?php echo $ringkasan['user']; ?></div>
                <div class="teks">User</div>
            </div>
            <div class="stat">
                <div class="angka"><?php echo $ringkasan['total']; ?></div>
                <div class="teks">Total Wishlist</div>
            </div>
            <div class="stat">
                <div class="angka"><?php echo $ringkasan['tercapai']; ?></div>
                <div class="teks">Sudah Tercapai</div>
            </div>
            <div class="stat">
                <div class="angka"><?php echo $ringkasan['belum']; ?></div>
                <div class="teks">Belum Tercapai</div>
            </div>
        </div>

    <?php else : ?>

        <p class="subtitle">Daftar hal yang ingin saya miliki dan capai.</p>

        <div class="card">

            <h2><?php echo $editData ? "Edit Wishlist" : "Tambah Wishlist"; ?></h2>

            <form method="POST">

                <?php if ($editData) : ?>
                    <input type="hidden" name="id" value="<?php echo (int) $editData['id']; ?>">
                <?php endif; ?>

                <label>Nama Wishlist</label>

                <input type="text" name="nama"
                placeholder="Contoh: Liburan ke Bali"
                required
                value="<?php echo $editData ? e($editData['nama']) : ''; ?>">

                <label>Kategori</label>

                <select name="kategori" required>

                    <?php foreach ($manager->ambilKategori() as $kategori) : ?>

                        <option value="<?php echo e($kategori); ?>"
                        <?php
                        if ($editData && $editData['kategori'] == $kategori) {
                            echo "selected";
                        }
                        ?>>
                            <?php echo e($kategori); ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <?php if ($editData) : ?>

                    <button name="edit" class="btn-utama">Simpan Perubahan</button>
                    <a href="<?php echo e($url); ?>" class="btn">Batal</a>

                <?php else : ?>

                    <button name="tambah" class="btn-utama">Tambah Wishlist</button>

                <?php endif; ?>

            </form>

        </div>

    <?php endif; ?>

    <div class="card">

        <h2><?php echo $authz->isAdmin() ? "Semua Wishlist User" : "Daftar Wishlist"; ?></h2>

        <p>Total Wishlist: <?php echo count($dataWishlist); ?></p>

        <?php if (empty($dataWishlist)) : ?>

            <div class="kosong">
                <?php if ($authz->isAdmin()) : ?>
                    Belum ada wishlist yang dibuat oleh user.
                <?php else : ?>
                    Belum ada wishlist. Silakan tambahkan keinginanmu.
                <?php endif; ?>
            </div>

        <?php else : ?>

            <div class="grid">

                <?php foreach ($dataTampil as $data) : ?>

                    <div class="wishlist-card">

                        <h3><?php echo e($data['nama']); ?></h3>

                        <div class="kategori"><?php echo e($data['kategori']); ?></div>

                        <?php if ($authz->isAdmin()) : ?>
                            <p class="pemilik">Dibuat oleh: <strong><?php echo e($data['pemilik']); ?></strong></p>
                        <?php endif; ?>

                        <div>
                            <span class="badge <?php echo $data['status'] == 'Sudah tercapai' ? 'badge-sudah' : 'badge-belum'; ?>">
                                <?php echo e($data['status']); ?>
                            </span>
                        </div>

                        <?php if ($authz->bolehKelola($data)) : ?>

                            <form method="POST" class="status-form">

                                <input type="hidden" name="id" value="<?php echo (int) $data['id']; ?>">

                                <select name="status">

                                    <?php foreach (Wishlist::daftarStatus() as $status) : ?>

                                        <option value="<?php echo e($status); ?>"
                                        <?php if ($data['status'] == $status) echo "selected"; ?>>
                                            <?php echo e($status); ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>

                                <button name="ubah_status">Update</button>

                            </form>

                            <div class="aksi">

                                <a class="btn"
                                href="<?php echo e($url); ?>?edit=<?php echo (int) $data['id']; ?>&hal=<?php echo $halaman; ?>">
                                    Edit
                                </a>

                                <form method="POST">

                                    <input type="hidden" name="id" value="<?php echo (int) $data['id']; ?>">

                                    <button name="hapus" class="btn-hapus"
                                    onclick="return confirm('Yakin ingin menghapus wishlist ini?')">
                                        Hapus
                                    </button>

                                </form>

                            </div>

                        <?php else : ?>

                            <span class="readonly-note">Hanya pemilik yang dapat mengubah wishlist ini.</span>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            </div>

            <?php if ($totalHalaman > 1) : ?>

                <div class="pagination">

                    <?php if ($halaman > 1) : ?>
                        <a class="btn" href="<?php echo e($url); ?>?hal=<?php echo $halaman - 1; ?>">&laquo; Sebelumnya</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalHalaman; $i++) : ?>
                        <a class="btn <?php echo $i == $halaman ? 'btn-utama' : ''; ?>"
                        href="<?php echo e($url); ?>?hal=<?php echo $i; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>

                    <?php if ($halaman < $totalHalaman) : ?>
                        <a class="btn" href="<?php echo e($url); ?>?hal=<?php echo $halaman + 1; ?>">Berikutnya &raquo;</a>
                    <?php endif; ?>

                </div>

            <?php endif; ?>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
