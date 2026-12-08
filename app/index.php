<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

/*
|--------------------------------------------------------------------------
| PENANGANAN FORM POST
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_string('action', 60);

    // Aksi autentikasi
    $authActions = [
        'login',
        'register',
        'logout',
        'update_profile'
    ];

    if (in_array($action, $authActions, true)) {
        require __DIR__ . '/includes/actions/auth.php';
        exit;
    }

    // Aksi reservasi dan konten
    $dispatcher = __DIR__ . '/includes/actions.php';

    if (is_file($dispatcher)) {
        require $dispatcher;
        exit;
    }

    http_response_code(501);
    exit('Handler fitur ini belum tersedia atau belum diintegrasikan.');
}

/*
|--------------------------------------------------------------------------
| DAFTAR HALAMAN
|--------------------------------------------------------------------------
*/

$page = (string) ($_GET['page'] ?? 'home');

// Halaman yang dapat diakses tanpa login
$publicPages = [
    'home',
    'equipment',
    'equipment-detail',
    'articles',
    'article',
    'track',
    'login',
    'register'
];

// Halaman khusus pengguna
$userPages = [
    'dashboard',
    'profile',
    'my-bookings',
    'booking-detail',
    'request-cancel'
];

// Halaman khusus staff dan admin
$staffPages = [
    'staff-dashboard',
    'manage-equipment',
    'manage-categories',
    'manage-articles',
    'reports'
];

// Halaman khusus admin
$adminPages = [
    'manage-users',
    'audit-logs'
];

// Gabungkan semua halaman
$allPages = array_merge(
    $publicPages,
    $userPages,
    $staffPages,
    $adminPages
);

/*
|--------------------------------------------------------------------------
| VALIDASI HALAMAN
|--------------------------------------------------------------------------
*/

if (!in_array($page, $allPages, true)) {
    $page = 'not-found';
}

/*
|--------------------------------------------------------------------------
| PEMERIKSAAN HAK AKSES
|--------------------------------------------------------------------------
*/

// Halaman pengguna harus login
if (in_array($page, $userPages, true)) {
    require_login();
}

// Halaman staff dan admin
if (in_array($page, $staffPages, true)) {
    require_role(['staff', 'admin']);
}

// Halaman khusus admin
if (in_array($page, $adminPages, true)) {
    require_role(['admin']);
}

// Pengguna yang sudah login tidak perlu kembali ke login/register
if (
    in_array($page, ['login', 'register'], true)
    && is_logged_in()
) {
    $role = current_user()['role'];

    redirect(
        $role === 'user'
            ? 'dashboard'
            : 'staff-dashboard'
    );
}

/*
|--------------------------------------------------------------------------
| TAMPILKAN HALAMAN
|--------------------------------------------------------------------------
*/

$flashMessage = pull_flash();

require __DIR__ . '/layout/header.php';

$pageFile = __DIR__ . '/pages/' . $page . '.php';

if (is_file($pageFile)) {
    require $pageFile;
} else {
    require __DIR__ . '/pages/not-found.php';
}

require __DIR__ . '/layout/footer.php';
