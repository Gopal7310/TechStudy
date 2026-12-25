<?php
require_once "config/database.php";

$certificate = null;
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $certificate_id = trim($_POST["certificate_id"] ?? "");

    if ($certificate_id === "") {

        $error = "Please enter Certificate ID.";

    } else {

        $stmt = $conn->prepare("
            SELECT
                ce.certificate_id,
                ce.issued_at,
                s.name AS student_name,
                c.title AS course_title
            FROM certificates ce
            INNER JOIN students s
                ON ce.student_id = s.id
            INNER JOIN courses c
                ON ce.course_id = c.id
            WHERE ce.certificate_id = ?
            LIMIT 1
        ");

        $stmt->execute([$certificate_id]);

        $certificate = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$certificate) {
            $error = "Invalid Certificate ID.";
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

<title>Verify Certificate - TechStudy</title>

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">

<style>

body {
    background:linear-gradient(
        135deg,
        #eef2ff,
        #f8fafc
    );

    min-height:100vh;

    font-family:Arial,sans-serif;
}

.navbar {
    background:#111827;
}

.navbar-brand {
    color:white !important;
    font-size:25px;
    font-weight:bold;
}

.verify-container {
    max-width:700px;
    margin:80px auto;
}

.verify-card {
    background:white;
    padding:40px;
    border-radius:20px;

    box-shadow:
        0 15px 40px
        rgba(0,0,0,0.10);
}

.title {
    font-weight:bold;
    color:#111827;
}

.verify-btn {
    background:#2563eb;
    color:white;
    border:none;
    padding:12px 25px;
    border-radius:8px;
}

.verify-btn:hover {
    background:#1d4ed8;
}

.valid-box {
    margin-top:30px;

    background:#f0fdf4;

    border:2px solid #22c55e;

    border-radius:15px;

    padding:25px;
}

.invalid-box {
    margin-top:20px;

    background:#fef2f2;

    border:1px solid #ef4444;

    padding:15px;

    border-radius:10px;
}

.info-row {
    padding:12px 0;
    border-bottom:1px solid #e5e7eb;
}

.info-label {
    color:#6b7280;
    font-size:14px;
}

.info-value {
    font-size:18px;
    font-weight:bold;
}

</style>

</head>

<body>


<nav class="navbar">

<div class="container">

<a
href="index.php"
class="navbar-brand">

🎓 TechStudy

</a>

<a
href="index.php"
class="btn btn-light">

Home

</a>

</div>

</nav>


<div class="container">

<div class="verify-container">

<div class="verify-card">

<div class="text-center mb-4">

<h1 class="title">
Certificate Verification
</h1>

<p class="text-muted">

Verify the authenticity of a TechStudy certificate.

</p>

</div>


<form method="POST">

<label class="form-label">

Certificate ID

</label>

<input
type="text"
name="certificate_id"
class="form-control form-control-lg mb-3"
placeholder="Example: TECH-2026-AB12CD34"
value="<?= htmlspecialchars(
    $_POST['certificate_id'] ?? ''
) ?>"
required>


<div class="text-center">

<button
type="submit"
class="verify-btn">

🔍 Verify Certificate

</button>

</div>

</form>


<?php if ($error): ?>

<div class="invalid-box">

❌

<?= htmlspecialchars($error) ?>

</div>

<?php endif; ?>


<?php if ($certificate): ?>

<div class="valid-box">

<div class="text-center mb-4">

<h3 class="text-success">

✓ Certificate Verified

</h3>

<p class="mb-0">

This certificate is valid and issued by TechStudy.

</p>

</div>


<div class="info-row">

<div class="info-label">
Student Name
</div>

<div class="info-value">

<?= htmlspecialchars(
    $certificate['student_name']
) ?>

</div>

</div>


<div class="info-row">

<div class="info-label">
Course
</div>

<div class="info-value">

<?= htmlspecialchars(
    $certificate['course_title']
) ?>

</div>

</div>


<div class="info-row">

<div class="info-label">
Certificate ID
</div>

<div class="info-value">

<?= htmlspecialchars(
    $certificate['certificate_id']
) ?>

</div>

</div>


<div class="info-row">

<div class="info-label">
Issue Date
</div>

<div class="info-value">

<?= date(
    "d F Y",
    strtotime($certificate['issued_at'])
) ?>

</div>

</div>


</div>

<?php endif; ?>


</div>

</div>

</div>

</body>

</html>