<?php

session_start();

require_once "config/database.php";

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit;
}

$student_id = $_SESSION['student_id'];

$message = "";
$error = "";


/* =========================
   UPDATE PROFILE
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST['update_profile'])) {

    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if ($name === "") {

        $error = "Name is required.";

    } else {

        $stmt = $conn->prepare("
            UPDATE students
            SET name = ?, phone = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $name,
            $phone,
            $student_id
        ]);

        $_SESSION['student_name'] = $name;

        $message = "Profile updated successfully.";
    }
}


/* =========================
   CHANGE PASSWORD
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST['change_password'])) {

    $current_password =
        $_POST['current_password'] ?? '';

    $new_password =
        $_POST['new_password'] ?? '';

    $confirm_password =
        $_POST['confirm_password'] ?? '';


    $stmt = $conn->prepare("
        SELECT password
        FROM students
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([$student_id]);

    $studentPassword = $stmt->fetchColumn();


    if (!password_verify(
        $current_password,
        $studentPassword
    )) {

        $error = "Current password is incorrect.";

    } elseif (strlen($new_password) < 6) {

        $error =
            "New password must contain at least 6 characters.";

    } elseif ($new_password !== $confirm_password) {

        $error =
            "New password and confirm password do not match.";

    } else {

        $hashedPassword =
            password_hash(
                $new_password,
                PASSWORD_DEFAULT
            );

        $stmt = $conn->prepare("
            UPDATE students
            SET password = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $hashedPassword,
            $student_id
        ]);

        $message =
            "Password changed successfully.";
    }
}


/* =========================
   GET STUDENT
========================= */

$stmt = $conn->prepare("
    SELECT
        id,
        name,
        email,
        phone,
        profile_image,
        status,
        created_at
    FROM students
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$student_id]);

$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    session_destroy();

    header("Location: login.php");

    exit;
}


/* =========================
   COURSE COUNT
========================= */

$stmt = $conn->prepare("
    SELECT COUNT(*)
    FROM enrollments
    WHERE student_id = ?
      AND payment_status = 'paid'
");

$stmt->execute([$student_id]);

$totalCourses = (int)$stmt->fetchColumn();


/* =========================
   CERTIFICATE COUNT
========================= */

$stmt = $conn->prepare("
    SELECT COUNT(*)
    FROM certificates
    WHERE student_id = ?
");

$stmt->execute([$student_id]);

$totalCertificates = (int)$stmt->fetchColumn();

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>
My Profile - TechStudy
</title>

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">

<style>

body {

    background:#f5f7fb;

    font-family:Arial,sans-serif;
}


/* NAVBAR */

.navbar {

    background:#111827;
}

.navbar-brand {

    color:white !important;

    font-size:25px;

    font-weight:bold;
}

.nav-link {

    color:#d1d5db !important;
}


/* PROFILE CARD */

.profile-card {

    background:white;

    border-radius:20px;

    padding:35px;

    box-shadow:
        0 8px 30px
        rgba(0,0,0,0.08);
}


/* PROFILE IMAGE */

.profile-image {

    width:120px;

    height:120px;

    border-radius:50%;

    background:
        linear-gradient(
            135deg,
            #2563eb,
            #7c3aed
        );

    color:white;

    display:flex;

    align-items:center;

    justify-content:center;

    font-size:45px;

    font-weight:bold;

    margin:auto;

}


/* STATS */

.stat-card {

    background:white;

    border-radius:15px;

    padding:25px;

    text-align:center;

    box-shadow:
        0 5px 20px
        rgba(0,0,0,0.06);
}

.stat-number {

    font-size:32px;

    font-weight:bold;

    color:#2563eb;
}


/* SECTION */

.section-card {

    background:white;

    border-radius:18px;

    padding:30px;

    box-shadow:
        0 5px 20px
        rgba(0,0,0,0.06);
}

</style>

</head>

<body>


<!-- NAVBAR -->

<nav class="navbar navbar-expand-lg">

<div class="container">

<a
href="dashboard.php"
class="navbar-brand">

🎓 TechStudy

</a>


<div>

<a
href="dashboard.php"
class="btn btn-light btn-sm">

Dashboard

</a>

<a
href="logout.php"
class="btn btn-danger btn-sm">

Logout

</a>

</div>

</div>

</nav>


<div class="container py-5">


<?php if ($message): ?>

<div class="alert alert-success">

✓ <?= htmlspecialchars($message) ?>

</div>

<?php endif; ?>


<?php if ($error): ?>

<div class="alert alert-danger">

❌ <?= htmlspecialchars($error) ?>

</div>

<?php endif; ?>


<!-- PROFILE -->

<div class="profile-card mb-4">

<div class="row align-items-center">


<div class="col-md-3 text-center">

<div class="profile-image">

<?= strtoupper(
    substr($student['name'], 0, 1)
) ?>

</div>

<h4 class="mt-3">

<?= htmlspecialchars(
    $student['name']
) ?>

</h4>

<span class="badge bg-success">

<?= htmlspecialchars(
    ucfirst($student['status'])
) ?>

</span>

</div>


<div class="col-md-9">

<h3>
👤 My Profile
</h3>

<hr>


<form method="POST">

<input
type="hidden"
name="update_profile"
value="1">


<div class="row">

<div class="col-md-6 mb-3">

<label class="form-label">
Full Name
</label>

<input
type="text"
name="name"
class="form-control"
value="<?= htmlspecialchars(
    $student['name']
) ?>"
required>

</div>


<div class="col-md-6 mb-3">

<label class="form-label">
Email
</label>

<input
type="email"
class="form-control"
value="<?= htmlspecialchars(
    $student['email']
) ?>"
readonly>

