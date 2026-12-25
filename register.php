<?php
session_start();
require_once "config/database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    $password = $_POST["password"];

    if ($name === "" || $email === "" || $password === "") {
        $message = "Please fill all required fields.";
    } else {

        try {

            // Check existing email
            $check = $conn->prepare(
                "SELECT id FROM students WHERE email = ?"
            );

            $check->execute([$email]);

            if ($check->fetch()) {

                $message = "Email already registered.";

            } else {

                // Secure password
                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = $conn->prepare(
                    "INSERT INTO students
                    (name, email, phone, password)
                    VALUES (?, ?, ?, ?)"
                );

                $stmt->execute([
                    $name,
                    $email,
                    $phone,
                    $hashedPassword
                ]);

                $message = "Registration successful! You can login now.";

            }

        } catch (PDOException $e) {

            $message = "Registration failed.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Register - TechStudy</title>

    <link rel="stylesheet"
          href="assets/css/style.css">

    <style>

        .auth-container {
            min-height: 85vh;

            display: flex;
            align-items: center;
            justify-content: center;

            padding: 40px 20px;
        }

        .auth-box {
            width: 420px;

            background: white;

            padding: 35px;

            border-radius: 15px;

            box-shadow:
                0 10px 35px rgba(0,0,0,0.10);
        }

        .auth-box h2 {
            text-align: center;
            margin-bottom: 10px;
        }

        .auth-box > p {
            text-align: center;
            color: #64748b;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-weight: 600;
        }

        .form-group input {
            width: 100%;
            padding: 12px;

            border: 1px solid #d1d5db;
            border-radius: 7px;

            outline: none;
        }

        .form-group input:focus {
            border-color: #2563eb;
        }

        .auth-btn {
            width: 100%;
            padding: 13px;

            border: none;
            border-radius: 7px;

            background: #2563eb;
            color: white;

            font-size: 16px;
            font-weight: bold;

            cursor: pointer;
        }

        .message {
            padding: 10px;
            margin-bottom: 18px;

            background: #eff6ff;
            color: #1d4ed8;

            border-radius: 7px;

            text-align: center;
        }

        .auth-link {
            text-align: center;
            margin-top: 20px;
        }

        .auth-link a {
            color: #2563eb;
            text-decoration: none;
            font-weight: bold;
        }

    </style>

</head>

<body>

<nav class="navbar">

    <div class="logo">
        <span>Tech</span>Study
    </div>

    <div class="nav-buttons">

        <a href="index.php" class="login-btn">
            Home
        </a>

        <a href="login.php" class="register-btn">
            Login
        </a>

    </div>

</nav>


<div class="auth-container">

    <div class="auth-box">

        <h2>Create Account</h2>

        <p>Join TechStudy and start learning.</p>


        <?php if ($message != ""): ?>

            <div class="message">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>


        <form method="POST">

            <div class="form-group">

                <label>Name</label>

                <input
                    type="text"
                    name="name"
                    placeholder="Enter your name"
                    required
                >

            </div>


            <div class="form-group">

                <label>Email</label>

                <input
                    type="email"
                    name="email"
                    placeholder="Enter your email"
                    required
                >

            </div>


            <div class="form-group">

                <label>Phone</label>

                <input
                    type="text"
                    name="phone"
                    placeholder="Enter phone number"
                >

            </div>


            <div class="form-group">

                <label>Password</label>

                <input
                    type="password"
                    name="password"
                    placeholder="Create password"
                    required
                >

            </div>


            <button
                type="submit"
                class="auth-btn">

                Create Account

            </button>

        </form>


        <div class="auth-link">

            Already have an account?

            <a href="login.php">
                Login
            </a>

        </div>

    </div>

</div>

</body>
</html>