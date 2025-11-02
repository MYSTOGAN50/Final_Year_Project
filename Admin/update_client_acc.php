<?php
session_start();
require_once '../Config/config.php';

// Check if user is logged in as admin
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit();
}

// Get account number from URL
$account_number = isset($_GET['account_number']) ? $_GET['account_number'] : '';

// Fetch account details
$sql = "SELECT ba.*, at.rate FROM bank_accounts ba 
        LEFT JOIN acc_types at ON ba.acc_type = at.name 
        WHERE ba.account_number = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('s', $account_number);
$stmt->execute();
$result = $stmt->get_result();
$account = $result->fetch_assoc();

if (!$account) {
    header("Location: admin_manage_acc.php");
    exit();
}

// Fetch account types
$types_sql = "SELECT * FROM acc_types";
$types_result = $conn->query($types_sql);
$account_types = [];
while ($row = $types_result->fetch_assoc()) {
    $account_types[] = $row;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_acc_type = $_POST['account_type'];
    $new_acc_name = $_POST['account_name'];
    
    // Get new rate
    $rate_sql = "SELECT rate FROM acc_types WHERE name = ?";
    $rate_stmt = $conn->prepare($rate_sql);
    $rate_stmt->bind_param('s', $new_acc_type);
    $rate_stmt->execute();
    $rate_result = $rate_stmt->get_result();
    $rate_data = $rate_result->fetch_assoc();
    $new_rate = $rate_data['rate'];
    
    // Update account
    $update_sql = "UPDATE bank_accounts SET acc_type = ?, acc_name = ?, acc_rates = ? WHERE account_number = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param('ssss', $new_acc_type, $new_acc_name, $new_rate, $account_number);
    
    if ($update_stmt->execute()) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update account']);
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Account - Admin View</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <style>
        /* Copy all relevant styles from open_bank_acc.php */
        :root {
            --sidebar-width: 250px;
            --primary-color: #1e2a4a;
            --secondary-color: #f8f9fa;
            --transition-speed: 0.3s;
        }
        
        .h3{
            font-size: 20px;
            font-weight: 600;
            text-align: center;
        }
        
        body {
            background-color: #f4f6f9;
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            min-height: 100vh;
        }

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background: var(--primary-color);
            color: white;
            padding: 0;
            z-index: 1002;
            transition: width var(--transition-speed) ease;
            overflow-x: hidden;
            overflow-y: auto;
        }

        .sidebar .brand {
            padding: 15px 0;
            text-align: center;
            border-bottom: 1px solid #ffffff20;
            margin-bottom: 20px;
        }

        .sidebar .nav-link {
            color: #ffffff90;
            padding: 12px 24px;
            margin: 4px 0;
            transition: all var(--transition-speed) ease;
            display: flex;
            align-items: center;
            text-decoration: none;
            white-space: nowrap;
        }

        .sidebar .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }

        .sidebar .nav-link.active {
            background: #0d6efd;
            color: white;
        }

        .sidebar .nav-link i {
            width: 20px;
            font-size: 1.2rem;
            margin-right: 16px;
            text-align: center;
            transition: margin var(--transition-speed) ease;
        }

        .sidebar[data-collapsed="true"] {
            width: 60px;
        }

        .sidebar[data-collapsed="true"] .nav-link {
            padding: 12px;
            justify-content: center;
        }

        .sidebar[data-collapsed="true"] .nav-link i {
            margin-right: 0;
        }

        .sidebar[data-collapsed="true"] .nav-link span {
            display: none;
        }

        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px;
            transition: margin-left var(--transition-speed);
            position: relative;
            top: 60px;
            min-height: calc(100vh - 60px);
        }

        .sidebar[data-collapsed="true"] ~ .main-content {
            margin-left: 60px;
        }

        .main-header {
            position: fixed;
            top: 0;
            right: 0;
            left: var(--sidebar-width);
            height: 60px;
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 24px;
            z-index: 1001;
            transition: left var(--transition-speed) ease;
        }

        .main-header .sidebar-toggle {
            background: none;
            border: none;
            font-size: 1.4rem;
            color: #555;
            cursor: pointer;
            padding: 8px;
            border-radius: 8px;
            transition: background-color 0.2s;
        }

        .main-header .sidebar-toggle:hover {
            background-color: rgba(0,0,0,0.05);
        }

        .notifications {
            position: relative;
        }

        .notifications-panel {
            position: absolute;
            top: 100%;
            right: 0;
            width: 300px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            display: none;
            max-height: 400px;
            overflow-y: auto;
        }

        .notification-item {
            padding: 15px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-top: 10px;
            margin-bottom: 20px;
        }

        .dashboard-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            display: flex;
            align-items: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .card-icon {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
        }

        .deposits-icon { background-color: #17a2b8; }
        .withdrawals-icon { background-color: #dc3545; }
        .transfers-icon { background-color: #28a745; }
        .wallet-icon { background-color: #6f42c1; }

        .analytics-section {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .analytics-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .main-footer {
            width: calc(100% - 0px);
            height: 40px;
            background: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
            margin-top: 20px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
        }

        .sidebar[data-collapsed="true"] ~ .main-header {
            left: 60px;
        }

        .sidebar ~ .main-header {
            left: var(--sidebar-width);
        }

        .table th {
            border-top: none;
            font-weight: 600;
            color: #555;
        }

        .nav-header {
            padding: 12px 24px;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #ffffff70;
        }

        .sidebar[data-collapsed="true"] .nav-header {
            display: none;
        }

        .sidebar .nav-item {
            position: relative;
        }

        .sidebar .submenu {
            display: none;
            background: rgba(255, 255, 255, 0.05);
            padding-left: 20px;
        }

        .sidebar .submenu .nav-link {
            padding: 8px 24px;
        }

        .sidebar .nav-link[aria-expanded="true"] + .submenu {
            display: block;
        }

        .sidebar[data-collapsed="true"] .submenu {
            position: absolute;
            left: 100%;
            top: 0;
            width: 200px;
            background: var(--primary-color);
            display: none;
        }

        .sidebar[data-collapsed="true"] .nav-item:hover > .submenu {
            display: block;
        }

        .sidebar .nav-link .submenu-icon {
            margin-left: auto;
            transition: transform 0.3s;
        }

        .sidebar .nav-link[aria-expanded="true"] .submenu-icon {
            transform: rotate(90deg);
        }

        .sidebar[data-collapsed="true"] .submenu-icon {
            display: none;
        }

        .form-section {
            background: white;
            border-radius: 8px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .submit-btn {
            background: #17a2b8;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: background 0.3s ease;
        }

        .submit-btn:hover {
            background: #138496;
        }

        .fill-fields-banner {
            background: #6f42c1;
            color: white;
            padding: 15px 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 16px;
        }

        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: white;
            padding: 40px;
            border-radius: 15px;
            text-align: center;
            max-width: 400px;
            width: 90%;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .modal-content img {
            width: 100px;
            height: 100px;
            margin: 0 auto 20px;
            display: block;
        }

        .modal-content h3 {
            margin-bottom: 15px;
            color: #1e2a4a;
            text-align: center;
        }

        .modal-content p {
            margin-bottom: 25px;
            color: #6c757d;
            text-align: center;
        }

        .modal-btn {
            padding: 12px 40px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s ease;
            border: none;
            color: white;
        }

        .btn-ok {
            background: #4CAF50;
        }

        .btn-ok:hover {
            background: #0C6F11FF;
            transform: translateY(-2px);
        }

        .modal-content.error {
            border-top: 4px solid #dc3545;
        }

        .modal-content.error .btn-ok {
            background: #dc3545;
        }

        .modal-content.error .btn-ok:hover {
            background: #c82333;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-60px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-content {
            animation: modalSlideIn 0.3s ease-out;
        }
    </style>
</head>
<body>
<!-- Sidebar -->
    <div class="sidebar" data-collapsed="true">
        <div class="brand">
            <img src="newlogo.png" alt="Logo" class="logo">
        </div>
        <nav>
            <div class="nav-header">Main</div>
            <a href="admin_dashboard.php" class="nav-link">
                <i class="fas fa-th-large"></i>
                <span>Dashboard</span>
            </a>
            <a href="admin_profile.php" class="nav-link">
                <i class="fas fa-user"></i>
                <span>Account</span>
            </a>
            <div class="nav-header">iBank Accounts</div>
            <div class="nav-item">
                <a href="#" class="nav-link active" aria-expanded="false">
                    <i class="fas fa-users"></i>
                    <span>iBank Accounts</span>
                    <i class="fas fa-chevron-right submenu-icon"></i>
                </a>
                <div class="submenu">
                    <a href="admin_manage_user.php" class="nav-link">
                        <span>View Clients</span>
                    </a>
                    <a href="admin_manage_acc.php" class="nav-link active">
                        <span>Manage iBank Accounts</span>
                    </a>
                </div>
            </div>
            
            <div class="nav-header">Advanced Modules</div>
            <a href="transaction_history3.php" class="nav-link">
                <i class="fas fa-history"></i>
                <span>Transactions History</span>
            </a>
            <div class="nav-item">
                <a href="#" class="nav-link" aria-expanded="false">
                    <i class="fas fa-file-alt"></i>
                <span>Financial Reports</span>
                    <i class="fas fa-chevron-right submenu-icon"></i>
                </a>
                <div class="submenu">
                    <a href="admin_deposit_report.php" class="nav-link">
                        <span>Deposits</span>
                    </a>
                    <a href="admin_withdraw_report.php" class="nav-link">
                        <span>Withdrawals</span>
                    </a>
                    <a href="admin_transfer_report.php" class="nav-link">
                        <span>Transfers</span>
                    </a>
                    
                </div>
            </div>
            
            <a href="admin_logout.php" class="nav-link logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Log Out</span>
            </a>
        </nav>
    </div>

    <!-- Main Header -->
    <header class="main-header">
        <button id="sidebar-toggle" class="sidebar-toggle">
            <i class="fas fa-bars"></i>
        </button>
        <div class="header-right">
            
        </div>
    </header>
        <!-- Main Content -->    
    <div class="main-content">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb bg-transparent">
                <li class="breadcrumb-item"><a href="admin_dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="admin_manage_acc.php">Manage Accounts</a></li>
                <li class="breadcrumb-item active">Update Account</li>
            </ol>
        </nav>

        <div class="fill-fields-banner">
            <i class="fas fa-info-circle"></i>
            <span>Update Account Details</span>
        </div>

        <form method="POST" class="form-section">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Client Name</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($account['client_name']); ?>" disabled>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Client Number</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($account['client_id']); ?>" disabled>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Client Phone Number</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($account['client_phone']); ?>" disabled>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Client Email</label>
                        <input type="email" class="form-control" value="<?php echo htmlspecialchars($account['client_email']); ?>" disabled>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>iBank Account Type</label>
                        <select class="form-control" name="account_type" required>
                            <?php foreach ($account_types as $type): ?>
                            <option value="<?php echo htmlspecialchars($type['name']); ?>" 
                                    <?php if($type['name'] === $account['acc_type']) echo 'selected'; ?>
                                    data-rate="<?php echo htmlspecialchars($type['rate']); ?>">
                                <?php echo htmlspecialchars($type['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Account Type Rates (%)</label>
                        <input type="text" class="form-control" id="account_rate" value="<?php echo htmlspecialchars($account['acc_rates']); ?>%" readonly>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Account Name</label>
                        <input type="text" class="form-control" name="account_name" value="<?php echo htmlspecialchars($account['acc_name']); ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Account Number</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($account['account_number']); ?>" readonly>
                    </div>
                </div>
            </div>

            <div class="text-center mt-4">
                <button type="submit" class="submit-btn">Update Account</button>
            </div>
        </form>

        <!-- Footer -->
        <footer class="main-footer">
            <div class="footer-left">
                © 2020-2024 - Crafted with ❤️ by iBanking Beta
            </div>
            <div class="footer-right">
                Version 2.0.0
            </div>
        </footer>
    </div>

    

    <!-- Success Modal -->
    <div id="successModal" class="modal-overlay" style="display: none;">
        <div class="modal-content">
            <img src="../Images/2.png" alt="Success">
            <h3>Success!</h3>
            <p>Account has been updated successfully.</p>
            <button class="modal-btn btn-ok" onclick="closeSuccessModal()">OK</button>
        </div>
    </div>

    <!-- Error Modal -->
    <div id="errorModal" class="modal-overlay" style="display: none;">
        <div class="modal-content error">
            <img src="..Images/1.jpg" alt="Error">
            <h3>Error</h3>
            <p>Failed to update account. Please try again.</p>
            <button class="modal-btn btn-ok" onclick="closeErrorModal()">OK</button>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Sidebar Toggle
            const sidebar = document.querySelector('.sidebar');
            const sidebarToggle = document.getElementById('sidebar-toggle');
            
            sidebarToggle.addEventListener('click', function() {
                const isCollapsed = sidebar.getAttribute('data-collapsed') === 'true';
                sidebar.setAttribute('data-collapsed', !isCollapsed);
            });

            // Submenu Toggle
            const submenuToggles = document.querySelectorAll('.nav-link[aria-expanded]');
            submenuToggles.forEach(toggle => {
                toggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    const isExpanded = this.getAttribute('aria-expanded') === 'true';
                    this.setAttribute('aria-expanded', !isExpanded);
                });
            });

            const accountTypeSelect = document.querySelector('select[name="account_type"]');
            const accountRateInput = document.getElementById('account_rate');

            accountTypeSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                const rate = selectedOption.getAttribute('data-rate');
                accountRateInput.value = rate ? rate + '%' : '';
            });

            // Handle form submission
            const form = document.querySelector('form');
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                
                fetch(window.location.href, {
                    method: 'POST',
                    body: new FormData(form)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        document.getElementById('successModal').style.display = 'flex';
                    } else {
                        document.getElementById('errorModal').style.display = 'flex';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('errorModal').style.display = 'flex';
                });
            });
        });

        function closeSuccessModal() {
            document.getElementById('successModal').style.display = 'none';
            window.location.href = 'admin_manage_acc.php';
        }

        function closeErrorModal() {
            document.getElementById('errorModal').style.display = 'none';
        }
    </script>
</body>
</html>

