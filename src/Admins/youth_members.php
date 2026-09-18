<?php
$pageTitle = "Youth Members";
require_once 'admin_header.php';

require '../../PHPMailer/src/Exception.php';
require '../../PHPMailer/src/PHPMailer.php';
require '../../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'delete') {
    $userId = intval($_GET['id']);
    
    $delStmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
    $delStmt->bind_param("i", $userId);
    if ($delStmt->execute()) {
        $delStmt->close();
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    title: 'Deleted!',
                    text: 'Youth member account has been removed successfully.',
                    icon: 'success',
                    confirmButtonColor: '#f25c43'
                }).then(() => {
                    window.location.href = 'youth_members.php';
                });
            });
        </script>";
    } else {
        $delStmt->close();
    }
}

$bulkEmailSent = false;
$bulkEmailCount = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_bulk_email') {
    $mailSubject = trim($_POST['email_subject'] ?? '');
    $mailBodyText = trim($_POST['email_message'] ?? '');
    $sendType = $_POST['send_type'] ?? 'filter';
    
    $recipientQuery = "";
    $params = [];
    $types = "";

    if ($sendType === 'selected') {
        $selectedIds = $_POST['selected_users'] ?? [];
        if (!empty($selectedIds)) {
            $idsInt = array_map('intval', $selectedIds);
            $placeholders = implode(',', array_fill(0, count($idsInt), '?'));
            $recipientQuery = "SELECT user_id, email, first_name, last_name FROM users WHERE user_id IN ($placeholders)";
            $params = $idsInt;
            $types = str_repeat('i', count($idsInt));
        } else {
            $recipientQuery = "SELECT user_id, email, first_name, last_name FROM users WHERE 1=0";
        }
    } else {
        $targetSk = trim($_POST['target_sk'] ?? '');
        $targetClass = trim($_POST['target_classification'] ?? '');
        $targetPurok = trim($_POST['target_purok'] ?? '');
        $targetStatus = trim($_POST['target_status'] ?? '');

        $queryWhere = " WHERE 1=1";
        if (!empty($targetSk)) {
            $queryWhere .= " AND sk_voter = ?";
            $params[] = $targetSk;
            $types .= "s";
        }
        if (!empty($targetClass)) {
            $queryWhere .= " AND youth_classification = ?";
            $params[] = $targetClass;
            $types .= "s";
        }
        if (!empty($targetPurok)) {
            $queryWhere .= " AND purok = ?";
            $params[] = $targetPurok;
            $types .= "s";
        }
        if (!empty($targetStatus)) {
            $queryWhere .= " AND account_status = ?";
            $params[] = $targetStatus;
            $types .= "s";
        }
        $recipientQuery = "SELECT user_id, email, first_name, last_name FROM users" . $queryWhere;
    }

    $recStmt = $conn->prepare($recipientQuery);
    if (!empty($params)) {
        $recStmt->bind_param($types, ...$params);
    }
    $recStmt->execute();
    $recResult = $recStmt->get_result();

    if ($recResult && $recResult->num_rows > 0 && !empty($mailSubject) && !empty($mailBodyText)) {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'milagrosoeventregistration@gmail.com';
            $mail->Password   = 'xmcxzymummieddsj';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;
            $mail->SMTPOptions = array('ssl' => array('verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true));
            $mail->setFrom('milagrosoeventregistration@gmail.com', 'Milagroso Youth Council');
            $mail->isHTML(true);

            while ($rec = $recResult->fetch_assoc()) {
                $recipientEmail = $rec['email'];
                $personalizedMsg = nl2br(htmlspecialchars($mailBodyText));

                $mail->clearAddresses();
                $mail->addAddress($recipientEmail, $rec['first_name']);
                $mail->Subject = $mailSubject;
                $mail->Body = '
                <!DOCTYPE html>
                <html>
                <body style="margin: 0; padding: 0; background-color: #f8fafc; font-family: Arial, sans-serif;">
                    <div style="max-width: 600px; margin: 40px auto; background-color: #ffffff; border-radius: 12px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 4px 12px rgba(0,0,0,0.02);">
                        <div style="background-color: #0f172a; padding: 24px; text-align: center;">
                            <h2 style="color: #ffffff; margin: 0; font-size: 20px;">Barangay Milagroso Youth Council</h2>
                        </div>
                        <div style="padding: 32px; color: #334155; line-height: 1.8;">
                            <p style="font-size: 16px; margin-top: 0;">Dear <strong>' . htmlspecialchars($rec['first_name'] . ' ' . $rec['last_name']) . '</strong>,</p>
                            <div style="padding: 10px 0;">' . $personalizedMsg . '</div>
                            <p style="margin-top: 32px; font-size: 14px; color: #64748b;">Respectfully yours,</p>
                            <p style="font-size: 15px; font-weight: bold; color: #0f172a; margin: 0;">Milagroso Youth Council Administration</p>
                        </div>
                    </div>
                </body>
                </html>';
                $mail->send();
                $bulkEmailCount++;

                $logStmt = $conn->prepare("INSERT INTO email_logs (user_id, recipient_email, email_type, subject, message, delivery_status) VALUES (?, ?, 'Email Broadcast', ?, ?, 'Sent')");
                $logStmt->bind_param("isss", $rec['user_id'], $recipientEmail, $mailSubject, $mailBodyText);
                $logStmt->execute();
                $logStmt->close();
            }
            $bulkEmailSent = true;
        } catch (Exception $e) {}
    }
    $recStmt->close();

    echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: 'Broadcast Complete!',
                text: 'Formal email successfully dispatched to " . $bulkEmailCount . " recipient(s).',
                icon: 'success',
                confirmButtonColor: '#f25c43'
            }).then(() => {
                window.location.href = 'youth_members.php';
            });
        });
    </script>";
}

