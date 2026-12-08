<?php
declare(strict_types=1);

require_role(['staff', 'admin']);

$editId = (int) ($_GET['id'] ?? 0);
$editCategory = null;

if ($editId > 0) {
    $stmt = $pdo->prepare(
        'SELECT * FROM categories WHERE id = ? LIMIT 1'
    );
    $stmt->execute([$editId]);
    $editCategory = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$editCategory) {
        flash('error', 'Kategori tidak ditemukan.');
        redirect('manage-categories');
    }
}

$categoriesStmt = $pdo->query(
    'SELECT c.*,
        (SELECT COUNT(*) FROM equipment e
         WHERE e.category_id = c.id) AS equipment_count
     FROM categories c
     ORDER BY c.name ASC'
);

$categories = $categoriesStmt->fetchAll(PDO::FETCH_ASSOC);

// Ringkasan kategori
$totalCategories = count($categories);
$totalEquipmentInCategories = 0;
$categoriesWithEquipment = 0;
$emptyCategories = 0;

foreach ($categories as $category) {
    $equipmentCount = (int) $category['equipment_count'];

    $totalEquipmentInCategories += $equipmentCount;

    if ($equipmentCount > 0) {
        $categoriesWithEquipment++;
    } else {
        $emptyCategories++;
    }
}
?>

