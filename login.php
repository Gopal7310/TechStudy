<?php

session_start();

require_once "config/database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    $stmt = $conn->prepare(
        "SELECT * FROM students
         WHERE email = ?
         AND status = 'active'"
    );

    $stmt->execute([$email]);

    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($student && password_verify($password, $student["password"])) {

        $_SESSION["student_id"] = $student["id"];
        $_SESSION["student_name"] = $student["name"];
        $_SESSION["student_email"] = $student["email"];

        header("Location: dashboard.php");
        exit;

    } else {

        $message = "Invalid email or password.";
    }
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Login - TechStudy 2g2gy2t</title>

<link rel="stylesheet"
      href="assets/css/style.css">

<style>

.login-container {

    min-height: 85vh;

    display: flex;

    align-items: center;

    justify-content: center;

}

.login-box {

    width: 400px;

    background: white;

    padding: 35px;

    border-radius: 15px;

    box-shadow:
        0 10px 35px rgba(0,0,0,0.1);

}

.login-box h2 {

    text-align: center;

    margin-bottom: 10px;

}

.login-box p {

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

    font-weight: bold;

}

.form-group input {

    width: 100%;

    padding: 12px;

    border: 1px solid #d1d5db;

    border-radius: 7px;

}

.login-submit {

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

    background: #fee2e2;

    color: #b91c1c;

    padding: 10px;

    border-radius: 7px;

    margin-bottom: 15px;

    text-align: center;

}

.register-link {

    text-align: center;

    margin-top: 20px;

}

.register-link a {

    color: #2563eb;

    font-weight: bold;

    text-decoration: none;

}

</style>

</head>

<body>


<nav class="navbar">

    <div class="logo">

        <span>Tech</span>Study

    </div>

    <div class="nav-buttons">

        <a href="index.php"
           class="login-btn">

            Home

        </a>

        <a href="register.php"
           class="register-btn">

            Register

        </a>

    </div>

</nav>


<div class="login-container">

<div class="login-box">

<h2>Student Login</h2>

<p>Login to your TechStudy account.</p>


<?php if ($message != ""): ?>

<div class="message">

<?= htmlspecialchars($message) ?>

</div>

<?php endif; ?>


<form method="POST">


<div class="form-group">

<label>Email</label>

<input
    type="email"
    name="email"
    placeholder="Enter email"
    required
>

</div>


<div class="form-group">

<label>Password</label>

<input
    type="password"
    name="password"
    placeholder="Enter password"
    required
>

</div>


<button
    type="submit"
    class="login-submit">

    Login

</button>


</form>


<div class="register-link">

Don't have an account?

<a href="register.php">
    Create Account
</a>

</div>

</div>

</div>

</body>

</html>