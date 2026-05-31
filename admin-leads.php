<?php
session_start();

// ============================================
// RUBIX ADMIN LEADS DASHBOARD
// ============================================

// --- ADMIN LOGIN ---
$admin_username = 'admin';
$admin_password = 'FaridisRubix';

// --- DATABASE CONFIG ---
$db_host = 'localhost';
$db_name = 'hanawasi_bookings_rubix';
$db_user = 'hanawasi_rubix_admin';
$db_pass = 'FaridisRubix';

// --- HANDLE LOGOUT ---
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin-leads.php');
    exit;
}

// --- HANDLE LOGIN ---
$login_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    if ($_POST['username'] === $admin_username && $_POST['password'] === $admin_password) {
        $_SESSION['rubix_admin'] = true;
    } else {
        $login_error = 'Invalid username or password.';
    }
}

// --- CHECK AUTH ---
if (!isset($_SESSION['rubix_admin'])) {
    // Show login page
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Login - Rubix</title>
        <style>
            * { box-sizing: border-box; margin: 0; padding: 0; }
            body { font-family: 'Segoe UI', Arial, sans-serif; background: #f0f0f0; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
            .login-card { background: white; border-radius: 16px; padding: 45px 35px; box-shadow: 0 10px 40px rgba(0,0,0,0.1); max-width: 400px; width: 100%; margin: 20px; }
            .login-card h2 { text-align: center; margin-bottom: 8px; font-size: 24px; }
            .login-card p { text-align: center; color: #888; font-size: 14px; margin-bottom: 30px; }
            .login-card label { display: block; font-size: 13px; font-weight: 600; color: #444; margin-bottom: 6px; }
            .login-card input { width: 100%; padding: 12px 16px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px; margin-bottom: 18px; outline: none; transition: border-color 0.3s; }
            .login-card input:focus { border-color: #000; }
            .login-card button { width: 100%; padding: 14px; background: #000; color: #fff; border: none; border-radius: 8px; font-size: 15px; font-weight: 600; cursor: pointer; transition: background 0.3s; }
            .login-card button:hover { background: #333; }
            .error { background: #ffeaea; color: #d32f2f; padding: 10px 15px; border-radius: 8px; font-size: 13px; margin-bottom: 18px; text-align: center; }
        </style>
    </head>
    <body>
        <div class="login-card">
            <h2>Rubix Admin</h2>
            <p>Login to view booking leads</p>
            <?php if ($login_error): ?>
                <div class="error"><?= $login_error ?></div>
            <?php endif; ?>
            <form method="POST">
                <label>Username</label>
                <input type="text" name="username" required autofocus>
                <label>Password</label>
                <input type="password" name="password" required>
                <button type="submit" name="login">Login</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// ============================================
// ADMIN DASHBOARD (authenticated)
// ============================================

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed. Please check your credentials.");
}

// --- HANDLE STATUS UPDATE ---
if (isset($_POST['update_status'])) {
    $stmt = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
    $stmt->execute([$_POST['new_status'], $_POST['booking_id']]);
    header('Location: admin-leads.php' . (isset($_GET['filter']) ? '?filter=' . $_GET['filter'] : ''));
    exit;
}

// --- HANDLE DELETE ---
if (isset($_POST['delete_booking'])) {
    $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
    $stmt->execute([$_POST['booking_id']]);
    header('Location: admin-leads.php' . (isset($_GET['filter']) ? '?filter=' . $_GET['filter'] : ''));
    exit;
}

// --- HANDLE CSV EXPORT ---
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="rubix-leads-' . date('Y-m-d') . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Plan', 'Name', 'Email', 'Phone', 'Company', 'Message', 'Submitted', 'Status']);
    $rows = $pdo->query("SELECT * FROM bookings ORDER BY submitted_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit;
}

// --- FETCH DATA ---
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';

$sql = "SELECT * FROM bookings WHERE 1=1";
$params = [];

if ($filter !== 'all') {
    $sql .= " AND status = ?";
    $params[] = $filter;
}

if ($search) {
    $sql .= " AND (name LIKE ? OR email LIKE ? OR phone LIKE ? OR company LIKE ? OR plan LIKE ?)";
    $s = "%$search%";
    $params = array_merge($params, [$s, $s, $s, $s, $s]);
}

$sql .= " ORDER BY submitted_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats
$total = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$new_count = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status='new'")->fetchColumn();
$month_count = $pdo->query("SELECT COUNT(*) FROM bookings WHERE MONTH(submitted_at) = MONTH(NOW()) AND YEAR(submitted_at) = YEAR(NOW())")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leads Dashboard - Rubix Admin</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f5f5f5; color: #333; }

        .topbar { background: #000; color: #fff; padding: 16px 30px; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 100; }
        .topbar h1 { font-size: 18px; font-weight: 700; }
        .topbar a { color: #aaa; text-decoration: none; font-size: 13px; transition: color 0.3s; }
        .topbar a:hover { color: #fff; }

        .container { max-width: 1200px; margin: 0 auto; padding: 30px 20px; }

        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 12px; padding: 22px; box-shadow: 0 2px 10px rgba(0,0,0,0.06); }
        .stat-card .label { font-size: 12px; color: #999; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 6px; }
        .stat-card .value { font-size: 32px; font-weight: 700; color: #000; }

        .toolbar { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; margin-bottom: 20px; }
        .toolbar a, .toolbar button { padding: 10px 18px; border-radius: 8px; font-size: 13px; font-weight: 600; text-decoration: none; border: none; cursor: pointer; transition: all 0.3s; }
        .filter-btn { background: #eee; color: #555; }
        .filter-btn:hover, .filter-btn.active { background: #000; color: #fff; }
        .export-btn { background: #4CAF50; color: white; }
        .export-btn:hover { background: #388E3C; }

        .search-box { padding: 10px 16px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px; outline: none; min-width: 250px; transition: border-color 0.3s; }
        .search-box:focus { border-color: #000; }

        .table-wrap { background: white; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.06); overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; min-width: 900px; }
        th { background: #fafafa; padding: 14px 16px; text-align: left; font-size: 12px; color: #888; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid #eee; }
        td { padding: 14px 16px; border-bottom: 1px solid #f0f0f0; vertical-align: top; }
        tr:hover td { background: #fafafa; }

        .badge { display: inline-block; padding: 4px 12px; border-radius: 12px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .badge-new { background: #E3F2FD; color: #1565C0; }
        .badge-contacted { background: #FFF3E0; color: #E65100; }
        .badge-closed { background: #E8F5E9; color: #2E7D32; }

        .action-form { display: inline; }
        .action-form select { padding: 6px 10px; border: 1px solid #ddd; border-radius: 6px; font-size: 12px; cursor: pointer; }
        .action-form button { padding: 6px 10px; border: none; border-radius: 6px; font-size: 11px; cursor: pointer; }
        .btn-update { background: #E3F2FD; color: #1565C0; }
        .btn-delete { background: #FFEBEE; color: #C62828; margin-left: 4px; }

        .empty { text-align: center; padding: 60px 20px; color: #aaa; font-size: 16px; }

        @media (max-width: 768px) {
            .toolbar { flex-direction: column; }
            .search-box { width: 100%; min-width: unset; }
            .stats { grid-template-columns: 1fr 1fr; }
        }
    </style>
</head>
<body>

<div class="topbar">
    <h1>Rubix Leads Dashboard</h1>
    <div>
        <a href="index.html" style="margin-right: 20px;">View Website</a>
        <a href="?logout=1">Logout</a>
    </div>
</div>

<div class="container">

    <!-- Stats -->
    <div class="stats">
        <div class="stat-card">
            <div class="label">Total Leads</div>
            <div class="value"><?= $total ?></div>
        </div>
        <div class="stat-card">
            <div class="label">This Month</div>
            <div class="value"><?= $month_count ?></div>
        </div>
        <div class="stat-card">
            <div class="label">New (Uncontacted)</div>
            <div class="value" style="color: #1565C0;"><?= $new_count ?></div>
        </div>
    </div>

    <!-- Toolbar -->
    <div class="toolbar">
        <a href="?filter=all" class="filter-btn <?= $filter === 'all' ? 'active' : '' ?>">All</a>
        <a href="?filter=new" class="filter-btn <?= $filter === 'new' ? 'active' : '' ?>">New</a>
        <a href="?filter=contacted" class="filter-btn <?= $filter === 'contacted' ? 'active' : '' ?>">Contacted</a>
        <a href="?filter=closed" class="filter-btn <?= $filter === 'closed' ? 'active' : '' ?>">Closed</a>
        <a href="?export=csv" class="export-btn">Export CSV</a>

        <form method="GET" style="margin-left: auto; display: flex; gap: 8px;">
            <?php if ($filter !== 'all'): ?>
                <input type="hidden" name="filter" value="<?= $filter ?>">
            <?php endif; ?>
            <input type="text" name="search" class="search-box" placeholder="Search name, email, phone..." value="<?= htmlspecialchars($search) ?>">
        </form>
    </div>

    <!-- Table -->
    <div class="table-wrap">
        <?php if (empty($bookings)): ?>
            <div class="empty">No bookings found.</div>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Plan</th>
                    <th>Name</th>
                    <th>Contact</th>
                    <th>Company</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $b): ?>
                <tr>
                    <td><?= $b['id'] ?></td>
                    <td><strong><?= htmlspecialchars($b['plan']) ?></strong></td>
                    <td><?= htmlspecialchars($b['name']) ?></td>
                    <td>
                        <a href="mailto:<?= htmlspecialchars($b['email']) ?>" style="color: #2196F3; text-decoration: none;"><?= htmlspecialchars($b['email']) ?></a><br>
                        <span style="color: #888;"><?= htmlspecialchars($b['phone']) ?></span>
                    </td>
                    <td><?= $b['company'] ? htmlspecialchars($b['company']) : '<span style="color:#ccc">-</span>' ?></td>
                    <td style="white-space: nowrap;"><?= date('d M Y', strtotime($b['submitted_at'])) ?><br><span style="color:#aaa; font-size:12px;"><?= date('h:i A', strtotime($b['submitted_at'])) ?></span></td>
                    <td>
                        <span class="badge badge-<?= $b['status'] ?>"><?= $b['status'] ?></span>
                    </td>
                    <td>
                        <form method="POST" class="action-form" style="display: inline-flex; align-items: center; gap: 4px;">
                            <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                            <select name="new_status">
                                <option value="new" <?= $b['status'] === 'new' ? 'selected' : '' ?>>New</option>
                                <option value="contacted" <?= $b['status'] === 'contacted' ? 'selected' : '' ?>>Contacted</option>
                                <option value="closed" <?= $b['status'] === 'closed' ? 'selected' : '' ?>>Closed</option>
                            </select>
                            <button type="submit" name="update_status" class="btn-update">Save</button>
                        </form>
                        <form method="POST" class="action-form" onsubmit="return confirm('Delete this booking?')">
                            <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                            <button type="submit" name="delete_booking" class="btn-delete">Del</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

</div>

</body>
</html>
