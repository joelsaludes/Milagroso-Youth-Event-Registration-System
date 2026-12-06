<?php
$pageTitle = "System Settings";
require_once 'admin_header.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $system_name = mysqli_real_escape_string($conn, $_POST['system_name']);
    $system_short_name = mysqli_real_escape_string($conn, $_POST['system_short_name']);
    $barangay_name = mysqli_real_escape_string($conn, $_POST['barangay_name']);
    $municipality = mysqli_real_escape_string($conn, $_POST['municipality']);
    $province = mysqli_real_escape_string($conn, $_POST['province']);
    $official_name = mysqli_real_escape_string($conn, $_POST['official_name']);
    $official_position = mysqli_real_escape_string($conn, $_POST['official_position']);
    $official_contact_number = mysqli_real_escape_string($conn, $_POST['official_contact_number']);
    $footer_email = mysqli_real_escape_string($conn, $_POST['footer_email']);
    $footer_contact = mysqli_real_escape_string($conn, $_POST['footer_contact']);
    $facebook_page_url = mysqli_real_escape_string($conn, $_POST['facebook_page_url']);
    $footer_copyright = mysqli_real_escape_string($conn, $_POST['footer_copyright']);

    $logoPath = $systemLogo ?? '';
    if (isset($_FILES['system_logo']) && $_FILES['system_logo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = dirname(__DIR__, 2) . '/public/';
        if (!file_exists($uploadDir)) mkdir($uploadDir, 0755, true);
        $fileName = 'logo_' . time() . '.' . pathinfo($_FILES['system_logo']['name'], PATHINFO_EXTENSION);
        if (move_uploaded_file($_FILES['system_logo']['tmp_name'], $uploadDir . $fileName)) {
            $logoPath = 'public/' . $fileName;
        }
    }

    $update = "UPDATE system_settings SET system_name = '$system_name', system_short_name = '$system_short_name', barangay_name = '$barangay_name', municipality = '$municipality', province = '$province', official_name = '$official_name', official_position = '$official_position', official_contact_number = '$official_contact_number', footer_email = '$footer_email', footer_contact = '$footer_contact', facebook_page_url = '$facebook_page_url', footer_copyright = '$footer_copyright', system_logo = '$logoPath' WHERE setting_id = 1";
    
    if (mysqli_query($conn, $update)) {
        echo "<script>
            document.addEventListener('DOMContentLoaded', () => {
                Swal.fire({ title: 'Updated Successfully!', text: 'System settings have been updated across the portal.', icon: 'success' }).then(() => { location.href='system_settings.php'; });
            });
        </script>";
    } else {
        $error = "Failed to update settings: " . mysqli_error($conn);
    }
}

$settingsQuery = mysqli_query($conn, "SELECT * FROM system_settings WHERE setting_id = 1");
$settings = mysqli_fetch_assoc($settingsQuery);
?>

<link rel="stylesheet" href="../../CSS/Admins/settings.css">

