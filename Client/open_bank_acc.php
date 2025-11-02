<?php
session_start();
require_once '../Config/config.php'; 

// Clear any existing messages on page load
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    unset($_SESSION['error']);
    unset($_SESSION['success']);
}

// Check if user is logged in
if (!isset($_SESSION['logged_in'])) {
    header("Location: login.php");
    exit(); 
}

// Get logged in user's email from session
$user_email = $_SESSION['email']; // Assuming you store email in session

// Fetch user data from database
$sql = "SELECT * FROM users WHERE email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('s', $user_email);
$stmt->execute();
$result = $stmt->get_result();
$user_data = $result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $account_type = $_POST['account_type'];
    $account_name = $_POST['account_name'];
    
    // Check if user already has this type of account
    $check_acc_type_sql = "SELECT * FROM bank_accounts WHERE client_id = ? AND acc_type = ?";
    $check_stmt = $conn->prepare($check_acc_type_sql);
    $check_stmt->bind_param('ss', $user_data['client_id'], $account_type);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $_SESSION['error'] = true;
        echo json_encode(['status' => 'error']);
        exit();
    }
    
    // Get account rate from acc_types table
    $rate_sql = "SELECT rate FROM acc_types WHERE name = ?";
    $rate_stmt = $conn->prepare($rate_sql);
    $rate_stmt->bind_param('s', $account_type);
    $rate_stmt->execute();
    $rate_result = $rate_stmt->get_result();
    $rate_data = $rate_result->fetch_assoc();
    $account_rates = $rate_data['rate'];
    
    // Generate unique account number
    do {
        $account_number = mt_rand(100000000, 999999999); // Generate 9-digit number
        
        // Check if this account number already exists
        $check_sql = "SELECT account_number FROM bank_accounts WHERE account_number = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param('s', $account_number);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
    } while ($check_result->num_rows > 0);
    
    // Insert into bank_accounts table
    $sql = "INSERT INTO bank_accounts (
        acc_name, 
        account_number, 
        acc_type, 
        acc_rates, 
        acc_amount, 
        client_id, 
        client_name, 
        client_phone, 
        client_email,
        client_adr,
        created_at
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

    $initial_amount = '0.00';
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ssssssssss', 
        $account_name,
        $account_number,
        $account_type,
        $account_rates,
        $initial_amount,
        $user_data['client_id'],
        $user_data['fullname'],
        $user_data['phone'],
        $user_data['email'],
        $user_data['address']
    );
    
    if ($stmt->execute()) {
        $_SESSION['success'] = true;
        echo json_encode(['status' => 'success']);
        exit();
    } else {
        $error = "Error creating account. Please try again.";
    }
}

