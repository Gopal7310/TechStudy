<?php
session_start();

require_once "config/database.php";

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit;
}

$student_id = (int)$_SESSION['student_id'];

$lecture_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($lecture_id <= 0) {
    die("Invalid lecture.");
}


/* =========================
   GET LECTURE
========================= */

$stmt = $conn->prepare("
    SELECT
        l.*,
        c.id AS course_id,
        c.title AS course_title
    FROM lectures l
    INNER JOIN courses c
        ON l.course_id = c.id
    WHERE l.id = ?
      AND l.status = 'active'
");

$stmt->execute([$lecture_id]);

$lecture = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$lecture) {
    die("Lecture not found.");
}

$course_id = (int)$lecture['course_id'];


/* =========================
   ACCESS CHECK
========================= */

$isFree = ($lecture['access_type'] === 'free');

$isEnrolled = false;

if (!$isFree) {

    $stmt = $conn->prepare("
        SELECT id
        FROM enrollments
        WHERE student_id = ?
          AND course_id = ?
          AND payment_status = 'paid'
        LIMIT 1
    ");

    $stmt->execute([
        $student_id,
        $course_id
    ]);

    $isEnrolled = (bool)$stmt->fetchColumn();

    if (!$isEnrolled) {

        header(
            "Location: course-details.php?id=" . $course_id
        );

        exit;
    }
}


/* =========================
   CHECK PREVIOUS LECTURE
========================= */

$previousLecture = null;

$stmt = $conn->prepare("
    SELECT
        id,
        title,
        lecture_order
    FROM lectures
    WHERE course_id = ?
      AND lecture_order < ?
      AND status = 'active'
    ORDER BY lecture_order DESC
    LIMIT 1
");

$stmt->execute([
    $course_id,
    $lecture['lecture_order']
]);

$previousLecture = $stmt->fetch(PDO::FETCH_ASSOC);


/* =========================
   CHECK PREVIOUS COMPLETION
========================= */

$previousCompleted = true;

if ($previousLecture) {

    $stmt = $conn->prepare("
        SELECT completed
        FROM lecture_progress
        WHERE student_id = ?
          AND lecture_id = ?
        LIMIT 1
    ");

    $stmt->execute([
        $student_id,
        $previousLecture['id']
    ]);

    $previousProgress = $stmt->fetchColumn();

    $previousCompleted = ($previousProgress == 1);
}


/* =========================
   LECTURE LOCK
========================= */

$isLocked = false;

if ($previousLecture && !$previousCompleted) {
    $isLocked = true;
}


/* =========================
   MARK COMPLETED
========================= */

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST['mark_completed'])
    && !$isLocked
) {

    $stmt = $conn->prepare("
        SELECT id
        FROM lecture_progress
        WHERE student_id = ?
          AND lecture_id = ?
        LIMIT 1
    ");

    $stmt->execute([
        $student_id,
        $lecture_id
    ]);

    $progress_id = $stmt->fetchColumn();

    if ($progress_id) {

        $stmt = $conn->prepare("
            UPDATE lecture_progress
            SET completed = 1,
                watched_at = NOW()
            WHERE id = ?
        ");

        $stmt->execute([$progress_id]);

    } else {

        $stmt = $conn->prepare("
            INSERT INTO lecture_progress
            (
                student_id,
                lecture_id,
                completed,
                watched_at
            )
            VALUES (?, ?, 1, NOW())
        ");

        $stmt->execute([
            $student_id,
            $lecture_id
        ]);
    }

    header(
        "Location: lecture.php?id=" . $lecture_id . "&completed=1"
    );

    exit;
}


/* =========================
   CURRENT PROGRESS
========================= */

$stmt = $conn->prepare("
    SELECT completed
    FROM lecture_progress
    WHERE student_id = ?
      AND lecture_id = ?
    LIMIT 1
");

$stmt->execute([
    $student_id,
    $lecture_id
]);

$isCompleted = ($stmt->fetchColumn() == 1);


/* =========================
   NEXT LECTURE
========================= */

$stmt = $conn->prepare("
    SELECT
        id,
        title,
        lecture_order
    FROM lectures
    WHERE course_id = ?
      AND lecture_order > ?
      AND status = 'active'
    ORDER BY lecture_order ASC
    LIMIT 1
");

$stmt->execute([
    $course_id,
    $lecture['lecture_order']
]);

$nextLecture = $stmt->fetch(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>
<?= htmlspecialchars($lecture['title']) ?> - TechStudy
</title>

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">

<style>

body {
    background: #f5f7fb;
}

.video-box {
    background: #000;
    border-radius: 15px;
    overflow: hidden;
}

.video-box iframe {
    width: 100%;
    height: 520px;
    border: 0;
}

.info-card {
    border: 0;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,.07);
}

.lock-box {
    padding: 70px 20px;
    text-align: center;
}

</style>

</head>

<body>


<nav class="navbar navbar-dark bg-dark">

<div class="container">

<a
href="dashboard.php"
class="navbar-brand fw-bold"
>
🎓 TechStudy
</a>

<a
href="watch.php?course_id=<?= $course_id ?>"
class="btn btn-outline-light"
>
Back to Course
</a>

</div>

</nav>


<div class="container py-4">


<!-- COURSE -->

<div class="mb-4">

<p class="text-muted mb-1">
<?= htmlspecialchars($lecture['course_title']) ?>
</p>

<h2 class="fw-bold">
<?= htmlspecialchars($lecture['title']) ?>
</h2>

</div>


<?php if ($isLocked): ?>


<!-- LOCKED -->

<div class="card info-card">

<div class="lock-box">

<div style="font-size:60px;">
🔒
</div>

<h3 class="fw-bold mt-3">
Lecture Locked
</h3>

<p class="text-muted">

Please complete the previous lecture first.

</p>

<a
href="lecture.php?id=<?= $previousLecture['id'] ?>"
class="btn btn-primary"
>

▶ Go to Previous Lecture

</a>

</div>

</div>


<?php else: ?>


<!-- VIDEO -->

<div class="card info-card mb-4">

<div class="card-body p-2">

<div class="video-box">

<iframe
src="<?= htmlspecialchars($lecture['video_url']) ?>"
title="<?= htmlspecialchars($lecture['title']) ?>"
allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
allowfullscreen>
</iframe>

</div>

</div>

</div>


<!-- INFORMATION -->

<div class="card info-card mb-4">

<div class="card-body">

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">

<div>

<h5 class="fw-bold mb-1">
<?= htmlspecialchars($lecture['title']) ?>
</h5>

<span class="text-muted">
Duration:
<?= htmlspecialchars($lecture['duration'] ?: 'N/A') ?>
</span>

</div>


<div>

<?php if ($isFree): ?>

<span class="badge bg-success fs-6">
🆓 Free Lecture
</span>

<?php else: ?>

<span class="badge bg-danger fs-6">
🔒 Paid Lecture
</span>

<?php endif; ?>

</div>

</div>

<hr>


<?php if ($isCompleted): ?>

<div class="alert alert-success mb-0">

✅ You have completed this lecture.

</div>

<?php else: ?>

<form method="POST">

<button
type="submit"
name="mark_completed"
class="btn btn-success"
>

✅ Mark as Completed

</button>

</form>

<?php endif; ?>

</div>

</div>


<!-- NAVIGATION -->

<div class="d-flex justify-content-between">

<div>

<?php if ($previousLecture): ?>

<a
href="lecture.php?id=<?= $previousLecture['id'] ?>"
class="btn btn-outline-primary"
>

← Previous

</a>

<?php endif; ?>

</div>


<div>

<?php if ($nextLecture && $isCompleted): ?>

<a
href="lecture.php?id=<?= $nextLecture['id'] ?>"
class="btn btn-primary"
>

Next Lecture →

</a>

<?php elseif ($nextLecture): ?>

<button
class="btn btn-secondary"
disabled
>

Complete Lecture First →

</button>

<?php else: ?>

<a
href="watch.php?course_id=<?= $course_id ?>"
class="btn btn-success"
>

🎉 Finish Course

</a>

<?php endif; ?>

</div>

</div>


<?php endif; ?>

</div>

</body>

</html>