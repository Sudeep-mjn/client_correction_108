<?php
// Authentication check - Add this at the very top
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

require_once 'db.php'; // Adjust path as needed
$result = $conn->query("SELECT SN, ClientName, ClientImage FROM updateclient");

class Client {
    public $conn;

    public function __construct() {
      $this->conn = new mysqli("localhost", "root", "", "nist19_admin");
        if ($this->conn->connect_error) {
            die("DB Connection failed: " . $this->conn->connect_error);
        }
        $this->conn->set_charset("utf8mb4");
    }

    public function close() {
        if ($this->conn) {
            $this->conn->close();
        }
    }
}

// --------------------------
// Admin class (extends Client)
// --------------------------
class Admin extends Client {
    public function __construct() {
        parent::__construct();
    }

    /**
     * Fetch paginated updated client records with original values joined from clientlist.
     * Returns array of associative rows.
     */
    public function getAllUpdatedClients($search = '', $from_date = '', $to_date = '', $page = 1, $limit = 25, $status = 'all') {
        $offset = ($page - 1) * $limit;
        $conditions = [];

        if ($search !== '') {
            $safe = $this->conn->real_escape_string($search);
            $conditions[] = "(u.ClientName LIKE '%$safe%' OR u.ClientCode LIKE '%$safe%')";
        }

        if ($from_date !== '') {
            $from_safe = $this->conn->real_escape_string($from_date);
            $conditions[] = "DATE(u.created_at) >= '$from_safe'";
        }

        if ($to_date !== '') {
            $to_safe = $this->conn->real_escape_string($to_date);
            $conditions[] = "DATE(u.created_at) <= '$to_safe'";
        }

        if ($status === 'verified') {
            $conditions[] = "u.is_verified = 1";
        } elseif ($status === 'unverified') {
            $conditions[] = "u.is_verified = 0";
        }

        $where = $conditions ? "WHERE " . implode(" AND ", $conditions) : "";

        // Select u.* but alias u.SN as update_sn to match UI references and also bring original client fields.
        $sql = "SELECT 
                    u.SN AS update_sn,
                    u.*,
                    c.ClientName AS orig_ClientName, c.ClientCode AS orig_ClientCode, 
                    c.TemproaryAddress AS orig_TemproaryAddress, c.PermanentAddress AS orig_PermanentAddress,
                    c.MobileNo AS orig_MobileNo, c.Email AS orig_Email, 
                    c.nid AS orig_nid, c.Pan AS orig_Pan,
                    c.BankName AS orig_BankName, c.BankBranch AS orig_BankBranch,
                    c.BankAccNo AS orig_BankAccNo, c.BankAccName AS orig_BankAccName,
                    c.BankAccType AS orig_BankAccType
                FROM updateclient u
                LEFT JOIN clientlist c ON u.ClientCode = c.ClientCode
                $where
                ORDER BY u.created_at DESC
                LIMIT ?, ?";

        $stmt = $this->conn->prepare($sql);
        if ($stmt === false) {
            return []; // prepare failed
        }
        $stmt->bind_param('ii', $offset, $limit);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = [];
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        $stmt->close();
        return $rows;
    }

    /**
     * Count total rows for pagination.
     */
    public function getTotalCount($search = '', $from_date = '', $to_date = '', $status = 'all') {
        $conditions = [];

        if ($search !== '') {
            $safe = $this->conn->real_escape_string($search);
            $conditions[] = "(ClientName LIKE '%$safe%' OR ClientCode LIKE '%$safe%')";
        }

        if ($from_date !== '') {
            $from_safe = $this->conn->real_escape_string($from_date);
            $conditions[] = "DATE(created_at) >= '$from_safe'";
        }

        if ($to_date !== '') {
            $to_safe = $this->conn->real_escape_string($to_date);
            $conditions[] = "DATE(created_at) <= '$to_safe'";
        }

        if ($status === 'verified') {
            $conditions[] = "is_verified = 1";
        } elseif ($status === 'unverified') {
            $conditions[] = "is_verified = 0";
        }

        $where = $conditions ? "WHERE " . implode(" AND ", $conditions) : "";
        $sql = "SELECT COUNT(*) as total FROM updateclient $where";
        $result = $this->conn->query($sql);
        if (!$result) return 0;
        $row = $result->fetch_assoc();
        return (int)$row['total'];
    }