<div class="settings-page-container">
    <div class="page-header-actions" style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1.5rem; flex-wrap: wrap; margin-bottom: 0.5rem;">
        <div>
            <h2>System Settings &amp; Configuration</h2>
            <p>Manage core platform branding, official details, footer contact links, and global display properties.</p>
        </div>
        <a href="admin_profile.php" class="btn-back-profile">
            <i class="fa-solid fa-arrow-left"></i> Back to Admin Profile
        </a>
    </div>

    <?php if (!empty($error)): ?>
        <div style="background: #ffe4e6; color: #9f1239; padding: 15px; border-radius: 12px; margin-bottom: 20px; font-weight: 600;"><?= $error ?></div>
    <?php endif; ?>

    <form action="" method="POST" enctype="multipart/form-data" class="settings-form" id="settingsForm">
        <div class="settings-grid">
            <div class="youth-content-card">
                <h3>General Branding</h3>
                <div class="form-group">
                    <label>System Full Name</label>
                    <input type="text" name="system_name" value="<?= htmlspecialchars($settings['system_name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>System Short Name / Brand</label>
                    <input type="text" name="system_short_name" value="<?= htmlspecialchars($settings['system_short_name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>System Logo</label>
                    <div style="display: flex; align-items: center; gap: 15px; margin-top: 5px;">
                        <?php if (!empty($settings['system_logo'])): ?>
                            <img src="../../<?= htmlspecialchars($settings['system_logo']) ?>" alt="Logo" style="width: 50px; height: 50px; object-fit: contain; border-radius: 10px; background: #f8fafc; border: 1px solid #e2e8f0; padding: 4px;">
                        <?php endif; ?>
                        <input type="file" name="system_logo" accept="image/*" style="font-size: 0.85rem;">
                    </div>
                </div>
            </div>

            <div class="youth-content-card">
                <h3>Location &amp; Jurisdiction</h3>
                <div class="form-group">
                    <label>Barangay Name</label>
                    <input type="text" name="barangay_name" value="<?= htmlspecialchars($settings['barangay_name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Municipality</label>
                    <input type="text" name="municipality" value="<?= htmlspecialchars($settings['municipality'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Province</label>
                    <input type="text" name="province" value="<?= htmlspecialchars($settings['province'] ?? '') ?>" required>
                </div>
            </div>

            <div class="youth-content-card">
                <h3>Official Leadership</h3>
                <div class="form-group">
                    <label>Official Name</label>
                    <input type="text" name="official_name" value="<?= htmlspecialchars($settings['official_name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Official Position</label>
                    <input type="text" name="official_position" value="<?= htmlspecialchars($settings['official_position'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Contact Number</label>
                    <input type="text" name="official_contact_number" value="<?= htmlspecialchars($settings['official_contact_number'] ?? '') ?>">
                </div>
            </div>

            <div class="youth-content-card">
                <h3>Footer, Socials &amp; Copyright</h3>
                <div class="form-group">
                    <label>Footer Contact Email</label>
                    <input type="email" name="footer_email" value="<?= htmlspecialchars($settings['footer_email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Footer Contact Number</label>
                    <input type="text" name="footer_contact" value="<?= htmlspecialchars($settings['footer_contact'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Facebook Page URL</label>
                    <input type="url" name="facebook_page_url" value="<?= htmlspecialchars($settings['facebook_page_url'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Copyright Text</label>
                    <input type="text" name="footer_copyright" value="<?= htmlspecialchars($settings['footer_copyright'] ?? '') ?>" required>
                </div>
                <div style="margin-top: 20px;">
                    <button type="submit" class="btn-save-settings btn-save-smart" id="saveSettingsBtn" disabled>
                        <i class="fa-solid fa-floppy-disk"></i> Save Changes Globally
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<style>
.btn-back-profile {
    background: #334155;
    color: #ffffff;
    border: none;
    padding: 0.75rem 1.25rem;
    border-radius: 12px;
    font-size: 0.88rem;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    transition: background 0.2s, transform 0.1s;
    box-shadow: 0 4px 12px rgba(51, 65, 85, 0.25);
    white-space: nowrap;
}
.btn-back-profile:hover {
    background: #1e293b;
    transform: translateY(-1px);
}

.btn-save-smart {
    background: #cbd5e1;
    color: #64748b;
    cursor: not-allowed;
    opacity: 0.9;
    transition: background 0.2s ease, color 0.2s ease, opacity 0.2s ease, transform 0.12s ease;
}
.btn-save-smart.is-dirty {
    background: #0f172a;
    color: #ffffff;
    cursor: pointer;
    opacity: 1;
}
.btn-save-smart.is-dirty:hover {
    background: #1e293b;
    transform: translateY(-1px);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('settingsForm');
    const saveBtn = document.getElementById('saveSettingsBtn');
    if (!form || !saveBtn) return;

    const textInputs = Array.from(form.querySelectorAll('input:not([type="file"]):not([type="hidden"]):not([type="submit"]):not([type="button"]), select, textarea'));
    const fileInputs = Array.from(form.querySelectorAll('input[type="file"]'));

    const initialValues = new Map();
    textInputs.forEach((el) => {
        initialValues.set(el, el.value);
    });

    function hasChanges() {
        const anyTextChanged = textInputs.some((el) => el.value !== initialValues.get(el));
        const anyFileSelected = fileInputs.some((el) => el.files && el.files.length > 0);
        return anyTextChanged || anyFileSelected;
    }

    function syncSaveButtonState() {
        const dirty = hasChanges();
        saveBtn.disabled = !dirty;
        saveBtn.classList.toggle('is-dirty', dirty);
    }

    form.addEventListener('input', syncSaveButtonState);
    form.addEventListener('change', syncSaveButtonState);

    form.addEventListener('submit', function (e) {
        syncSaveButtonState();
        if (saveBtn.disabled) {
            e.preventDefault();
        }
    });

    syncSaveButtonState();
});
</script>