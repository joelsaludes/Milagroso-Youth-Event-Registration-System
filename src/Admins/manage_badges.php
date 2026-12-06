<?php
$pageTitle = "Manage Badges & Certificates";
require_once 'admin_header.php';

$userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$action = $_GET['action'] ?? 'leaderboard';

if ($action === 'view_user' && $userId > 0) {
    $uStmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
    $uStmt->bind_param("i", $userId);
    $uStmt->execute();
    $userData = $uStmt->get_result()->fetch_assoc();
    $uStmt->close();

    if (!$userData) {
        echo "<script>window.location.href='manage_badges.php';</script>";
        exit();
    }

    $allBadgesQuery = "
        SELECT b.*, 
        (SELECT ub.earned_at FROM user_badges ub WHERE ub.badge_id = b.badge_id AND ub.user_id = ?) AS earned_at
        FROM badges b
    ";
    $abStmt = $conn->prepare($allBadgesQuery);
    $abStmt->bind_param("i", $userId);
    $abStmt->execute();
    $allBadgesRes = $abStmt->get_result();

    $earnedBadges = [];
    $lockedBadges = [];

    $attCountStmt = $conn->prepare("SELECT COUNT(DISTINCT event_id) AS cnt FROM attendance WHERE user_id = ? AND attendance_status = 'Present'");
    $attCountStmt->bind_param("i", $userId);
    $attCountStmt->execute();
    $attendedTotal = (int)($attCountStmt->get_result()->fetch_assoc()['cnt'] ?? 0);
    $attCountStmt->close();

    while ($row = $allBadgesRes->fetch_assoc()) {
        if (!empty($row['earned_at'])) {
            $earnedBadges[] = $row;
        } else {
            if ($row['badge_code'] === 'active_youth') {
                $rem = max(0, 3 - $attendedTotal);
                $row['lock_note'] = "Attend {$rem} more event(s)";
            } elseif ($row['badge_code'] === 'community_supporter') {
                $rem = max(0, 5 - $attendedTotal);
                $row['lock_note'] = "Attend {$rem} more event(s)";
            } elseif ($row['badge_code'] === 'youth_champion') {
                $rem = max(0, 10 - $attendedTotal);
                $row['lock_note'] = "Attend {$rem} more event(s)";
            } else {
                $row['lock_note'] = $row['description'];
            }
            $lockedBadges[] = $row;
        }
    }
    $abStmt->close();

    $certQuery = $conn->prepare("
        SELECT pc.*, e.event_title, e.event_date, e.location 
        FROM participant_certificates pc 
        JOIN events e ON pc.event_id = e.event_id 
        WHERE pc.user_id = ?
    ");
    $certQuery->bind_param("i", $userId);
    $certQuery->execute();
    $certificatesRes = $certQuery->get_result();
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="manage-hub-container" style="padding: 24px; max-width: 1200px; margin: 0 auto;">
    <div style="margin-bottom: 24px;">
        <a href="manage_badges.php" style="color: #475569; text-decoration: none; font-weight: 600; font-size: 0.9rem; display: inline-flex; align-items: center; gap: 8px; background: #ffffff; padding: 8px 16px; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 2px 4px rgba(0,0,0,0.02); transition: all 0.2s;">
            <i class="fa-solid fa-arrow-left"></i> Back to Leaderboard
        </a>
    </div>

    <div style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); border-radius: 20px; padding: 32px; box-shadow: 0 10px 25px rgba(15, 23, 42, 0.1); margin-bottom: 32px; display: flex; align-items: center; gap: 24px; flex-wrap: wrap; color: #ffffff;">
        <div style="width: 84px; height: 84px; border-radius: 50%; background: #334155; overflow: hidden; display: flex; align-items: center; justify-content: center; flex-shrink: 0; border: 3px solid rgba(255,255,255,0.2); box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
            <?php 
                $uPic = !empty($userData['profile_picture']) ? '../../' . ltrim($userData['profile_picture'], '/') : '';
            ?>
            <?php if (!empty($uPic) && file_exists(__DIR__ . '/../../' . str_replace('../../', '', $uPic))): ?>
                <img src="<?= htmlspecialchars($uPic, ENT_QUOTES, 'UTF-8') ?>" alt="" style="width: 100%; height: 100%; object-fit: cover;">
            <?php else: ?>
                <i class="fa-solid fa-user" style="font-size: 2.2rem; color: #94a3b8;"></i>
            <?php endif; ?>
        </div>
        <div>
            <span style="background: rgba(2, 132, 199, 0.2); color: #38bdf8; padding: 4px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Youth Member Profile</span>
            <h2 style="font-size: 1.8rem; font-weight: 800; margin: 8px 0 6px 0; color: #ffffff;"><?= htmlspecialchars($userData['first_name'] . ' ' . $userData['last_name']) ?></h2>
            <p style="margin: 0; color: #94a3b8; font-size: 0.95rem; display: flex; align-items: center; gap: 16px; flex-wrap: wrap;">
                <span><i class="fa-regular fa-envelope" style="color: #38bdf8;"></i> <?= htmlspecialchars($userData['email']) ?></span>
                <span><i class="fa-solid fa-phone" style="color: #38bdf8;"></i> <?= htmlspecialchars($userData['contact_number'] ?: 'N/A') ?></span>
            </p>
        </div>
    </div>

    <div style="background: #ffffff; border-radius: 20px; border: 1px solid #e2e8f0; padding: 32px; box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); margin-bottom: 32px;">
        <h3 style="font-size: 1.2rem; font-weight: 800; color: #0f172a; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            <i class="fa-solid fa-award" style="color: #f25c43; font-size: 1.3rem;"></i> Earned Badges <span style="background: #fff7ed; color: #c2410c; padding: 2px 10px; border-radius: 12px; font-size: 0.85rem;"><?= count($earnedBadges) ?></span>
        </h3>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 16px;">
            <?php if (!empty($earnedBadges)): ?>
                <?php foreach ($earnedBadges as $eb): ?>
                    <div style="display: flex; align-items: center; gap: 16px; background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); border: 1px solid #e2e8f0; padding: 18px; border-radius: 14px; box-shadow: 0 2px 6px rgba(0,0,0,0.01);">
                        <span style="font-size: 2.5rem; background: #ffffff; width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 6px rgba(0,0,0,0.05); flex-shrink: 0;"><?= htmlspecialchars($eb['icon_emoji']) ?></span>
                        <div>
                            <strong style="display: block; font-size: 0.95rem; color: #0f172a; font-weight: 700; margin-bottom: 2px;"><?= htmlspecialchars($eb['badge_name']) ?></strong>
                            <p style="margin: 0; font-size: 0.82rem; color: #64748b; line-height: 1.4;"><?= htmlspecialchars($eb['description']) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color: #64748b; font-size: 0.95rem; font-style: italic; margin: 0;">No badges earned yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <div style="background: #ffffff; border-radius: 20px; border: 1px solid #e2e8f0; padding: 32px; box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); margin-bottom: 32px;">
        <h3 style="font-size: 1.2rem; font-weight: 800; color: #0f172a; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            <i class="fa-solid fa-lock" style="color: #64748b; font-size: 1.3rem;"></i> Locked Badges
        </h3>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 16px;">
            <?php foreach ($lockedBadges as $lb): ?>
                <div style="display: flex; align-items: center; gap: 16px; background: #f8fafc; border: 1px solid #e2e8f0; padding: 18px; border-radius: 14px; opacity: 0.7;">
                    <span style="font-size: 2.5rem; background: #e2e8f0; width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; filter: grayscale(100%);">🔒</span>
                    <div>
                        <strong style="display: block; font-size: 0.95rem; color: #0f172a; font-weight: 700; margin-bottom: 2px;"><?= htmlspecialchars($lb['badge_name']) ?></strong>
                        <p style="margin: 0; font-size: 0.82rem; color: #64748b; line-height: 1.4;"><?= htmlspecialchars($lb['lock_note']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div style="background: #ffffff; border-radius: 20px; border: 1px solid #e2e8f0; padding: 32px; box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
        <h3 style="font-size: 1.2rem; font-weight: 800; color: #0f172a; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            <i class="fa-solid fa-certificate" style="color: #0284c7; font-size: 1.3rem;"></i> Earned Event Certificates <span style="background: #f0f9ff; color: #0284c7; padding: 2px 10px; border-radius: 12px; font-size: 0.85rem;"><?= $certificatesRes->num_rows ?></span>
        </h3>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 24px;">
            <?php if ($certificatesRes->num_rows > 0): ?>
                <?php while ($c = $certificatesRes->fetch_assoc()): ?>
                    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; display: flex; flex-direction: column; justify-content: space-between; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03); transition: all 0.3s ease;">
                        <div style="height: 180px; background: #f8fafc; position: relative; overflow: hidden; border-bottom: 1px solid #e2e8f0;">
                            <iframe src="../../<?= htmlspecialchars($c['certificate_pdf']) ?>#toolbar=0&view=FitH" width="100%" height="280px" style="border: none; pointer-events: none; transform: scale(0.55); transform-origin: top left; width: 181%; height: 325%;"></iframe>
                            <div style="position: absolute; top: 12px; right: 12px; background: rgba(15, 23, 42, 0.8); color: #fff; padding: 4px 10px; border-radius: 20px; font-size: 0.72rem; font-weight: 700; backdrop-filter: blur(4px);">
                                <i class="fa-solid fa-file-pdf" style="color: #ef4444;"></i> Verified PDF
                            </div>
                        </div>
                        <div style="padding: 20px;">
                            <h4 style="margin: 0 0 8px 0; font-size: 1.05rem; color: #0f172a; font-weight: 800; line-height: 1.3;"><?= htmlspecialchars($c['event_title']) ?></h4>
                            <p style="margin: 0 0 18px 0; font-size: 0.84rem; color: #64748b; display: flex; align-items: center; gap: 8px;">
                                <span><i class="fa-regular fa-calendar" style="color: #0284c7;"></i> <?= date('M d, Y', strtotime($c['event_date'])) ?></span> &bull; 
                                <span><i class="fa-solid fa-location-dot" style="color: #f25c43;"></i> <?= htmlspecialchars($c['location']) ?></span>
                            </p>
                            <a href="../../<?= htmlspecialchars($c['certificate_pdf']) ?>" target="_blank" style="display: flex; align-items: center; justify-content: center; gap: 8px; text-align: center; background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); color: #fff; padding: 12px 16px; border-radius: 10px; text-decoration: none; font-size: 0.9rem; font-weight: 700; box-shadow: 0 4px 12px rgba(2, 132, 199, 0.2); transition: all 0.2s;">
                                <i class="fa-solid fa-eye"></i> View Full Certificate
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 40px; background: #f8fafc; border-radius: 14px; border: 1px dashed #cbd5e1;">
                    <i class="fa-solid fa-folder-open" style="font-size: 2.5rem; color: #94a3b8; margin-bottom: 10px;"></i>
                    <p style="color: #64748b; font-size: 0.95rem; font-style: italic; margin: 0;">No event certificates uploaded for this user yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
} else {
    $searchQuery = trim($_GET['search'] ?? '');
    $searchParam = "%{$searchQuery}%";

    $leaderboardStmt = $conn->prepare("
        SELECT u.user_id, u.first_name, u.last_name, u.email, u.contact_number, u.barangay_address,
               (SELECT COUNT(*) FROM user_badges ub WHERE ub.user_id = u.user_id) AS badges_count
        FROM users u
        WHERE u.account_status = 'Active'
        AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)
        ORDER BY badges_count DESC, u.first_name ASC
    ");
    $leaderboardStmt->bind_param("sss", $searchParam, $searchParam, $searchParam);
    $leaderboardStmt->execute();
    $leaderboardRes = $leaderboardStmt->get_result();
    $leaderboardRows = [];
    while ($row = $leaderboardRes->fetch_assoc()) {
        $leaderboardRows[] = $row;
    }
    $leaderboardStmt->close();

    $perPage = 10;
    $totalRows = count($leaderboardRows);
    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    $currentPage = isset($_GET['page']) ? max(1, min($totalPages, (int)$_GET['page'])) : 1;
    $offset = ($currentPage - 1) * $perPage;
    $pagedRows = array_slice($leaderboardRows, $offset, $perPage);
    $showingStart = $totalRows > 0 ? $offset + 1 : 0;
    $showingEnd = min($offset + $perPage, $totalRows);

    function mb_page_url(int $p, string $searchVal): string {
        $q = ['page' => $p];
        if ($searchVal !== '') {
            $q['search'] = $searchVal;
        }
        return 'manage_badges.php?' . http_build_query($q);
    }
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="../../CSS/Admins/manage_badges.css">
<style>
.admin-data-table thead th {
    background: linear-gradient(180deg, #ffffff 0%, #fff7ed 100%) !important;
    color: #0f172a !important;
    font-weight: 800 !important;
    font-size: 11.5px !important;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    padding: 15px 18px !important;
    border-bottom: 2.5px solid #f25c43 !important;
    vertical-align: middle;
    line-height: 1.3;
}

.admin-data-table thead th:last-child,
.admin-data-table tbody td:last-child {
    padding-right: 22px !important;
}

.mb-pagination-wrap {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 18px;
    padding-top: 16px;
    border-top: 1px solid #e2e8f0;
}

.mb-pagination-info {
    font-size: 0.84rem;
    font-weight: 700;
    color: #475569;
}

.mb-pagination-btns {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}

.mb-page-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 34px;
    height: 34px;
    padding: 0 11px;
    border-radius: 9px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #0f172a;
    font-size: 0.84rem;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.15s ease;
}

.mb-page-link:hover:not(.is-disabled):not(.is-active) {
    border-color: #f25c43;
    color: #c2410c;
    background: #fff7ed;
}

.mb-page-link.is-active {
    background: linear-gradient(135deg, #f25c43 0%, #c2410c 100%);
    color: #ffffff;
    border-color: transparent;
}

.mb-page-link.is-disabled {
    opacity: 0.45;
    pointer-events: none;
}
</style>

<div class="manage-hub-container" style="padding: 24px; max-width: 1200px; margin: 0 auto;">
    <div style="background: #ffffff; border-radius: 20px; border: 1px solid #e2e8f0; padding: 32px; box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px; margin-bottom: 24px;">
            <div>
                <h2 style="font-size: 1.4rem; font-weight: 800; color: #0f172a; margin: 0 0 6px 0;">Youth Member Badge Leaderboard &bull; Milagroso Youth</h2>
                <p style="color: #64748b; font-size: 0.9rem; margin: 0;">Ranked by highest badges earned. Monitor participation milestones.</p>
            </div>
            
            <div style="position: relative; width: 300px;">
                <i class="fa-solid fa-search" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #94a3b8;"></i>
                <input type="text" id="liveSearchInput" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="Search member by name or email..." style="width: 100%; padding: 12px 16px 12px 42px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 0.9rem; outline: none; background: #f8fafc;">
            </div>
        </div>

        <div style="overflow-x: auto;">
            <table class="admin-data-table" style="width: 100%; border-collapse: collapse; text-align: left;">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Member Name</th>
                        <th>Email</th>
                        <th>Contact No.</th>
                        <th>Barangay</th>
                        <th>Badges Earned</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody id="leaderboardTableBody">
                    <?php if (!empty($pagedRows)): ?>
                        <?php foreach ($pagedRows as $idx => $m): ?>
                            <tr style="border-bottom: 1px solid #f1f5f9; font-size: 0.9rem; color: #1e293b;">
                                <td style="padding: 16px 12px; font-weight: 800; color: #0f172a;">#<?= $offset + $idx + 1 ?></td>
                                <td style="padding: 16px 12px; font-weight: 700; color: #0f172a;"><?= htmlspecialchars($m['first_name'] . ' ' . $m['last_name']) ?></td>
                                <td style="padding: 16px 12px; color: #475569;"><?= htmlspecialchars($m['email']) ?></td>
                                <td style="padding: 16px 12px; color: #475569;"><?= htmlspecialchars($m['contact_number'] ?: 'N/A') ?></td>
                                <td style="padding: 16px 12px; color: #475569;"><?= htmlspecialchars($m['barangay_address'] ?: 'N/A') ?></td>
                                <td style="padding: 16px 12px;">
                                    <span style="background: #fff7ed; color: #c2410c; padding: 6px 12px; border-radius: 8px; font-size: 0.8rem; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                                        <i class="fa-solid fa-trophy"></i> <?= $m['badges_count'] ?> Badges
                                    </span>
                                </td>
                                <td style="padding: 16px 12px; text-align: right;">
                                    <a href="manage_badges.php?action=view_user&user_id=<?= $m['user_id'] ?>" style="background: #0284c7; color: #fff; padding: 8px 16px; border-radius: 10px; text-decoration: none; font-size: 0.85rem; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 6px rgba(2, 132, 199, 0.2);">
                                        <i class="fa-solid fa-award"></i> View Badges & Certificates
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 40px; color: #64748b; font-style: italic;">No members found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalRows > 0): ?>
            <div class="mb-pagination-wrap">
                <div class="mb-pagination-info">
                    Showing <?= $showingStart ?>–<?= $showingEnd ?> of <?= $totalRows ?> members (Page <?= $currentPage ?> of <?= $totalPages ?>)
                </div>
                <div class="mb-pagination-btns">
                    <a href="<?= htmlspecialchars(mb_page_url(max(1, $currentPage - 1), $searchQuery)) ?>" class="mb-page-link <?= $currentPage <= 1 ? 'is-disabled' : '' ?>">Prev</a>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <a href="<?= htmlspecialchars(mb_page_url($p, $searchQuery)) ?>" class="mb-page-link <?= $p === $currentPage ? 'is-active' : '' ?>"><?= $p ?></a>
                    <?php endfor; ?>
                    <a href="<?= htmlspecialchars(mb_page_url(min($totalPages, $currentPage + 1), $searchQuery)) ?>" class="mb-page-link <?= $currentPage >= $totalPages ? 'is-disabled' : '' ?>">Next</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    const searchInput = document.getElementById('liveSearchInput');
    let searchTimer;
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                const query = this.value.trim();
                const url = new URL(window.location.href);
                url.searchParams.set('search', query);
                url.searchParams.delete('page');
                window.location.href = url.toString();
            }, 400);
        });
    }
</script>
<?php } ?>

        </main>
    </div>
</body>
</html>