    public function getVerifiedCount() {
        $sql = "SELECT COUNT(*) as total FROM updateclient WHERE is_verified = 1";
        $result = $this->conn->query($sql);
        if (!$result) return 0;
        $row = $result->fetch_assoc();
        return (int)$row['total'];
    }

    public function getUnverifiedCount() {
        $sql = "SELECT COUNT(*) as total FROM updateclient WHERE is_verified = 0";
        $result = $this->conn->query($sql);
        if (!$result) return 0;
        $row = $result->fetch_assoc();
        return (int)$row['total'];
    }
}

// --------------------------
// Page logic starts here
// --------------------------
ob_start();

// Handle AJAX verification requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'verify_client') {
    header('Content-Type: application/json');
    
    $sn = isset($_POST['sn']) ? (int)$_POST['sn'] : 0;
    $is_verified = isset($_POST['is_verified']) ? (int)$_POST['is_verified'] : 0;
    $updated_by = isset($_POST['updated_by']) ? trim($_POST['updated_by']) : '';

    if ($sn > 0 && !empty($updated_by)) {
        $adminUpd = new Admin();
        $stmt = $adminUpd->conn->prepare("UPDATE updateclient SET is_verified = ?, updated_by = ? WHERE SN = ?");
        if ($stmt) {
            $stmt->bind_param('isi', $is_verified, $updated_by, $sn);
            $success = $stmt->execute();
            $stmt->close();
            $adminUpd->close();
            
            echo json_encode(['success' => $success]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Database error']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Missing required data']);
    }
    exit();
}

// Handle regular POST from the checkbox form (fallback)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_client'])) {
    $sn = isset($_POST['sn']) ? (int)$_POST['sn'] : 0;
    $is_verified = isset($_POST['is_verified']) ? (int)$_POST['is_verified'] : 0;
    $updated_by = isset($_POST['updated_by']) ? trim($_POST['updated_by']) : '';

    if ($sn > 0 && !empty($updated_by)) {
        $adminUpd = new Admin();
        $stmt = $adminUpd->conn->prepare("UPDATE updateclient SET is_verified = ?, updated_by = ? WHERE SN = ?");
        if ($stmt) {
            $stmt->bind_param('isi', $is_verified, $updated_by, $sn);
            $stmt->execute();
            $stmt->close();
        }
        $adminUpd->close();

        // Redirect to avoid re-submission
        $redirect = $_SERVER['REQUEST_URI'];
        header("Location: $redirect");
        exit();
    }
}

// Read GET filters/pagination
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$from_date = isset($_GET['from']) ? trim($_GET['from']) : '';
$to_date = isset($_GET['to']) ? trim($_GET['to']) : '';
$status = isset($_GET['status']) ? trim($_GET['status']) : 'all';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 25;

$admin = new Admin();
$records = $admin->getAllUpdatedClients($search, $from_date, $to_date, $page, $limit, $status);
$total = $admin->getTotalCount($search, $from_date, $to_date, $status);
$verifiedCount = $admin->getVerifiedCount();
$unverifiedCount = $admin->getUnverifiedCount();
$totalPages = ($total > 0) ? ceil($total / $limit) : 0;
$admin->close();

