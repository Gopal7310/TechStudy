<?php
session_start();

require_once "config/database.php";

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit;
}

$student_id = (int) $_SESSION['student_id'];


/* =====================================================
   STUDENT DETAILS
===================================================== */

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


/* =====================================================
   ENROLLED COURSES
===================================================== */

$stmt = $conn->prepare("
    SELECT
        c.id,
        c.title,
        c.description,
        c.thumbnail,
        c.price,
        e.enrolled_at,

        (
            SELECT COUNT(*)
            FROM lectures l
            WHERE l.course_id = c.id
              AND l.status = 'active'
        ) AS total_lectures,

        (
            SELECT COUNT(*)
            FROM lecture_progress lp

            INNER JOIN lectures l2
                ON lp.lecture_id = l2.id

            WHERE lp.student_id = ?
              AND l2.course_id = c.id
              AND lp.completed = 1
              AND l2.status = 'active'
        ) AS completed_lectures

    FROM enrollments e

    INNER JOIN courses c
        ON e.course_id = c.id

    WHERE e.student_id = ?
      AND e.payment_status = 'paid'
      AND c.status = 'active'

    ORDER BY e.enrolled_at DESC
");

$stmt->execute([
    $student_id,
    $student_id
]);

$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =====================================================
   CALCULATE COURSE PROGRESS
===================================================== */

$totalCourses = count($courses);

$totalLecturesAll = 0;
$completedLecturesAll = 0;

foreach ($courses as &$course) {

    $total = (int) $course['total_lectures'];
    $completed = (int) $course['completed_lectures'];

    $totalLecturesAll += $total;
    $completedLecturesAll += $completed;

    if ($total > 0) {

        $course['progress'] = round(
            ($completed / $total) * 100
        );

    } else {

        $course['progress'] = 0;
    }
}

unset($course);


/* =====================================================
   OVERALL PROGRESS
===================================================== */

$overallProgress = 0;

if ($totalLecturesAll > 0) {

    $overallProgress = round(
        ($completedLecturesAll / $totalLecturesAll) * 100
    );
}


/* =====================================================
   CERTIFICATES
===================================================== */

$stmt = $conn->prepare("
    SELECT
        COUNT(*)
    FROM certificates
    WHERE student_id = ?
");

$stmt->execute([$student_id]);

$totalCertificates = (int) $stmt->fetchColumn();


/* =====================================================
   PAYMENTS
===================================================== */

$stmt = $conn->prepare("
    SELECT
        COUNT(*)
    FROM payments
    WHERE student_id = ?
      AND status = 'success'
");

$stmt->execute([$student_id]);

$totalPayments = (int) $stmt->fetchColumn();


/* =====================================================
   TOTAL PAID
===================================================== */

$stmt = $conn->prepare("
    SELECT
        COALESCE(SUM(amount), 0)
    FROM payments
    WHERE student_id = ?
      AND status = 'success'
");

$stmt->execute([$student_id]);

$totalPaid = (float) $stmt->fetchColumn();


/* =====================================================
   RECENT COMPLETED LECTURES
===================================================== */

$stmt = $conn->prepare("
    SELECT
        l.id,
        l.title,
        l.duration,
        l.course_id,
        c.title AS course_title,
        lp.watched_at

    FROM lecture_progress lp

    INNER JOIN lectures l
        ON lp.lecture_id = l.id

    INNER JOIN courses c
        ON l.course_id = c.id

    WHERE lp.student_id = ?
      AND lp.completed = 1

    ORDER BY lp.watched_at DESC

    LIMIT 5
");

$stmt->execute([$student_id]);

$recentLectures = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =====================================================
   CERTIFICATE COURSES
===================================================== */

$stmt = $conn->prepare("
    SELECT
        cert.certificate_id,
        cert.issued_at,
        c.title AS course_title

    FROM certificates cert

    INNER JOIN courses c
        ON cert.course_id = c.id

    WHERE cert.student_id = ?

    ORDER BY cert.issued_at DESC

    LIMIT 3
");

$stmt->execute([$student_id]);

$certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>
Student Dashboard - TechStudy
</title>


<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">


<style>

body {
    background: #f5f7fb;
}


/* =========================
   NAVBAR
========================= */

.navbar {
    box-shadow: 0 3px 15px rgba(0,0,0,.08);
}


/* =========================
   HERO
========================= */

.dashboard-hero {

    background:
        linear-gradient(
            135deg,
            #0d6efd,
            #6610f2
        );

    color: white;

    border-radius: 20px;

    padding: 35px;

    margin-bottom: 25px;

    box-shadow:
        0 10px 30px rgba(13,110,253,.25);
}


/* =========================
   STAT CARD
========================= */

.stat-card {

    border: 0;

    border-radius: 18px;

    padding: 22px;

    background: white;

    box-shadow:
        0 5px 20px rgba(0,0,0,.06);

    height: 100%;

    transition: .2s;
}


.stat-card:hover {

    transform: translateY(-3px);

    box-shadow:
        0 10px 25px rgba(0,0,0,.10);
}


.stat-icon {

    width: 50px;

    height: 50px;

    border-radius: 14px;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 24px;

    background: #eef4ff;
}


/* =========================
   COURSE CARD
========================= */

.course-card {

    border: 0;

    border-radius: 18px;

    overflow: hidden;

    background: white;

    box-shadow:
        0 5px 20px rgba(0,0,0,.06);

    height: 100%;
}


.course-img {

    height: 160px;

    width: 100%;

    object-fit: cover;

    background: #e9ecef;
}


.course-content {

    padding: 20px;
}


/* =========================
   PROGRESS
========================= */

.progress {

    height: 9px;

    border-radius: 20px;

    background: #e9ecef;
}


.progress-bar {

    border-radius: 20px;
}


/* =========================
   SECTION
========================= */

.section-title {

    font-weight: 700;

    margin-bottom: 18px;
}


/* =========================
   ACTIVITY
========================= */

.activity-card {

    background: white;

    border-radius: 15px;

    padding: 15px;

    margin-bottom: 12px;

    box-shadow:
        0 4px 15px rgba(0,0,0,.05);
}


.avatar {

    width: 48px;

    height: 48px;

    border-radius: 50%;

    display: flex;

    align-items: center;

    justify-content: center;

    background: #0d6efd;

    color: white;

    font-weight: 700;

    font-size: 20px;
}


.empty-box {

    padding: 40px 20px;

    text-align: center;

    background: white;

    border-radius: 18px;

    color: #6c757d;
}

</style>

</head>


<body>


<!-- =====================================================
     NAVBAR
===================================================== -->

<nav class="navbar navbar-expand-lg bg-white">

<div class="container">

<a
href="index.php"
class="navbar-brand fw-bold text-primary"
>
🎓 TechStudy
</a>


<button
class="navbar-toggler"
type="button"
data-bs-toggle="collapse"
data-bs-target="#navbarNav"
>

<span class="navbar-toggler-icon"></span>

</button>


<div
class="collapse navbar-collapse"
id="navbarNav"
>

<ul class="navbar-nav ms-auto align-items-lg-center">

<li class="nav-item">
<a
href="courses.php"
class="nav-link"
>
Courses
</a>
</li>

<li class="nav-item">
<a
href="profile.php"
class="nav-link"
>
Profile
</a>
</li>

<li class="nav-item">
<a
href="certificate.php"
class="nav-link"
>
Certificates
</a>
<a href="verify-certificate.php">
</li>

<li class="nav-item ms-lg-2">

<a
href="logout.php"
class="btn btn-outline-danger btn-sm"
>
Logout
</a>


</li>

</ul>

</div>

</div>

</nav>


<!-- =====================================================
     MAIN
===================================================== -->

<div class="container py-4">


<!-- HERO -->

<div class="dashboard-hero">

<div class="row align-items-center">

<div class="col-md-8">

<p class="mb-2 opacity-75">
Welcome back 👋
</p>

<h2 class="fw-bold">

<?= htmlspecialchars($student['name']) ?>

</h2>

<p class="mb-0">

Continue your learning journey with TechStudy.

</p>

</div>


<div class="col-md-4 text-md-end mt-3 mt-md-0">

<div class="avatar ms-md-auto">

<?= strtoupper(
    substr($student['name'], 0, 1)
) ?>

</div>

</div>

</div>

</div>


<!-- =====================================================
     STATISTICS
===================================================== -->

<div class="row g-3 mb-5">


<div class="col-md-3 col-6">

<div class="stat-card">

<div class="stat-icon mb-3">
📚
</div>

<small class="text-muted">
Enrolled Courses
</small>

<h3 class="fw-bold mb-0">
<?= $totalCourses ?>
</h3>

</div>

</div>


<div class="col-md-3 col-6">

<div class="stat-card">

<div class="stat-icon mb-3">
📈
</div>

<small class="text-muted">
Overall Progress
</small>

<h3 class="fw-bold mb-0">
<?= $overallProgress ?>%
</h3>

</div>

</div>


<div class="col-md-3 col-6">

<div class="stat-card">

<div class="stat-icon mb-3">
🏆
</div>

<small class="text-muted">
Certificates
</small>

<h3 class="fw-bold mb-0">
<?= $totalCertificates ?>
</h3>

</div>

</div>


<div class="col-md-3 col-6">

<div class="stat-card">

<div class="stat-icon mb-3">
💳
</div>

<small class="text-muted">
Total Paid
</small>

<h3 class="fw-bold mb-0">

₹<?= number_format($totalPaid, 2) ?>

</h3>

</div>

</div>


</div>


<!-- =====================================================
     COURSES
===================================================== -->

<div class="d-flex justify-content-between align-items-center">

<h4 class="section-title">
📚 My Courses
</h4>

<a
href="courses.php"
class="btn btn-outline-primary btn-sm"
>
Browse Courses
</a>

</div>


<div class="row g-4 mb-5">


<?php if (empty($courses)): ?>

<div class="col-12">

<div class="empty-box">

<div style="font-size:50px;">
📚
</div>

<h5 class="fw-bold mt-3">
No courses yet
</h5>

<p>
Start learning by enrolling in a course.
</p>

<a
href="courses.php"
class="btn btn-primary"
>
Explore Courses
</a>

</div>

</div>

<?php endif; ?>


<?php foreach ($courses as $course): ?>


<div class="col-lg-4 col-md-6">

<div class="course-card">


<?php if (!empty($course['thumbnail'])): ?>

<img
src="<?= htmlspecialchars($course['thumbnail']) ?>"
class="course-img"
alt="Course"
>

<?php else: ?>

<div
class="course-img d-flex align-items-center justify-content-center"
>

<span style="font-size:55px;">
📚
</span>

</div>

<?php endif; ?>


<div class="course-content">


<h5 class="fw-bold">

<?= htmlspecialchars($course['title']) ?>

</h5>


<p class="text-muted small">

<?= htmlspecialchars(
    mb_substr(
        $course['description'] ?? '',
        0,
        100
    )
) ?>

<?= strlen($course['description'] ?? '') > 100
    ? '...'
    : ''
?>

</p>


<div class="d-flex justify-content-between mb-2">

<small class="text-muted">
Progress
</small>

<strong>
<?= $course['progress'] ?>%
</strong>

</div>


<div class="progress mb-3">

<div
class="progress-bar bg-success"
style="width: <?= $course['progress'] ?>%"
>

</div>

</div>


<div class="d-flex justify-content-between">

<small class="text-muted">

<?= $course['completed_lectures'] ?>
/
<?= $course['total_lectures'] ?>

lectures

</small>


<a
href="watch.php?course_id=<?= $course['id'] ?>"
class="btn btn-primary btn-sm"
>

<?=
$course['progress'] >= 100
    ? 'Review Course'
    : 'Continue Learning'
?>

</a>

</div>


</div>

</div>

</div>


<?php endforeach; ?>

</div>


<!-- =====================================================
     RECENT ACTIVITY + CERTIFICATES
===================================================== -->

<div class="row g-4">


<!-- RECENT LECTURES -->

<div class="col-lg-7">

<h4 class="section-title">
🕐 Recent Learning Activity
</h4>


<?php if (empty($recentLectures)): ?>

<div class="empty-box">

<p class="mb-0">
Your completed lectures will appear here.
</p>

</div>

<?php endif; ?>


<?php foreach ($recentLectures as $lecture): ?>

<div class="activity-card">

<div class="d-flex align-items-center">


<div class="stat-icon me-3">
▶️
</div>


<div class="flex-grow-1">

<h6 class="fw-bold mb-1">

<?= htmlspecialchars(
    $lecture['title']
) ?>

</h6>

<small class="text-muted">

<?= htmlspecialchars(
    $lecture['course_title']
) ?>

</small>

</div>


<a
href="lecture.php?id=<?= $lecture['id'] ?>"
class="btn btn-sm btn-outline-primary"
>
Review
</a>

</div>

</div>

<?php endforeach; ?>

</div>


<!-- CERTIFICATES -->

<div class="col-lg-5">

<h4 class="section-title">
🏆 My Certificates
</h4>


<?php if (empty($certificates)): ?>

<div class="empty-box">

<div style="font-size:45px;">
🏆
</div>

<p class="mt-3 mb-0">

Complete a course to earn your certificate.

</p>

</div>

<?php endif; ?>


<?php foreach ($certificates as $certificate): ?>

<div class="activity-card">

<h6 class="fw-bold">

<?= htmlspecialchars(
    $certificate['course_title']
) ?>

</h6>


<small class="text-muted d-block mb-2">

Certificate ID:

<?= htmlspecialchars(
    $certificate['certificate_id']
) ?>

</small>


<a
href="verify-certificate.php"
class="btn btn-sm btn-outline-success"
>

Verify Certificate

</a>

</div>

<?php endforeach; ?>

</div>


</div>


</div>


<footer class="text-center py-4 text-muted">

© <?= date('Y') ?> TechStudy — Learn. Code. Grow.

</footer>


<script
src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>

</body>

</html>