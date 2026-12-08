<?php
declare(strict_types=1);

require_role(['admin']);

$stmt = $pdo->query("
    SELECT
        id,
        name,
        email,
        phone,
        role,
        is_active,
        created_at
    FROM users
    ORDER BY created_at DESC
");

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalUsers = count($users);
$totalAdmins = 0;
$totalStaff = 0;
$totalRegularUsers = 0;
$totalActive = 0;

foreach ($users as $user) {
    $role = strtolower((string) $user['role']);

    if ($role === 'admin') {
        $totalAdmins++;
    } elseif ($role === 'staff') {
        $totalStaff++;
    } else {
        $totalRegularUsers++;
    }

    if ((int) $user['is_active'] === 1) {
        $totalActive++;
    }
}
?>

<section class="dashboard-shell staff-panel">
    <div class="container">

    <!-- PAGE HEADER -->
    <section class="manage-users-header">
        <div class="manage-users-heading">
            <span class="manage-users-eyebrow">
                ADMINISTRATION
            </span>

            <h1>Kelola Pengguna</h1>

            <p>
                Pantau dan lihat informasi seluruh pengguna
                yang terdaftar dalam sistem CampRent.
            </p>
        </div>

        <div class="manage-users-header-icon" aria-hidden="true">
            <svg viewBox="0 0 48 48" fill="none">
                <circle cx="18" cy="16" r="7"
                    stroke="currentColor" stroke-width="2.5"/>
                <path d="M5 39c0-7.2 5.8-13 13-13s13 5.8 13 13"
                    stroke="currentColor" stroke-width="2.5"
                    stroke-linecap="round"/>
                <circle cx="34" cy="17" r="5"
                    stroke="currentColor" stroke-width="2.5"/>
                <path d="M35 27c4.8 1.2 8 5.5 8 10"
                    stroke="currentColor" stroke-width="2.5"
                    stroke-linecap="round"/>
            </svg>
        </div>
    </section>

        <div class="dashboard-layout">

            <?php require __DIR__ . '/../layout/dashboard_sidebar.php'; ?>

            <div class="dashboard-main">

    <!-- SUMMARY CARDS -->
    <section class="manage-users-summary">

        <article class="user-summary-card user-summary-total">
            <div class="user-summary-top">
                <span class="user-summary-label">
                    Total Pengguna
                </span>

                <span class="user-summary-icon">
                    <svg viewBox="0 0 24 24" fill="none">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"
                            stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round"/>
                        <circle cx="9" cy="7" r="4"
                            stroke="currentColor" stroke-width="1.8"/>
                        <path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"
                            stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round"/>
                    </svg>
                </span>
            </div>

            <div class="user-summary-value">
                <?= number_format($totalUsers, 0, ',', '.') ?>
            </div>

            <span class="user-summary-caption">
                Pengguna terdaftar
            </span>
        </article>

        <article class="user-summary-card">
            <div class="user-summary-top">
                <span class="user-summary-label">
                    Administrator
                </span>

                <span class="user-summary-icon user-icon-admin">
                    <svg viewBox="0 0 24 24" fill="none">
                        <path d="M12 3 20 6v5c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6l8-3Z"
                            stroke="currentColor" stroke-width="1.8"
                            stroke-linejoin="round"/>
                        <path d="m9 12 2 2 4-4"
                            stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"/>
                    </svg>
                </span>
            </div>

            <div class="user-summary-value">
                <?= number_format($totalAdmins, 0, ',', '.') ?>
            </div>

            <span class="user-summary-caption">
                Akun administrator
            </span>
        </article>

        <article class="user-summary-card">
            <div class="user-summary-top">
                <span class="user-summary-label">
                    Staff
                </span>

                <span class="user-summary-icon user-icon-staff">
                    <svg viewBox="0 0 24 24" fill="none">
                        <rect x="3" y="7" width="18" height="14" rx="2"
                            stroke="currentColor" stroke-width="1.8"/>
                        <path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18M10 12v2h4v-2"
                            stroke="currentColor" stroke-width="1.8"
                            stroke-linejoin="round"/>
                    </svg>
                </span>
            </div>

            <div class="user-summary-value">
                <?= number_format($totalStaff, 0, ',', '.') ?>
            </div>

            <span class="user-summary-caption">
                Akun staff
            </span>
        </article>

        <article class="user-summary-card">
            <div class="user-summary-top">
                <span class="user-summary-label">
                    Pengguna Aktif
                </span>

                <span class="user-summary-icon user-icon-active">
                    <svg viewBox="0 0 24 24" fill="none">
                        <circle cx="12" cy="12" r="9"
                            stroke="currentColor" stroke-width="1.8"/>
                        <path d="m8 12 2.5 2.5L16 9"
                            stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"/>
                    </svg>
                </span>
            </div>

            <div class="user-summary-value">
                <?= number_format($totalActive, 0, ',', '.') ?>
            </div>

            <span class="user-summary-caption">
                Akun berstatus aktif
            </span>
        </article>

    </section>

    <!-- USER TABLE -->
    <section class="manage-users-table-card">

        <div class="manage-users-table-header">
            <div>
                <h2>Daftar Pengguna</h2>
                <p>
                    Informasi akun pengguna yang terdaftar di CampRent.
                </p>
            </div>

            <span class="manage-users-count">
                <?= number_format($totalUsers, 0, ',', '.') ?> pengguna
            </span>
        </div>

        <div class="manage-users-table-responsive">
            <table class="manage-users-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Pengguna</th>
                        <th>Email</th>
                        <th>Nomor Telepon</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Tanggal Bergabung</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($users)): ?>

                        <tr>
                            <td colspan="7">
                                <div class="manage-users-empty">
                                    <span class="manage-users-empty-icon">
                                        <svg viewBox="0 0 24 24" fill="none">
                                            <circle cx="9" cy="8" r="4"
                                                stroke="currentColor"
                                                stroke-width="1.8"/>
                                            <path d="M2 21v-2a7 7 0 0 1 14 0v2M19 8v6M22 11h-6"
                                                stroke="currentColor"
                                                stroke-width="1.8"
                                                stroke-linecap="round"/>
                                        </svg>
                                    </span>

                                    <strong>Belum ada pengguna</strong>

                                    <span>
                                        Data pengguna akan ditampilkan di sini.
                                    </span>
                                </div>
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($users as $user): ?>

                            <?php
                            $role = strtolower((string) $user['role']);

                            $roleClass = match ($role) {
                                'admin' => 'user-role-admin',
                                'staff' => 'user-role-staff',
                                default => 'user-role-user',
                            };

                            $roleLabel = match ($role) {
                                'admin' => 'Admin',
                                'staff' => 'Staff',
                                default => 'User',
                            };

                            $isActive = (int) $user['is_active'] === 1;
                            ?>

                            <tr>

                                <td>
                                    <span class="user-id">
                                        #<?= (int) $user['id'] ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="user-name-cell">
                                        <span class="user-avatar">
                                            <?= e(strtoupper(substr((string) $user['name'], 0, 1))) ?>
                                        </span>

                                        <span class="user-name-text">
                                            <?= e($user['name']) ?>
                                        </span>
                                    </div>
                                </td>

                                <td>
                                    <span class="user-email">
                                        <?= e($user['email']) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="user-phone">
                                        <?= e($user['phone'] ?: '-') ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="user-role-badge <?= e($roleClass) ?>">
                                        <?= e($roleLabel) ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($isActive): ?>

                                        <span class="user-status-badge user-status-active">
                                            <span class="user-status-dot"></span>
                                            Aktif
                                        </span>

                                    <?php else: ?>

                                        <span class="user-status-badge user-status-inactive">
                                            <span class="user-status-dot"></span>
                                            Nonaktif
                                        </span>

                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span class="user-date">
                                        <?= e(date_id($user['created_at'])) ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>
        </div>

        <div class="manage-users-table-footer">
            <span>
                Menampilkan <?= number_format($totalUsers, 0, ',', '.') ?> data pengguna
            </span>

            <span>
                CampRent User Management
            </span>
        </div>

    </section>

            </div>
        </div>

    </div>
</section>
