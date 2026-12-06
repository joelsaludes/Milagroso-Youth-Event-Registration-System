<?php
$pageTitle = "Dashboard";
require_once 'admin_header.php';
require_once '../../Database/db_connection.php';

$totalYouthQuery = $conn->query("SELECT COUNT(*) AS count FROM users");
$totalYouth = $totalYouthQuery->fetch_assoc()['count'] ?? 0;

$totalEventsQuery = $conn->query("SELECT COUNT(*) AS count FROM events");
$totalEvents = $totalEventsQuery->fetch_assoc()['count'] ?? 0;

$upcomingEventsQuery = $conn->query("SELECT COUNT(*) AS count FROM events WHERE event_status = 'Upcoming'");
$upcomingEvents = $upcomingEventsQuery->fetch_assoc()['count'] ?? 0;

$completedEventsQuery = $conn->query("SELECT COUNT(*) AS count FROM events WHERE event_status = 'Completed'");
$completedEvents = $completedEventsQuery->fetch_assoc()['count'] ?? 0;

$cancelledEventsQuery = $conn->query("SELECT COUNT(*) AS count FROM events WHERE event_status = 'Cancelled'");
$cancelledEvents = $cancelledEventsQuery->fetch_assoc()['count'] ?? 0;

$pendingAppsQuery = $conn->query("SELECT COUNT(*) AS count FROM event_applications WHERE application_status = 'Pending'");
$pendingApps = $pendingAppsQuery->fetch_assoc()['count'] ?? 0;

$approvedAppsQuery = $conn->query("SELECT COUNT(*) AS count FROM event_applications WHERE application_status = 'Approved'");
$approvedApps = $approvedAppsQuery->fetch_assoc()['count'] ?? 0;

$pendingResidency = 0;
$approvedResidency = 0;
$recentResidencyQuery = null;

$pendingResQ = $conn->query("SELECT COUNT(*) AS count FROM users WHERE (account_status = 'Pending' OR account_status IS NULL OR account_status = '')");
$pendingResidency = $pendingResQ ? ($pendingResQ->fetch_assoc()['count'] ?? 0) : 0;

$approvedResQ = $conn->query("SELECT COUNT(*) AS count FROM users WHERE account_status = 'Active'");
$approvedResidency = $approvedResQ ? ($approvedResQ->fetch_assoc()['count'] ?? 0) : 0;

$recentResidencyQuery = $conn->query("SELECT user_id, first_name, last_name, gender, birthday, barangay_address, purok, contact_number, email, youth_classification, sk_voter, account_status, created_at, profile_picture FROM users WHERE (account_status = 'Pending' OR account_status IS NULL OR account_status = '') ORDER BY created_at DESC LIMIT 5");

$monthLabels = [];
$monthlyMembers = [];
$monthlyEvents = [];

for ($i = 5; $i >= 0; $i--) {
    $mNum = date('m', strtotime("-$i months"));
    $yNum = date('Y', strtotime("-$i months"));
    $monthLabels[] = date('M', strtotime("-$i months"));
    $mCode = "$yNum-$mNum";

    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM users WHERE DATE_FORMAT(created_at, '%Y-%m') = ?");
    $stmt->bind_param("s", $mCode);
    $stmt->execute();
    $monthlyMembers[] = (int)$stmt->get_result()->fetch_assoc()['cnt'];
    $stmt->close();

    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM events WHERE DATE_FORMAT(created_at, '%Y-%m') = ?");
    $stmt->bind_param("s", $mCode);
    $stmt->execute();
    $monthlyEvents[] = (int)$stmt->get_result()->fetch_assoc()['cnt'];
    $stmt->close();
}

$recentAppsQuery = $conn->query("SELECT ea.*, u.first_name, u.last_name, e.event_title FROM event_applications ea INNER JOIN users u ON u.user_id = ea.user_id INNER JOIN events e ON e.event_id = ea.event_id ORDER BY ea.applied_at DESC LIMIT 5");
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.tailwindcss.com"></script>

