<?php
/**
 * Layout bersama IrziMart.
 * Gunakan dari halaman modul: new AppLayout('pengadaan') lalu renderStart()/renderEnd().
 */
class AppLayout
{
    private string $activeMenu;
    private string $baseUrl;
    private string $rootPath;
    private array $menuGroups;

    public function __construct(string $activeMenu = '', string $baseUrl = '/Irzimarth')
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->activeMenu = $activeMenu;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->rootPath = dirname(__DIR__);

        $this->menuGroups = [
            'MASTER DATA' => [
                ['label' => 'Barang', 'key' => 'barang', 'icon' => 'bi-box-seam'],
                ['label' => 'Satuan', 'key' => 'satuan', 'icon' => 'bi-rulers'],
                ['label' => 'Vendor', 'key' => 'vendor', 'icon' => 'bi-buildings'],
                ['label' => 'User', 'key' => 'user', 'icon' => 'bi-people'],
                ['label' => 'Role', 'key' => 'role', 'icon' => 'bi-person-badge'],
            ],
            'TRANSAKSI' => [
                ['label' => 'Pengadaan', 'key' => 'pengadaan', 'icon' => 'bi-cart-plus'],
                ['label' => 'Penerimaan', 'key' => 'penerimaan', 'icon' => 'bi-box-arrow-in-down'],
                ['label' => 'Penjualan', 'key' => 'penjualan', 'icon' => 'bi-receipt'],
                ['label' => 'Kartu Stok', 'key' => 'kartu_stok', 'icon' => 'bi-journal-text'],
                ['label' => 'Retur', 'key' => 'retur', 'icon' => 'bi-arrow-counterclockwise'],
            ],
            'PENGATURAN' => [
                ['label' => 'Margin Penjualan', 'key' => 'margin_penjualan', 'icon' => 'bi-percent'],
            ],
        ];
    }

    private function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    public function renderStart(string $pageTitle, string $description = ''): void
    {
        $username = $_SESSION['user']['username'] ?? 'User';
        $role = $_SESSION['user']['role'] ?? 'Pengguna';
        $base = $this->baseUrl;
        ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->e($pageTitle) ?> | IrziMart</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= $base ?>/assets/css/app.css" rel="stylesheet">
</head>
<body>
<aside class="sidebar">
    <a class="brand" href="<?= $base ?>/index.php">
        <img src="<?= $base ?>/assets/images/logo_baru.png" alt="IrziMart">
    </a>
    <div class="profile">
        <div class="profile-icon"><i class="bi bi-person-fill"></i></div>
        <div class="profile-data">
            <strong><?= $this->e($username) ?></strong>
            <small><?= $this->e($role) ?></small>
        </div>
    </div>
    <nav class="sidebar-nav">
        <div class="menu-label">MENU UTAMA</div>
        <a class="menu-item <?= $this->activeMenu === 'dashboard' ? 'active' : '' ?>" href="<?= $base ?>/index.php">
            <i class="bi bi-grid-fill"></i><span>Dashboard</span>
        </a>
        <?php foreach ($this->menuGroups as $groupName => $items): ?>
            <div class="menu-label"><?= $this->e($groupName) ?></div>
            <?php foreach ($items as $item): ?>
                <a class="menu-item <?= $this->activeMenu === $item['key'] ? 'active' : '' ?>"
                   href="<?= $base ?>/modules/<?= $this->e($item['key']) ?>/index.php">
                    <i class="bi <?= $this->e($item['icon']) ?>"></i>
                    <span><?= $this->e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
        <div class="menu-label">AKUN</div>
        <a class="menu-item" href="<?= $base ?>/logout.php">
            <i class="bi bi-box-arrow-right"></i><span>Keluar</span>
        </a>
    </nav>
</aside>
<div class="main">
    <header class="topbar">
        <div class="topbar-account">
            <span class="topbar-username"><i class="bi bi-person-circle"></i> <?= $this->e($username) ?></span>
            <span class="role-badge"><?= $this->e($role) ?></span>
            <a class="logout-button" href="<?= $base ?>/logout.php" title="Keluar"><i class="bi bi-power"></i></a>
        </div>
    </header>
    <main class="content">
        <div class="page-heading">
            <div>
                <h1><?= $this->e($pageTitle) ?></h1>
                <?php if ($description !== ''): ?><p><?= $this->e($description) ?></p><?php endif; ?>
            </div>
        </div>
        <?php
    }

    public function renderEnd(): void
    {
        ?>
    </main>
    <footer class="app-footer">© <?= date('Y') ?> IrziMart. Sistem Informasi Manajemen Toko Bangunan.</footer>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
        <?php
    }
}
