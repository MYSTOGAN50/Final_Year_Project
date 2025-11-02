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

// Handle profile update
if (isset($_POST['update_profile'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $contact = $_POST['contact'];
    $address = $_POST['address'];
    
    // Handle profile picture upload
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $filename = $_FILES['profile_pic']['name'];
        $filetype = pathinfo($filename, PATHINFO_EXTENSION);
        
        if (in_array(strtolower($filetype), $allowed)) {
            $temp_name = $_FILES['profile_pic']['tmp_name'];
            $new_filename = "profile_" . $user_data['id'] . "." . $filetype;
            move_uploaded_file($temp_name, "uploads/" . $new_filename);
            
            // Update profile picture in database
            $update_pic = "UPDATE users SET profile_pic = ? WHERE email = ?";
            $stmt = $conn->prepare($update_pic);
            $stmt->bind_param('ss', $new_filename, $user_email);
            $stmt->execute();
        }
    }
    
    // Update other profile information
    $update_sql = "UPDATE users SET fullname = ?, email = ?, phone = ?, address = ? WHERE email = ?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param('sssss', $name, $email, $contact, $address, $user_email);
    
    if ($stmt->execute()) {
        $_SESSION['success_msg'] = "Profile updated successfully!";
        header("Location: exp.php");
        exit();
    } else {
        $_SESSION['error_msg'] = "Error updating profile!";
    }
}

// Handle password change
if (isset($_POST['change_password'])) {
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Verify old password
    if (password_verify($old_password, $user_data['password'])) {
        if ($new_password === $confirm_password) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $update_pwd = "UPDATE users SET password = ? WHERE email = ?";
            $stmt = $conn->prepare($update_pwd);
            $stmt->bind_param('ss', $hashed_password, $user_email);
            
            if ($stmt->execute()) {
                $_SESSION['success_msg'] = "Password changed successfully!";
                header("Location: exp.php");
                exit();
            } else {
                $_SESSION['error_msg'] = "Error changing password!";
            }
        } else {
            $_SESSION['error_msg'] = "New passwords do not match!";
        }
    } else {
        $_SESSION['error_msg'] = "Current password is incorrect!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Management - iBanking</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <style>
        /* [Previous CSS styles from transaction_history2.php remain unchanged] */
        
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

         /* Additional styles for profile page */
        .profile-container {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
            margin-top: 20px;
        }

        .profile-sidebar {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
        }

        .profile-picture {
            width: 150px;
            height: 150px;
            margin: 0 auto 20px;
            border-radius: 50%;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
        }

        .profile-picture img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-picture i {
            font-size: 80px;
            color: #dee2e6;
        }

        .profile-info {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }

        .profile-info h2 {
            margin: 10px 0 5px;
            color: var(--primary-color);
        }

        .profile-info p {
            color: #6c757d;
            margin: 0;
        }

        .profile-details {
            font-size: 0.9em;
        }

        .profile-details .row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding: 5px 0;
        }

        .profile-details .label {
            color: #6c757d;
        }

        .profile-main {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
        }

        .profile-tabs {
            margin-bottom: 20px;
            border-bottom: 1px solid #dee2e6;
        }

        .tab-button {
            padding: 8px 16px;
            border: none;
            background: none;
            color: #6c757d;
            cursor: pointer;
            border-radius: 4px 4px 0 0;
            margin-bottom: -1px;
        }

        .tab-button.active {
            background: #0d6efd;
            color: white;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #333;
            font-weight: normal;
        }

        .form-control {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            background-color: #fff;
        }

        .form-control[readonly] {
            background-color: #e9ecef;
        }

        .btn-update {
            background: #28a745;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
        }

        .btn-browse {
            background: #e9ecef;
            border: 1px solid #ced4da;
            padding: 8px 16px;
            border-radius: 0 4px 4px 0;
            color: #495057;
        }

        .file-input-group {
            display: flex;
        }

        .file-input-group .form-control {
            border-radius: 4px 0 0 4px;
        }

        .alert {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 4px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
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
            <a href="exp.php" class="nav-link active">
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
                <h2><?php echo htmlspecialchars($user_data['fullname']); ?> Profile</h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb bg-transparent p-0 mb-0">
                        <li class="breadcrumb-item"><a href="client_dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="#">Manage</a></li>
                        <li class="breadcrumb-item active"><?php echo htmlspecialchars($user_data['fullname']); ?></li>
                    </ol>
                </nav>
            </div>
        </div>

        <?php if (isset($_SESSION['success_msg'])): ?>
            <div class="alert alert-success">
                <?php 
                echo $_SESSION['success_msg'];
                unset($_SESSION['success_msg']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_msg'])): ?>
            <div class="alert alert-danger">
                <?php 
                echo $_SESSION['error_msg'];
                unset($_SESSION['error_msg']);
                ?>
            </div>
        <?php endif; ?>

        <div class="profile-container">
            <div class="profile-sidebar">
                <div class="profile-picture">
                    <i class="fas fa-user-circle" style="font-size: 100px; color: #1e2a4a;"></i>
                </div>
                <div class="profile-info">
                    <h2><?php echo htmlspecialchars($user_data['fullname']); ?></h2>
                    <p>Client @iBanking</p>
                </div>
                <div class="profile-details">
                    <div class="row">
                        <span class="label">DOB:</span>
                        <span><?php echo htmlspecialchars($user_data['dob']); ?></span>
                    </div>
                    <div class="row">
                        <span class="label">Email:</span>
                        <span><?php echo htmlspecialchars($user_data['email']); ?></span>
                    </div>
                    <div class="row">
                        <span class="label">Phone:</span>
                        <span><?php echo htmlspecialchars($user_data['phone']); ?></span>
                    </div>
                    <div class="row">
                        <span class="label">Client ID:</span>
                        <span><?php echo htmlspecialchars($user_data['client_id']); ?></span>
                    </div>
                    <div class="row">
                        <span class="label">Address:</span>
                        <span><?php echo htmlspecialchars($user_data['address']); ?></span>
                    </div>
                </div>
            </div>

            <div class="profile-main">
                <div class="profile-tabs">
                    <button class="tab-button active" data-tab="update-profile">Update Profile</button>
                    <button class="tab-button" data-tab="change-password">Change Password</button>
                </div>

                <div id="update-profile" class="tab-content active">
                    <form action="" method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="name">Name</label>
                            <input type="text" id="name" name="name" class="form-control" 
                                value="<?php echo htmlspecialchars($user_data['fullname']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" class="form-control" 
                                value="<?php echo htmlspecialchars($user_data['email']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="contact">Contact</label>
                            <input type="tel" id="contact" name="contact" class="form-control" 
                                value="<?php echo htmlspecialchars($user_data['phone']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="national_id">Client ID </label>
                            <input type="text" id="national_id" class="form-control" 
                                value="<?php echo htmlspecialchars($user_data['client_id']); ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label for="address">Address</label>
                            <input type="text" id="address" name="address" class="form-control" 
                                value="<?php echo htmlspecialchars($user_data['address']); ?>" required>
                        </div>
                        <button type="submit" name="update_profile" class="btn-update">Update Account</button>
                    </form>
                </div>

                <div id="change-password" class="tab-content">
                    <form action="" method="POST">
                        <div class="form-group">
                            <label for="old_password">Old Password</label>
                            <input type="password" id="old_password" name="old_password" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                        </div>
                        <button type="submit" name="change_password" class="btn-update">Change Password</button>
                    </form>
                </div>
            </div>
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
            // Sidebar toggle
            const sidebar = document.querySelector('.sidebar');
            const sidebarToggle = document.getElementById('sidebar-toggle');

            sidebarToggle.addEventListener('click', function() {
                const isCollapsed = sidebar.getAttribute('data-collapsed') === 'true';
                sidebar.setAttribute('data-collapsed', !isCollapsed);
            });

            // Tab switching
            const tabButtons = document.querySelectorAll('.tab-button');
            const tabContents = document.querySelectorAll('.tab-content');

            tabButtons.forEach(button => {
                button.addEventListener('click', () => {
                    const tabId = button.getAttribute('data-tab');
                    
                    // Update active states
                    tabButtons.forEach(btn => btn.classList.remove('active'));
                    tabContents.forEach(content => content.classList.remove('active'));
                    
                    button.classList.add('active');
                    document.getElementById(tabId).classList.add('active');
                });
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