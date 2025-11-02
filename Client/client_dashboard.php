<?php
session_start();
require_once '../Config/config.php'; 

// Check if user is logged in
if (!isset($_SESSION['logged_in'])) {
    header("Location: login.php");
    exit(); 
}

// Fetch user's bank accounts and transactions

// Calculate totals from transactions table
$sql_totals = "SELECT 
    SUM(CASE WHEN type = 'Deposit' THEN amount ELSE 0 END) as deposits_total,
    SUM(CASE WHEN type = 'Withdrawal' THEN amount ELSE 0 END) as withdrawals_total,
    SUM(CASE WHEN type = 'Transfer In' THEN amount ELSE 0 END) as transfers_in_total,
    SUM(CASE WHEN type = 'Transfer Out' THEN amount ELSE 0 END) as transfers_out_total,
    SUM(CASE 
        WHEN type = 'Deposit' THEN amount
        WHEN type = 'Transfer In' THEN amount 
        WHEN type = 'Transfer Out' THEN -amount
        WHEN type = 'Withdrawal' THEN -amount
        ELSE 0 
    END) as wallet_balance
    FROM banking_management.transactions t
    JOIN banking_management.bank_accounts b 
    ON t.account_number = b.account_number
    WHERE b.client_email = ?";

$stmt = $conn->prepare($sql_totals);
$stmt->bind_param('s', $_SESSION['email']);
$stmt->execute();
$result = $stmt->get_result();
$totals = $result->fetch_assoc();

$deposits_total = $totals['deposits_total'] ?? 0;
$withdrawals_total = $totals['withdrawals_total'] ?? 0;
$transfers_in_total = $totals['transfers_in_total'] ?? 0;
$transfers_out_total = $totals['transfers_out_total'] ?? 0;
$wallet_balance = $totals['wallet_balance'] ?? 0;

// Fetch recent transactions
$sql_transactions = "SELECT 
    t.transaction_id as code,
    t.account_number as account,
    t.type,
    t.amount,
    t.fullname as owner,
    t.transaction_date as timestamp,
    t.recipient_name as receiver,
    t.tr_code
    FROM banking_management.transactions t
    JOIN banking_management.bank_accounts b 
    ON t.account_number = b.account_number
    WHERE b.client_email = ?
    ORDER BY t.transaction_date DESC 
    LIMIT 5";

$stmt = $conn->prepare($sql_transactions);
$stmt->bind_param('s', $_SESSION['email']);
$stmt->execute();
$result = $stmt->get_result();
$recent_transactions = [];
while($row = $result->fetch_assoc()) {
    $recent_transactions[] = $row;
}

// Fetch account type distribution for pie chart
$sql_acc_types = "SELECT 
    acc_type,
    COUNT(*) as count
    FROM banking_management.bank_accounts
    WHERE client_email = ?
    GROUP BY acc_type";

$stmt = $conn->prepare($sql_acc_types);
$stmt->bind_param('s', $_SESSION['email']);
$stmt->execute();
$result = $stmt->get_result();

$acc_type_labels = [];
$acc_type_data = [];
while($row = $result->fetch_assoc()) {
    $acc_type_labels[] = $row['acc_type'];
    $acc_type_data[] = (int)$row['count'];
}

$conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Dashboard</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --sidebar-width: 250px;
            --primary-color: #1e2a4a;
            --secondary-color: #f8f9fa;
            --transition-speed: 0.3s;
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
            grid-template-columns: repeat(5, 1fr);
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
        .wallet-icon { background-color: #6f42c1; }
        .transfers-in-icon { background-color: #28a745; }
        .transfers-out-icon { background-color: #ffc107; }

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

        .charts-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .chart-container {
            position: relative;
            height: 300px;
        }

        .totals-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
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
        <div class="header-right">
            
        </div>
    </header>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Dashboard Cards -->
        <div class="dashboard-cards">
            <div class="dashboard-card">
                <div class="card-icon deposits-icon text-white">
                    <i class="fas fa-arrow-down"></i>
                </div>
                <div>
                    <div>Deposits</div>
                    <h3>$<?php echo number_format($deposits_total, 2); ?></h3>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-icon withdrawals-icon text-white">
                    <i class="fas fa-arrow-up"></i>
                </div>
                <div>
                    <div>Withdrawals</div>
                    <h3>$<?php echo number_format($withdrawals_total, 2); ?></h3>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-icon transfers-in-icon text-white">
                    <i class="fas fa-sign-in-alt"></i>
                </div>
                <div>
                    <div>Transfer In</div>
                    <h3>$<?php echo number_format($transfers_in_total, 2); ?></h3>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-icon transfers-out-icon text-white">
                    <i class="fas fa-sign-out-alt"></i>
                </div>
                <div>
                    <div>Transfer Out</div>
                    <h3>$<?php echo number_format($transfers_out_total, 2); ?></h3>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-icon wallet-icon text-white">
                    <i class="fas fa-wallet"></i>
                </div>
                <div>
                    <div>Wallet Balance</div>
                    <h3>$<?php echo number_format($wallet_balance, 2); ?></h3>
                </div>
            </div>
        </div>

        <!-- Analytics Section -->
        <div class="analytics-section">
            <div class="analytics-header">
                <h5>Advanced Analytics</h5>
            </div>
            <div class="charts-container">
                <div class="chart-container">
                    <canvas id="accountTypesChart"></canvas>
                </div>
                <div class="chart-container">
                    <canvas id="transactionsChart"></canvas>
                </div>
            </div>
            <div class="totals-row">
                <div>TOTAL DEPOSITS: $<?php echo number_format($deposits_total, 2); ?></div>
                <div>TOTAL WITHDRAWALS: $<?php echo number_format($withdrawals_total, 2); ?></div>
                <div>TOTAL TRANSFERS: $<?php echo number_format($transfers_in_total + $transfers_out_total, 2); ?></div>
                <div>TOTAL MONEY IN ACCOUNT: $<?php echo number_format($wallet_balance, 2); ?></div>
            </div>
        </div>

        <!-- Transactions Table -->
        <div class="transactions-table">
            <div class="table-header">
                <h5>Latest Transactions</h5>
                <a href= "transaction_history2.php"><button class="view-all-btn">View All</button></a>
            </div>
            <table class="table">
                <thead>
                    <tr>
                        <th>Transaction Code</th>
                        <th>Account No.</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Receiver</th>
                        <th>Timestamp</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_transactions as $transaction): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($transaction['tr_code'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($transaction['account']); ?></td>
                        <td><?php echo htmlspecialchars($transaction['type']); ?></td>
                        <td>$<?php echo number_format($transaction['amount'], 2); ?></td>
                        <td><?php echo htmlspecialchars($transaction['receiver'] ?? 'N/A'); ?></td>
                        <td><?php echo date('Y-m-d H:i:s', strtotime($transaction['timestamp'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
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

            // Initialize Account Types Chart
            const accountTypesChart = new Chart(
                document.getElementById('accountTypesChart'),
                {
                    type: 'pie',
                    data: {
                        labels: <?php echo json_encode($acc_type_labels); ?>,
                        datasets: [{
                            data: <?php echo json_encode($acc_type_data); ?>,
                            backgroundColor: ['#36a2eb', '#ff6384', '#4bc0c0', '#ff9f40', '#9966ff']
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            title: {
                                display: true,
                                text: 'Accounts Per Acc Types'
                            }
                        }
                    }
                }
            );

            // Initialize Transactions Chart
            const transactionsChart = new Chart(
                document.getElementById('transactionsChart'),
                {
                    type: 'pie',
                    data: {
                        labels: ['Withdrawals', 'Deposits', 'Transfer In', 'Transfer Out'],
                        datasets: [{
                            data: [
                                <?php echo $withdrawals_total; ?>,
                                <?php echo $deposits_total; ?>,
                                <?php echo $transfers_in_total; ?>,
                                <?php echo $transfers_out_total; ?>
                            ],
                            backgroundColor: ['#ff6384', '#36a2eb', '#28a745', '#ffc107']
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            title: {
                                display: true,
                                text: 'Transactions'
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        let label = context.label || '';
                                        if (label) {
                                            label += ': ';
                                        }
                                        if (context.parsed !== null) {
                                            label += new Intl.NumberFormat('en-US', {
                                                style: 'currency',
                                                currency: 'USD'
                                            }).format(context.parsed);
                                        }
                                        return label;
                                    }
                                }
                            }
                        }
                    }
                }
            );
        });
    </script>
</body>
</html>