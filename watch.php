<?php
session_start();

require_once "config/database.php";

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit;
}

$student_id = $_SESSION['student_id'];

$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

if ($course_id <= 0) {
    die("Invalid Course ID");
}

/* =========================
   CHECK ENROLLMENT
========================= */

$enrollStmt = $conn->prepare("
    SELECT 
        e.id,
        e.course_id,
        e.batch_id,
        e.payment_status,
        c.title,
        c.description,
        c.thumbnail
    FROM enrollments e
    INNER JOIN courses c ON e.course_id = c.id
    WHERE e.student_id = ?
      AND e.course_id = ?
      AND e.payment_status = 'paid'
    LIMIT 1
");

$enrollStmt->execute([$student_id, $course_id]);
$course = $enrollStmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    die("
        <div style='
            max-width:600px;
            margin:100px auto;
            text-align:center;
            font-family:Arial;
        '>
            <h2>Access Denied</h2>
            <p>You are not enrolled in this course.</p>
            <a href='courses.php'>Browse Courses</a>
        </div>
    ");
}

/* =========================
   TOTAL LECTURES
========================= */

$totalStmt = $conn->prepare("
    SELECT COUNT(*)
    FROM lectures
    WHERE course_id = ?
");

$totalStmt->execute([$course_id]);

$total_lectures = (int)$totalStmt->fetchColumn();

/* =========================
   COMPLETED LECTURES
========================= */

$completedStmt = $conn->prepare("
    SELECT COUNT(*)
    FROM lecture_progress lp
    INNER JOIN lectures l
        ON lp.lecture_id = l.id
    WHERE lp.student_id = ?
      AND l.course_id = ?
      AND lp.completed = 1
");

$completedStmt->execute([
    $student_id,
    $course_id
]);

$completed_lectures = (int)$completedStmt->fetchColumn();

/* =========================
   PROGRESS
========================= */

$progress = 0;

if ($total_lectures > 0) {
    $progress = round(
        ($completed_lectures / $total_lectures) * 100
    );
}

/* =========================
   FETCH LECTURES
========================= */

$lectureStmt = $conn->prepare("
    SELECT
        l.id,
        l.title,
        l.duration,
        l.lecture_order,
        CASE
            WHEN lp.completed = 1 THEN 1
            ELSE 0
        END AS completed
    FROM lectures l
    LEFT JOIN lecture_progress lp
        ON l.id = lp.lecture_id
        AND lp.student_id = ?
    WHERE l.course_id = ?
    ORDER BY l.lecture_order ASC, l.id ASC
");

$lectureStmt->execute([
    $student_id,
    $course_id
]);

$lectures = $lectureStmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>
    <?= htmlspecialchars($course['title']) ?> - TechStudy
</title>

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">

<style>

body {
    background:#f5f7fb;
    font-family:Arial, sans-serif;
}

/* NAVBAR */

.navbar {
    background:#111827;
}

.navbar-brand {
    color:white !important;
    font-size:24px;
    font-weight:bold;
}

/* COURSE HEADER */

.course-header {
    background:linear-gradient(
        135deg,
        #2563eb,
        #7c3aed
    );

    color:white;

    padding:35px;

    border-radius:18px;

    margin-bottom:25px;

    box-shadow:0 10px 30px rgba(0,0,0,0.15);
}

.course-header h1 {
    font-weight:bold;
}

/* PROGRESS */

.progress {
    height:18px;
    border-radius:20px;
    background:#e5e7eb;
}

.progress-bar {
    border-radius:20px;
    font-weight:bold;
}

/* LECTURE SIDEBAR */

.lecture-box {
    background:white;

    border-radius:15px;

    padding:20px;

    box-shadow:0 5px 20px rgba(0,0,0,0.08);

    position:sticky;

    top:20px;
}

.lecture-item {

    display:flex;

    align-items:center;

    gap:12px;

    padding:13px;

    margin-bottom:8px;

    border-radius:10px;

    text-decoration:none;

    color:#111827;

    transition:0.2s;
}

.lecture-item:hover {
    background:#f3f4f6;
}

.lecture-number {

    width:35px;
    height:35px;

    border-radius:50%;

    display:flex;

    justify-content:center;

    align-items:center;

    background:#e5e7eb;

    font-weight:bold;
}

.completed .lecture-number {
    background:#16a34a;
    color:white;
}

.completed {
    background:#f0fdf4;
}

.lecture-title {
    flex:1;
}

.duration {
    font-size:12px;
    color:#6b7280;
}

.check {
    color:#16a34a;
    font-weight:bold;
}

/* EMPTY */

.empty {
    text-align:center;
    padding:50px;
}

</style>

</head>

<body>


<!-- NAVBAR -->

<nav class="navbar navbar-expand-lg">

<div class="container">

<a class="navbar-brand"
   href="dashboard.php">

    🎓 TechStudy

</a>

<div>

<a href="dashboard.php"
   class="btn btn-light btn-sm">

   Dashboard

</a>

<a href="logout.php"
   class="btn btn-danger btn-sm">

   Logout

</a>

</div>

</div>

</nav>


<div class="container py-4">


<!-- COURSE HEADER -->

<div class="course-header">

<div class="row align-items-center">

<div class="col-md-8">

<h1>
<?= htmlspecialchars($course['title']) ?>
</h1>

<p>
<?= htmlspecialchars(
    $course['description'] ?? 'Start learning with TechStudy.'
) ?>
</p>

<div class="mt-4">

<div class="d-flex justify-content-between mb-2">

<span>
Course Progress
</span>

<strong>
<?= $progress ?>%
</strong>

</div>

<div class="progress">

<div
class="progress-bar bg-success"
style="width: <?= $progress ?>%;">

<?= $progress ?>%

</div>

</div>

</div>

</div>


<div class="col-md-4 text-center">

<div class="bg-white text-dark rounded-4 p-4">

<h2>
<?= $completed_lectures ?>
/
<?= $total_lectures ?>
</h2>

<p class="mb-0">
Lectures Completed
</p>

</div>

</div>

</div>

</div>


<div class="row">


<!-- LECTURE LIST -->

<div class="col-lg-8">

<div class="lecture-box">

<div class="d-flex justify-content-between align-items-center mb-3">

<h4 class="mb-0">
📚 Course Lectures
</h4>

<span class="badge bg-primary">

<?= $total_lectures ?> Lectures

</span>

</div>


<?php if (empty($lectures)): ?>

<div class="empty">

<h4>No lectures available</h4>

<p>
Lectures will be added soon.
</p>

</div>

<?php else: ?>


<?php foreach ($lectures as $index => $lecture): ?>

<a
href="lecture.php?id=<?= $lecture['id'] ?>"
class="lecture-item
<?= $lecture['completed'] ? 'completed' : '' ?>">

<div class="lecture-number">

<?php if ($lecture['completed']): ?>

✓

<?php else: ?>

<?= $index + 1 ?>

<?php endif; ?>

</div>


<div class="lecture-title">

<strong>

<?= htmlspecialchars(
    $lecture['title']
) ?>

</strong>

<br>

<span class="duration">

⏱ <?= htmlspecialchars(
    $lecture['duration'] ?: 'Video'
) ?>

</span>

</div>


<?php if ($lecture['completed']): ?>

<span class="check">
Completed
</span>

<?php else: ?>

<span>
▶
</span>

<?php endif; ?>


</a>

<?php endforeach; ?>


<?php endif; ?>

</div>

</div>


<!-- COURSE INFO -->

<div class="col-lg-4">

<div class="lecture-box">

<h4>
📊 Your Progress
</h4>

<hr>

<div class="mb-3">

<strong>
Completed
</strong>

<div class="fs-4 text-success">

<?= $completed_lectures ?>

</div>

</div>


<div class="mb-3">

<strong>
Remaining
</strong>

<div class="fs-4 text-warning">

<?= max(
    0,
    $total_lectures - $completed_lectures
) ?>

</div>

</div>


<div class="mb-3">

<strong>
Progress
</strong>

<div class="fs-4 text-primary">

<?= $progress ?>%

</div>

</div>


<?php if ($progress >= 100): ?>

<div class="alert alert-success">

🎉 <strong>Course Completed!</strong>

<br>

You have completed all lectures.

<br><br>

<a href="#"
   class="btn btn-success">

Download Certificate

</a>

</div>

<?php else: ?>

<div class="alert alert-info">

💡 Keep learning!

<br>

Complete all lectures to finish the course.

</div>

<?php endif; ?>


<a
href="dashboard.php"
class="btn btn-dark w-100">

← Back to Dashboard

</a>
<a
href="certificate.php?course_id=<?= $course_id ?>"
class="btn btn-success">

🎓 Download Certificate

</a>

</div>

</div>


</div>

</div>


<footer class="text-center py-4 text-muted">

TechStudy | Learn • Practice • Grow

</footer>


</body>

</html>