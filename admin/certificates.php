<?php

session_start();

require_once "../config/database.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}


/* =========================
   SEARCH
========================= */

$search = trim($_GET['search'] ?? '');

if ($search !== '') {

    $stmt = $conn->prepare("
        SELECT
            ce.id,
            ce.certificate_id,
            ce.issued_at,
            s.name AS student_name,
            s.email AS student_email,
            c.title AS course_title
        FROM certificates ce

        INNER JOIN students s
            ON ce.student_id = s.id

        INNER JOIN courses c
            ON ce.course_id = c.id

        WHERE
            ce.certificate_id LIKE ?
            OR s.name LIKE ?
            OR s.email LIKE ?
            OR c.title LIKE ?

        ORDER BY ce.issued_at DESC
    ");

    $searchTerm = "%$search%";

    $stmt->execute([
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm
    ]);

} else {

    $stmt = $conn->query("
        SELECT
            ce.id,
            ce.certificate_id,
            ce.issued_at,
            s.name AS student_name,
            s.email AS student_email,
            c.title AS course_title
        FROM certificates ce

        INNER JOIN students s
            ON ce.student_id = s.id

        INNER JOIN courses c
            ON ce.course_id = c.id

        ORDER BY ce.issued_at DESC
    ");
}

$certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================
   STATS
========================= */

$totalCertificates = (int)$conn->query("
    SELECT COUNT(*)
    FROM certificates
")->fetchColumn();


$thisMonth = (int)$conn->query("
    SELECT COUNT(*)
    FROM certificates
    WHERE MONTH(issued_at) = MONTH(CURRENT_DATE())
      AND YEAR(issued_at) = YEAR(CURRENT_DATE())
")->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Certificates - Admin</title>

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">


<style>

body {
    background:#f5f7fb;
    font-family:Arial,sans-serif;
}


/* SIDEBAR */

.sidebar {

    width:250px;

    min-height:100vh;

    position:fixed;

    left:0;

    top:0;

    background:#111827;

    padding:25px 15px;
}

.sidebar h3 {

    color:white;

    text-align:center;

    margin-bottom:30px;

}

.sidebar a {

    display:block;

    color:#d1d5db;

    text-decoration:none;

    padding:12px 15px;

    border-radius:8px;

    margin-bottom:6px;
}

.sidebar a:hover {

    background:#1f2937;

    color:white;

}

.sidebar .active {

    background:#2563eb;

    color:white;
}


/* CONTENT */

.content {

    margin-left:250px;

    padding:30px;
}


/* STATS */

.stat-card {

    background:white;

    border-radius:15px;

    padding:25px;

    box-shadow:
        0 5px 20px
        rgba(0,0,0,0.07);

}

.stat-number {

    font-size:30px;

    font-weight:bold;

    color:#2563eb;
}


/* TABLE */

.table-card {

    background:white;

    border-radius:15px;

    padding:25px;

    box-shadow:
        0 5px 20px
        rgba(0,0,0,0.07);

}

.badge-valid {

    background:#dcfce7;

    color:#166534;

    padding:6px 10px;

    border-radius:20px;
}

</style>

</head>

<body>


<!-- SIDEBAR -->

<div class="sidebar">

<h3>
🎓 TechStudy
</h3>


<a href="dashboard.php">
📊 Dashboard
</a>


<a href="students.php">
👨‍🎓 Students
</a>


<a href="courses.php">
📚 Courses
</a>


<a href="batches.php">
🗓 Batches
</a>


<a href="lectures.php">
🎥 Lectures
</a>


<a href="enrollments.php">
📝 Enrollments
</a>


<a href="payments.php">
💳 Payments
</a>


<a href="certificates.php"
   class="active">

🎓 Certificates

</a>


<a href="reports.php">
📈 Reports
</a>


<hr>


<a href="logout.php">

🚪 Logout

</a>

</div>


<!-- CONTENT -->

<div class="content">


<div class="d-flex justify-content-between align-items-center mb-4">

<div>

<h2>
🎓 Certificates
</h2>

<p class="text-muted mb-0">

Manage issued TechStudy certificates.

</p>

</div>

<a
href="../verify-certificate.php"
target="_blank"
class="btn btn-primary">

🔐 Verification Page

</a>

</div>


<!-- STATS -->

<div class="row g-4 mb-4">


<div class="col-md-6">

<div class="stat-card">

<div class="text-muted">
Total Certificates
</div>

<div class="stat-number">

<?= $totalCertificates ?>

</div>

</div>

</div>


<div class="col-md-6">

<div class="stat-card">

<div class="text-muted">
Issued This Month
</div>

<div class="stat-number">

<?= $thisMonth ?>

</div>

</div>

</div>


</div>


<!-- SEARCH -->

<div class="table-card mb-4">

<form method="GET"
      class="row g-2">

<div class="col-md-10">

<input
type="text"
name="search"
class="form-control"
placeholder="Search certificate ID, student, email or course..."
value="<?= htmlspecialchars($search) ?>">

</div>

<div class="col-md-2">

<button
class="btn btn-primary w-100">

🔍 Search

</button>

</div>

</form>

</div>


<!-- TABLE -->

<div class="table-card">

<div class="table-responsive">

<table class="table align-middle">

<thead>

<tr>

<th>#</th>

<th>Certificate ID</th>

<th>Student</th>

<th>Email</th>

<th>Course</th>

<th>Issued Date</th>

<th>Status</th>

<th>Action</th>

</tr>

</thead>


<tbody>

<?php if (empty($certificates)): ?>

<tr>

<td colspan="8"
    class="text-center py-5">

No certificates found.

</td>

</tr>

<?php endif; ?>


<?php foreach ($certificates as $index => $certificate): ?>

<tr>

<td>
<?= $index + 1 ?>
</td>


<td>

<strong>

<?= htmlspecialchars(
    $certificate['certificate_id']
) ?>

</strong>

</td>


<td>

<?= htmlspecialchars(
    $certificate['student_name']
) ?>

</td>


<td>

<?= htmlspecialchars(
    $certificate['student_email']
) ?>

</td>


<td>

<?= htmlspecialchars(
    $certificate['course_title']
) ?>

</td>


<td>

<?= date(
    "d M Y",
    strtotime($certificate['issued_at'])
) ?>

</td>


<td>

<span class="badge-valid">

✓ Valid

</span>

</td>


<td>

<a
href="../verify-certificate.php"
target="_blank"
class="btn btn-sm btn-outline-primary">

Verify

</a>

</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

</div>


</div>

</body>

</html>