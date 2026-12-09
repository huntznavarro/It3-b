<?php
// Database Connection
$host = 'localhost';
$db = 'tigpaniid_db';
$user ='root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host; dbname=$db; charset=$charset";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES=>false
];

try{
    $pdo = new PDO($dsn,$user,$pass,$options);
}catch(PDOException $e){
    die("Database connection failed" . $e->getMessage());
}

// Session
session_start();

// Determine current section
$section = $_GET['section'] ?? 'agents';

// CRUD Operations
$action = $_GET['action'] ?? '';


// Agents

// Fetch agents
if ($section === 'agents') {
    $stmt = $pdo->query("
        SELECT *
        FROM agents
        ORDER BY agent_id DESC
    ");

    $agents = $stmt->fetchAll();
}

// Create Agent
if ($section === 'agents' && $action === 'create') {

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $firstName     = trim($_POST['agent_first_name'] ?? '');
        $lastName      = trim($_POST['agent_last_name'] ?? '');
        $position      = trim($_POST['agent_position'] ?? '');
        $contactNumber = trim($_POST['agent_contact_number'] ?? '');
        $email         = trim($_POST['agent_email'] ?? '');
        $address       = trim($_POST['agent_address'] ?? '');

        if ($firstName !== '' && $lastName !== '' && $position !== '' && $contactNumber !== '' && $email !== '' && $address !== '') {

            $stmt = $pdo->prepare("
                INSERT INTO agents (
                    agent_code,
                    agent_first_name,
                    agent_last_name,
                    agent_position,
                    agent_contact_number,
                    agent_email,
                    agent_address
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                'AGT-' . strtoupper(substr(uniqid(), -6)),
                $firstName,
                $lastName,
                $position,
                $contactNumber,
                $email,
                $address
            ]);

            header("Location: index.php?section=agents");
            exit;
        }
    }
}