$limit = 20;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$search = trim($_GET['search'] ?? '');
$skVoterFilter = trim($_GET['sk_voter'] ?? '');
$classificationFilter = trim($_GET['classification'] ?? '');
$purokFilter = trim($_GET['purok'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$whereClause = " WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $whereClause .= " AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR contact_number LIKE ?)";
    $searchTerm = "%" . $search . "%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "ssss";
}

if (!empty($skVoterFilter)) {
    $whereClause .= " AND sk_voter = ?";
    $params[] = $skVoterFilter;
    $types .= "s";
}

if (!empty($classificationFilter)) {
    $whereClause .= " AND youth_classification = ?";
    $params[] = $classificationFilter;
    $types .= "s";
}

if (!empty($purokFilter)) {
    $whereClause .= " AND purok = ?";
    $params[] = $purokFilter;
    $types .= "s";
}

if (!empty($statusFilter)) {
    $whereClause .= " AND account_status = ?";
    $params[] = $statusFilter;
    $types .= "s";
}

$countQuery = "SELECT COUNT(*) AS total FROM users" . $whereClause;
$countStmt = $conn->prepare($countQuery);
if (!empty($params)) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$totalRecords = $countStmt->get_result()->fetch_assoc()['total'];
$totalPages = ceil($totalRecords / $limit);
$countStmt->close();

$queryStr = "SELECT * FROM users" . $whereClause . " ORDER BY created_at DESC LIMIT ?, ?";
$params[] = $offset;
$params[] = $limit;
$types .= "ii";

$stmt = $conn->prepare($queryStr);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$youthResult = $stmt->get_result();
$stmt->close();
?>