<section class="dashboard-shell staff-panel">
    <div class="container">

    <!-- PAGE HEADER -->
    <div class="equipment-page-header">
        <div>
            <span class="equipment-eyebrow">CATEGORY MANAGEMENT</span>

            <h1>Kelola Kategori</h1>

            <p>
                Atur kategori perlengkapan camping agar katalog CampRent
                lebih terorganisir dan mudah dijelajahi.
            </p>
        </div>

        <div class="equipment-header-icon">
            <span>🗂️</span>
        </div>
    </div>

        <div class="dashboard-layout">

            <?php require __DIR__ . '/../layout/dashboard_sidebar.php'; ?>

            <div class="dashboard-main">

    <!-- SUMMARY CARDS -->
    <div class="equipment-summary-grid">

        <div class="equipment-summary-card">
            <div class="equipment-summary-icon equipment-icon-total">
                <span>🗂️</span>
            </div>

            <div>
                <p>Total Kategori</p>
                <h3><?= $totalCategories ?></h3>
                <span class="equipment-summary-note">
                    Kategori dalam katalog
                </span>
            </div>
        </div>

        <div class="equipment-summary-card">
            <div class="equipment-summary-icon equipment-icon-active">
                <span>✓</span>
            </div>

            <div>
                <p>Kategori Terisi</p>
                <h3><?= $categoriesWithEquipment ?></h3>
                <span class="equipment-summary-note">
                    Memiliki perlengkapan
                </span>
            </div>
        </div>

        <div class="equipment-summary-card">
            <div class="equipment-summary-icon equipment-icon-stock">
                <span>📦</span>
            </div>

            <div>
                <p>Total Perlengkapan</p>
                <h3><?= $totalEquipmentInCategories ?></h3>
                <span class="equipment-summary-note">
                    Terdaftar dalam kategori
                </span>
            </div>
        </div>

        <div class="equipment-summary-card">
            <div class="equipment-summary-icon equipment-icon-available">
                <span>＋</span>
            </div>

            <div>
                <p>Kategori Kosong</p>
                <h3><?= $emptyCategories ?></h3>
                <span class="equipment-summary-note">
                    Belum memiliki perlengkapan
                </span>
            </div>
        </div>

    </div>

    <!-- FORM CARD -->
    <section class="equipment-form-card">

        <div class="equipment-section-heading">
            <div class="equipment-section-title">

                <div class="equipment-heading-icon">
                    <?= $editCategory ? '✏️' : '＋' ?>
                </div>

                <div>
                    <h2>
                        <?= $editCategory
                            ? 'Edit Kategori'
                            : 'Tambah Kategori Baru' ?>
                    </h2>

                    <p>
                        <?= $editCategory
                            ? 'Perbarui informasi kategori yang dipilih.'
                            : 'Tambahkan kategori baru untuk mengelompokkan perlengkapan.' ?>
                    </p>
                </div>

            </div>

            <?php if ($editCategory): ?>
                <a
                    href="<?= e(url('manage-categories')) ?>"
                    class="equipment-cancel-top"
                >
                    Batal Edit
                </a>
            <?php endif; ?>
        </div>

        <form
            method="post"
            action="<?= e(url('home')) ?>"
            class="equipment-form"
        >

            <?= csrf_field() ?>

            <input
                type="hidden"
                name="action"
                value="save_category"
            >

            <input
                type="hidden"
                name="id"
                value="<?= (int) ($editCategory['id'] ?? 0) ?>"
            >

            <!-- CATEGORY INFORMATION -->
            <div class="equipment-form-section">

                <div class="equipment-form-section-heading">
                    <span class="equipment-section-number">01</span>

                    <div>
                        <h3>Informasi Kategori</h3>
                        <p>Identitas kategori perlengkapan.</p>
                    </div>
                </div>

                <div class="equipment-form-grid">

                    <div class="equipment-field equipment-field-full">

                        <label for="name">
                            Nama Kategori <span>*</span>
                        </label>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            maxlength="100"
                            placeholder="Contoh: Tenda, Sleeping Bag, Peralatan Masak"
                            value="<?= e($editCategory['name'] ?? '') ?>"
                            required
                        >

                        <small>
                            Gunakan nama kategori yang singkat dan mudah dipahami.
                        </small>

                    </div>

                    <div class="equipment-field equipment-field-full">

                        <label for="description">
                            Deskripsi Kategori
                        </label>

                        <textarea
                            id="description"
                            name="description"
                            rows="4"
                            maxlength="255"
                            placeholder="Jelaskan jenis perlengkapan yang termasuk dalam kategori ini..."
                        ><?= e($editCategory['description'] ?? '') ?></textarea>

                        <small>
                            Maksimal 255 karakter.
                        </small>

                    </div>

                </div>

            </div>

            <!-- FORM ACTIONS -->
            <div class="equipment-form-actions">

                <?php if ($editCategory): ?>
                    <a
                        href="<?= e(url('manage-categories')) ?>"
                        class="equipment-btn equipment-btn-secondary"
                    >
                        Batal
                    </a>
                <?php endif; ?>

                <button
                    type="submit"
                    class="equipment-btn equipment-btn-primary"
                >
                    <span>
                        <?= $editCategory ? '✓' : '＋' ?>
                    </span>

                    <?= $editCategory
                        ? 'Simpan Perubahan'
                        : 'Tambah Kategori' ?>
                </button>

            </div>

        </form>

    </section>

    <!-- CATEGORY LIST -->
    <section class="equipment-list-card">

        <div class="equipment-section-heading equipment-list-heading">

            <div class="equipment-section-title">

                <div class="equipment-heading-icon">
                    ▤
                </div>

                <div>
                    <h2>Daftar Kategori</h2>

                    <p>
                        Informasi kategori yang digunakan pada katalog CampRent.
                    </p>
                </div>

            </div>

            <span class="equipment-total-label">
                <?= $totalCategories ?> kategori
            </span>

        </div>

        <div class="table-responsive equipment-table-wrapper">

            <table class="equipment-management-table">

                <thead>
                    <tr>
                        <th>KATEGORI</th>
                        <th>DESKRIPSI</th>
                        <th>JUMLAH PERLENGKAPAN</th>
                        <th class="equipment-action-column">AKSI</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!$categories): ?>
                        <tr>
                            <td colspan="4">

                                <div class="equipment-empty-state">
                                    <div class="equipment-empty-icon">
                                        🗂️
                                    </div>

                                    <h3>Belum Ada Kategori</h3>

                                    <p>
                                        Tambahkan kategori baru melalui
                                        formulir di atas.
                                    </p>
                                </div>

                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($categories as $category): ?>
                        <tr>

                            <!-- CATEGORY NAME -->
                            <td>
                                <div class="equipment-name-cell">

                                    <div class="equipment-item-icon">
                                        🏕️
                                    </div>

                                    <div>
                                        <strong>
                                            <?= e($category['name']) ?>
                                        </strong>

                                        <span>
                                            ID #<?= (int) $category['id'] ?>
                                        </span>
                                    </div>

                                </div>
                            </td>

                            <!-- DESCRIPTION -->
                            <td>
                                <span class="equipment-category-description">
                                    <?= e(
                                        trim((string) ($category['description'] ?? ''))
                                        !== ''
                                            ? $category['description']
                                            : '-'
                                    ) ?>
                                </span>
                            </td>

                            <!-- EQUIPMENT COUNT -->
                            <td>

                                <?php if ((int) $category['equipment_count'] > 0): ?>

                                    <span class="equipment-category-badge">
                                        📦
                                        <?= (int) $category['equipment_count'] ?>
                                        perlengkapan
                                    </span>

                                <?php else: ?>

                                    <span class="equipment-status-badge equipment-status-inactive">
                                        <span></span>
                                        Belum terisi
                                    </span>

                                <?php endif; ?>

                            </td>

                            <!-- ACTION -->
                            <td>

                                <div class="equipment-action-buttons">

                                    <a
                                        href="<?= e(url('manage-categories', [
                                            'id' => (int) $category['id']
                                        ])) ?>"
                                        class="equipment-action-edit"
                                    >
                                        ✏️ Edit
                                    </a>

                                </div>

                            </td>

                        </tr>
                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </section>

            </div>
        </div>

    </div>
</section>