ob_end_clean();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Client's Changed Audit Log</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f6f9;
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 260px;
            background: #1f2937;
            color: #fff;
            height: 100vh;
            padding: 20px;
            position: fixed;
            left: 0;
            top: 0;
            z-index: 1000;
            transition: transform 0.3s ease;
            overflow-y: auto;
        }

        .sidebar.hidden {
            transform: translateX(-100%);
        }

        .sidebar h2 {
            margin: 0 0 20px 0;
            font-size: 18px;
        }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0 0 20px 0;
        }

        .sidebar-menu li {
            margin-bottom: 8px;
        }

        .sidebar-menu a {
            color: #cbd5e1;
            text-decoration: none;
            display: block;
            padding: 8px 10px;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .sidebar-menu a.active,
        .sidebar-menu a:hover {
            background: #374151;
            color: #fff;
        }

        .sidebar-stats {
            margin-top: 30px;
            background: #34495e;
            padding: 15px;
            border-radius: 4px;
        }

        .stat-item {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            color: #cbd5e1;
        }

        /* Main Content */
        .main-content {
            margin-left: 260px;
            padding: 28px;
            width: calc(100% - 260px);
            transition: all 0.3s ease;
        }

        .main-content.expanded {
            margin-left: 0;
            width: 100%;
        }

        /* Header with toggle button */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .sidebar-toggle {
            background: #3498db;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            transition: background 0.3s ease;
        }

        .sidebar-toggle:hover {
            background: #2980b9;
        }

        .container {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 6px 18px rgba(16, 24, 40, 0.06);
        }

        h1 {
            margin: 0 0 18px 0;
            font-size: 22px;
            text-align: center;
        }

        /* Filters */
        .filters {
            display: flex;
            gap: 12px;
            align-items: center;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }

        .filters div {
            display: flex;
            flex-direction: column;
        }

        .filters input[type="text"],
        .filters input[type="date"] {
            padding: 8px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            width: 200px;
        }

        .filters label {
            font-size: 12px;
            margin-bottom: 4px;
            color: #6b7280;
        }

        /* Table Styles */
        .table-container {
            overflow-x: auto;
            margin-top: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }

        thead th {
            background: #f8fafc;
            text-align: left;
            padding: 10px;
            border-bottom: 1px solid #e6e9ee;
            font-weight: 600;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        tbody td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            vertical-align: top;
        }

        tr:hover td {
            background: #fbfdff;
        }

        /* Status badges */
        .verified-badge {
            background: #27ae60;
            color: white;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 12px;
            display: inline-block;
        }

        .not-verified-badge {
            background: #e74c3c;
            color: white;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 12px;
            display: inline-block;
        }

        /* Verification controls */
        .verification-controls {
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-width: 150px;
        }

        .verification-controls input[type="text"] {
            padding: 6px;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            font-size: 12px;
        }

        .checkbox-container {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .checkbox-container input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        /* Changed fields styling */
        .changed-field {
            margin-bottom: 6px;
            font-size: 13px;
            color: #111827;
        }

        .changed-field strong {
            font-weight: 500;
        }

        .changed-field .old {
            text-decoration: line-through;
            color: #e74c3c;
        }

        .changed-field .new {
            font-weight: bold;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 16px;
            gap: 12px;
            flex-wrap: wrap;
        }

        .pagination-links a {
            margin: 0 4px;
            padding: 6px 8px;
            border-radius: 6px;
            text-decoration: none;
            color: #374151;
            border: 1px solid transparent;
            transition: all 0.3s ease;
        }

        .pagination-links a.active {
            background: #111827;
            color: #fff;
        }

        .pagination-links a.disabled {
            opacity: 0.4;
            pointer-events: none;
        }

        .pagination-links a:hover:not(.active):not(.disabled) {
            background: #f3f4f6;
        }

        /* Loading indicator */
        .loading {
            display: none;
            color: #6b7280;
            font-style: italic;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.visible {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 15px;
            }
            
            .filters {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filters input[type="text"],
            .filters input[type="date"] {
                width: 100%;
            }
            
            h1 {
                font-size: 20px;
                text-align: left;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 10px;
            }
            
            .container {
                padding: 15px;
            }
            
            h1 {
                font-size: 18px;
            }
            
            thead th,
            tbody td {
                padding: 8px;
                font-size: 12px;
            }
            
            .verification-controls {
                min-width: 120px;
            }
            
            .pagination {
                flex-direction: column;
                gap: 10px;
            }
        }

        @media (max-width: 480px) {
            body {
                font-size: 14px;
            }
            
            .sidebar-toggle {
                padding: 8px 12px;
                font-size: 14px;
            }
            
            .filters input[type="text"],
            .filters input[type="date"] {
                padding: 6px;
                font-size: 14px;
            }
        }

        /* Overlay for mobile sidebar */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
        }

        @media (max-width: 1024px) {
            .sidebar-overlay.active {
                display: block;
            }
        }

        /* Modal Styles */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0,0,0,0.9);
}

