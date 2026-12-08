<?php
declare(strict_types=1);

require_role(['staff', 'admin']);

$editId = (int) ($_GET['id'] ?? 0);
$editEquipment = null;

if ($editId > 0) {
    $editStmt = $pdo->prepare(
        'SELECT * FROM equipment WHERE id = ? LIMIT 1'
    );
    $editStmt->execute([$editId]);
    $editEquipment = $editStmt->fetch(PDO::FETCH_ASSOC);

    if (!$editEquipment) {
        flash('error', 'Perlengkapan tidak ditemukan.');
        redirect('manage-equipment');
    }
}

$categoriesStmt = $pdo->query(
    'SELECT id, name FROM categories ORDER BY name ASC'
);
$categories = $categoriesStmt->fetchAll(PDO::FETCH_ASSOC);

$equipmentStmt = $pdo->query(
    'SELECT e.*, c.name AS category_name
     FROM equipment e
     LEFT JOIN categories c ON c.id = e.category_id
     ORDER BY e.created_at DESC'
);
$equipmentList = $equipmentStmt->fetchAll(PDO::FETCH_ASSOC);

// Ringkasan perlengkapan
$totalEquipment = count($equipmentList);
$activeEquipment = 0;
$inactiveEquipment = 0;
$totalStock = 0;
$availableStock = 0;

foreach ($equipmentList as $item) {
    if ((int) $item['is_active'] === 1) {
        $activeEquipment++;
    } else {
        $inactiveEquipment++;
    }

    $itemTotalStock = (int) $item['total_stock'];
    $itemUnavailableStock = (int) $item['unavailable_stock'];

    $totalStock += $itemTotalStock;
    $availableStock += max(0, $itemTotalStock - $itemUnavailableStock);
}

$currentImage = (string) ($editEquipment['image_url'] ?? '');
?>

