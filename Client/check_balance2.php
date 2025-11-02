<?php
session_start(); 
require_once '../Config/config.php'; 

// Check if user is logged in
if (!isset($_SESSION['logged_in'])) {
    header("Location: login.php");
    exit(); 
}

// Get logged in user's email from session
$user_email = $_SESSION['email'];

// Fetch user data
$sql = "SELECT * FROM users WHERE email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('s', $user_email);
$stmt->execute();
$result = $stmt->get_result();
$user_data = $result->fetch_assoc();

// Fetch account balance and transaction totals
$balance_sql = "SELECT 
    SUM(CASE WHEN type = 'deposit' THEN amount ELSE 0 END) as total_deposits,
    SUM(CASE WHEN type = 'withdrawal' THEN amount ELSE 0 END) as total_withdrawals,
    SUM(CASE WHEN type = 'transfer in' THEN amount ELSE 0 END) as total_transfers_in,
    SUM(CASE WHEN type = 'transfer out' THEN amount ELSE 0 END) as total_transfers_out,
    ba.account_number,
    ba.acc_type,
    at.rate
    FROM transactions t
    JOIN bank_accounts ba ON t.account_number = ba.account_number
    JOIN acc_types at ON ba.acc_type = at.name
    WHERE ba.client_email = ?
    GROUP BY ba.account_number";
$stmt = $conn->prepare($balance_sql);
$stmt->bind_param('s', $user_email);
$stmt->execute();
$balance_result = $stmt->get_result();
$balance_data = $balance_result->fetch_assoc();

