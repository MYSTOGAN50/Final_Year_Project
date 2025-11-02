<?php
session_start();
require_once '../Config/config.php'; 

// Check if user is logged in
if (!isset($_SESSION['logged_in'])) {
    header("Location: login.php");
    exit(); 
}

// Get account number from URL
$account_number = isset($_GET['account']) ? $_GET['account'] : '';

// Get logged in user's email from session
$user_email = $_SESSION['email'];

// Fetch account details
$sql = "SELECT 
    ba.*,
    u.fullname,
    u.client_id,
    u.phone
    FROM bank_accounts ba
    JOIN users u ON ba.client_id = u.client_id
    WHERE ba.account_number = ? AND ba.client_email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('ss', $account_number, $user_email);
$stmt->execute();
$result = $stmt->get_result();
$account_data = $result->fetch_assoc();

if (!$account_data) {
    header("Location: transfers.php");
    exit();
}

// Fetch all other account numbers except current one
$other_accounts_sql = "SELECT account_number, acc_name, client_name 
                      FROM bank_accounts 
                      WHERE account_number != ?";
$other_accounts_stmt = $conn->prepare($other_accounts_sql);
$other_accounts_stmt->bind_param('s', $account_number);
$other_accounts_stmt->execute();
$other_accounts_result = $other_accounts_stmt->get_result();
$other_accounts = $other_accounts_result->fetch_all(MYSQLI_ASSOC);

// Generate unique transaction code
function generateTransactionCode($length = 20) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $code;
}

$transaction_code = generateTransactionCode();