<section class="dashboard-shell staff-panel">
    <div class="container">

    <!-- PAGE HEADER -->
    <div class="equipment-page-header">
        <div>
            <span class="equipment-eyebrow">INVENTORY MANAGEMENT</span>
            <h1>Kelola Perlengkapan</h1>
            <p>
                Kelola katalog, harga sewa, dan ketersediaan perlengkapan
                camping CampRent.
            </p>
        </div>

        <div class="equipment-header-icon">
            <span>🎒</span>
        </div>
    </div>

        <div class="dashboard-layout">

            <?php require __DIR__ . '/../layout/dashboard_sidebar.php'; ?>

            <div class="dashboard-main">

    <!-- SUMMARY CARDS -->
    <div class="equipment-summary-grid">

        <div class="equipment-summary-card">
            <div class="equipment-summary-icon equipment-icon-total">
                <span>📦</span>
            </div>
            <div>
                <p>Total Perlengkapan</p>
                <h3><?= $totalEquipment ?></h3>
                <span class="equipment-summary-note">Item dalam katalog</span>
            </div>
        </div>

        <div class="equipment-summary-card">
            <div class="equipment-summary-icon equipment-icon-active">
                <span>✓</span>
            </div>
            <div>
                <p>Perlengkapan Aktif</p>
                <h3><?= $activeEquipment ?></h3>
                <span class="equipment-summary-note">Tersedia di katalog</span>
            </div>
        </div>

        <div class="equipment-summary-card">
            <div class="equipment-summary-icon equipment-icon-stock">
                <span>🏕️</span>
            </div>
            <div>
                <p>Total Stok</p>
                <h3><?= $totalStock ?></h3>
                <span class="equipment-summary-note">Seluruh unit</span>
            </div>
        </div>

        <div class="equipment-summary-card">
            <div class="equipment-summary-icon equipment-icon-available">
                <span>☑</span>
            </div>
            <div>
                <p>Stok Tersedia</p>
                <h3><?= $availableStock ?></h3>
                <span class="equipment-summary-note">Unit yang tersedia</span>
            </div>
        </div>

    </div>

    <!-- FORM CARD -->
    <section class="equipment-form-card">

        <div class="equipment-section-heading">
            <div class="equipment-section-title">
                <div class="equipment-heading-icon">
                    <?= $editEquipment ? '✏️' : '＋' ?>
                </div>

                <div>
                    <h2>
                        <?= $editEquipment
                            ? 'Edit Perlengkapan'
                            : 'Tambah Perlengkapan Baru' ?>
                    </h2>

                    <p>
                        <?= $editEquipment
                            ? 'Perbarui informasi perlengkapan yang dipilih.'
                            : 'Lengkapi informasi untuk menambahkan item ke katalog.' ?>
                    </p>
                </div>
            </div>

            <?php if ($editEquipment): ?>
                <a
                    href="<?= e(url('manage-equipment')) ?>"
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
            enctype="multipart/form-data"
        >

            <?= csrf_field() ?>

            <input type="hidden" name="action" value="save_equipment">

            <input
                type="hidden"
                name="id"
                value="<?= (int) ($editEquipment['id'] ?? 0) ?>"
            >

            <!-- BASIC INFORMATION -->
            <div class="equipment-form-section">
                <div class="equipment-form-section-heading">
                    <span class="equipment-section-number">01</span>
                    <div>
                        <h3>Informasi Dasar</h3>
                        <p>Identitas dan kategori perlengkapan.</p>
                    </div>
                </div>

                <div class="equipment-form-grid">

                    <div class="equipment-field">
                        <label for="category_id">Kategori <span>*</span></label>

                        <select name="category_id" id="category_id" required>
                            <option value="">Pilih kategori</option>

                            <?php foreach ($categories as $category): ?>
                                <option
                                    value="<?= (int) $category['id'] ?>"
                                    <?= (int) ($editEquipment['category_id'] ?? 0)
                                        === (int) $category['id']
                                        ? 'selected'
                                        : '' ?>
                                >
                                    <?= e($category['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="equipment-field">
                        <label for="name">Nama Perlengkapan <span>*</span></label>

                        <input
                            type="text"
                            name="name"
                            id="name"
                            maxlength="160"
                            placeholder="Contoh: Tenda Camping 4 Orang"
                            value="<?= e($editEquipment['name'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div class="equipment-field equipment-field-full">
                        <label for="description">Deskripsi <span>*</span></label>

                        <textarea
                            name="description"
                            id="description"
                            rows="4"
                            placeholder="Jelaskan fungsi dan keunggulan perlengkapan..."
                            required
                        ><?= e($editEquipment['description'] ?? '') ?></textarea>
                    </div>

                    <div class="equipment-field equipment-field-full">
                        <label for="specifications">Spesifikasi</label>

                        <textarea
                            name="specifications"
                            id="specifications"
                            rows="3"
                            placeholder="Contoh: Kapasitas 4 orang, bahan waterproof..."
                        ><?= e($editEquipment['specifications'] ?? '') ?></textarea>
                    </div>

                    <!-- IMAGE UPLOAD -->
                    <div class="equipment-field equipment-field-full">
                        <label for="image_file">Foto Perlengkapan</label>

                        <div class="equipment-image-upload">
                            <input
                                type="file"
                                name="image_file"
                                id="image_file"
                                accept="image/jpeg,image/png,image/webp,image/gif"
                            >

                            <small>
                                Pilih gambar dari laptop dengan format JPG, PNG,
                                WEBP, atau GIF. Maksimal ukuran 5 MB.
                            </small>

                            <div class="equipment-image-preview">
                                <img
                                    id="equipment-image-preview"
                                    src="<?= e($currentImage) ?>"
                                    alt="Preview gambar perlengkapan"
                                    <?= $currentImage === '' ? 'hidden' : '' ?>
                                >

                                <div
                                    id="equipment-image-placeholder"
                                    <?= $currentImage !== '' ? 'hidden' : '' ?>
                                >
                                    <span>📷</span>
                                    <p>Preview gambar akan muncul di sini</p>
                                </div>
                            </div>

                            <?php if ($currentImage !== ''): ?>
                                <small class="equipment-current-image-note">
                                    Gambar saat ini. Pilih gambar baru jika ingin
                                    menggantinya.
                                </small>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>
            </div>

            <!-- PRICE AND STOCK -->
            <div class="equipment-form-section">
                <div class="equipment-form-section-heading">
                    <span class="equipment-section-number">02</span>
                    <div>
                        <h3>Harga dan Stok</h3>
                        <p>Atur tarif sewa dan jumlah unit perlengkapan.</p>
                    </div>
                </div>

                <div class="equipment-form-grid equipment-stock-grid">

                    <div class="equipment-field">
                        <label for="daily_rate">
                            Harga Sewa per Hari (Rp) <span>*</span>
                        </label>

                        <div class="equipment-input-prefix">
                            <span>Rp</span>
                            <input
                                type="number"
                                name="daily_rate"
                                id="daily_rate"
                                min="0"
                                step="0.01"
                                placeholder="0"
                                value="<?= e((string) ($editEquipment['daily_rate'] ?? '0')) ?>"
                                required
                            >
                        </div>
                    </div>

                    <div class="equipment-field">
                        <label for="total_stock">Total Stok <span>*</span></label>

                        <input
                            type="number"
                            name="total_stock"
                            id="total_stock"
                            min="0"
                            placeholder="0"
                            value="<?= e((string) ($editEquipment['total_stock'] ?? '0')) ?>"
                            required
                        >
                    </div>

                    <div class="equipment-field">
                        <label for="unavailable_stock">
                            Stok Tidak Tersedia <span>*</span>
                        </label>

                        <input
                            type="number"
                            name="unavailable_stock"
                            id="unavailable_stock"
                            min="0"
                            placeholder="0"
                            value="<?= e((string) ($editEquipment['unavailable_stock'] ?? '0')) ?>"
                            required
                        >
                    </div>

                </div>
            </div>

            <!-- FORM ACTIONS -->
            <div class="equipment-form-actions">

                <?php if ($editEquipment): ?>
                    <a
                        href="<?= e(url('manage-equipment')) ?>"
                        class="equipment-btn equipment-btn-secondary"
                    >
                        Batal
                    </a>
                <?php endif; ?>

                <button type="submit" class="equipment-btn equipment-btn-primary">
                    <span><?= $editEquipment ? '✓' : '＋' ?></span>
                    <?= $editEquipment
                        ? 'Simpan Perubahan'
                        : 'Tambah Perlengkapan' ?>
                </button>

            </div>

        </form>
    </section>

    <!-- EQUIPMENT TABLE -->
    <section class="equipment-list-card">

        <div class="equipment-section-heading equipment-list-heading">
            <div class="equipment-section-title">
                <div class="equipment-heading-icon">▤</div>

                <div>
                    <h2>Daftar Perlengkapan</h2>
                    <p>Informasi seluruh perlengkapan yang dikelola.</p>
                </div>
            </div>

            <span class="equipment-total-label">
                <?= $totalEquipment ?> item
            </span>
        </div>

        <div class="table-responsive equipment-table-wrapper">

            <table class="equipment-management-table">

                <thead>
                    <tr>
                        <th>PERLENGKAPAN</th>
                        <th>KATEGORI</th>
                        <th>HARGA / HARI</th>
                        <th>TOTAL STOK</th>
                        <th>STOK TIDAK TERSEDIA</th>
                        <th>STATUS</th>
                        <th class="equipment-action-column">AKSI</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!$equipmentList): ?>
                        <tr>
                            <td colspan="7">
                                <div class="equipment-empty-state">
                                    <div class="equipment-empty-icon">📦</div>
                                    <h3>Belum Ada Perlengkapan</h3>
                                    <p>
                                        Tambahkan perlengkapan baru melalui
                                        formulir di atas.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($equipmentList as $equipment): ?>
                        <tr>

                            <td>
                                <div class="equipment-name-cell">
                                    <?php if (!empty($equipment['image_url'])): ?>
                                        <img
                                            src="<?= e($equipment['image_url']) ?>"
                                            alt="<?= e($equipment['name']) ?>"
                                            class="equipment-table-image"
                                        >
                                    <?php else: ?>
                                        <div class="equipment-item-icon">🎒</div>
                                    <?php endif; ?>

                                    <div>
                                        <strong><?= e($equipment['name']) ?></strong>
                                        <span>
                                            ID #<?= (int) $equipment['id'] ?>
                                        </span>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <span class="equipment-category-badge">
                                    <?= e($equipment['category_name'] ?? '-') ?>
                                </span>
                            </td>

                            <td>
                                <strong class="equipment-price">
                                    <?= e(money((float) $equipment['daily_rate'])) ?>
                                </strong>
                            </td>

                            <td>
                                <span class="equipment-stock-number">
                                    <?= (int) $equipment['total_stock'] ?> unit
                                </span>
                            </td>

                            <td>
                                <span class="equipment-stock-unavailable">
                                    <?= (int) $equipment['unavailable_stock'] ?> unit
                                </span>
                            </td>

                            <td>
                                <?php if ((int) $equipment['is_active'] === 1): ?>
                                    <span class="equipment-status-badge equipment-status-active">
                                        <span></span> Aktif
                                    </span>
                                <?php else: ?>
                                    <span class="equipment-status-badge equipment-status-inactive">
                                        <span></span> Nonaktif
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div class="equipment-action-buttons">

                                    <a
                                        href="<?= e(url('manage-equipment', [
                                            'id' => (int) $equipment['id']
                                        ])) ?>"
                                        class="equipment-action-edit"
                                    >
                                        Edit
                                    </a>

                                    <?php if ((int) $equipment['is_active'] === 1): ?>
                                        <form
                                            method="post"
                                            action="<?= e(url('home')) ?>"
                                            onsubmit="return confirm('Nonaktifkan perlengkapan ini?')"
                                        >
                                            <?= csrf_field() ?>

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="deactivate_equipment"
                                            >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int) $equipment['id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="equipment-action-deactivate"
                                            >
                                                Nonaktifkan
                                            </button>
                                        </form>
                                    <?php endif; ?>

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

<script>
document.addEventListener('DOMContentLoaded', function () {
    const imageInput = document.getElementById('image_file');
    const imagePreview = document.getElementById('equipment-image-preview');
    const imagePlaceholder = document.getElementById('equipment-image-placeholder');

    if (!imageInput || !imagePreview || !imagePlaceholder) {
        return;
    }

    imageInput.addEventListener('change', function () {
        const file = this.files && this.files[0];

        if (!file) {
            return;
        }

        const allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif'
        ];

        if (!allowedTypes.includes(file.type)) {
            alert('Format gambar harus JPG, PNG, WEBP, atau GIF.');
            this.value = '';
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            alert('Ukuran gambar maksimal 5 MB.');
            this.value = '';
            return;
        }

        const reader = new FileReader();

        reader.onload = function (event) {
            imagePreview.src = event.target.result;
            imagePreview.hidden = false;
            imagePlaceholder.hidden = true;
        };

        reader.readAsDataURL(file);
    });
});
</script>
