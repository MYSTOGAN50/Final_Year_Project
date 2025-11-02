<?php
session_start(); 
require_once '../Config/config.php'; 

// Check if user is logged in as admin
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit(); 
}

// Handle account deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_account') {
    $account_number = $_POST['account_number'];
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Delete account
        $delete_sql = "DELETE FROM bank_accounts WHERE account_number = ?";
        $stmt = $conn->prepare($delete_sql);
        $stmt->bind_param('s', $account_number);
        $stmt->execute();
        
        if ($stmt->affected_rows > 0) {
            $conn->commit();
            echo json_encode(['status' => 'success', 'message' => 'Account closed successfully']);
        } else {
            throw new Exception('Account not found');
        }
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit();
}

// Fetch all bank accounts
$accounts_sql = "SELECT * FROM bank_accounts ORDER BY created_at DESC";
$stmt = $conn->prepare($accounts_sql);
$stmt->execute();
$accounts_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage iBanking Accounts - Admin View</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.10.22/css/dataTables.bootstrap4.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --sidebar-width: 250px;
            --primary-color: #1e2a4a;
            --secondary-color: #f8f9fa;
            --accent-color: #4e73df;
            --success-color: #16BB2FFF;
            --warning-color: #f6c23e;
            --danger-color: #e74a3b;
            --balance-color: #28a745;
            --transition-speed: 0.45s;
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

        .datatable-wrapper {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            margin-top: 20px;
        }

        .transaction-code {
            font-family: monospace;
            font-size: 14px;
            color: #6c757d;
        }

        .amount {
            font-family: monospace;
            font-weight: 600;
        }

        .dataTables_empty {
            padding: 50px !important;
            font-size: 16px;
            color: #6c757d;
        }

        .datatable-wrapper, .main-footer {
            width: 100%;
            max-width: 100%;
            margin-left: 0;
            margin-right: 0;
        }

        .btn-manage {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 0.875rem;
        }

        .btn-close {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 0.875rem;
        }

        .btn-manage:hover {
            background-color: #218838;
            color: white;
        }

        .btn-close:hover {
            background-color: #c82333;
            color: white;
        }

        .action-buttons {
            white-space: nowrap;
        }

        .rate-column {
            font-family: monospace;
            font-weight: 600;
        }

        /* Updated Modal Styles */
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

        .modal-buttons {
            display: flex;
            justify-content: center;
            gap: 10px;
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

        .btn-confirm {
            background: #28a745;
        }

        .btn-confirm:hover {
            background: #0C6F11FF;
            transform: translateY(-2px);
        }

        .btn-cancel {
            background: #dc3545;
        }

        .btn-cancel:hover {
            background: #c82333;
            transform: translateY(-2px);
        }

        .btn-ok {
            background: #4CAF50;
        }

        .btn-ok:hover {
            background: #0C6F11FF;
            transform: translateY(-2px);
        }

        /* Error modal specific styles */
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
                    <a href="#" class="nav-link active">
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
    <header class="main-header">
        <button id="sidebar-toggle" class="sidebar-toggle">
            <i class="fas fa-bars"></i>
        </button>
    </header>

    <div class="main-content">
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <h2>Manage iBanking Accounts</h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb bg-transparent p-0 mb-0">
                        <li class="breadcrumb-item"><a href="admin_dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="#">iBank Accounts</a></li>
                        <li class="breadcrumb-item active">Manage Accounts</li>
                    </ol>
                </nav>
            </div>
        </div>

        <p class="instruction-text">Select on any action options to manage your accounts</p>

        <div class="datatable-wrapper">
            <table id="accountsTable" class="table table-striped table-bordered">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Account No.</th>
                        <th>Rate</th>
                        <th>Acc. Type</th>
                        <th>Acc. Owner</th>
                        <th>Date Opened</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $counter = 1;
                    while ($account = $accounts_result->fetch_assoc()): 
                    ?>
                    <tr>
                        <td><?php echo $counter++; ?></td>
                        <td><?php echo htmlspecialchars($account['acc_name']); ?></td>
                        <td><?php echo htmlspecialchars($account['account_number']); ?></td>
                        <td class="rate-column"><?php echo htmlspecialchars($account['acc_rates']); ?>%</td>
                        <td><?php echo htmlspecialchars($account['acc_type']); ?></td>
                        <td><?php echo htmlspecialchars($account['client_name']); ?></td>
                        <td><?php echo date('d-M-Y', strtotime($account['created_at'])); ?></td>
                        <td class="action-buttons">
                            <button class="btn btn-manage" onclick="manageAccount('<?php echo $account['account_number']; ?>')">
                                <i class="fas fa-cog"></i> Manage
                            </button>
                            <button class="btn btn-close" onclick="closeAccount('<?php echo $account['account_number']; ?>')">
                                <i class="fas fa-times"></i> Close Account
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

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
    <script src="https://cdn.datatables.net/1.10.22/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.22/js/dataTables.bootstrap4.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            $('#accountsTable').DataTable({
                "pageLength": 10,
                "lengthMenu": [[10, 25, 50, -1], [10, 25, 50, "All"]],
                "order": [[ 0, "asc" ]],
                "columnDefs": [
                    { "orderable": false, "targets": 7 }
                ],
                "language": {
                    "search": "Search accounts:",
                    "lengthMenu": "Show _MENU_ entries",
                    "info": "Showing _START_ to _END_ of _TOTAL_ accounts",
                    "emptyTable": "No accounts available"
                },
                "responsive": true
            });

            const sidebar = document.querySelector('.sidebar');
            const sidebarToggle = document.getElementById('sidebar-toggle');

            sidebarToggle.addEventListener('click', function() {
                const isCollapsed = sidebar.getAttribute('data-collapsed') === 'true';
                sidebar.setAttribute('data-collapsed', !isCollapsed);
            });

            const submenuToggles = document.querySelectorAll('.nav-link[aria-expanded]');
            submenuToggles.forEach(toggle => {
                toggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    const isExpanded = this.getAttribute('aria-expanded') === 'true';
                    this.setAttribute('aria-expanded', !isExpanded);
                });
            });

            document.getElementById('confirmYes').addEventListener('click', function() {
                const formData = new FormData();
                formData.append('action', 'delete_account');
                formData.append('account_number', currentAccountNumber);

                fetch('admin_manage_acc.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    document.getElementById('confirmModal').style.display = 'none';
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

         let currentAccountNumber = null;

        function manageAccount(accountNumber) {
            window.location.href = `update_client_acc.php?account_number=${accountNumber}`;
        }

        function closeAccount(accountNumber) {
            currentAccountNumber = accountNumber;
            document.getElementById('confirmModal').style.display = 'flex';
        }

        function closeConfirmModal() {
            document.getElementById('confirmModal').style.display = 'none';
        }

        function closeSuccessModal() {
            document.getElementById('successModal').style.display = 'none';
            window.location.reload();
        }

        function closeErrorModal() {
            document.getElementById('errorModal').style.display = 'none';
        }
    </script>

     <!-- Updated Confirmation Modal -->
    <div id="confirmModal" class="modal-overlay" style="display: none;">
        <div class="modal-content">
            <img src="../Images/1.jpg" alt="Warning">
            <h3>Close Account</h3>
            <p>Are you sure you want to close this account? This action cannot be undone.</p>
            <div class="modal-buttons">
                <button class="modal-btn btn-confirm" id="confirmYes">Yes, Close it</button>
                <button class="modal-btn btn-cancel" onclick="closeConfirmModal()">Cancel</button>
            </div>
        </div>
    </div>

    <!-- Updated Success Modal -->
    <div id="successModal" class="modal-overlay" style="display: none;">
        <div class="modal-content">
            <img src="../Images/2.png" alt="Success">
            <h3>Success!</h3>
            <p>Account has been closed successfully.</p>
            <button class="modal-btn btn-ok" onclick="closeSuccessModal()">OK</button>
        </div>
    </div>

    <!-- New Error Modal -->
    <div id="errorModal" class="modal-overlay" style="display: none;">
        <div class="modal-content error">
            <img src="../Images/1.jpg" alt="Error">
            <h3>Error</h3>
            <p>An error occurred while closing the account. Please try again.</p>
            <button class="modal-btn btn-ok" onclick="closeErrorModal()">OK</button>
        </div>
    </div>
</body>
</html>