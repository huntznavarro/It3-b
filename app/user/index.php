<?php
require_once __DIR__ . '/../../config/config.php';
requireLogin();

// ---------- 1. RESOLVE AGENT ----------
$stmt = $pdo->prepare("
    SELECT agent_id, agent_first_name, agent_last_name
    FROM agents
    WHERE user_id = :uid
    LIMIT 1
");
$stmt->execute([':uid' => $_SESSION['user_id']]);

$agent = $stmt->fetch();

$agentId   = $agent['agent_id'] ?? null;
$agentName = $agent
    ? trim($agent['agent_first_name'] . ' ' . $agent['agent_last_name'])
    : '';

$initials = $agent
    ? strtoupper(
        substr($agent['agent_first_name'], 0, 1) .
        substr($agent['agent_last_name'], 0, 1)
    )
    : 'AG';

// ---------- Current Mission (active assignment) ----------
$currentMission = null;
if ($agentId) {
    $stmt = $pdo->prepare("
        SELECT
            a.assignment_id,
            a.shift_name,
            a.assignment_date,
            b.baranggay_name,
            b.baranggay_location,
            b.area_description
        FROM assignments a
        INNER JOIN baranggay b
            ON a.baranggay_id = b.baranggay_id
        WHERE a.agent_id = :aid
        AND a.assignment_status = 'active'
        ORDER BY a.assignment_date DESC
        LIMIT 1
    ");
    $stmt->execute([':aid' => $agentId]);
    $currentMission = $stmt->fetch();
}

// ---------- 2. KPI COUNTS ----------
$totalAcc   = 0;
$monthAcc   = 0;
$assignedAcc = 0;

$recent = [];

$monthLabels = [];
$monthCounts = [];

$barangayLabels = [];
$barangayCounts = [];

if ($agentId) {

    $totalAcc = (int) $pdo->query("
        SELECT COUNT(*)
        FROM accomplishments
        WHERE agent_id = " . (int) $agentId
    )->fetchColumn();

    $monthAcc = (int) $pdo->query("
        SELECT COUNT(*)
        FROM accomplishments
        WHERE agent_id = " . (int) $agentId . "
        AND created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
    ")->fetchColumn();

    $assignedAcc = (int) $pdo->query("
        SELECT COUNT(*)
        FROM accomplishments
        WHERE agent_id = " . (int) $agentId . "
        AND assignment_id IS NOT NULL
    ")->fetchColumn();

    // ---------- 3. RECENT ACCOMPLISHMENTS ----------
    $rStmt = $pdo->prepare("
        SELECT accomplishment_description, created_at, assignment_id
        FROM accomplishments
        WHERE agent_id = :aid
        ORDER BY accomplishment_id DESC
        LIMIT 8
    ");

    $rStmt->execute([':aid' => $agentId]);
    $recent = $rStmt->fetchAll();

    // ---------- 4. ACCOMPLISHMENTS THIS MONTH ----------
    $mStmt = $pdo->prepare("
        SELECT
            DATE_FORMAT(created_at, '%Y-%m') AS m,
            COUNT(*) AS c
        FROM accomplishments
        WHERE agent_id = :aid
        AND created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
        GROUP BY m
        ORDER BY m ASC
    ");

    $mStmt->execute([':aid' => $agentId]);

    $monthly = [];

    foreach ($mStmt->fetchAll() as $r) {
        $monthly[$r['m']] = (int) $r['c'];
    }

    $currentMonth = date('Y-m');
    $monthLabels[] = date('M', strtotime($currentMonth . '-01'));
    $monthCounts[] = $monthly[$currentMonth] ?? 0;

    // ---------- 5. ACCOMPLISHMENTS BY BARANGAY ----------
    $bStmt = $pdo->prepare("
        SELECT
            b.baranggay_name,
            COUNT(a.accomplishment_id) AS c
        FROM accomplishments a
        JOIN assignments s
            ON a.assignment_id = s.assignment_id
        JOIN baranggay b
            ON s.baranggay_id = b.baranggay_id
        WHERE a.agent_id = :aid
        GROUP BY b.baranggay_id, b.baranggay_name
        ORDER BY c DESC
    ");

    $bStmt->execute([':aid' => $agentId]);

    foreach ($bStmt->fetchAll() as $r) {
        $barangayLabels[] = htmlspecialchars($r['baranggay_name']);
        $barangayCounts[] = (int) $r['c'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Accomplishment Report</title>

    <link
        href="https://fonts.googleapis.com/icon?family=Material+Icons"
        rel="stylesheet"
    >

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #f5f5f5;
            font-family: Roboto, system-ui, -apple-system, sans-serif;
            color: #212121;
            padding: 2rem 1.5rem;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .dashboard {
            max-width: 1300px;
            width: 100%;
        }

        .topbar {
            width: 100%;
            max-width: 1300px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .profile {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #1976d2;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 500;
            font-size: 0.9rem;
        }

        .profile-name {
            font-weight: 500;
            color: #212121;
            font-size: 0.95rem;
        }

        .profile-status {
            font-size: 0.75rem;
            color: #9e9e9e;
        }

        .topbar a {
            color: #1976d2;
            text-decoration: none;
            font-weight: 500;
        }

        .stat-card,
        .chart-card,
        .recent-list {
            background: #fff;
            border-radius: 2px;
            box-shadow:
                0 2px 2px 0 rgba(0, 0, 0, 0.14),
                0 3px 1px -2px rgba(0, 0, 0, 0.12),
                0 1px 5px 0 rgba(0, 0, 0, 0.2);
            transition: box-shadow 0.3s;
        }

        .stat-card:hover,
        .chart-card:hover,
        .recent-list:hover {
            box-shadow:
                0 4px 5px 0 rgba(0, 0, 0, 0.14),
                0 1px 10px 0 rgba(0, 0, 0, 0.12),
                0 2px 4px -1px rgba(0, 0, 0, 0.3);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.25rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            border-top: 3px solid #1976d2;
        }

        .stat-card:nth-child(2) {
            border-top-color: #4caf50;
        }

        .stat-card:nth-child(3) {
            border-top-color: #ff9800;
        }

        .stat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 500;
            color: #757575;
        }

        .stat-header .material-icons {
            font-size: 1.8rem;
            color: #bdbdbd;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 400;
            color: #212121;
            line-height: 1.2;
        }

        .stat-sub {
            font-size: 0.85rem;
            color: #9e9e9e;
            margin-top: 0.3rem;
        }

        .charts-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .chart-card {
            padding: 1.5rem;
        }

        .chart-title {
            font-size: 1.1rem;
            font-weight: 500;
            color: #212121;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 0.8rem;
        }

        canvas {
            display: block;
            width: 100% !important;
            height: auto !important;
            max-height: 200px;
        }

        .recent-list {
            padding: 1.5rem;
        }

        .recent-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 0.8rem;
        }

        .recent-header h3 {
            font-weight: 500;
            font-size: 1.1rem;
            color: #212121;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        .recent-header h3 .material-icons {
            color: #1976d2;
        }

        .row-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.8rem 0;
            border-bottom: 1px solid #eeeeee;
            font-size: 0.95rem;
        }

        .row-item:last-child {
            border-bottom: none;
        }

        .row-desc {
            font-weight: 500;
            color: #424242;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex: 1;
        }

        .row-date {
            color: #616161;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        .chip {
            font-size: 0.75rem;
            padding: 0.3rem 0.8rem;
            border-radius: 16px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .chip.linked {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .chip.general {
            background: #fff3e0;
            color: #ef6c00;
        }

        .row-desc .material-icons,
        .row-date .material-icons {
            font-size: 1.1rem;
            color: #9e9e9e;
        }

        @media (max-width: 760px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }

            .row-item {
                flex-wrap: wrap;
                gap: 0.5rem;
            }
        }
    </style>
</head>

<body>

 <div class="topbar">
        <div class="profile">
            <div class="avatar">
                <?= htmlspecialchars($initials) ?>
            </div>

            <div class="profile-text">
                <div class="profile-name">
                    <?= htmlspecialchars($agentName ?: 'Agent') ?>
                </div>

                <div class="profile-status">
                    Logged in
                </div>
            </div>
        </div>

        <a href="../auth/signout.php">Sign Out</a>
    </div>


    <div class="dashboard">

        <?php if (!$agentId): ?>

            <div class="recent-list">
                <p style="color:#9e9e9e;">
                    No agent profile linked to your account.
                </p>
            </div>

        <?php else: ?>

            <!-- Current Mission Card -->
            <?php if ($currentMission): ?>
                <div class="stat-card" style="border-top-color: #f44336; margin-bottom: 1.5rem;">
                    <div class="stat-header">
                        <span class="stat-label">Current Mission</span>
                        <span class="material-icons" style="color: #f44336;">location_on</span>
                    </div>
                    <div class="stat-number" style="font-size: 1.3rem;">
                        <?= htmlspecialchars($currentMission['baranggay_name']) ?>
                    </div>
                    <div class="stat-sub">
                        <?= htmlspecialchars($currentMission['baranggay_location']) ?> &middot; <?= htmlspecialchars($currentMission['area_description']) ?>
                    </div>
                    <div class="stat-sub" style="margin-top: 0.8rem; font-size: 0.8rem; color: #666;">
                        Shift: <?= htmlspecialchars($currentMission['shift_name']) ?> &middot; Since <?= htmlspecialchars(date('M d, Y H:i', strtotime($currentMission['assignment_date']))) ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="stat-card" style="border-top-color: #9e9e9e; margin-bottom: 1.5rem;">
                    <div class="stat-header">
                        <span class="stat-label">Current Mission</span>
                        <span class="material-icons" style="color: #9e9e9e;">location_off</span>
                    </div>
                    <div class="stat-number" style="font-size: 1.3rem;">
                        No active mission
                    </div>
                    <div class="stat-sub">
                        You are currently available
                    </div>
                </div>
            <?php endif; ?>

            <div class="stats-grid">

                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-label">Total</span>
                        <span class="material-icons">emoji_events</span>
                    </div>

                    <div class="stat-number">
                        <?= $totalAcc ?>
                    </div>

                    <div class="stat-sub">
                        accomplishments
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-label">This month</span>
                        <span class="material-icons">calendar_month</span>
                    </div>

                    <div class="stat-number">
                        <?= $monthAcc ?>
                    </div>

                    <div class="stat-sub">
                        logged
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-label">With assignment</span>
                        <span class="material-icons">assignment</span>
                    </div>

                    <div class="stat-number">
                        <?= $assignedAcc ?>
                    </div>

                    <div class="stat-sub">
                        linked
                    </div>
                </div>

            </div>


            <div class="charts-grid">

                <div class="chart-card">
                    <div class="chart-title">
                        Accomplishments · this month
                    </div>

                    <canvas id="accChart" width="400" height="200"></canvas>
                </div>


                <div class="chart-card">
                    <div class="chart-title">
                        Accomplishments by Baranggay
                    </div>

                    <canvas id="baranggayChart" width="400" height="200"></canvas>
                </div>

            </div>


            <div class="recent-list">

                <div class="recent-header">
                    <h3>
                        <span class="material-icons">receipt_long</span>
                        Recent accomplishments
                    </h3>
                </div>

                <?php if (empty($recent)): ?>

                    <div class="row-item" style="color:#9e9e9e; justify-content:center;">
                        No accomplishments yet.
                    </div>

                <?php else: ?>

                    <?php foreach ($recent as $r): ?>

                        <div class="row-item">

                            <div class="row-desc">
                                <span class="material-icons">emoji_events</span>
                                <?= htmlspecialchars($r['accomplishment_description']) ?>
                            </div>

                            <div class="row-date">
                                <span class="material-icons">calendar_today</span>
                                <?= htmlspecialchars(date('M d, Y', strtotime($r['created_at']))) ?>
                            </div>

                            <div class="chip <?= $r['assignment_id'] ? 'linked' : 'general' ?>">
                                <?= $r['assignment_id'] ? 'Linked' : 'General' ?>
                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </div>


    <?php if ($agentId): ?>

        <script>
            // ---------- BAR: ACCOMPLISHMENTS LAST 6 MONTHS ----------
            const ctx = document.getElementById('accChart').getContext('2d');

            new Chart(ctx, {
                type: 'bar',

                data: {
                    labels: <?= json_encode($monthLabels) ?>,

                    datasets: [{
                        label: 'Accomplishments',
                        data: <?= json_encode($monthCounts) ?>,
                        backgroundColor: '#1976d2',
                        borderRadius: 0,
                        barPercentage: 0.6
                    }]
                },

                options: {
                    responsive: true,
                    maintainAspectRatio: true,

                    plugins: {
                        legend: {
                            display: false
                        }
                    },

                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        },

                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        </script>


        <script>
            // ---------- DOUGHNUT: ACCOMPLISHMENTS BY BARANGAY ----------
            const bCtx = document.getElementById('baranggayChart').getContext('2d');

            new Chart(bCtx, {
                type: 'doughnut',

                data: {
                    labels: <?= json_encode($barangayLabels) ?>,

                    datasets: [{
                        label: 'Accomplishments',
                        data: <?= json_encode($barangayCounts) ?>,
                        backgroundColor: [
                            '#1976d2',
                            '#4caf50',
                            '#ff9800',
                            '#f44336',
                            '#9c27b0',
                            '#795548'
                        ],
                        borderWidth: 2,
                        borderColor: '#ffffff',
                        hoverOffset: 4
                    }]
                },

                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    cutout: '65%',

                    plugins: {
                        legend: {
                            position: 'bottom',

                            labels: {
                                padding: 16,

                                font: {
                                    size: 12
                                }
                            }
                        }
                    }
                }
            });
        </script>

    <?php endif; ?>

</body>
</html>