// Handle AJAX request for account details
if(isset($_GET['get_account_details'])) {
    $selected_account = $_GET['account_number'];
    $current_account = $_GET['current_account'];
    
    $sql = "SELECT ba.account_number, ba.acc_name, u.fullname as client_name 
            FROM bank_accounts ba
            JOIN users u ON ba.client_id = u.client_id 
            WHERE ba.account_number = ? AND ba.account_number != ?";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ss', $selected_account, $current_account);
    $stmt->execute();
    $result = $stmt->get_result();
    $account_details = $result->fetch_assoc();
    
    header('Content-Type: application/json');
    echo json_encode($account_details);
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = $_POST['amount'];
    $tr_code = $_POST['tr_code'];
    $receiving_account = $_POST['receiving_account'];
    
    $conn->begin_transaction();
    
    try {
        // Check sufficient balance
        if ($account_data['acc_amount'] < $amount) {
            throw new Exception('insufficient_balance');
        }

        // Get receiver's details
        $receiver_sql = "SELECT fullname FROM bank_accounts ba 
                        JOIN users u ON ba.client_id = u.client_id 
                        WHERE ba.account_number = ?";
        $receiver_stmt = $conn->prepare($receiver_sql);
        $receiver_stmt->bind_param('s', $receiving_account);
        $receiver_stmt->execute();
        $receiver_result = $receiver_stmt->get_result();
        $receiver_data = $receiver_result->fetch_assoc();

        // Deduct from sender's account
        $deduct_sql = "UPDATE bank_accounts 
                      SET acc_amount = acc_amount - ? 
                      WHERE account_number = ?";
        $deduct_stmt = $conn->prepare($deduct_sql);
        $deduct_stmt->bind_param('ds', $amount, $account_data['account_number']);
        $deduct_stmt->execute();

        // Add to receiver's account
        $add_sql = "UPDATE bank_accounts 
                   SET acc_amount = acc_amount + ? 
                   WHERE account_number = ?";
        $add_stmt = $conn->prepare($add_sql);
        $add_stmt->bind_param('ds', $amount, $receiving_account);
        $add_stmt->execute();

        // Record sender's transaction (Transfer Out)
        $trans_sql = "INSERT INTO transactions (
            fullname, tr_code, amount, type, account_number, recipient_acc_no, recipient_name, transaction_date
        ) VALUES (?, ?, ?, 'Transfer Out', ?, ?, ?, NOW())";
        
        $trans_stmt = $conn->prepare($trans_sql);
        $trans_stmt->bind_param('ssdsss', 
            $account_data['fullname'],
            $tr_code, 
            $amount,
            $account_data['account_number'],
            $receiving_account,
            $receiver_data['fullname']
        );
        $trans_stmt->execute();

        // Record receiver's transaction (Transfer In)
        $receiver_trans_sql = "INSERT INTO transactions (
            fullname, tr_code, amount, type, account_number, recipient_acc_no, recipient_name, transaction_date
        ) VALUES (?, ?, ?, 'Transfer In', ?, ?, ?, NOW())";
        
        $receiver_trans_stmt = $conn->prepare($receiver_trans_sql);
        $receiver_trans_stmt->bind_param('ssdsss', 
            $receiver_data['fullname'],
            $tr_code, 
            $amount,
            $receiving_account,
            $account_data['account_number'],
            $account_data['fullname']
        );
        $receiver_trans_stmt->execute();
        
        $conn->commit();
        echo json_encode(['status' => 'success']);
        exit();
        
    } catch (Exception $e) {
        $conn->rollback();
        if ($e->getMessage() === 'insufficient_balance') {
            echo json_encode(['status' => 'error', 'type' => 'insufficient_balance']);
        } else {
            echo json_encode(['status' => 'error', 'type' => 'general', 'message' => $e->getMessage()]);
        }
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfer Money - iBank</title>
    <!-- CSS Libraries -->
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.10.22/css/dataTables.bootstrap4.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <style>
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

        .main-footer {
            width: calc(100% - 1px);
            height: 40px;
            background: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
            margin-top: 50px;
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

        
        /* Add only the new styles needed for the deposit form */
        .fill-fields-banner {
            background: #6f42c1;
            color: white;
            padding: 15px 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-section {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            margin-bottom: 20px;
        }

        .form-section label {
            font-weight: bold;
            color: #0D0E0DFF;  /* Makes only labels bold */
        }

        .transfer-btn {
            background: #690BB5FF;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .transfer-btn:hover {
            background: #3C169BFF;
            transform: translateY(-1px);
        }

        /* Modal styles */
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

        .success-modal {
            background: white;
            padding: 40px;
            border-radius: 15px;
            text-align: center;
            max-width: 400px;
            width: 90%;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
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

        .success-modal .ok-button {
            background: #4CAF50;
            color: white;
            border: none;
            padding: 12px 40px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .success-modal .ok-button:hover {
            background: #45a049;
            transform: translateY(-2px);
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
            <a href="#" class="nav-link">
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
            <a href="#" class="nav-link">
                <i class="fas fa-file-alt"></i>
                <span>Financial Reports</span>
            </a>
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
                <h2>Transfer Money</h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb bg-transparent p-0 mb-0">
                        <li class="breadcrumb-item"><a href="client_dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="#">iBank Finances</a></li>
                        <li class="breadcrumb-item"><a href="transfers.php">Transfers</a></li>
                        <li class="breadcrumb-item active"><?php echo htmlspecialchars($account_data['fullname']); ?></li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="fill-fields-banner">
            <i class="fas fa-info-circle"></i>
            <span>Fill All Fields</span>
        </div>

        <div class="form-section">
            <form id="transferForm" method="POST">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label>Client Name</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($account_data['fullname']); ?>" disabled>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label>Client ID</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($account_data['client_id']); ?>" disabled>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label>Client Phone Number</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($account_data['phone']); ?>" disabled>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label>Account Name</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($account_data['acc_name']); ?>" disabled>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label>Account Number</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($account_data['account_number']); ?>" disabled>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label>Account Type </label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($account_data['acc_type']); ?>" disabled>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label>Transaction Code</label>
                        <input type="text" class="form-control" name="tr_code" value="<?php echo $transaction_code; ?>" readonly>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>Amount Transfered($)</label>
                        <input type="number" class="form-control" name="amount" required min="0.01" step="0.01">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label>Receiving Account Number</label>
                        <select class="form-control" name="receiving_account" id="receiving_account" required>
                            <option value="">Select Receiving Account</option>
                            <?php foreach($other_accounts as $account): ?>
                                <option value="<?php echo htmlspecialchars($account['account_number']); ?>">
                                    <?php echo htmlspecialchars($account['account_number']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label>Receiving Account Name</label>
                        <input type="text" class="form-control" id="receiving_acc_name" readonly>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label>Receiving Account Holder</label>
                        <input type="text" class="form-control" id="receiving_acc_holder" readonly>
                    </div>
                </div>

                <button type="submit" class="transfer-btn">
                    Transfer Funds
                </button>
            </form>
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

    <!-- Success Modal -->
    <div class="modal-overlay" id="successModal">
        <div class="success-modal">           
            <img src="Images/2.png" alt="Success" style="width: 100px; height: 100px;">
            <h3>Success</h3>
            <p>Money Transferred Successfully</p>
            <button class="ok-button" onclick="closeSuccessModal()">OK</button>
        </div>
    </div>

    <!-- Error Modal -->
    <div class="modal-overlay" id="errorModal">
        <div class="success-modal error">
            <img src="../Images/1.png" alt="Error" style="width: 100px; height: 100px;">
            <h3>Error</h3>
            <p>An error occurred while processing your transfer.<br>Please try again.</p>
            <button class="ok-button" onclick="closeErrorModal()">OK</button>
        </div>
    </div>

    <!-- Insufficient Balance Modal -->
    <div class="modal-overlay" id="insufficientBalanceModal">
        <div class="success-modal error">
            <img src="../Images/1.jpg" alt="Error" style="width: 100px; height: 100px;">
            <h3>Insufficient Balance</h3>
            <p>You don't have enough funds to complete this transfer.</p>
            <button class="ok-button" onclick="closeInsufficientBalanceModal()">OK</button>
        </div>
    </div>

    <!-- Required Scripts -->
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    

    <script>
        document.addEventListener('DOMContentLoaded', function() {
    // Sidebar toggle functionality remains the same
    const sidebar = document.querySelector('.sidebar');
    const sidebarToggle = document.getElementById('sidebar-toggle');

    sidebarToggle.addEventListener('click', function() {
        const isCollapsed = sidebar.getAttribute('data-collapsed') === 'true';
        sidebar.setAttribute('data-collapsed', !isCollapsed);
    });

    // Submenu Toggle remains the same
    const submenuToggles = document.querySelectorAll('.nav-link[aria-expanded]');
    submenuToggles.forEach(toggle => {
        toggle.addEventListener('click', function(e) {
            e.preventDefault();
            const isExpanded = this.getAttribute('aria-expanded') === 'true';
            this.setAttribute('aria-expanded', !isExpanded);
        });
    });

    // Fixed account details fetch
    $('#receiving_account').on('change', function() {
        const selectedAccount = $(this).val();
        const currentAccount = '<?php echo $account_number; ?>';
        
        if(selectedAccount) {
            $.ajax({
                url: window.location.href,
                type: 'GET',
                data: {
                    get_account_details: true,
                    account_number: selectedAccount,
                    current_account: currentAccount
                },
                success: function(response) {
                    const data = typeof response === 'string' ? JSON.parse(response) : response;
                    if(data) {
                        $('#receiving_acc_name').val(data.acc_name || '');
                        $('#receiving_acc_holder').val(data.client_name || '');
                    }
                },
                error: function() {
                    $('#receiving_acc_name').val('');
                    $('#receiving_acc_holder').val('');
                    console.error('Failed to fetch account details');
                }
            });
        } else {
            $('#receiving_acc_name').val('');
            $('#receiving_acc_holder').val('');
        }
    });

    // Fixed form submission
    $('#transferForm').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: window.location.href,
            type: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                const data = typeof response === 'string' ? JSON.parse(response) : response;
                
                if (data.status === 'success') {
                    document.getElementById('successModal').style.display = 'flex';
                    setTimeout(() => {
                        window.location.href = 'transfer2.php';
                    }, 2000);
                } else if (data.type === 'insufficient_balance') {
                    document.getElementById('insufficientBalanceModal').style.display = 'flex';
                } else {
                    document.getElementById('errorModal').style.display = 'flex';
                }
            },
            error: function() {
                document.getElementById('errorModal').style.display = 'flex';
            }
        });
    });

    // Modal functions remain the same
    window.closeErrorModal = function() {
        document.getElementById('errorModal').style.display = 'none';
    }

    window.closeSuccessModal = function() {
        document.getElementById('successModal').style.display = 'none';
        window.location.href = 'transfer2.php';
    }

    window.closeInsufficientBalanceModal = function() {
        document.getElementById('insufficientBalanceModal').style.display = 'none';
    }

    // Add event listener to the OK button
    document.querySelector('#insufficientBalanceModal .ok-button').addEventListener('click', closeInsufficientBalanceModal);

    // Hide modals on page load
    window.onload = function() {
        document.getElementById('errorModal').style.display = 'none';
        document.getElementById('successModal').style.display = 'none';
        document.getElementById('insufficientBalanceModal').style.display = 'none';
    };
});
    
    </script>
</body>
</html>

