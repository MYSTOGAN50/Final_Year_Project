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

// Fetch bank accounts for the logged-in user
$accounts_sql = "SELECT 
    ba.*,
    u.fullname as client_name,
    u.phone as client_phone
    FROM bank_accounts ba
    JOIN users u ON ba.client_id = u.client_id
    WHERE ba.client_email = ?";
$stmt = $conn->prepare($accounts_sql);
$stmt->bind_param('s', $user_email);
$stmt->execute();
$accounts_result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Balance Enquiries - iBank</title>
    <!-- CSS Libraries -->
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.10.22/css/dataTables.bootstrap4.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <style>
        /* All the existing CSS styles remain the same */
        :root {
            --sidebar-width: 250px;
            --primary-color: #1e2a4a;
            --secondary-color: #f8f9fa;
            --accent-color: #4e73df;
            --success-color: #1cc88a;
            --warning-color: #f6c23e;
            --danger-color: #e74a3b;
            --balance-color: #28a745;
            --transition-speed: 0.45s;
        }

        body {
            background-color: #f8f9fc;
            font-family: 'Nunito', 'Segoe UI', sans-serif;
            margin: 0;
            min-height: 100vh;
            color: #5a5c69;
            overflow-x: hidden;
        }

        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--primary-color) 0%, #2a3f6f 100%);
            color: white;
            padding: 0;
            z-index: 1002;
            transition: all var(--transition-speed) ease;
            overflow-x: hidden;
            overflow-y: auto;
        }

        .sidebar.collapsed {
            width: 60px;
            transform: translateX(0);
        }

        .sidebar.collapsed .nav-link span,
        .sidebar.collapsed .nav-header,
        .sidebar.collapsed .brand img {
            display: none;
        }

        .sidebar.collapsed .nav-link {
            justify-content: center;
            padding: 12px 0;
            margin: 4px 8px;
        }

        .sidebar.collapsed .nav-link i {
            margin-right: 0;
            font-size: 1.3rem;
        }

        .sidebar::-webkit-scrollbar {
            width: 16px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 8px;
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 8px;
            border: 2px solid transparent;
            background-clip: padding-box;
        }

        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.5);
            border: 2px solid transparent;
            background-clip: padding-box;
        }

        .sidebar .brand {
            padding: 20px 0;
            text-align: center;
            background: rgba(0,0,0,0.1);
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }

        .sidebar .brand img {
            height: 30px;
            margin-bottom: 8px;
        }

        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 28px;
            margin: 4px 20px;
            border-radius: 5px;
            transition: all var(--transition-speed) ease;
            display: flex;
            align-items: center;
            text-decoration: none;
            white-space: nowrap;
        }

        .sidebar .nav-link:hover {
            background: rgba(255,255,255,0.1);
            color: white;
            transform: translateX(5px);
        }

        .sidebar .nav-link.active {
            background: var(--accent-color);
            color: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }

        .sidebar .nav-link i {
            width: 20px;
            margin-right: 10px;
            font-size: 1.1rem;
        }

        .sidebar .nav-header {
            color: rgba(255,255,255,0.4);
            padding: 20px 24px 10px;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Main Content Styles */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 25px;
            transition: margin-left var(--transition-speed) ease;
            position: relative;
            top: 60px;
            min-height: calc(100vh - 60px);
        }

        .main-content.expanded {
            margin-left: 0;
        }

        /* Header Styles */
        .main-header {
            position: fixed;
            top: 0;
            right: 0;
            left: var(--sidebar-width);
            height: 60px;
            background: white;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 24px;
            z-index: 1001;
            transition: left var(--transition-speed) ease;
        }

        .main-header.expanded {
            left: 0;
        }

        /* Sidebar Toggle Button */
        .sidebar-toggle {
            background: none;
            border: none;
            color: #555;
            font-size: 1.1rem;
            cursor: pointer;
            padding: 6px;
            border-radius: 4px;
            transition: all 0.3s ease;
        }

        .sidebar-toggle:hover {
            background: rgba(0,0,0,0.05);
            color: var(--primary-color);
        }

        /* Stats Cards */
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .stat-card .icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .stat-card .info h4 {
            margin: 0;
            font-size: 0.9rem;
            color: #4e73df;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-card .info h3 {
            margin: 5px 0 0;
            font-size: 1.5rem;
            font-weight: 600;
            color: #5a5c69;
        }

        /* Table Styles */
        .datatable-wrapper {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            margin-top: 20px;
        }

                .balance-btn {
                    background: var(--balance-color);
                    color: white;
                    border: none;
                    padding: 8px 16px;
                    border-radius: 4px;
                    cursor: pointer;
                    display: inline-flex;
                    align-items: center;
                    transition: all 0.3s ease;
                    text-decoration: none;
                }
        
                .balance-btn:hover {
                    background: #218838;
                    transform: translateY(-1px);
                    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
                    color: white;
                    text-decoration: none;
                }
        
                .balance-btn i {
                    margin-right: 8px;
                }

        /* Responsive Styles */
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }
            .main-header {
                left: 0;
            }
            .stats-cards {
                grid-template-columns: 1fr;
            }
        }

        /* Adjust main content margin when sidebar is collapsed */
        .sidebar.collapsed + .main-content {
            margin-left: 70px;
        }

        /* Adjust header position when sidebar is collapsed */
        .sidebar.collapsed ~ .main-header {
            left: 70px;
        }

        /* Mobile adjustments */
        @media (max-width: 768px) {
            .sidebar.collapsed {
                transform: translateX(-100%);
            }
            
            .sidebar.collapsed + .main-content,
            .sidebar.collapsed ~ .main-header {
                margin-left: 0;
                left: 0;
            }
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

        /* Updated Footer styles to match table width */
        .main-footer {
            padding: 25px 30px;
            color: #858796;
            font-size: 16px;
            border-top: 1px solid #e3e6f0;
            background-color: #fff;
            box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.05);
            border-radius: 8px;
            margin-top: 40px;
            width: 100%; /* Match parent width */
            margin-bottom: 20px;
            position: relative;
        }

        /* Container adjustments */
        .main-content {
            display: flex;
            flex-direction: column;
            min-height: calc(100vh - 60px);
            padding: 25px;
        }

        /* Ensure table and footer have same width */
        .datatable-wrapper, .main-footer {
            width: 100%;
            max-width: 100%;
            margin-left: 0;
            margin-right: 0;
        }

        .footer-left {
            display: flex;
            align-items: center;
            gap: 5px;
            font-weight: 500;
        }

        .footer-right {
            color: #858796;
            font-weight: 500;
        }

        .main-footer .fa-heart {
            margin: 0 5px;
            font-size: 14px;
            color: #e74a3b;
        }

        /* Updated sidebar toggle (hamburger) button styles */
        .sidebar-toggle {
            background: none;
            border: none;
            color: #555;
            font-size: 1.1rem;
            cursor: pointer;
            padding: 6px;
            border-radius: 4px;
            transition: all 0.3s ease;
        }

        /* Updated sidebar icon styles */
        .sidebar .nav-link i {
            width: 16px;
            margin-right: 10px;
            font-size: 1.2rem;
        }

        /* Adjust collapsed sidebar icon size */
        .sidebar.collapsed .nav-link i {
            font-size: 1.2rem;
            margin-right: 0;
        }

        /* Adjust sidebar brand/logo size if needed */
        .sidebar .brand img {
            height: 35px;
            margin-bottom: 0px;
        }

        /* Dropdown styles */
        .nav-link.has-dropdown {
            position: relative;
        }

        .dropdown-icon {
            position: absolute;
            right: 15px;
            transition: transform 0.3s ease;
        }

        .nav-link.has-dropdown[aria-expanded="true"] .dropdown-icon {
            transform: rotate(90deg);
        }

        .submenu {
            padding-left: 20px;
            background: rgba(0, 0, 0, 0.1);
            transition: all var(--transition-speed) cubic-bezier(0.4, 0, 0.2, 1);
        }

        .submenu .nav-link.sub-item {
            padding-left: 35px;
            font-size: 0.9em;
        }

        /* Collapsed state adjustments */
        .sidebar.collapsed .submenu {
            padding-left: 0;
        }

        .sidebar.collapsed .dropdown-icon {
            display: none;
        }

        .sidebar.collapsed .submenu .nav-link.sub-item {
            padding-left: 0;
            justify-content: center;
        }

        /* Update transition speed and timing function */
        :root {
            --transition-speed: 0.25s;
        }

        /* Dropdown styles */
        .submenu {
            padding-left: 20px;
            background: rgba(0, 0, 0, 0.1);
            transition: all var(--transition-speed) cubic-bezier(0.4, 0, 0.2, 1);
        }

        .nav-link.has-dropdown[aria-expanded="true"] .dropdown-icon {
            transform: rotate(90deg);
            transition: transform var(--transition-speed) cubic-bezier(0.4, 0, 0.2, 1);
        }
    </style>