// Calculate totals
$total_deposits = $balance_data['total_deposits'] ?? 0;
$total_withdrawals = $balance_data['total_withdrawals'] ?? 0;
$total_transfers_in = $balance_data['total_transfers_in'] ?? 0;
$total_transfers_out = $balance_data['total_transfers_out'] ?? 0;
$subtotal = $total_deposits + $total_transfers_in - $total_withdrawals - $total_transfers_out;
$interest_rate = $balance_data['interest_rate'] ?? 20;
$banking_interest = ($subtotal * $interest_rate) / 100;
$total_balance = $subtotal + $banking_interest;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Balance Statement - iBanking</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.10.22/css/dataTables.bootstrap4.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <style>
        /* Keeping all the original styles from transaction_history2.php */
        :root {
            --sidebar-width: 250px;
            --primary-color: #1e2a4a;
            --secondary-color: #f8f9fa;
            --transition-speed: 0.3s;
        }
        
        /* [Previous CSS styles from transaction_history2.php remain unchanged] */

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

        .transactions-table {
            background: white;
            border-radius: 8px;
            padding: 20px;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .view-all-btn {
            background: #17a2b8;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
        }

        .view-all-btn:hover {
            background: #138496;
        }

        /* Add these styles for the breadcrumb */
        .page-header {
            margin-bottom: 25px;
        }

        .breadcrumb {
            margin: 0;
            background: none;
            font-size: 16px;
        }

        .breadcrumb-item + .breadcrumb-item::before {
            color: #6c757d;
            font-size: 16px;
        }

        .breadcrumb-item a {
            color: #4e73df;
            text-decoration: none;
            font-size: 16px;
            transition: all 0.3s ease;
            padding: 2px 5px;
            border-radius: 4px;
        }

        .breadcrumb-item a:hover {
            color: #2e59d9;
            background-color: rgba(78, 115, 223, 0.1);
            transform: translateY(-1px);
        }

        .breadcrumb-item.active {
            color: #858796;
            font-size: 16px;
        }

        .main-footer {
            width: calc(100% - 40px);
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

        

        /* Ensure table and footer have same width */
        .datatable-wrapper, .main-footer {
            width: 100%;
            max-width: 100%;
            margin-left: 0;
            margin-right: 0;
        }
        
        /* Additional styles for balance statement */
        .balance-statement {
            background: white;
            border-radius: 8px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            position: relative; /* Added for print button positioning */
            padding-bottom: 80px; /* Added space for print button */
        }

        .statement-header {
            margin-bottom: 30px;
            border-bottom: 2px solid #eee;
            padding-bottom: 20px;
        }

        .statement-header h2 {
            color: var(--primary-color);
            margin-bottom: 10px;
        }

        .statement-date {
            color: #666;
            font-size: 0.9em;
        }

        .account-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        .account-holder, .account-details {
            padding: 20px;
            background: #C5C4C43B;
            border-radius: 8px;
        }

        .balance-table {
            width: 100%;
            margin-bottom: 30px;
            border-collapse: collapse;
        }

        .balance-table th,
        .balance-table td {
            padding: 12px;
            border: 1px solid #dee2e6;
        }

        .balance-table th {
            background: #E6E5E57B;
            font-weight: 600;
        }

        .balance-summary {
            margin-top: 30px;
            border-top: 2px solid #eee;
            padding-top: 20px;
        }

        .balance-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }

        .balance-label {
            font-weight: 500;
            color: #555;
        }

        .print-button {
            position: absolute;
            bottom: 20px;
            right: 20px;
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .print-button:hover {
            background: #283b6b;
        }

        @media print {
            body * {
                visibility: hidden;
            }
            .balance-statement,
            .balance-statement * {
                visibility: visible;
            }
            .balance-statement {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                box-shadow: none;
            }
            .print-button {
                display: none;
            }
            .main-header,
            .sidebar,
            .main-footer {
                display: none;
            }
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
            <a href="#" class="nav-link active">
                <i class="fas fa-th-large"></i>
                <span>Dashboard</span>
            </a>
            <a href="exp.php" class="nav-link">
                <i class="fas fa-user"></i>
                <span>Account</span>
            </a>
            <div class="nav-header">iBank Accounts</div>
            <div class="nav-item">
                <a href="#" class="nav-link" aria-expanded="false">
                    <i class="fas fa-wallet"></i>
                    <span>iBank Accounts</span>
                    <i class="fas fa-chevron-right submenu-icon"></i>
                </a>
                <div class="submenu">
                    <a href="open_bank_acc.php" class="nav-link">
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
    </header>

    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <h2>Account Balance Statement</h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb bg-transparent p-0 mb-0">
                        <li class="breadcrumb-item"><a href="client_dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="#">Finances</a></li>
                        <li class="breadcrumb-item"><a href="#">Balance Enquiries</a></li>
                        <li class="breadcrumb-item active"><?php echo htmlspecialchars($user_data['fullname']); ?> Accs</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="balance-statement">
            <div class="statement-header">
                <h2>iBanking Corporation Balance Enquiry</h2>
                <div class="statement-date">Date: <?php echo date('d/m/Y'); ?></div>
            </div>

            <div class="account-info">
                <div class="account-holder">
                    <h3>Account Holder</h3>
                    <div><?php echo htmlspecialchars($user_data['fullname']); ?></div>
                    <div><?php echo htmlspecialchars($user_data['client_id']); ?></div>
                    <div><?php echo htmlspecialchars($user_data['email']); ?></div>
                    <div>Phone: <?php echo htmlspecialchars($user_data['phone']); ?></div>
                    <div>Address: <?php echo htmlspecialchars($user_data['address']); ?></div>
                </div>

                <div class="account-details">
                    <h3>Account Details</h3>
                    <div><?php echo htmlspecialchars($user_data['fullname']); ?></div>
                    <div>Acc No: <?php echo htmlspecialchars($balance_data['account_number']); ?></div>
                    <div>Acc Type: <?php echo htmlspecialchars($balance_data['acc_type']); ?></div>
                    <div>Acc Rates: <?php echo htmlspecialchars($interest_rate); ?>%</div>
                </div>
            </div>

            <table class="balance-table">
            <thead>
                <tr>
                    <th>Deposits</th>
                    <th>Withdrawals</th>
                    <th>Transfer In</th>
                    <th>Transfer Out</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>$ <?php echo number_format($total_deposits, 2); ?></td>
                    <td>$ <?php echo number_format($total_withdrawals, 2); ?></td>
                    <td>$ <?php echo number_format($total_transfers_in, 2); ?></td>
                    <td>$ <?php echo number_format($total_transfers_out, 2); ?></td>
                    <td>$ <?php echo number_format($subtotal, 2); ?></td>
                </tr>
            </tbody>
        </table>

        <div>Balance Checked On: <?php echo date('d-M-Y'); ?></div>

        <div class="balance-summary">
            <div class="balance-row">
                <span class="balance-label">Funds In:</span>
                <span>$ <?php echo number_format($total_deposits + $total_transfers_in, 2); ?></span>
            </div>
            <div class="balance-row">
                <span class="balance-label">Funds Out:</span>
                <span>$ <?php echo number_format($total_withdrawals + $total_transfers_out, 2); ?></span>
            </div>
            <div class="balance-row">
                <span class="balance-label">Sub Total:</span>
                <span>$ <?php echo number_format($subtotal, 2); ?></span>
            </div>
            <div class="balance-row">
                <span class="balance-label">Banking Interest:</span>
                <span>$ <?php echo number_format($banking_interest, 2); ?></span>
            </div>
            <div class="balance-row">
                <span class="balance-label">Total Balance:</span>
                <span>$ <?php echo number_format($total_balance, 2); ?></span>
            </div>
        </div>

        <button onclick="window.print()" class="print-button">
            <i class="fas fa-print"></i> Print Statement
        </button>
    </div>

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
        });
    </script>
</body>
</html>