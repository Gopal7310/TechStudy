<?php

session_start();

require_once "../config/database.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === "" || $password === "") {

        $error = "Please enter email and password.";

    } else {

        $stmt = $conn->prepare("
            SELECT
                id,
                name,
                email,
                password
            FROM admins
            WHERE email = ?
            LIMIT 1
        ");

        $stmt->execute([$email]);

        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            $admin &&
            password_verify(
                $password,
                $admin['password']
            )
        ) {

            session_regenerate_id(true);

            $_SESSION['admin_id'] =
                $admin['id'];

            $_SESSION['admin_name'] =
                $admin['name'];

            $_SESSION['admin_email'] =
                $admin['email'];

            header("Location: dashboard.php");
            exit;

        } else {

            $error = "Invalid email or password.";
        }
    }
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
name="viewport"
content="width=device-width, initial-scale=1.0"
>

<title>
Admin Login - TechStudy
</title>

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet"
>

<style>

body {

    min-height: 100vh;

    display: flex;

    align-items: center;

    justify-content: center;

    background:
        linear-gradient(
            135deg,
            #0d6efd,
            #6610f2
        );

}

.login-card {

    width: 100%;

    max-width: 430px;

    background: white;

    padding: 35px;

    border-radius: 20px;

    box-shadow:
        0 15px 50px rgba(0,0,0,.2);

}

.logo {

    font-size: 30px;

    font-weight: 800;

    color: #0d6efd;

}

</style>

</head>

<body>


<div class="login-card">


<div class="text-center mb-4">

<div class="logo">
🎓 TechStudy
</div>

<h4 class="fw-bold mt-2">
Admin Login
</h4>

<p class="text-muted">
Manage your online learning platform
</p>

</div>


<?php if ($error): ?>

<div class="alert alert-danger">

<?= htmlspecialchars($error) ?>

</div>

<?php endif; ?>


<form method="POST">


<div class="mb-3">

<label class="form-label">
Email
</label>

<input
type="email"
name="email"
class="form-control"
placeholder="admin@techstudy.com"
required
>

</div>


<div class="mb-3">

<label class="form-label">
Password
</label>

<input
type="password"
name="password"
class="form-control"
placeholder="Enter password"
required
>

</div>


<button
type="submit"
class="btn btn-primary w-100"
>

Login to Admin Panel

</button>


</form>


<div class="text-center mt-4">

<a href="../index.php"
class="text-decoration-none">

← Back to TechStudy

</a>

</div>


</div>


</body>

</html>