</head>
<body>
<!-- Sidebar -->
    <div class="sidebar collapsed">
        <div class="brand">
            <img src="path/to/logo.png" alt="Logo">
        </div>
        <nav>
            <div class="nav-header">Main</div>
            <a href="client_dashboard.php" class="nav-link">
                <i class="fas fa-th-large"></i>
                <span>Dashboard</span>
            </a>
            <a href="#" class="nav-link">
                <i class="fas fa-user"></i>
                <span>Account</span>
            </a>
            
            <div class="nav-header">iBank Accounts</div>
            <a href="#" class="nav-link has-dropdown" data-toggle="collapse" data-target="#ibankDropdown">
                <i class="fas fa-wallet"></i>
                <span>iBank Accounts</span>
                <i class="fas fa-chevron-right dropdown-icon"></i>
            </a>
            <div class="collapse submenu" id="ibankDropdown">
                <a href="open_bank_acc.php" class="nav-link sub-item">
                    <i class="fas fa-folder-open"></i>
                    <span>Open iBank Acc</span>
                </a>
                <a href="manage_bank_acc.php" class="nav-link sub-item">
                    <i class="fas fa-folder"></i>
                    <span>My iBank Accounts</span>
                </a>
            </div>

            <div class="nav-header">Finances</div>
            <a href="#" class="nav-link has-dropdown" data-toggle="collapse" data-target="#financesDropdown">
                <i class="fas fa-money-bill-wave"></i>
                <span>Finances</span>
                <i class="fas fa-chevron-right dropdown-icon"></i>
            </a>
            <div class="collapse submenu" id="financesDropdown">
                <a href="deposit2.php" class="nav-link sub-item">
                    <i class="fas fa-money-bill-wave"></i>
                    <span>Deposits</span>
                </a>
                <a href="withdraw2.php" class="nav-link sub-item">
                    <i class="fas fa-money-bill-wave"></i>
                    <span>Withdrawals</span>
                </a>
                <a href="transfer2.php" class="nav-link sub-item">
                    <i class="fas fa-exchange-alt"></i>
                    <span>Transfers</span>
                </a>
                <a href="balance_enquiry.php" class="nav-link sub-item">
                    <i class="fas fa-balance-scale"></i>
                    <span>Balance Enquiries</span>
                </a>
            </div>

            <div class="nav-header">Advanced Modules</div>
            <a href="transaction_history2.php" class="nav-link">
                <i class="fas fa-history"></i>
                <span>Transactions History</span>
            </a>
            <a href="#" class="nav-link has-dropdown" data-toggle="collapse" data-target="#ReportDropdown">
                <i class="fas fa-chart-line"></i>
                <span>Financial Reports</span>
                <i class="fas fa-chevron-right dropdown-icon"></i>
            </a>
            <div class="collapse submenu" id="ReportDropdown">
                <a href="deposit_report.php" class="nav-link sub-item">
                    <i class="fas fa-money-bill-wave"></i>
                    <span>Deposits</span>
                </a>
                <a href="withdraw_report.php" class="nav-link sub-item">
                    <i class="fas fa-money-bill-wave"></i>
                    <span>Withdrawals</span>
                </a>
                <a href="transfer_report.php" class="nav-link sub-item">
                    <i class="fas fa-exchange-alt"></i>
                    <span>Transfers</span>
                </a>
            </div>
            <a href="logout.php" class="nav-link">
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
        <!-- <div class="header-right">
            <div class="notifications">
                <i class="fas fa-bell"></i>
            </div>
        </div> -->
    </header>

    <!-- Main Content -->
    <div class="main-content">
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <h2>Balance Enquiries</h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb bg-transparent p-0 mb-0">
                        <li class="breadcrumb-item"><a href="client_dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="#">iBank Finances</a></li>
                        <li class="breadcrumb-item active">Balance Enquiries</li>
                    </ol>
                </nav>
            </div>
        </div>

        <p class="instruction-text">Select on any account to check balance</p>

        <!-- Table -->
        <div class="datatable-wrapper">
            <table id="balanceTable" class="table table-striped table-bordered">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Account No.</th>
                        <th>Rate</th>
                        <th>Acc. Type</th>
                        <th>Acc. Owner</th>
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
                        <td><?php echo htmlspecialchars($account['acc_rates']); ?>%</td>
                        <td><?php echo htmlspecialchars($account['acc_type']); ?></td>
                        <td><?php echo htmlspecialchars($account['client_name']); ?></td>
                        <td>
                            <a href="check_balance2.php?account=<?php echo htmlspecialchars($account['account_number']); ?>" 
                               class="balance-btn">
                                <i class="fas fa-eye"></i> Check Balance
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <footer class="main-footer">
            <div class="d-flex justify-content-between align-items-center">
                <div class="footer-left">
                    © 2020-2024 - Crafted with <i class="fas fa-heart text-danger"></i> by iBanking Beta
                </div>
                <div class="footer-right">
                    Version 2.0.0
                </div>
            </div>
        </footer>
    </div>

    <!-- Required Scripts -->
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.22/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.22/js/dataTables.bootstrap4.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        $(document).ready(function() {
            // Initialize DataTable
            $('#balanceTable').DataTable({
                "pageLength": 10,
                "lengthMenu": [[10, 25, 50, -1], [10, 25, 50, "All"]],
                "order": [[ 0, "asc" ]],
                "columnDefs": [
                    { "orderable": false, "targets": 6 }
                ],
                "language": {
                    "search": "Search accounts:",
                    "lengthMenu": "Show _MENU_ accounts per page",
                    "info": "Showing _START_ to _END_ of _TOTAL_ accounts",
                    "emptyTable": "No accounts available"
                },
                "responsive": true
            });

            // Sidebar Toggle functionality
            const sidebar = document.querySelector('.sidebar');
            const mainContent = document.querySelector('.main-content');
            const mainHeader = document.querySelector('.main-header');
            const sidebarToggle = document.getElementById('sidebar-toggle');

            // Set initial state
            mainContent.style.marginLeft = '70px';
            mainHeader.style.left = '70px';

            sidebarToggle.addEventListener('click', function(e) {
                e.preventDefault();
                sidebar.classList.toggle('collapsed');
                
                if (sidebar.classList.contains('collapsed')) {
                    mainContent.style.marginLeft = '70px';
                    mainHeader.style.left = '70px';
                } else {
                    mainContent.style.marginLeft = 'var(--sidebar-width)';
                    mainHeader.style.left = 'var(--sidebar-width)';
                }
            });

            // Handle window resize
            window.addEventListener('resize', function() {
                if (window.innerWidth <= 768) {
                    mainContent.style.marginLeft = '0';
                    mainHeader.style.left = '0';
                } else {
                    if (sidebar.classList.contains('collapsed')) {
                        mainContent.style.marginLeft = '70px';
                        mainHeader.style.left = '70px';
                    } else {
                        mainContent.style.marginLeft = 'var(--sidebar-width)';
                        mainHeader.style.left = 'var(--sidebar-width)';
                    }
                }
            });

            // Dropdown functionality
            $('.nav-link.has-dropdown').on('click', function(e) {
                e.preventDefault();
                $(this).toggleClass('active');
                
                const dropdownIcon = $(this).find('.dropdown-icon');
                if ($(this).hasClass('active')) {
                    dropdownIcon.css('transform', 'rotate(90deg)');
                } else {
                    dropdownIcon.css('transform', 'rotate(0deg)');
                }
                
                const submenu = $($(this).data('target'));
                submenu.slideToggle(150);
            });

            // Handle collapsed state for sidebar
            $('#sidebar-toggle').on('click', function() {
                $('.submenu').slideUp();
                $('.nav-link.has-dropdown').removeClass('active');
                $('.dropdown-icon').css('transform', 'rotate(0deg)');
            });
        });
    </script>
</body>
</html>