.modal-content {
    position: relative;
    margin: 5% auto;
    padding: 20px;
    width: 80%;
    max-width: 700px;
}

.modal-image {
    width: 100%;
    display: block;
}

.modal-close {
    position: absolute;
    top: 15px;
    right: 35px;
    color: #f1f1f1;
    font-size: 40px;
    font-weight: bold;
    cursor: pointer;
}

.modal-close:hover {
    color: #bbb;
}

.modal-download {
    display: block;
    background: #3498db;
    color: white;
    padding: 10px 20px;
    text-decoration: none;
    border-radius: 5px;
    margin: 20px auto;
    text-align: center;
    width: 200px;
}

.modal-download:hover {
    background: #2980b9;
}
    </style>
</head>
<body>
    <!-- Sidebar Overlay for mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <h2>Client Update List</h2>
        <ul class="sidebar-menu">
            <li><a href="?status=all&q=<?= urlencode($search) ?>&from=<?= urlencode($from_date) ?>&to=<?= urlencode($to_date) ?>" class="<?= $status === 'all' ? 'active' : '' ?>">All Changes</a></li>
            <li><a href="?status=verified&q=<?= urlencode($search) ?>&from=<?= urlencode($from_date) ?>&to=<?= urlencode($to_date) ?>" class="<?= $status === 'verified' ? 'active' : '' ?>">Verified</a></li>
            <li><a href="?status=unverified&q=<?= urlencode($search) ?>&from=<?= urlencode($from_date) ?>&to=<?= urlencode($to_date) ?>" class="<?= $status === 'unverified' ? 'active' : '' ?>">Unverified</a></li>
        </ul>

        <div class="sidebar-stats">
            <div class="stat-item">
                <span>Total Changes:</span>
                <span><?= number_format($total) ?></span>
            </div>
            <div class="stat-item">
                <span>Verified:</span>
                <span class="verified"><?= number_format($verifiedCount) ?></span>
            </div>
            <div class="stat-item">
                <span>Unverified:</span>
                <span class="not-verified"><?= number_format($unverifiedCount) ?></span>
            </div>
        </div>

        <!-- Logout button -->
        <div style="margin-top: 30px;">
            <a href="logout.php" style="display: block; padding: 10px; background: #e74c3c; color: white; text-align: center; border-radius: 6px; text-decoration: none;">Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="header">
            <button class="sidebar-toggle" id="sidebarToggle">☰ Menu</button>
            <h1>Client's Changed Audit Log</h1>
        </div>

        <div class="container">
            <!-- Search & Filters -->
            <form method="GET" action="" class="filters">
                <input type="hidden" name="status" value="<?= htmlspecialchars($status) ?>">
                <div>
                    <label for="searchInput">Search Name/Code</label>
                    <input type="text" id="searchInput" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search...">
                </div>
                <div>
                    <label for="fromDate">From Date</label>
                    <input type="date" id="fromDate" name="from" value="<?= htmlspecialchars($from_date) ?>">
                </div>
                <div>
                    <label for="toDate">To Date</label>
                    <input type="date" id="toDate" name="to" value="<?= htmlspecialchars($to_date) ?>">
                </div>
                <button type="submit" style="display:none;"></button>
            </form>

            <!-- Data Table -->
            <div class="table-container">
                <table id="auditTable">
                  <thead>
                        <tr>
                            <th>SN</th>
                            <th>Client Info</th>
                            <th>Client Image</th>
                            <th>Bank Image</th>
                            <th>PAN Image</th>
                            <th>Changes</th>
                            <th>Timestamp</th>
                            <th>Status</th>
                            <th>Verified By</th>
                            <th>Verify</th>
                        </tr>
                    </thead>
                   <tbody>
    <?php if (empty($records)): ?>
        <tr>
            <td colspan="10" style="text-align:center; color:#7f8c8d;">No records found.</td>
        </tr>
    <?php else: ?>
        <?php foreach ($records as $r): ?>
            <tr data-sn="<?= htmlspecialchars($r['update_sn']) ?>">
                <td><?= htmlspecialchars($r['update_sn']) ?></td>
                <td>
                    <strong><?= htmlspecialchars($r['ClientName'] ?? '') ?></strong><br>
                    <small>Code: <?= htmlspecialchars($r['ClientCode'] ?? '') ?></small>
                </td>
                
                <!-- Client Image -->
                <td>
                    <?php if (!empty($r['ClientImage']) && file_exists(__DIR__ . '/' . $r['ClientImage'])): ?>
                        <a href="#" class="image-thumbnail" data-image="<?= htmlspecialchars($r['ClientImage']) ?>">
                            <img src="<?= htmlspecialchars($r['ClientImage']) ?>" width="80" style="max-height: 80px; object-fit: cover; border-radius: 4px;">
                        </a>
                    <?php else: ?>
                        <span style="color: #666; font-style: italic;">No Image</span>
                    <?php endif; ?>
                </td>
                
                <!-- Bank Image -->
                <td>
                    <?php if (!empty($r['BankImage']) && file_exists(__DIR__ . '/' . $r['BankImage'])): ?>
                        <a href="#" class="image-thumbnail" data-image="<?= htmlspecialchars($r['BankImage']) ?>">
                            <img src="<?= htmlspecialchars($r['BankImage']) ?>" width="80" style="max-height: 80px; object-fit: cover; border-radius: 4px;">
                        </a>
                    <?php else: ?>
                        <span style="color: #666; font-style: italic;">No Image</span>
                    <?php endif; ?>
                </td>
                
                <!-- PAN Image -->
                <td>
                    <?php if (!empty($r['PanImage']) && file_exists(__DIR__ . '/' . $r['PanImage'])): ?>
                        <a href="#" class="image-thumbnail" data-image="<?= htmlspecialchars($r['PanImage']) ?>">
                            <img src="<?= htmlspecialchars($r['PanImage']) ?>" width="80" style="max-height: 80px; object-fit: cover; border-radius: 4px;">
                        </a>
                    <?php else: ?>
                        <span style="color: #666; font-style: italic;">No Image</span>
                    <?php endif; ?>
                </td>
                
                <td style="max-width:400px;">
                    <?php
                    $changes = [];
                    $fieldMap = [
                        'ClientName' => 'Client Name',
                        'ClientCode' => 'Client Code',
                        // 'TemproaryAddress' => 'Temporary Address',
                        'nid' => 'NID',
                        'Pan' => 'PAN',
                        'BankName' => 'Bank Name',
                        'BankBranch' => 'Bank Branch',
                        'BankAccNo' => 'Bank Acc No',
                        'BankAccName' => 'Bank Acc Name',
                        'BankAccType' => 'Bank Acc Type',
                        'ClientImage' => 'Client Image',
                        'BankImage' => 'Bank Image',
                        'PanImage' => 'PAN Image'
                    ];

                    foreach ($fieldMap as $dbField => $label) {
                        $origKey = "orig_$dbField";
                        $original = isset($r[$origKey]) ? trim((string)$r[$origKey]) : 'N/A';
                        $current = isset($r[$dbField]) ? trim((string)$r[$dbField]) : 'N/A';

                        if ($original === $current) continue;
                        if ($original === 'N/A' && $current === '') continue;
                        if ($original === '' && $current === 'N/A') continue;

                        $displayOrig = in_array($original, ['0000-00-00', '', 'N/A']) ? 'N/A' : htmlspecialchars($original);
                        $displayCurr = in_array($current, ['0000-00-00', '', 'N/A']) ? 'N/A' : htmlspecialchars($current);

                        $changes[] = "
                            <div class='changed-field'>
                                <strong>$label:</strong> 
                                <span class='old'>$displayOrig</span> → 
                                <span class='new'>$displayCurr</span>
                            </div>";
                    }

                    echo empty($changes) 
                        ? "<span class='not-verified'>No changes detected</span>" 
                        : implode('', $changes);
                    ?>
                </td>
                <td><?= isset($r['created_at']) ? date('Y-m-d H:i', strtotime($r['created_at'])) : '' ?></td>
                <td class="status-cell">
                    <?php if (!empty($r['is_verified']) && $r['is_verified'] == 1): ?>
                        <span class="verified-badge">Verified</span>
                    <?php else: ?>
                        <span class="not-verified-badge">Unverified</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="verification-controls">
                        <input type="text" 
                               placeholder="Enter your name" 
                               class="verifier-name" 
                               data-sn="<?= htmlspecialchars($r['update_sn']) ?>"
                               value="<?= htmlspecialchars($r['updated_by'] ?? '') ?>">
                        <span class="loading">Updating...</span>
                    </div>
                </td>
                <td class="checkbox-container">
                    <input type="checkbox" 
                           class="verify-checkbox"
                           data-sn="<?= htmlspecialchars($r['update_sn']) ?>"
                           <?= (!empty($r['is_verified']) && $r['is_verified'] == 1) ? 'checked' : '' ?>>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
</tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <div>
                        Showing <?= (($page - 1) * $limit) + 1 ?> to <?= min($page * $limit, $total) ?> of <?= $total ?> records
                    </div>
                    <div class="pagination-links">
                        <?php
                        $queryParams = [
                            'q' => $search,
                            'from' => $from_date,
                            'to' => $to_date,
                            'status' => $status
                        ];
                        
                        if ($page > 1): ?>
                            <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $page - 1])) ?>">← Previous</a>
                        <?php else: ?>
                            <a class="disabled">← Previous</a>
                        <?php endif; ?>
                        
                        <?php
                        $startPage = max(1, $page - 2);
                        $endPage = min($totalPages, $page + 2);
                        
                        if ($startPage > 1): ?>
                            <a href="?<?= http_build_query(array_merge($queryParams, ['page' => 1])) ?>">1</a>
                            <?php if ($startPage > 2): ?>
                                <span>...</span>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                            <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $i])) ?>" 
                               class="<?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                        
                        <?php if ($endPage < $totalPages): ?>
                            <?php if ($endPage < $totalPages - 1): ?>
                                <span>...</span>
                            <?php endif; ?>
                            <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $totalPages])) ?>"><?= $totalPages ?></a>
                        <?php endif; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $page + 1])) ?>">Next →</a>
                        <?php else: ?>
                            <a class="disabled">Next →</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
