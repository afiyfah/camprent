<?php
declare(strict_types=1);

require_role(['admin']);

$stmt = $pdo->query("
    SELECT
        a.id,
        a.action,
        a.entity_type,
        a.entity_id,
        a.description,
        a.ip_address,
        a.created_at,
        u.name AS actor_name,
        u.email AS actor_email
    FROM audit_logs a
    LEFT JOIN users u ON a.actor_id = u.id
    ORDER BY a.created_at DESC
    LIMIT 200
");

$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalLogs = count($logs);
?>

<section class="dashboard-shell staff-panel">
    <div class="container">

    <div class="audit-header">
        <div>
            <span class="audit-eyebrow">SYSTEM ACTIVITY</span>
            <h1>Audit Logs</h1>
            <p>
                Riwayat aktivitas administrator dan staff CampRent.
            </p>
        </div>
    </div>

        <div class="dashboard-layout">

            <?php require __DIR__ . '/../layout/dashboard_sidebar.php'; ?>

            <div class="dashboard-main">

    <div class="audit-summary">
        <div class="audit-summary-card">
            <div class="audit-summary-icon">◷</div>
            <div>
                <span>Total Aktivitas Tercatat</span>
                <h2><?= e((string) $totalLogs) ?></h2>
                <small>Aktivitas terbaru yang ditampilkan</small>
            </div>
        </div>

        <div class="audit-summary-card">
            <div class="audit-summary-icon">✓</div>
            <div>
                <span>Status Monitoring</span>
                <h2>Aktif</h2>
                <small>Riwayat aktivitas sistem</small>
            </div>
        </div>
    </div>

    <div class="audit-table-card">

        <div class="audit-table-heading">
            <div>
                <h2>Riwayat Aktivitas</h2>
                <p>Daftar aktivitas terbaru administrator dan staff.</p>
            </div>

            <span class="audit-count">
                <?= e((string) $totalLogs) ?> Aktivitas
            </span>
        </div>

        <div class="table-responsive">
            <table class="audit-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pengguna</th>
                        <th>Aktivitas</th>
                        <th>Deskripsi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="4">
                                <div class="audit-empty">
                                    <div class="audit-empty-icon">◷</div>
                                    <strong>Belum Ada Aktivitas</strong>
                                    <p>
                                        Aktivitas administrator dan staff
                                        akan muncul di sini.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td>
                                    <div class="audit-time">
                                        <strong>
                                            <?= e(date(
                                                'd M Y',
                                                strtotime((string) $log['created_at'])
                                            )) ?>
                                        </strong>
                                        <small>
                                            <?= e(date(
                                                'H:i:s',
                                                strtotime((string) $log['created_at'])
                                            )) ?>
                                        </small>
                                    </div>
                                </td>

                                <td>
                                    <div class="audit-actor">
                                        <strong>
                                            <?= e($log['actor_name'] ?? 'Tidak diketahui') ?>
                                        </strong>
                                    </div>
                                </td>

                                <td>
                                    <span class="audit-action">
                                        <?= e(ucwords(str_replace(
                                            '_',
                                            ' ',
                                            (string) $log['action']
                                        ))) ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="audit-description">
                                        <?= e($log['description'] ?? '-') ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="audit-table-footer">
            <span>
                Menampilkan <?= e((string) $totalLogs) ?> aktivitas terbaru
            </span>
            <span>
                Maksimal 200 log
            </span>
        </div>

    </div>

            </div>
        </div>

    </div>
</section>