<div class="max-w-7xl mx-auto space-y-6 p-4">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex justify-between items-center mb-4">
                    <div>
                        <h2 class="text-xs font-semibold text-gray-400 tracking-wider uppercase">Dashboard</h2>
                        <p class="text-sm text-gray-500">Overview of Youth & Event Activities</p>
                    </div>
                    <div class="flex items-center space-x-3 text-xs font-medium text-gray-400">
                        <span class="cursor-pointer text-emerald-500 font-bold">MONTHLY</span>
                        <span class="flex items-center text-xs text-gray-600 ml-2"><span class="w-2 h-2 rounded-full bg-emerald-500 inline-block mr-1"></span> Members</span>
                        <span class="flex items-center text-xs text-gray-600 ml-2"><span class="w-2 h-2 rounded-full bg-amber-400 inline-block mr-1"></span> Events</span>
                    </div>
                </div>
                <div class="flex items-baseline space-x-8 mb-4">
                    <div>
                        <div class="text-3xl font-extrabold text-gray-900"><?= number_format($totalYouth) ?></div>
                        <div class="text-xs text-gray-400">Total Youth Members</div>
                    </div>
                    <div>
                        <div class="text-3xl font-extrabold text-gray-900"><?= number_format($totalEvents) ?></div>
                        <div class="text-xs text-gray-400">Community Events</div>
                    </div>
                    <div>
                        <a href="reports.php" class="inline-block bg-purple-600 text-white text-xs font-semibold px-4 py-2.5 rounded-full shadow hover:bg-purple-700 transition">System Reports</a>
                    </div>
                </div>
            </div>
            <div class="relative h-48">
                <canvas id="lineChart"></canvas>
            </div>
            <div class="grid grid-cols-4 gap-4 mt-6 pt-4 border-t border-gray-100">
                <div class="flex items-center space-x-2 cursor-pointer" onclick="window.location.href='residency_applications.php';">
                    <div class="w-8 h-8 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center font-bold text-xs">R</div>
                    <div>
                        <div class="text-xs text-gray-400">Pending Residency</div>
                        <div class="text-sm font-bold text-gray-800"><?= number_format($pendingResidency) ?></div>
                    </div>
                </div>
                <div class="flex items-center space-x-2 cursor-pointer" onclick="window.location.href='residency_applications.php';">
                    <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center font-bold text-xs">RA</div>
                    <div>
                        <div class="text-xs text-gray-400">Approved Residency</div>
                        <div class="text-sm font-bold text-gray-800"><?= number_format($approvedResidency) ?></div>
                    </div>
                </div>
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-500 flex items-center justify-center font-bold text-xs">P</div>
                    <div>
                        <div class="text-xs text-gray-400">Pending Apps</div>
                        <div class="text-sm font-bold text-gray-800"><?= number_format($pendingApps) ?></div>
                    </div>
                </div>
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 rounded-full bg-sky-100 text-sky-500 flex items-center justify-center font-bold text-xs">A</div>
                    <div>
                        <div class="text-xs text-gray-400">Approved</div>
                        <div class="text-sm font-bold text-gray-800"><?= number_format($approvedApps) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl shadow-sm flex flex-col justify-between">
            <div class="flex justify-between items-center mb-2">
                <h2 class="text-sm font-bold text-gray-800">Analytics</h2>
                <span class="text-gray-400 cursor-pointer">...</span>
            </div>
            <div class="relative h-56 flex items-center justify-center my-auto">
                <canvas id="donutChart"></canvas>
                <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                    <span class="text-2xl font-extrabold text-gray-900"><?= $totalEvents > 0 ? round(($completedEvents / $totalEvents) * 100) : 0 ?>%</span>
                    <span class="text-xs text-gray-400">Completion</span>
                </div>
            </div>
            <div class="flex justify-around items-center pt-4 text-xs font-medium text-gray-600">
                <span class="flex items-center"><span class="w-2.5 h-2.5 rounded-full bg-purple-600 inline-block mr-1.5"></span> Upcoming</span>
                <span class="flex items-center"><span class="w-2.5 h-2.5 rounded-full bg-amber-400 inline-block mr-1.5"></span> Completed</span>
                <span class="flex items-center"><span class="w-2.5 h-2.5 rounded-full bg-rose-400 inline-block mr-1.5"></span> Cancelled</span>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white p-6 rounded-2xl shadow-sm">
            <div class="flex justify-between items-center mb-4">
                <div>
                    <h2 class="text-sm font-bold text-gray-800">Pending Residency Approvals</h2>
                    <p class="text-xs text-gray-400">Residents waiting for verification</p>
                </div>
                <a href="residency_applications.php" class="bg-amber-500 text-white text-xs font-semibold px-3 py-1.5 rounded-lg shadow hover:bg-amber-600 no-underline">View All</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="text-gray-400 border-b border-gray-100">
                            <th class="pb-3 font-semibold">APPLICANT NAME</th>
                            <th class="pb-3 font-semibold">ADDRESS / PUROK</th>
                            <th class="pb-3 font-semibold">CLASSIFICATION</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php if ($recentResidencyQuery && $recentResidencyQuery->num_rows > 0): ?>
                            <?php while ($res = $recentResidencyQuery->fetch_assoc()): ?>
                                <tr>
                                    <td class="py-3 font-medium text-gray-800">
                                        <a href="javascript:void(0);" onclick="openProfileModal(<?= htmlspecialchars(json_encode($res), ENT_QUOTES, 'UTF-8') ?>)" style="color: #ea580c; text-decoration: none; font-weight: 700;">
                                            <?= htmlspecialchars(($res['first_name'] ?? '') . ' ' . ($res['last_name'] ?? '')) ?>
                                        </a>
                                    </td>
                                    <td class="py-3 text-gray-600"><?= htmlspecialchars(($res['purok'] ?? '') . ', ' . ($res['barangay_address'] ?? 'Milagroso')) ?></td>
                                    <td class="py-3"><span class="px-2 py-1 rounded bg-sky-100 text-sky-700 font-medium"><?= htmlspecialchars($res['youth_classification'] ?? 'Resident') ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="py-4 text-center text-gray-400">No pending residency applications found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl shadow-sm">
            <div class="flex justify-between items-center mb-4">
                <div>
                    <h2 class="text-sm font-bold text-gray-800">Recent Event Applications</h2>
                    <p class="text-xs text-gray-400">Overview of latest event sign-ups</p>
                </div>
                <a href="applications_list.php" class="bg-gray-100 text-gray-600 px-3 py-1.5 rounded-lg text-xs no-underline">View All</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="text-gray-400 border-b border-gray-100">
                            <th class="pb-3 font-semibold">APPLICANT</th>
                            <th class="pb-3 font-semibold">EVENT</th>
                            <th class="pb-3 font-semibold">DATE</th>
                            <th class="pb-3 font-semibold">STATUS</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php if ($recentAppsQuery && $recentAppsQuery->num_rows > 0): ?>
                            <?php while ($row = $recentAppsQuery->fetch_assoc()): ?>
                                <tr>
                                    <td class="py-3 font-medium text-gray-800"><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
                                    <td class="py-3 text-gray-600"><?= htmlspecialchars($row['event_title']) ?></td>
                                    <td class="py-3 text-gray-600"><?= date('M d, Y', strtotime($row['applied_at'])) ?></td>
                                    <td class="py-3">
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold <?= strtolower($row['application_status']) === 'approved' ? 'bg-purple-600 text-white' : 'bg-pink-500 text-white' ?>">
                                            <?= htmlspecialchars($row['application_status']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="py-4 text-center text-gray-400">No recent applications found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div id="applicantModal" class="custom-modal-overlay" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
    <div class="custom-modal-card" style="background: #fff; padding: 24px; border-radius: 16px; width: 100%; max-width: 500px; box-shadow: 0 10px 25px rgba(0,0,0,0.1);">
        <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 12px; margin-bottom: 16px;">
            <h3 style="margin: 0; font-size: 16px; font-weight: 700; color: #0f172a;">Applicant Profile & Recognitions</h3>
            <button type="button" class="modal-close-btn" onclick="closeProfileModal()" style="background: none; border: none; font-size: 18px; cursor: pointer; color: #64748b;"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="modal-body" id="modalBodyContent"></div>
    </div>
</div>

<script>
const ctxLine = document.getElementById('lineChart').getContext('2d');
new Chart(ctxLine, {
    type: 'line',
    data: {
        labels: <?= json_encode($monthLabels) ?>,
        datasets: [
            {
                label: 'Members',
                data: <?= json_encode($monthlyMembers) ?>,
                borderColor: '#fb923c',
                backgroundColor: 'rgba(251, 146, 60, 0.1)',
                fill: true,
                tension: 0.4,
                borderWidth: 2
            },
            {
                label: 'Events',
                data: <?= json_encode($monthlyEvents) ?>,
                borderColor: '#c084fc',
                backgroundColor: 'rgba(192, 132, 252, 0.1)',
                fill: true,
                tension: 0.4,
                borderWidth: 2
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { display: false } },
            y: { min: 0, ticks: { precision: 0 } }
        }
    }
});

const ctxDonut = document.getElementById('donutChart').getContext('2d');
new Chart(ctxDonut, {
    type: 'doughnut',
    data: {
        datasets: [{
            data: [<?= (int)$upcomingEvents ?>, <?= (int)$completedEvents ?>, <?= (int)$cancelledEvents ?>],
            backgroundColor: ['#7c3aed', '#facc15', '#fb7185'],
            borderWidth: 0,
            circumference: 360,
            rotation: 200
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '75%',
        plugins: { legend: { display: false } }
    }
});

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
    let picHtml = '';
    if (data.profile_picture && data.profile_picture.trim() !== '') {
        const pic = '../../' + data.profile_picture.replace(/^\/+/, '');
        picHtml = `<img src="${pic}" alt="Profile" class="modal-profile-img" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover; margin-bottom: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.1);" onerror="this.onerror=null;this.parentNode.innerHTML='<div style=\'width: 100px; height: 100px; border-radius: 50%; background: #e2e8f0; display: flex; align-items: center; justify-content: center; margin: 0 auto 12px auto; box-shadow: 0 4px 10px rgba(0,0,0,0.1);\'><svg width=\'48\' height=\'48\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'#64748b\' stroke-width=\'2\' stroke-linecap=\'round\' stroke-linejoin=\'round\'><path d=\'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2\'></path><circle cx=\'12\' cy=\'7\' r=\'4\'></circle></svg></div>';">`;
    } else {
        picHtml = `
            <div style="width: 100px; height: 100px; border-radius: 50%; background: #e2e8f0; display: flex; align-items: center; justify-content: center; margin: 0 auto 12px auto; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
            </div>
        `;
    }

    const age = calculateAge(data.birthday);
    const displayStatus = data.account_status ? data.account_status : 'Pending';
    const html = `
        <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 16px; align-items: start;">
            <div style="text-align: center; padding-right: 15px; border-right: 1px solid #e2e8f0;">
                ${picHtml}
                <h4 style="margin: 0 0 6px 0; color: #0f172a; font-size: 16px; font-weight: 700;">${data.first_name} ${data.last_name}</h4>
                <span style="background: #fff7ed; color: #ea580c; padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 600; border: 1px solid #ffedd5; display: inline-block;">${data.youth_classification || 'Resident'}</span>
            </div>
            <div style="display: flex; flex-direction: column; gap: 6px;">
                <div style="font-size: 12px; color: #475569;"><span>Email:</span> <strong style="color: #0f172a; display: block;"><?= htmlspecialchars('${data.email}') ?></strong></div>
                <div style="font-size: 12px; color: #475569;"><span>Contact Number:</span> <strong style="color: #0f172a; display: block;"><?= htmlspecialchars('${data.contact_number}') ?></strong></div>
                <div style="font-size: 12px; color: #475569;"><span>Gender:</span> <strong style="color: #0f172a; display: block;"><?= htmlspecialchars('${data.gender}') ?></strong></div>
                <div style="font-size: 12px; color: #475569;"><span>Birthday:</span> <strong style="color: #0f172a; display: block;"><?= htmlspecialchars('${data.birthday}') ?> (Age: ${age})</strong></div>
                <div style="font-size: 12px; color: #475569;"><span>Address:</span> <strong style="color: #0f172a; display: block;"><?= htmlspecialchars('${data.purok}') ?>, <?= htmlspecialchars('${data.barangay_address}') ?></strong></div>
                <div style="font-size: 12px; color: #475569;"><span>SK Voter:</span> <strong style="color: #0f172a; display: block;"><?= htmlspecialchars('${data.sk_voter}') ?></strong></div>
                <div style="font-size: 12px; color: #475569;"><span>Account Status:</span> <strong style="color: #ea580c; display: block;">${displayStatus}</strong></div>
            </div>
        </div>
    `;
    document.getElementById('modalBodyContent').innerHTML = html;
    document.getElementById('applicantModal').style.display = 'flex';
}

function closeProfileModal() {
    document.getElementById('applicantModal').style.display = 'none';
}
</script>

        </main>
    </div>
</body>
</html>