// Fetch account types from database
$sql = "SELECT * FROM acc_types";
$result = $conn->query($sql);
$account_types = [];
while ($row = $result->fetch_assoc()) {
    $account_types[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Open iBank Account</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <style>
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
    
        /* Additional styles for the form */
        .form-section {
            background: white;
            border-radius: 8px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .form-section h5 {
            color: #1e2a4a;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f4f6f9;
        }

        .form-row {
            margin-bottom: 20px;
        }

        .form-control {
            background-color: #f8f9fa;
            border: 1px solid #C5C6C7FF;
            padding: 10px;
            height: auto;
        }

        .form-control:disabled {
            background-color: #e9ecef;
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

        .breadcrumb {
            padding: 0;
            margin-bottom: 20px;
        }

        .breadcrumb-item a {
            color: #6c757d;
            text-decoration: none;
        }

        .breadcrumb-item.active {
            color: #1e2a4a;
        }

        .form-group label {
            font-weight: 500;
            color: #1e2a4a;
            margin-bottom: 8px;
        }

        /* Copy all remaining styles from client_dashboard.php */

        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(0, 0, 0, 0.5);
            z-index: 9999;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .success-modal {
            position: relative;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            background: white;
            padding: 40px;
            border-radius: 15px;
            text-align: center;
            max-width: 400px;
            width: 90%;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            animation: modalSlideIn 0.3s ease-out;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translate(-50%, -60%);
            }
            to {
                opacity: 1;
                transform: translate(-50%, -50%);
            }
        }

        .success-modal h3 {
            margin: 20px 0 10px;
            color: #2c3e50;
            font-size: 24px;
        }

        .success-modal p {
            color: #666;
            margin-bottom: 25px;
            font-size: 16px;
        }

        .success-modal .ok-button {
            background: #4CAF50;
            color: white;
            border: none;
            padding: 12px 40px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s ease;
            text-transform: uppercase;
            font-weight: 500;
            letter-spacing: 0.5px;
        }

        .success-modal .ok-button:hover {
            background: #45a049;
            transform: translateY(-2px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        }

        /* Error modal specific styles */
        .success-modal.error {
            border-top: 4px solid #dc3545;
        }

        .success-modal.error .ok-button {
            background: #dc3545;
        }

        .success-modal.error .ok-button:hover {
            background: #c82333;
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
            <a href="client_dashboard.php" class="nav-link">
                <i class="fas fa-th-large"></i>
                <span>Dashboard</span>
            </a>
            <a href="exp.php" class="nav-link">
                <i class="fas fa-user"></i>
                <span>Account</span>
            </a>
            <div class="nav-header">iBank Accounts</div>
            <div class="nav-item">
                <a href="#" class="nav-link active" aria-expanded="false">
                    <i class="fas fa-wallet"></i>
                    <span>iBank Accounts</span>
                    <i class="fas fa-chevron-right submenu-icon"></i>
                </a>
                <div class="submenu">
                    <a href="open_bank_acc.php" class="nav-link active">
                        <span>Open iBank Acc</span>
                    </a>
                    <a href="manage_bank_acc.php" class="nav-link">
                        <span>My iBank Accounts</span>
                    </a>
                </div>
            </div>
            <div class="nav-header">Finances</div>
            <div class="nav-item">
                <a href="#" class="nav-link" aria-expanded="false">
                    <i class="fas fa-money-bill-wave"></i>
                    <span>Finances</span>
                    <i class="fas fa-chevron-right submenu-icon"></i>
                </a>
                <div class="submenu">
                    <a href="deposit2.php" class="nav-link">
                        <span>Deposits</span>
                    </a>
                    <a href="withdraw2.php" class="nav-link">
                        <span>Withdrawals</span>
                    </a>
                    <a href="transfer2.php" class="nav-link">
                        <span>Transfers</span>
                    </a>
                    <a href="balance_enquiry.php" class="nav-link">
                        <span>Balance Enquiries</span>
                    </a>
                </div>
            </div>
            <div class="nav-header">Advanced Modules</div>
            <a href="transaction_history2.php" class="nav-link">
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
                    <a href="deposit_report.php" class="nav-link">
                        <span>Deposits</span>
                    </a>
                    <a href="withdraw_report.php" class="nav-link">
                        <span>Withdrawals</span>
                    </a>
                    <a href="transfer_report.php" class="nav-link">
                        <span>Transfers</span>
                    </a>
                    
                </div>
            </div>
            
            <a href="logout.php" class="nav-link logout">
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
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb bg-transparent">
                <li class="breadcrumb-item"><a href="client_dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="#">iBanking Accounts</a></li>
                <li class="breadcrumb-item"><a href="#">Open</a></li>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($user_data['fullname']); ?></li>
            </ol>
        </nav>

        <!-- Fill All Fields Banner -->
        <div class="fill-fields-banner">
            <i class="fas fa-info-circle"></i>
            <span>Fill All Fields</span>
        </div>

        <!-- Account Opening Form -->
        <form method="POST" class="form-section">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Client Name</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user_data['fullname']); ?>" disabled>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Client Number</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user_data['client_id']); ?>" disabled>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Client Phone Number</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user_data['phone']); ?>" disabled>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Client Email</label>
                        <input type="email" class="form-control" value="<?php echo htmlspecialchars($user_data['email']); ?>" disabled>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>iBank Account Type</label>
                        <select class="form-control" name="account_type" required>
                            <option value="">Select Any iBank Account types</option>
                            <?php foreach ($account_types as $type): ?>
                            <option value="<?php echo htmlspecialchars($type['name']); ?>" 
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
                        <input type="text" class="form-control" id="account_rate" readonly>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Account Name</label>
                        <input type="text" class="form-control" name="account_name" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Account Number</label>
                        <input type="text" class="form-control" value="903756184" readonly>
                    </div>
                </div>
            </div>

            <div class="text-center mt-4">
                <button type="submit" class="submit-btn">Open iBanking Account</button>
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

            // Account Type Rates
            const accountTypeSelect = document.querySelector('select[name="account_type"]');
            const accountRateInput = document.getElementById('account_rate');

            accountTypeSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                const rate = selectedOption.getAttribute('data-rate');
                accountRateInput.value = rate ? rate + '%' : '';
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

            // Handle form submission
            const form = document.querySelector('form');
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                
                fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'error') {
                        document.getElementById('errorModal').style.display = 'block';
                    } else if (data.status === 'success') {
                        document.getElementById('successModal').style.display = 'block';
                    }
                });
            });
        });

        function closeErrorModal() {
            document.getElementById('errorModal').style.display = 'none';
        }

        function closeSuccessModal() {
            document.getElementById('successModal').style.display = 'none';
            window.location.href = 'client_dashboard.php';
        }

        // Hide modals on page load
        window.onload = function() {
            document.getElementById('errorModal').style.display = 'none';
            document.getElementById('successModal').style.display = 'none';
        };
    </script>

    <!-- Error Modal -->
    <div class="modal-overlay" id="errorModal" style="display: none;">
        <div class="success-modal error">
            <img src="../Images/1.jpg" alt="Error" style="width: 100px; height: 100px;">
            <h3>Error</h3>
            <p>You already have this type of account.<br>Please choose a different account type.</p>
            <button class="ok-button" onclick="closeErrorModal()">OK</button>
        </div>
    </div>

    <!-- Success Modal -->
    <div class="modal-overlay" id="successModal" style="display: none;">
        <div class="success-modal">           
            <img src="../Images/2.png" alt="Success" style="width: 100px; height: 100px;">
            <h3>Success</h3>
            <p>iBank Account Opened Successfully</p>
            <button class="ok-button" onclick="closeSuccessModal()">OK</button>
        </div>
    </div>
</body>
</html>