</div>


<div class="col-md-6 mb-3">

<label class="form-label">
Phone
</label>

<input
type="text"
name="phone"
class="form-control"
value="<?= htmlspecialchars(
    $student['phone'] ?? ''
) ?>">

</div>


<div class="col-md-6 mb-3">

<label class="form-label">
Joined
</label>

<input
type="text"
class="form-control"
value="<?= date(
    'd M Y',
    strtotime($student['created_at'])
) ?>"
readonly>

</div>

</div>


<button
type="submit"
class="btn btn-primary">

💾 Save Profile

</button>

</form>

</div>

</div>

</div>


<!-- STATS -->

<div class="row g-4 mb-4">


<div class="col-md-4">

<div class="stat-card">

<div>
📚
</div>

<div class="stat-number">

<?= $totalCourses ?>

</div>

<div>
My Courses
</div>

</div>

</div>


<div class="col-md-4">

<div class="stat-card">

<div>
🎓
</div>

<div class="stat-number">

<?= $totalCertificates ?>

</div>

<div>
Certificates
</div>

</div>

</div>


<div class="col-md-4">

<div class="stat-card">

<div>
✓
</div>

<div class="stat-number">

Active

</div>

<div>
Account Status
</div>

</div>

</div>


</div>


<!-- PASSWORD -->

<div class="section-card">

<h3>
🔐 Change Password
</h3>

<p class="text-muted">

Keep your TechStudy account secure.

</p>

<hr>


<form method="POST">

<input
type="hidden"
name="change_password"
value="1">


<div class="row">

<div class="col-md-4 mb-3">

<label class="form-label">

Current Password

</label>

<input
type="password"
name="current_password"
class="form-control"
required>

</div>


<div class="col-md-4 mb-3">

<label class="form-label">

New Password

</label>

<input
type="password"
name="new_password"
class="form-control"
minlength="6"
required>

</div>


<div class="col-md-4 mb-3">

<label class="form-label">

Confirm Password

</label>

<input
type="password"
name="confirm_password"
class="form-control"
minlength="6"
required>

</div>

</div>


<button
type="submit"
class="btn btn-warning">

🔑 Change Password

</button>

</form>

</div>


</div>


<footer class="text-center py-4 text-muted">

TechStudy | Learn • Practice • Grow

</footer>


</body>

</html>