<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| SIDEBAR PANEL (Dashboard user, staff, dan admin)
|--------------------------------------------------------------------------
| Dipanggil dari halaman panel di dalam <div class="dashboard-layout">.
| Nama variabel diberi awalan "sidebar" supaya tidak menimpa variabel
| milik halaman yang memanggilnya (misalnya $user atau $role).
*/

$sidebarRole = current_user()['role'] ?? 'user';
$sidebarPage = $page ?? (string) ($_GET['page'] ?? 'dashboard');
?>

<aside class="sidebar">

    <div class="sidebar-label">Workspace</div>

    <?php if ($sidebarRole === 'user'): ?>

        <a
            class="<?= e(active_page($sidebarPage, ['dashboard'])) ?>"
            href="<?= e(url('dashboard')) ?>"
        >
            <span>⌂</span> Ringkasan
        </a>

        <a
            class="<?= e(active_page($sidebarPage, ['my-bookings', 'booking-detail'])) ?>"
            href="<?= e(url('my-bookings')) ?>"
        >
            <span>▤</span> Reservasi Saya
        </a>

        <a
            class="<?= e(active_page($sidebarPage, ['profile'])) ?>"
            href="<?= e(url('profile')) ?>"
        >
            <span>◉</span> Profil
        </a>

    <?php else: ?>

        <a
            class="<?= e(active_page($sidebarPage, ['staff-dashboard'])) ?>"
            href="<?= e(url('staff-dashboard')) ?>"
        >
            <span>⌂</span> Dashboard
        </a>

        <a
            class="<?= e(active_page($sidebarPage, ['manage-equipment'])) ?>"
            href="<?= e(url('manage-equipment')) ?>"
        >
            <span>▣</span> Alat Camping
        </a>

        <a
            class="<?= e(active_page($sidebarPage, ['manage-categories'])) ?>"
            href="<?= e(url('manage-categories')) ?>"
        >
            <span>▦</span> Kategori
        </a>

        <a
            class="<?= e(active_page($sidebarPage, ['manage-articles'])) ?>"
            href="<?= e(url('manage-articles')) ?>"
        >
            <span>▤</span> Artikel
        </a>

        <a
            class="<?= e(active_page($sidebarPage, ['reports'])) ?>"
            href="<?= e(url('reports')) ?>"
        >
            <span>◫</span> Laporan
        </a>

        <?php if ($sidebarRole === 'admin'): ?>

            <div class="sidebar-label">Administrator</div>

            <a
                class="<?= e(active_page($sidebarPage, ['manage-users'])) ?>"
                href="<?= e(url('manage-users')) ?>"
            >
                <span>♙</span> Manajemen Akun
            </a>

            <a
                class="<?= e(active_page($sidebarPage, ['audit-logs'])) ?>"
                href="<?= e(url('audit-logs')) ?>"
            >
                <span>◷</span> Log Aktivitas
            </a>

        <?php endif; ?>

    <?php endif; ?>

    <div class="sidebar-label">Lainnya</div>

    <a href="<?= e(url('equipment')) ?>">
        <span>⌕</span> Lihat Katalog
    </a>

    <a href="<?= e(url('track')) ?>">
        <span>◎</span> Lacak Booking
    </a>

</aside>