<link rel="stylesheet" href="../../CSS/Admins/youth_members.css">
<style>
.btn-email-broadcast {
    background: #0f172a;
    color: #ffffff;
    border: none;
    padding: 0.6rem 1.1rem;
    border-radius: 10px;
    font-size: 0.85rem;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    transition: background 0.2s;
    text-decoration: none;
}
.btn-email-broadcast:hover {
    background: #f25c43;
}
.modal-overlay-email {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(15, 23, 42, 0.6);
    z-index: 9999;
    justify-content: center;
    align-items: center;
}
.modal-card-email {
    background: #ffffff;
    width: 100%;
    max-width: 550px;
    border-radius: 16px;
    padding: 2rem;
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
}
.modal-card-email h3 {
    margin-bottom: 0.5rem;
    color: #0f172a;
    font-size: 1.25rem;
}
.modal-card-email p {
    color: #64748b;
    font-size: 0.88rem;
    margin-bottom: 1.25rem;
}
.modal-card-email label {
    display: block;
    font-size: 0.82rem;
    font-weight: 700;
    color: #334155;
    margin-bottom: 6px;
}
.modal-card-email input[type="text"],
.modal-card-email select,
.modal-card-email textarea {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    font-size: 0.88rem;
    margin-bottom: 1rem;
    outline: none;
    background: #f8fafc;
    color: #0f172a;
}
.modal-card-email textarea {
    resize: vertical;
    min-height: 120px;
}
.modal-buttons-group {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}
.btn-modal-cancel {
    background: #e2e8f0;
    color: #334155;
    border: none;
    padding: 0.6rem 1.2rem;
    border-radius: 10px;
    font-weight: 700;
    cursor: pointer;
}
.btn-modal-send {
    background: #f25c43;
    color: #ffffff;
    border: none;
    padding: 0.6rem 1.2rem;
    border-radius: 10px;
    font-weight: 700;
    cursor: pointer;
}
.table-checkbox {
    width: 18px;
    height: 18px;
    cursor: pointer;
    accent-color: #f25c43;
}
.youth-avatar-fallback {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: #e2e8f0;
    color: #64748b;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
    flex-shrink: 0;
}
</style>

