<?php
session_start();
require_once '../Config/config.php'; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $gender = trim($_POST['gender']);
    $phone = trim($_POST['phone']);
    $dob = trim($_POST['dob']);
    $address = trim($_POST['address']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    // Calculate age
    $birthDate = new DateTime($dob);
    $today = new DateTime();
    $age = $today->diff($birthDate)->y;

    if (empty($fullname) || empty($email) || empty($gender) || empty($phone) || 
        empty($dob) || empty($address) || empty($password) || empty($confirm_password)) {
        $error_message = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format.";
    } elseif (!preg_match("/^[0-9]{10}$/", $phone)) {
        $error_message = "Phone number must be exactly 10 digits.";
    } elseif ($age < 18) {
        $error_message = "You must be at least 18 years old to register.";
    } elseif (strlen($password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    } elseif ($password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } else {
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);

        // Check if email exists
        $checkSql = "SELECT * FROM users WHERE email = ?";
        $stmt = $conn->prepare($checkSql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error_message = "Error: Email already exists.";
        } else {
            // Generate a unique client_id
            do {
                $random_numbers = str_pad(mt_rand(0, 9999), 4, '0', STR_PAD_LEFT);
                $client_id = "iBank-CLIENT-" . $random_numbers;
                
                // Check if this client_id already exists
                $checkClientId = "SELECT client_id FROM users WHERE client_id = ?";
                $stmt = $conn->prepare($checkClientId);
                $stmt->bind_param("s", $client_id);
                $stmt->execute();
                $clientResult = $stmt->get_result();
            } while ($clientResult->num_rows > 0);

            $sql = "INSERT INTO users (fullname, email, gender, phone, dob, address, password, client_id, age) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssssssi", $fullname, $email, $gender, $phone, $dob, 
                            $address, $passwordHash, $client_id, $age);

            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Registration successful! Your Client ID is: " . $client_id;
                header("Location: register.php");
                exit();
            } else {
                $error_message = "Error: " . $conn->error;
            }
        }
        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Modern Banking</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(135deg, #1a73e8, #4285f4);
            margin: 0;
            padding: 20px;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 500px;
        }

        h2 {
            color: #1a73e8;
            text-align: center;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #666;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            box-sizing: border-box;
        }

        input:focus, select:focus, textarea:focus {
            border-color: #1a73e8;
            outline: none;
        }

        .icon {
            position: absolute;
            right: 12px;
            top: 38px;
            color: #666;
        }

        input[type="submit"] {
            background: #1a73e8;
            color: white;
            border: none;
            padding: 12px;
            cursor: pointer;
            font-weight: 500;
            margin-top: 10px;
        }

        input[type="submit"]:hover {
            background: #1557b0;
        }

        .error, .success {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }

        .error {
            background: #fde7e9;
            color: #d93025;
        }

        .success {
            background: #e6f4ea;
            color: #0f9d58;
        }

        .back-button {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #1a73e8;
            text-decoration: none;
        }

        @media (max-width: 768px) {
            .container {
                padding: 20px;
                margin: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Create Your Account</h2>
        <?php
        if (!empty($error_message)) {
            echo "<div class='error'>$error_message</div>";
        }
        if (!empty($success_message)) {
            echo "<div class='success'>$success_message</div>";
        }
        ?>
        <form method="post" action="register.php">
            <div class="form-group">
                <label for="fullname">Full Name</label>
                <input type="text" id="fullname" name="fullname" required>
                <i class="fas fa-user icon"></i>
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required>
                <i class="fas fa-envelope icon"></i>
            </div>

            <div class="form-group">
                <label for="gender">Gender</label>
                <select id="gender" name="gender" required>
                    <option value="">Select gender</option>
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                    <option value="other">Other</option>
                </select>
                <i class="fas fa-venus-mars icon"></i>
            </div>

            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" required>
                <i class="fas fa-phone icon"></i>
            </div>

            <div class="form-group">
                <label for="dob">Date of Birth</label>
                <input type="text" id="dob" name="dob" required>
                <i class="fas fa-calendar icon"></i>
            </div>

            <div class="form-group">
                <label for="address">Address</label>
                <textarea id="address" name="address" required rows="3"></textarea>
                <i class="fas fa-home icon"></i>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
                <i class="fas fa-lock icon"></i>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
                <i class="fas fa-lock icon"></i>
            </div>

            <input type="submit" value="Register">
        </form>
        <a href="home.php" class="back-button">Back to Home</a>
    </div>

    <script>
        flatpickr("#dob", {
            dateFormat: "Y-m-d",
            maxDate: new Date().fp_incr(-6570) // 18 years ago
        });
    </script>
</body>
</html>

<?php
ob_end_flush();
?>