// Update Agent
if ($section === 'agents' && $action === 'update') {

    $agentId = (int) ($_GET['id'] ?? 0);

    // Retrieve Agent Information
    $stmt = $pdo->prepare("
        SELECT *
        FROM agents
        WHERE agent_id = ?
    ");

    $stmt->execute([$agentId]);
    $agent = $stmt->fetch();

    // Update Agent Info
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $firstName     = trim($_POST['agent_first_name'] ?? '');
        $lastName      = trim($_POST['agent_last_name'] ?? '');
        $position      = trim($_POST['agent_position'] ?? '');
        $contactNumber = trim($_POST['agent_contact_number'] ?? '');
        $email         = trim($_POST['agent_email'] ?? '');
        $address       = trim($_POST['agent_address'] ?? '');
        $status        = trim($_POST['agent_status'] ?? '');

        if ($firstName !== '' && $lastName !== '' && $position !== '' && $contactNumber !== '' && $email !== '' && $address !== '' && $status !== '') {

            $stmt = $pdo->prepare("
                UPDATE agents
                SET
                    agent_first_name = ?,
                    agent_last_name = ?,
                    agent_position = ?,
                    agent_contact_number = ?,
                    agent_email = ?,
                    agent_address = ?,
                    agent_status = ?
                WHERE agent_id = ?
            ");

            $stmt->execute([
                $firstName,
                $lastName,
                $position,
                $contactNumber,
                $email,
                $address,
                $status,
                $agentId
            ]);

            header("Location: index.php?section=agents");
            exit;
        }
    }
}

// Baranggay
if ($section === 'baranggay') {
    $stmt = $pdo->query("
        SELECT *
        FROM baranggay
        ORDER BY baranggay_id DESC
    ");

    $baranggays = $stmt->fetchAll();
}

// Create Baranggay
if ($section === 'baranggay' && $action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $name     = trim($_POST['baranggay_name'] ?? '');
    $location = trim($_POST['baranggay_location'] ?? '');
    $area     = trim($_POST['area_description'] ?? '');
    $captain  = trim($_POST['baranggay_captain'] ?? '');
    $contact  = trim($_POST['baranggay_contact_number'] ?? '');

    if ($name !== '' && $location !== '' && $area !== '') {

        $stmt = $pdo->prepare("
            INSERT INTO baranggay (
                baranggay_name,
                baranggay_location,
                area_description,
                baranggay_captain,
                baranggay_contact_number
            )
            VALUES (?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $name,
            $location,
            $area,
            $captain,
            $contact
        ]);

        header("Location: index.php?section=baranggay");
        exit;
    }
}

// Update Baranggay
if ($section === 'baranggay' && $action === 'update') {

    $id = (int) ($_GET['id'] ?? 0);

    $stmt = $pdo->prepare("
        SELECT *
        FROM baranggay
        WHERE baranggay_id = ?
    ");

    $stmt->execute([$id]);
    $baranggay = $stmt->fetch();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $name     = trim($_POST['baranggay_name'] ?? '');
        $location = trim($_POST['baranggay_location'] ?? '');
        $area     = trim($_POST['area_description'] ?? '');
        $captain  = trim($_POST['baranggay_captain'] ?? '');
        $contact  = trim($_POST['baranggay_contact_number'] ?? '');

        if ($name !== '' && $location !== '' && $area !== '') {

            // Prevent duplicate baranggay name
            $check = $pdo->prepare("
                SELECT baranggay_id
                FROM baranggay
                WHERE baranggay_name = ?
                AND baranggay_id <> ?
            ");
            $check->execute([$name, $id]);

            if ($check->fetch()) {
                $_SESSION['alert'] = 'Baranggay already exists.';
                header("Location: index.php?section=baranggay&action=update&id=" . $id);
                exit;
            }

            $stmt = $pdo->prepare("
                UPDATE baranggay
                SET
                    baranggay_name = ?,
                    baranggay_location = ?,
                    area_description = ?,
                    baranggay_captain = ?,
                    baranggay_contact_number = ?
                WHERE baranggay_id = ?
            ");

            $stmt->execute([
                $name,
                $location,
                $area,
                $captain,
                $contact,
                $id
            ]);

            header("Location: index.php?section=baranggay");
            exit;
        }
    }
}

// Assignments
if ($section === 'assignments') {
    $stmt = $pdo->query("
        SELECT
            a.*,
            ag.agent_first_name,
            ag.agent_last_name, 
            b.baranggay_name
        FROM assignments a
        INNER JOIN agents ag
            ON a.agent_id = ag.agent_id
        INNER JOIN baranggay b
            ON a.baranggay_id = b.baranggay_id
        ORDER BY a.assignment_id DESC
    ");

    $assignments = $stmt->fetchAll();

    // Fetch agents for assignment form
    $stmt = $pdo->query("
        SELECT
            agent_id,
            agent_first_name,
            agent_last_name,
            agent_status
        FROM agents
        ORDER BY agent_last_name
    ");

    $availableAgents = $stmt->fetchAll();

    // Fetch barangays for assignment form
    $stmt = $pdo->query("
        SELECT
            baranggay_id,
            baranggay_name
        FROM baranggay
        ORDER BY baranggay_name
    ");

    $barangayList = $stmt->fetchAll();
}

// Create Assignment
if ($section === 'assignments' && $action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $agentId    = (int) ($_POST['agent_id'] ?? 0);
    $barangayId = (int) ($_POST['barangay_id'] ?? 0);
    $shift      = trim($_POST['shift_name'] ?? 'whole_day');
    $assignmentDate    = trim($_POST['assignment_date'] ?? '');
    $assignmentEndDate = trim($_POST['assignment_end_date'] ?? '');
    $coverRole         = trim($_POST['cover_role'] ?? '');

    if ($assignmentDate === '') {
        $assignmentDate = date('Y-m-d H:i:s');
    }

    if ($agentId > 0 && $barangayId > 0) {

        // Re-check agent status on the server
        $stmt = $pdo->prepare("
            SELECT agent_status
            FROM agents
            WHERE agent_id = ?
        ");
        $stmt->execute([$agentId]);
        $agentRow = $stmt->fetch();

        if (!$agentRow || $agentRow['agent_status'] !== 'available') {
            $_SESSION['alert'] = 'This agent is still on mission and cannot be assigned again.';
            header("Location: index.php?section=assignments&action=create");
            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO assignments (
                agent_id,
                baranggay_id,
                shift_name,
                assignment_date,
                assignment_end_date,
                cover_role
            )
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        try {
            $stmt->execute([
                $agentId,
                $barangayId,
                $shift,
                $assignmentDate,
                $assignmentEndDate !== '' ? $assignmentEndDate : null,
                $coverRole !== '' ? $coverRole : null
            ]);
        } catch (PDOException $e) {
            // Handle auto-increment corruption (MySQL error 1467)
            if ($e->getCode() === 'HY000' && str_contains($e->getMessage(), '1467')) {
                // Try to reset auto-increment and retry once
                $pdo->exec("ALTER TABLE assignments AUTO_INCREMENT = 1");
                $stmt->execute([
                    $agentId,
                    $barangayId,
                    $shift,
                    $assignmentDate,
                    $assignmentEndDate !== '' ? $assignmentEndDate : null,
                    $coverRole !== '' ? $coverRole : null
                ]);
            } else {
                throw $e;
            }
        }

        $pdo->prepare("
            UPDATE agents
            SET agent_status = 'assigned'
            WHERE agent_id = ?
        ")->execute([$agentId]);

        header("Location: index.php?section=assignments");
        exit;
    }
}

// Update Assignment
if ($section === 'assignments' && $action === 'update') {

    $id = (int) ($_GET['id'] ?? 0);

    $stmt = $pdo->prepare("
        SELECT *
        FROM assignments
        WHERE assignment_id = ?
    ");
    $stmt->execute([$id]);
    $assignment = $stmt->fetch();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $agentId           = (int) ($_POST['agent_id'] ?? 0);
        $barangayId        = (int) ($_POST['barangay_id'] ?? 0);
        $shift             = trim($_POST['shift_name'] ?? 'whole_day');
    $assignmentDate    = trim($_POST['assignment_date'] ?? '');
    $assignmentEndDate = trim($_POST['assignment_end_date'] ?? '');
    $coverRole         = trim($_POST['cover_role'] ?? '');

    if ($agentId > 0 && $barangayId > 0) {

            $stmt = $pdo->prepare("
                UPDATE assignments
                SET
                    agent_id = ?,
                    baranggay_id = ?,
                    shift_name = ?,
                    assignment_date = ?,
                    assignment_end_date = ?,
                    cover_role = ?
                WHERE assignment_id = ?
            ");

            $stmt->execute([
                $agentId,
                $barangayId,
                $shift,
                $assignmentDate,
                $assignmentEndDate !== '' ? $assignmentEndDate : null,
                $coverRole !== '' ? $coverRole : null,
                $id
            ]);

            header("Location: index.php?section=assignments");
            exit;
        }
    }
}

// Done Assignment
if ($section === 'assignments' && $action === 'done') {

    $id = (int) ($_GET['id'] ?? 0);

    $stmt = $pdo->prepare("
        SELECT agent_id
        FROM assignments
        WHERE assignment_id = ?
    ");

    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if ($row) {
        $pdo->prepare("
            UPDATE assignments
            SET
                assignment_status = 'completed',
                assignment_end_date = CURRENT_TIMESTAMP
            WHERE assignment_id = ?
        ")->execute([$id]);

        $pdo->prepare("
            UPDATE agents
            SET agent_status = 'available'
            WHERE agent_id = ?
        ")->execute([$row['agent_id']]);

        // Reflect to agent's accomplishments
        $pdo->prepare("
            INSERT INTO accomplishments (agent_id, assignment_id, accomplishment_description)
            VALUES (?, ?, ?)
        ")->execute([
            $row['agent_id'],
            $id,
            'Completed assignment #' . $id
        ]);
    }

    header("Location: index.php?section=assignments");
    exit;
}



?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agent Designation System</title>
</head>
<link rel="stylesheet" href="style.css">
<body>
    <h1>Agent Designation System</h1>
    <a href="../auth/signout.php">Sign Out</a>
    <nav>
        <a href="index.php?section=agents">Agents</a>
        <a href="index.php?section=baranggay">Baranggay</a>
        <a href="index.php?section=assignments">Assignment</a>
    </nav>
    <hr>

    <?php
    if (!empty($_SESSION['alert'])) {
        $alertMsg = $_SESSION['alert'];
        unset($_SESSION['alert']);
        echo '<script>alert(' . json_encode($alertMsg) . ');</script>';
    }
    ?>

    <?php if ($section === 'agents'): ?>

        <h1>Agents</h1>
        <p>
            <a href="index.php?section=agents&action=create">
                Add Agent
            </a>
        </p>

        <?php if ($action === 'create'): ?>

            <h2>Add Agent</h2>

            <form method="POST">
                <p>
                    <label>First Name</label>
                    <br>
                    <input type="text"
                        name="agent_first_name"
                        required
                    />
                </p>
                <p>
                    <label>Last Name</label>
                    <br>
                    <input type="text"
                        name="agent_last_name"
                        required
                    />
                </p>
                <p>
                    <label>Position</label>
                    <br>
                    <input type="text"
                        name="agent_position"
                        required
                    />
                </p>
                <p>
                    <label>Contact Number</label>
                    <br>
                    <input type="text"
                        name="agent_contact_number"
                        required
                    />
                </p>
                <p>
                    <label>Email</label>
                    <br>
                    <input type="email"
                        name="agent_email"
                        required
                    />
                </p>
                <p>
                    <label>Address</label>
                    <br>
                    <input type="text"
                        name="agent_address"
                        required
                    />
                </p>

                <button type="submit">
                    Save
                </button>

                <a href="index.php?section=agents">
                    Cancel
                </a>
            </form>

        <?php elseif ($action === 'update'): ?>

            <h2>Update Agent</h2>

            <form method="POST">
                <p>
                    <label>First Name</label>
                    <br>
                    <input type="text"
                        name="agent_first_name"
                        value="<?= htmlspecialchars($agent['agent_first_name']) ?>"
                        required
                    />
                </p>
                <p>
                    <label>Last Name</label>
                    <br>
                    <input type="text"
                        name="agent_last_name"
                        value="<?= htmlspecialchars($agent['agent_last_name']) ?>"
                        required
                    />
                </p>
                <p>
                    <label>Position</label>
                    <br>
                    <input type="text"
                        name="agent_position"
                        value="<?= htmlspecialchars($agent['agent_position']) ?>"
                        required
                    />
                </p>
                <p>
                    <label>Contact Number</label>
                    <br>
                    <input type="text"
                        name="agent_contact_number"
                        value="<?= htmlspecialchars($agent['agent_contact_number']) ?>"
                        required
                    />
                </p>
                <p>
                    <label>Email</label>
                    <br>
                    <input type="email"
                        name="agent_email"
                        value="<?= htmlspecialchars($agent['agent_email']) ?>"
                        required
                    />
                </p>
                <p>
                    <label>Address</label>
                    <br>
                    <input type="text"
                        name="agent_address"
                        value="<?= htmlspecialchars($agent['agent_address']) ?>"
                        required
                    />
                </p>
                <p>
                    <label>Status</label>
                    <br>
                    <select name="agent_status" required>
                        <option value="available">available</option>
                        <option value="assigned">assigned</option>
                        <option value="on_leave">on_leave</option>
                        <option value="inactive">inactive</option>
                    </select>
                </p>

                <button type="submit">
                    Update
                </button>

                <a href="index.php?section=agents">
                    Cancel
                </a>
            </form>

        <?php else: ?>

            <table border="1" cellpadding="8">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>First Name</th>
                        <th>Last Name</th>
                        <th>Position</th>
                        <th>Contact</th>
                        <th>Email</th>
                        <th>Address</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($agents as $agent): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($agent['agent_id']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($agent['agent_first_name']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($agent['agent_last_name']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($agent['agent_position']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($agent['agent_contact_number']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($agent['agent_email']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($agent['agent_address']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($agent['agent_status']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($agent['agent_created_at']) ?>
                            </td>
                            <td>
                                <a href="index.php?section=agents&action=update&id=<?= $agent['agent_id'] ?>">
                                    Edit
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php endif; ?>

    <?php endif; ?>

    <?php if ($section === 'baranggay'): ?>

        <h1>Baranggay</h1>
        <p>
            <a href="index.php?section=baranggay&action=create">
                Add Baranggay
            </a>
        </p>

        <?php if ($action === 'create'): ?>

            <h2>Add Baranggay</h2>

            <form method="POST">
                <p>
                    <label>Name</label>
                    <br>
                    <input type="text"
                        name="baranggay_name"
                        required
                    />
                </p>
                <p>
                    <label>Location</label>
                    <br>
                    <input type="text"
                        name="baranggay_location"
                        required
                    />
                </p>
                <p>
                    <label>Area Description</label>
                    <br>
                    <input type="text"
                        name="area_description"
                        required
                    />
                </p>
                <p>
                    <label>Captain</label>
                    <br>
                    <input type="text"
                        name="baranggay_captain"
                    />
                </p>
                <p>
                    <label>Contact Number</label>
                    <br>
                    <input type="text"
                        name="baranggay_contact_number"
                    />
                </p>

                <button type="submit">
                    Save
                </button>

                <a href="index.php?section=baranggay">
                    Cancel
                </a>
            </form>

        <?php elseif ($action === 'update'): ?>

            <?php
            $id = (int) ($_GET['id'] ?? 0);
            $stmt = $pdo->prepare("
                SELECT *
                FROM baranggay
                WHERE baranggay_id = ?
            ");
            $stmt->execute([$id]);
            $baranggay = $stmt->fetch();
            ?>

            <h2>Update Baranggay</h2>

            <form method="POST">
                <p>
                    <label>Name</label>
                    <br>
                    <input type="text"
                        name="baranggay_name"
                        value="<?= htmlspecialchars($baranggay['baranggay_name']) ?>"
                        required
                    />
                </p>
                <p>
                    <label>Location</label>
                    <br>
                    <input type="text"
                        name="baranggay_location"
                        value="<?= htmlspecialchars($baranggay['baranggay_location']) ?>"
                        required
                    />
                </p>
                <p>
                    <label>Area Description</label>
                    <br>
                    <input type="text"
                        name="area_description"
                        value="<?= htmlspecialchars($baranggay['area_description']) ?>"
                        required
                    />
                </p>
                <p>
                    <label>Captain</label>
                    <br>
                    <input type="text"
                        name="baranggay_captain"
                        value="<?= htmlspecialchars($baranggay['baranggay_captain']) ?>"
                    />
                </p>
                <p>
                    <label>Contact Number</label>
                    <br>
                    <input type="text"
                        name="baranggay_contact_number"
                        value="<?= htmlspecialchars($baranggay['baranggay_contact_number']) ?>"
                    />
                </p>

                <button type="submit">
                    Update
                </button>

                <a href="index.php?section=baranggay">
                    Cancel
                </a>
            </form>

        <?php else: ?>

            <table border="1" cellpadding="8">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Location</th>
                        <th>Area</th>
                        <th>Captain</th>
                        <th>Contact</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (($baranggays ?? []) as $bg): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($bg['baranggay_id']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($bg['baranggay_name']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($bg['baranggay_location']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($bg['area_description']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($bg['baranggay_captain']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($bg['baranggay_contact_number']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($bg['baranggay_created_at']) ?>
                            </td>
                            <td>
                                <a href="index.php?section=baranggay&action=update&id=<?= $bg['baranggay_id'] ?>">
                                    Edit
                                </a>
                            
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php endif; ?>
    <?php endif; ?>
    <?php if ($section === 'assignments'): ?>

        <h1>Assignments</h1>
        <p>
            <a href="index.php?section=assignments&action=create">
                Assign Agent
            </a>
        </p>

        <?php if ($action === 'create'): ?>

            <h2>Assign Agent</h2>

            <form method="POST" id="assignForm">
                <p>
                    <label>Agent</label>
                    <br>
                    <select name="agent_id" required>
                        <?php foreach (($availableAgents ?? []) as $a): ?>
                            <option value="<?= $a['agent_id'] ?>"
                                data-status="<?= htmlspecialchars($a['agent_status']) ?>">
                                <?= htmlspecialchars($a['agent_first_name'] . ' ' . $a['agent_last_name']) ?>
                                <?php if ($a['agent_status'] !== 'available'): ?>
                                    (<?= htmlspecialchars($a['agent_status']) ?>)
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>
                <p>
                    <label>Barangay</label>
                    <br>
                    <select name="barangay_id" required>
                        <?php foreach (($barangayList ?? []) as $b): ?>
                            <option value="<?= $b['baranggay_id'] ?>">
                                <?= htmlspecialchars($b['baranggay_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>
                <p>
                    <label>Shift</label>
                    <br>
                    <select name="shift_name">
                        <option value="whole_day">whole_day</option>
                        <option value="morning">morning</option>
                        <option value="afternoon">afternoon</option>
                        <option value="night">night</option>
                    </select>
                </p>
                <p>
                    <label>Assignment Date</label>
                    <br>
                    <input type="datetime-local"
                        name="assignment_date"
                        value="<?= date('Y-m-d\TH:i') ?>"
                        required
                    />
                </p>
                <p>
                    <label>Assignment End Date</label>
                    <br>
                    <input type="datetime-local"
                        name="assignment_end_date"
                    />
                </p>
                <p>
                    <label>Cover Role (undercover)</label>
                    <br>
                    <input type="text"
                        name="cover_role"
                        placeholder="e.g. fish vendor, siopao vendor"
                    />
                </p>

                <button type="submit">
                    Assign
                </button>

                <a href="index.php?section=assignments">
                    Cancel
                </a>
            </form>

        <?php elseif ($action === 'update'): ?>

            <h2>Edit Assignment</h2>

            <form method="POST">
                <p>
                    <label>Agent</label>
                    <br>
                    <select name="agent_id" required>
                        <?php foreach (($availableAgents ?? []) as $a): ?>
                            <option value="<?= $a['agent_id'] ?>" <?= $a['agent_id'] == $assignment['agent_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($a['agent_first_name'] . ' ' . $a['agent_last_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>
                <p>
                    <label>Barangay</label>
                    <br>
                    <select name="barangay_id" required>
                        <?php foreach (($barangayList ?? []) as $b): ?>
                            <option value="<?= $b['baranggay_id'] ?>" <?= $b['baranggay_id'] == $assignment['baranggay_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($b['baranggay_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>
                <p>
                    <label>Shift</label>
                    <br>
                    <select name="shift_name">
                        <?php foreach (['whole_day', 'morning', 'afternoon', 'night'] as $s): ?>
                            <option value="<?= $s ?>" <?= $s === $assignment['shift_name'] ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </p>
                <p>
                    <label>Assignment Date</label>
                    <br>
                    <input type="datetime-local" name="assignment_date" value="<?= date('Y-m-d\TH:i', strtotime($assignment['assignment_date'])) ?>" required />
                </p>
                <p>
                    <label>Assignment End Date</label>
                    <br>
                    <input type="datetime-local" name="assignment_end_date" value="<?= $assignment['assignment_end_date'] ? date('Y-m-d\TH:i', strtotime($assignment['assignment_end_date'])) : '' ?>" />
                </p>
                <p>
                    <label>Cover Role (undercover)</label>
                    <br>
                    <input type="text" name="cover_role" value="<?= htmlspecialchars($assignment['cover_role'] ?? '') ?>" placeholder="e.g. fish vendor, siopao vendor" />
                </p>

                <button type="submit">
                    Update
                </button>

                <a href="index.php?section=assignments">
                    Cancel
                </a>
            </form>

        <?php else: ?>

            <table border="1" cellpadding="8">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Agent</th>
                        <th>Barangay</th>
                        <th>Shift</th>
                        <th>Cover Role</th>
                        <th>Status</th>
                        <th>Assignment Date</th>
                        <th>Assignment End Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (($assignments ?? []) as $as): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($as['assignment_id']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($as['agent_first_name'] . ' ' . $as['agent_last_name']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($as['baranggay_name']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($as['shift_name']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($as['cover_role'] ?? '') ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($as['assignment_status']) ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($as['assignment_date']) ?>
                            </td>
                            <td>
                                <?php if ($as['assignment_end_date']): ?>
                                    <?= htmlspecialchars($as['assignment_end_date']) ?>
                                <?php else: ?>
                                    Not ended
                                <?php endif; ?>
                            </td>
                                    
                            <td>
                                <a href="index.php?section=assignments&action=update&id=<?= $as['assignment_id'] ?>">
                                    Edit
                                </a>
                                |
                                <?php if ($as['assignment_status'] === 'active'): ?>
                                    <a href="index.php?section=assignments&action=done&id=<?= $as['assignment_id'] ?>"
                                        onclick="return confirm('Mark as done?');">
                                        Done
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php endif; ?>

    <?php endif; ?>

    <script>
        var assignForm = document.getElementById('assignForm');
        if (assignForm) assignForm.addEventListener('submit', function (e) {
            var select = document.querySelector('select[name="agent_id"]');
            var option = select.options[select.selectedIndex];
            if (option && option.dataset.status !== 'available') {
                e.preventDefault();
                alert('This agent is still on mission and cannot be assigned again.');
            }
        });
    </script>

</body>
</html>