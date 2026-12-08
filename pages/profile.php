<?php
declare(strict_types=1);

$user = require_login();

$cancellationHistory = [];

if (($user['role'] ?? '') === 'member') {
    $stmt = $pdo->prepare(
        'SELECT cr.status, cr.created_at, cr.refund_amount,
                b.booking_code,
                e.name AS equipment_name
         FROM cancellation_requests cr
         JOIN bookings b ON b.id = cr.booking_id
         JOIN equipment e ON e.id = b.equipment_id
         WHERE cr.user_id = ?
         ORDER BY cr.created_at DESC
         LIMIT 5'
    );

    $stmt->execute([$user['id']]);
    $cancellationHistory = $stmt->fetchAll();
}

$role = ucfirst($user['role'] ?? 'Member');
?>

<section class="dashboard-shell profile-page">
    <div class="container">

        <div class="dashboard-heading profile-heading">
            <div>
                <span class="eyebrow">ACCOUNT SETTINGS</span>
                <h1>Profil saya.</h1>
                <p>Kelola informasi akun dan data pribadi Anda.</p>
            </div>
        </div>

        <div class="dashboard-layout">

            <?php require __DIR__ . '/../layout/dashboard_sidebar.php'; ?>

            <div class="dashboard-main">

                <div class="profile-overview">
                    <div class="profile-avatar">
                        <?= e(strtoupper(substr($user['name'] ?? 'U', 0, 1))) ?>
                    </div>

                    <div class="profile-overview-info">
                        <span class="profile-overview-label">
                            ACCOUNT PROFILE
                        </span>

                        <h2><?= e($user['name']) ?></h2>

                        <p><?= e($user['email']) ?></p>

                        <span class="profile-role">
                            <?= e($role) ?> Account
                        </span>
                    </div>
                </div>

                <div class="form-card profile-form-card">

                    <div class="profile-section-heading">
                        <div>
                            <span class="eyebrow">PERSONAL DETAILS</span>
                            <h2>Informasi pribadi</h2>
                            <p>
                                Perbarui informasi kontak yang terhubung
                                dengan akun CampRent Anda.
                            </p>
                        </div>
                    </div>

                    <form method="post">
                        <?= csrf_field() ?>

                        <input
                            type="hidden"
                            name="action"
                            value="update_profile"
                        >

                        <div class="form-grid profile-form-grid">

                            <div class="form-group">
                                <label for="name">Nama lengkap</label>

                                <input
                                    class="form-control"
                                    id="name"
                                    name="name"
                                    value="<?= e($user['name']) ?>"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label for="email">Email</label>

                                <input
                                    class="form-control"
                                    type="email"
                                    id="email"
                                    name="email"
                                    value="<?= e($user['email']) ?>"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label for="phone">Nomor telepon</label>

                                <input
                                    class="form-control"
                                    id="phone"
                                    name="phone"
                                    value="<?= e($user['phone'] ?? '') ?>"
                                    placeholder="Masukkan nomor telepon"
                                >
                            </div>

                            <div class="form-group">
                                <label for="role">Peran akun</label>

                                <input
                                    class="form-control profile-role-input"
                                    id="role"
                                    value="<?= e($role) ?>"
                                    disabled
                                >
                            </div>

                        </div>

                        <div class="profile-form-footer">
                            <span class="profile-save-note">
                                Pastikan informasi akun Anda selalu terbaru.
                            </span>

                            <button
                                class="btn btn-primary"
                                type="submit"
                            >
                                Simpan perubahan ↗
                            </button>
                        </div>
                    </form>

                </div>

                <?php if (($user['role'] ?? '') === 'member'): ?>

                    <div class="panel-card profile-history-card">

                        <div class="panel-head">
                            <div>
                                <span class="eyebrow">
                                    BOOKING ACTIVITY
                                </span>

                                <h2>Status permintaan pembatalan</h2>
                            </div>

                            <a
                                class="text-link"
                                href="<?= e(url('my-bookings')) ?>"
                            >
                                Riwayat booking ↗
                            </a>
                        </div>

                        <?php if (!$cancellationHistory): ?>

                            <div class="empty-state">
                                <p>
                                    Belum ada permintaan pembatalan.
                                </p>
                            </div>

                        <?php else: ?>

                            <div class="data-table-wrap">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Kode booking</th>
                                            <th>Perlengkapan</th>
                                            <th>Status</th>
                                            <th>Refund tercatat</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php foreach ($cancellationHistory as $request): ?>
                                            <tr>
                                                <td>
                                                    <strong>
                                                        <?= e($request['booking_code']) ?>
                                                    </strong>
                                                </td>

                                                <td>
                                                    <?= e($request['equipment_name']) ?>
                                                </td>

                                                <td>
                                                    <span class="status status-<?= e(status_class($request['status'])) ?>">
                                                        <?= e(status_text($request['status'])) ?>
                                                    </span>
                                                </td>

                                                <td>
                                                    <?= money($request['refund_amount']) ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                        <?php endif; ?>

                    </div>

                <?php endif; ?>

            </div>
        </div>
    </div>
</section>