<!-- Image Modal -->
<div id="imageModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.9);">
    <div style="position: relative; margin: 5% auto; padding: 20px; width: 80%; max-width: 700px;">
        <span class="close" style="position: absolute; top: 15px; right: 35px; color: #ca1a1aff; font-size: 40px; font-weight: bold; cursor: pointer;">&times;</span>
        <img id="modalImage" src="" style="width: 100%; display: block;">
        <div style="text-align: center; margin-top: 20px;">
            <a id="downloadLink" href="#" download style="background: #3498db; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">Download Image</a>
        </div>
    </div>
</div>
    <script>
        // Sidebar toggle functionality
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        function toggleSidebar() {
            if (window.innerWidth <= 1024) {
                // Mobile behavior
                sidebar.classList.toggle('visible');
                sidebarOverlay.classList.toggle('active');
            } else {
                // Desktop behavior
                sidebar.classList.toggle('hidden');
                mainContent.classList.toggle('expanded');
            }
        }

        sidebarToggle.addEventListener('click', toggleSidebar);
        sidebarOverlay.addEventListener('click', toggleSidebar);

        // Auto-submit form on input change with debounce
        let searchTimeout;
        const searchEl = document.getElementById('searchInput');
        if (searchEl) {
            searchEl.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    this.form.submit();
                }, 500);
            });
        }

        const fromEl = document.getElementById('fromDate');
        if (fromEl) {
            fromEl.addEventListener('change', function() {
                this.form.submit();
            });
        }

        const toEl = document.getElementById('toDate');
        if (toEl) {
            toEl.addEventListener('change', function() {
                this.form.submit();
            });
        }

        // AJAX verification functionality
        function updateVerificationStatus(sn, isVerified, updatedBy, checkboxElement, statusCell, loadingElement) {
            const formData = new FormData();
            formData.append('action', 'verify_client');
            formData.append('sn', sn);
            formData.append('is_verified', isVerified ? 1 : 0);
            formData.append('updated_by', updatedBy);

            // Show loading
            loadingElement.style.display = 'inline';
            checkboxElement.disabled = true;

            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update status badge
                    const badge = statusCell.querySelector('.verified-badge, .not-verified-badge');
                    if (badge) {
                        badge.className = isVerified ? 'verified-badge' : 'not-verified-badge';
                        badge.textContent = isVerified ? 'Verified' : 'Unverified';
                    }
                } else {
                    // Revert checkbox state on error
                    checkboxElement.checked = !isVerified;
                    alert('Error updating verification status: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(error => {
                // Revert checkbox state on error
                checkboxElement.checked = !isVerified;
                alert('Network error occurred. Please try again.');
                console.error('Error:', error);
            })
            .finally(() => {
                // Hide loading
                loadingElement.style.display = 'none';
                checkboxElement.disabled = false;
            });
        }

        // Handle checkbox changes
        document.addEventListener('change', function(e) {
            if (e.target.classList.contains('verify-checkbox')) {
                const checkbox = e.target;
                const sn = checkbox.dataset.sn;
                const row = checkbox.closest('tr');
                const nameInput = row.querySelector('.verifier-name');
                const statusCell = row.querySelector('.status-cell');
                const loadingElement = row.querySelector('.loading');
                
                const updatedBy = nameInput.value.trim();
                
                if (!updatedBy) {
                    alert('Please enter your name before verifying.');
                    checkbox.checked = !checkbox.checked; // Revert checkbox
                    nameInput.focus();
                    return;
                }

                updateVerificationStatus(sn, checkbox.checked, updatedBy, checkbox, statusCell, loadingElement);
            }
        });

        // Handle name input changes (optional: auto-save name)
        document.addEventListener('input', function(e) {
            if (e.target.classList.contains('verifier-name')) {
                // Optional: You can add debounced auto-save functionality here
                // For now, we'll just validate when checkbox is clicked
            }
        });

        // Responsive sidebar behavior
        function handleResize() {
            if (window.innerWidth > 1024) {
                // Desktop - remove mobile classes
                sidebar.classList.remove('visible');
                sidebarOverlay.classList.remove('active');
            } else {
                // Mobile - ensure sidebar is hidden initially
                sidebar.classList.remove('visible');
                sidebarOverlay.classList.remove('active');
                mainContent.classList.remove('expanded');
            }
        }

        // Initial setup
        handleResize();
        
        // Listen for resize events
        window.addEventListener('resize', handleResize);

        // Close sidebar when clicking on a link (mobile)
        document.querySelectorAll('.sidebar-menu a').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 1024) {
                    toggleSidebar();
                }
            });
        });

        // Prevent sidebar from closing when clicking inside it
        sidebar.addEventListener('click', function(e) {
            e.stopPropagation();
        });

        // Handle escape key to close sidebar
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && sidebar.classList.contains('visible')) {
                toggleSidebar();
            }
        });
    </script>

    <script>
      // Image modal functionality
const modal = document.getElementById('imageModal');
const modalImg = document.getElementById('modalImage');
const downloadLink = document.getElementById('downloadLink');
const closeModal = document.querySelector('.close');

// Add event listeners to all image thumbnails
document.addEventListener('click', function(e) {
    if (e.target.closest('.image-thumbnail')) {
        e.preventDefault();
        const thumbnail = e.target.closest('.image-thumbnail');
        const imageSrc = thumbnail.getAttribute('data-image');
        modalImg.src = imageSrc;
        downloadLink.href = imageSrc;
        downloadLink.download = imageSrc.split('/').pop();
        modal.style.display = 'block';
    }
});

closeModal.addEventListener('click', function() {
    modal.style.display = 'none';
});

modal.addEventListener('click', function(e) {
    if (e.target === modal) {
        modal.style.display = 'none';
    }
});

// Handle escape key to close modal
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && modal.style.display === 'block') {
        modal.style.display = 'none';
    }
});
        </script>
</body>
</html>