<div class="youth-page-container">
    <div class="page-header-actions">
        <div>
            <h2>Registered Youth Members</h2>
            <p>Manage community youth profiles, view demographic information, and monitor accounts.</p>
        </div>
        <div style="display: flex; gap: 10px;">
            <button type="button" class="btn-email-broadcast" onclick="openEmailModal('filter')">
                <i class="fa-solid fa-filter"></i> Email Filtered Group
            </button>
            <button type="button" class="btn-email-broadcast" id="selectedEmailBtn" onclick="openEmailModal('selected')" style="background: #1e293b; display: none;">
                <i class="fa-solid fa-envelope-circle-check"></i> Email Selected (<span id="selectedCount">0</span>)
            </button>
        </div>
    </div>

    <div class="search-toolbar-card">
        <form method="GET" action="youth_members.php" class="filter-toolbar-form" id="filterForm">
            <div class="search-input-wrapper">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="search" id="searchInput" placeholder="Live search name, email, contact..." value="<?= htmlspecialchars($search) ?>">
            </div>
            
            <div class="filters-row-group">
                <select name="sk_voter" onchange="this.form.submit()">
                    <option value="">All SK Voters</option>
                    <option value="Yes" <?= ($skVoterFilter === 'Yes') ? 'selected' : '' ?>>SK Voter: Yes</option>
                    <option value="No" <?= ($skVoterFilter === 'No') ? 'selected' : '' ?>>SK Voter: No</option>
                </select>

                <select name="classification" onchange="this.form.submit()">
                    <option value="">All Classifications</option>
                    <option value="In-School Youth" <?= ($classificationFilter === 'In-School Youth') ? 'selected' : '' ?>>In-School Youth</option>
                    <option value="Out-of-School Youth" <?= ($classificationFilter === 'Out-of-School Youth') ? 'selected' : '' ?>>Out-of-School Youth</option>
                    <option value="Working Student" <?= ($classificationFilter === 'Working Student') ? 'selected' : '' ?>>Working Student</option>
                    <option value="Employed Youth" <?= ($classificationFilter === 'Employed Youth') ? 'selected' : '' ?>>Employed Youth</option>
                </select>

                <select name="purok" onchange="this.form.submit()">
                    <option value="">All Puroks</option>
                    <option value="Purok 1" <?= ($purokFilter === 'Purok 1') ? 'selected' : '' ?>>Purok 1</option>
                    <option value="Purok 2" <?= ($purokFilter === 'Purok 2') ? 'selected' : '' ?>>Purok 2</option>
                    <option value="Purok 3" <?= ($purokFilter === 'Purok 3') ? 'selected' : '' ?>>Purok 3</option>
                    <option value="Purok 4" <?= ($purokFilter === 'Purok 4') ? 'selected' : '' ?>>Purok 4</option>
                    <option value="Purok 5" <?= ($purokFilter === 'Purok 5') ? 'selected' : '' ?>>Purok 5</option>
                </select>

                <select name="status" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="Active" <?= ($statusFilter === 'Active') ? 'selected' : '' ?>>Active</option>
                    <option value="Inactive" <?= ($statusFilter === 'Inactive') ? 'selected' : '' ?>>Inactive</option>
                </select>

                <?php if (!empty($search) || !empty($skVoterFilter) || !empty($classificationFilter) || !empty($purokFilter) || !empty($statusFilter)): ?>
                    <a href="youth_members.php" class="btn-clear-filters">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <form id="bulkEmailForm" action="youth_members.php" method="POST">
        <input type="hidden" name="action" value="send_bulk_email">
        <input type="hidden" name="send_type" id="formSendType" value="filter">
        <input type="hidden" name="target_sk" value="<?= htmlspecialchars($skVoterFilter) ?>">
        <input type="hidden" name="target_classification" value="<?= htmlspecialchars($classificationFilter) ?>">
        <input type="hidden" name="target_purok" value="<?= htmlspecialchars($purokFilter) ?>">
        <input type="hidden" name="target_status" value="<?= htmlspecialchars($statusFilter) ?>">
        <div id="selectedIdsContainer"></div>

        <div class="youth-content-card">
            <div class="table-responsive">
                <table class="admin-data-table">
                    <thead>
                        <tr>
                            <th style="width: 40px;"><input type="checkbox" id="selectAllCheckbox" class="table-checkbox" onclick="toggleSelectAll(this)"></th>
                            <th>Youth Member</th>
                            <th>Classification</th>
                            <th>Contact Number</th>
                            <th>Purok</th>
                            <th>SK Voter</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($youthResult && $youthResult->num_rows > 0): ?>
                            <?php while ($youth = $youthResult->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" name="selected_users[]" value="<?= $youth['user_id'] ?>" class="table-checkbox user-checkbox" onclick="updateSelectedCount()">
                                    </td>
                                    <td>
                                        <div class="youth-info-cell">
                                            <?php if (!empty($youth['profile_picture'])): ?>
                                                <?php $profPic = '../../' . ltrim($youth['profile_picture'], '/'); ?>
                                                <img src="<?= htmlspecialchars($profPic) ?>" alt="Avatar" class="youth-avatar" onerror="this.onerror=null; this.replaceWith(createAvatarFallback('<?= htmlspecialchars($youth['first_name'], ENT_QUOTES) ?>'))">
                                            <?php else: ?>
                                                <div class="youth-avatar-fallback">
                                                    <i class="fa-solid fa-user"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <a href="javascript:void(0);" onclick="openProfileModal(<?= htmlspecialchars(json_encode($youth), ENT_QUOTES, 'UTF-8') ?>)" class="youth-name-link">
                                                    <strong><?= htmlspecialchars($youth['first_name'] . ' ' . $youth['last_name']) ?></strong>
                                                </a>
                                                <span><?= htmlspecialchars($youth['email']) ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge-classification"><?= htmlspecialchars($youth['youth_classification']) ?></span></td>
                                    <td><?= htmlspecialchars($youth['contact_number']) ?></td>
                                    <td><?= htmlspecialchars($youth['purok']) ?></td>
                                    <td><strong><?= htmlspecialchars($youth['sk_voter']) ?></strong></td>
                                    <td>
                                        <span class="badge-status status-<?= strtolower($youth['account_status']) ?>">
                                            <?= htmlspecialchars($youth['account_status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        <div class="action-buttons-group">
                                            <button type="button" class="btn-icon view" onclick="openProfileModal(<?= htmlspecialchars(json_encode($youth), ENT_QUOTES, 'UTF-8') ?>)" title="View Full Profile">
                                                <i class="fa-solid fa-eye"></i>
                                            </button>
                                            <button type="button" class="btn-icon delete" onclick="confirmDelete(<?= $youth['user_id'] ?>)" title="Delete Account">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="empty-table-state">
                                    <i class="fa-regular fa-user-slash"></i>
                                    <p>No registered youth members found matching your filters.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <?php 
                    $queryParams = $_GET;
                    unset($queryParams['page']);
                    $queryString = http_build_query($queryParams);
                    $queryPrefix = !empty($queryString) ? '&' . $queryString : '';
                ?>
                <div class="pagination-container">
                    <span class="pagination-info">Showing page <?= $page ?> of <?= $totalPages ?> (Total: <?= $totalRecords ?> members)</span>
                    <div class="pagination-buttons">
                        <?php if ($page > 1): ?>
                            <a href="youth_members.php?page=<?= ($page - 1) ?><?= $queryPrefix ?>" class="page-btn">Previous</a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="youth_members.php?page=<?= $i ?><?= $queryPrefix ?>" class="page-btn <?= ($page == $i) ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="youth_members.php?page=<?= ($page + 1) ?><?= $queryPrefix ?>" class="page-btn">Next</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div id="emailBroadcastModal" class="modal-overlay-email">
            <div class="modal-card-email">
                <h3 id="modalTitleText">Send Filtered Email Broadcast</h3>
                <p id="modalDescText">This message will be sent to all youth members matching your currently active filters.</p>
                
                <input type="hidden" name="action" value="send_bulk_email">
                
                <label for="email_subject">Email Subject *</label>
                <input type="text" id="email_subject" name="email_subject" required placeholder="e.g. Important Announcement for Barangay Youth">

                <label for="email_message">Formal Message Body *</label>
                <textarea id="email_message" name="email_message" required placeholder="Write your formal notification here..."></textarea>

                <div class="modal-buttons-group">
                    <button type="button" class="btn-modal-cancel" onclick="closeEmailModal()">Cancel</button>
                    <button type="submit" class="btn-modal-send">Send Broadcast</button>
                </div>
            </div>
        </div>
    </form>
</div>

<div id="youthModal" class="custom-modal-overlay" style="display: none;">
    <div class="custom-modal-card">
        <div class="modal-header">
            <h3>Youth Member Profile</h3>
            <button type="button" class="modal-close-btn" onclick="closeProfileModal()"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="modal-body" id="modalBodyContent"></div>
    </div>
</div>

<script>
let searchTimeout;
document.getElementById('searchInput').addEventListener('input', function() {
    clearTimeout(searchTimeout);
    const form = document.getElementById('filterForm');
    searchTimeout = setTimeout(() => {
        form.submit();
    }, 400);
});

function createAvatarFallback(name) {
    const div = document.createElement('div');
    div.className = 'youth-avatar-fallback';
    div.innerHTML = '<i class="fa-solid fa-user"></i>';
    return div;
}

function toggleSelectAll(master) {
    const checkboxes = document.querySelectorAll('.user-checkbox');
    checkboxes.forEach(cb => cb.checked = master.checked);
    updateSelectedCount();
}

function updateSelectedCount() {
    const checkedBoxes = document.querySelectorAll('.user-checkbox:checked');
    const count = checkedBoxes.length;
    document.getElementById('selectedCount').innerText = count;
    const btn = document.getElementById('selectedEmailBtn');
    if (count > 0) {
        btn.style.display = 'inline-flex';
    } else {
        btn.style.display = 'none';
    }
}

function openEmailModal(type) {
    document.getElementById('formSendType').value = type;
    const modalTitle = document.getElementById('modalTitleText');
    const modalDesc = document.getElementById('modalDescText');
    const container = document.getElementById('selectedIdsContainer');
    container.innerHTML = '';

    if (type === 'selected') {
        const checkedBoxes = document.querySelectorAll('.user-checkbox:checked');
        if (checkedBoxes.length === 0) {
            Swal.fire('No Selection', 'Please check at least one user row from the table.', 'info');
            return;
        }
        modalTitle.innerText = 'Send Email to Selected Accounts';
        modalDesc.innerText = 'This message will be sent to the ' + checkedBoxes.length + ' specifically selected youth member(s).';
        
        checkedBoxes.forEach(cb => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'selected_users[]';
            input.value = cb.value;
            container.appendChild(input);
        });
    } else {
        modalTitle.innerText = 'Send Filtered Email Broadcast';
        modalDesc.innerText = 'This message will be sent to all youth members matching your currently active filters and live search.';
    }

    document.getElementById('emailBroadcastModal').style.display = 'flex';
}

function closeEmailModal() {
    document.getElementById('emailBroadcastModal').style.display = 'none';
}

function calculateAge(birthday) {
    if (!birthday) return 'N/A';
    const birthDate = new Date(birthday);
    const today = new Date();
    let age = today.getFullYear() - birthDate.getFullYear();
    const m = today.getMonth() - birthDate.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
        age--;
    }
    return age;
}

function openProfileModal(data) {
    const pic = data.profile_picture ? '../../' + data.profile_picture.replace(/^\/+/, '') : '';
    const calculatedAge = calculateAge(data.birthday);
    const avatarHtml = pic 
        ? `<img src="${pic}" alt="Profile" class="modal-profile-img" onerror="this.replaceWith(createLargeAvatarFallback())">`
        : `<div class="modal-profile-fallback"><i class="fa-solid fa-user"></i></div>`;

    const html = `
        <div class="profile-modal-grid">
            <div class="profile-sidebar">
                ${avatarHtml}
                <h4>${data.first_name} ${data.last_name}</h4>
                <span class="badge-classification">${data.youth_classification}</span>
            </div>
            <div class="profile-details-list">
                <div class="p-item"><span>Email:</span> <strong>${data.email}</strong></div>
                <div class="p-item"><span>Contact Number:</span> <strong>${data.contact_number}</strong></div>
                <div class="p-item"><span>Gender:</span> <strong>${data.gender}</strong></div>
                <div class="p-item"><span>Birthday:</span> <strong>${data.birthday}</strong></div>
                <div class="p-item"><span>Age:</span> <strong>${calculatedAge} years old</strong></div>
                <div class="p-item"><span>Address:</span> <strong>${data.purok}, ${data.barangay_address}</strong></div>
                <div class="p-item"><span>Civil Status:</span> <strong>${data.civil_status}</strong></div>
                <div class="p-item"><span>SK Voter:</span> <strong>${data.sk_voter}</strong></div>
                <div class="p-item"><span>Account Status:</span> <strong>${data.account_status}</strong></div>
                <div class="p-item"><span>Registered Date:</span> <strong>${data.created_at}</strong></div>
            </div>
        </div>
    `;
    document.getElementById('modalBodyContent').innerHTML = html;
    document.getElementById('youthModal').style.display = 'flex';
}

function createLargeAvatarFallback() {
    const div = document.createElement('div');
    div.className = 'modal-profile-fallback';
    div.innerHTML = '<i class="fa-solid fa-user"></i>';
    return div;
}

function closeProfileModal() {
    document.getElementById('youthModal').style.display = 'none';
}

function confirmDelete(userId) {
    Swal.fire({
        title: 'Delete Youth Member?',
        text: 'This action will permanently delete this member account.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, Delete'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `youth_members.php?action=delete&id=${userId}`;
        }
    });
}
</script>

<style>
.modal-profile-fallback {
    width: 90px;
    height: 90px;
    border-radius: 50%;
    background: #e2e8f0;
    color: #64748b;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.2rem;
    margin: 0 auto 1rem auto;
}
</style>

        </main>
    </div>
</body>
</html>