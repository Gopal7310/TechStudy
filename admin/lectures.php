<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

$message = "";
$error = "";

/* =========================
   DELETE LECTURE
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_lecture'])) {

    $lecture_id = (int)$_POST['lecture_id'];

    try {

        $stmt = $conn->prepare("DELETE FROM lectures WHERE id = ?");
        $stmt->execute([$lecture_id]);

        $message = "Lecture deleted successfully.";

    } catch (PDOException $e) {

        $error = "Lecture delete nahi ho saka.";
    }
}


/* =========================
   ADD / UPDATE LECTURE
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['save_lecture'])) {

    $lecture_id  = !empty($_POST['lecture_id'])
        ? (int)$_POST['lecture_id']
        : 0;

    $course_id   = (int)$_POST['course_id'];
    $title       = trim($_POST['title']);
    $video_url   = trim($_POST['video_url']);
    $access_type = $_POST['access_type'] ?? 'paid';
    $duration    = trim($_POST['duration']);
    $lecture_order = (int)$_POST['lecture_order'];
    $status      = $_POST['status'] ?? 'active';

    if (
        empty($course_id) ||
        empty($title) ||
        empty($video_url) ||
        empty($lecture_order)
    ) {

        $error = "Please fill all required fields.";

    } else {

        try {

            if ($lecture_id > 0) {

                /* UPDATE */

                $stmt = $conn->prepare("
                    UPDATE lectures
                    SET
                        course_id = ?,
                        title = ?,
                        video_url = ?,
                        access_type = ?,
                        duration = ?,
                        lecture_order = ?,
                        status = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $course_id,
                    $title,
                    $video_url,
                    $access_type,
                    $duration,
                    $lecture_order,
                    $status,
                    $lecture_id
                ]);

                $message = "Lecture updated successfully.";

            } else {

                /* INSERT */

                $stmt = $conn->prepare("
                    INSERT INTO lectures
                    (
                        course_id,
                        title,
                        video_url,
                        access_type,
                        duration,
                        lecture_order,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $course_id,
                    $title,
                    $video_url,
                    $access_type,
                    $duration,
                    $lecture_order,
                    $status
                ]);

                $message = "Lecture added successfully.";
            }

        } catch (PDOException $e) {

            $error = "Database error: " . $e->getMessage();
        }
    }
}


/* =========================
   COURSE FILTER
========================= */

$filter_course = isset($_GET['course_id'])
    ? (int)$_GET['course_id']
    : 0;


/* =========================
   COURSES
========================= */

$courses = $conn->query("
    SELECT id, title
    FROM courses
    ORDER BY title ASC
")->fetchAll(PDO::FETCH_ASSOC);


/* =========================
   EDIT LECTURE
========================= */

$editLecture = null;

if (isset($_GET['edit'])) {

    $edit_id = (int)$_GET['edit'];

    $stmt = $conn->prepare("
        SELECT *
        FROM lectures
        WHERE id = ?
    ");

    $stmt->execute([$edit_id]);

    $editLecture = $stmt->fetch(PDO::FETCH_ASSOC);
}


/* =========================
   LECTURES
========================= */

if ($filter_course > 0) {

    $stmt = $conn->prepare("
        SELECT
            l.*,
            c.title AS course_title
        FROM lectures l
        INNER JOIN courses c
            ON l.course_id = c.id
        WHERE l.course_id = ?
        ORDER BY l.lecture_order ASC
    ");

    $stmt->execute([$filter_course]);

    $lectures = $stmt->fetchAll(PDO::FETCH_ASSOC);

} else {

    $lectures = $conn->query("
        SELECT
            l.*,
            c.title AS course_title
        FROM lectures l
        INNER JOIN courses c
            ON l.course_id = c.id
        ORDER BY c.title ASC, l.lecture_order ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
}


/* =========================
   STATS
========================= */

$totalLectures = count($lectures);

$freeLectures = 0;
$paidLectures = 0;

foreach ($lectures as $lecture) {

    if ($lecture['access_type'] === 'free') {
        $freeLectures++;
    } else {
        $paidLectures++;
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Lecture Management - TechStudy Admin</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <style>

        body {
            background: #f5f7fb;
        }

        .sidebar {
            min-height: 100vh;
            background: #111827;
        }

        .sidebar a {
            display: block;
            color: #d1d5db;
            text-decoration: none;
            padding: 12px 18px;
            border-radius: 8px;
            margin-bottom: 5px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #2563eb;
            color: white;
        }

        .logo {
            color: white;
            font-size: 24px;
            font-weight: 700;
            padding: 20px;
        }

        .stat-card {
            border: 0;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,.06);
        }

        .video-preview {
            width: 90px;
            height: 55px;
            border-radius: 7px;
            object-fit: cover;
        }

        .badge-free {
            background: #198754;
        }

        .badge-paid {
            background: #dc3545;
        }

    </style>

</head>

<body>

<div class="container-fluid">

    <div class="row">

        <!-- SIDEBAR -->

        <div class="col-md-2 sidebar p-3">

            <div class="logo">
                🎓 TechStudy
            </div>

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
                🏫 Batches
            </a>

            <a href="lectures.php" class="active">
                🎥 Lectures
            </a>

            <a href="enrollments.php">
                📝 Enrollments
            </a>

            <a href="payments.php">
                💳 Payments
            </a>

            <a href="certificates.php">
                🏆 Certificates
            </a>

            <a href="reports.php">
                📈 Reports
            </a>

            <hr class="text-secondary">

            <a href="logout.php">
                🚪 Logout
            </a>

        </div>


        <!-- MAIN CONTENT -->

        <div class="col-md-10 p-4">

            <div class="d-flex justify-content-between align-items-center mb-4">

                <div>

                    <h2 class="fw-bold">
                        🎥 Lecture Management
                    </h2>

                    <p class="text-muted mb-0">
                        Manage course lectures, videos and access type.
                    </p>

                </div>

                <a href="lectures.php"
                   class="btn btn-primary">

                    + Add Lecture

                </a>

            </div>


            <!-- ALERTS -->

            <?php if ($message): ?>

                <div class="alert alert-success">
                    <?= htmlspecialchars($message) ?>
                </div>

            <?php endif; ?>


            <?php if ($error): ?>

                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>

            <?php endif; ?>


            <!-- STATS -->

            <div class="row g-3 mb-4">

                <div class="col-md-4">

                    <div class="card stat-card p-3">

                        <small class="text-muted">
                            Total Lectures
                        </small>

                        <h3 class="fw-bold">
                            <?= $totalLectures ?>
                        </h3>

                    </div>

                </div>


                <div class="col-md-4">

                    <div class="card stat-card p-3">

                        <small class="text-muted">
                            Free Lectures
                        </small>

                        <h3 class="fw-bold text-success">
                            <?= $freeLectures ?>
                        </h3>

                    </div>

                </div>


                <div class="col-md-4">

                    <div class="card stat-card p-3">

                        <small class="text-muted">
                            Paid Lectures
                        </small>

                        <h3 class="fw-bold text-danger">
                            <?= $paidLectures ?>
                        </h3>

                    </div>

                </div>

            </div>


            <!-- ADD / EDIT FORM -->

            <div class="card shadow-sm border-0 mb-4">

                <div class="card-header bg-white">

                    <h5 class="mb-0">

                        <?= $editLecture
                            ? "✏️ Edit Lecture"
                            : "➕ Add New Lecture"
                        ?>

                    </h5>

                </div>


                <div class="card-body">

                    <form method="POST">

                        <input
                            type="hidden"
                            name="lecture_id"
                            value="<?= $editLecture['id'] ?? '' ?>"
                        >


                        <div class="row g-3">


                            <!-- COURSE -->

                            <div class="col-md-6">

                                <label class="form-label">
                                    Course *
                                </label>

                                <select
                                    name="course_id"
                                    class="form-select"
                                    required
                                >

                                    <option value="">
                                        Select Course
                                    </option>

                                    <?php foreach ($courses as $course): ?>

                                        <option
                                            value="<?= $course['id'] ?>"
                                            <?= (
                                                ($editLecture['course_id'] ?? $filter_course)
                                                == $course['id']
                                            )
                                                ? 'selected'
                                                : ''
                                            ?>
                                        >

                                            <?= htmlspecialchars($course['title']) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>


                            <!-- TITLE -->

                            <div class="col-md-6">

                                <label class="form-label">
                                    Lecture Title *
                                </label>

                                <input
                                    type="text"
                                    name="title"
                                    class="form-control"
                                    placeholder="Example: Java Constructor Introduction"
                                    value="<?= htmlspecialchars($editLecture['title'] ?? '') ?>"
                                    required
                                >

                            </div>


                            <!-- VIDEO -->

                            <div class="col-md-8">

                                <label class="form-label">
                                    YouTube Embed URL *
                                </label>

                                <input
                                    type="url"
                                    name="video_url"
                                    class="form-control"
                                    placeholder="https://www.youtube.com/embed/VIDEO_ID"
                                    value="<?= htmlspecialchars($editLecture['video_url'] ?? '') ?>"
                                    required
                                >

                                <small class="text-muted">

                                    Example:
                                    https://www.youtube.com/embed/abc123

                                </small>

                            </div>


                            <!-- DURATION -->

                            <div class="col-md-4">

                                <label class="form-label">
                                    Duration
                                </label>

                                <input
                                    type="text"
                                    name="duration"
                                    class="form-control"
                                    placeholder="25:30"
                                    value="<?= htmlspecialchars($editLecture['duration'] ?? '') ?>"
                                >

                            </div>


                            <!-- ACCESS TYPE -->

                            <div class="col-md-4">

                                <label class="form-label">
                                    Access Type
                                </label>

                                <select
                                    name="access_type"
                                    class="form-select"
                                >

                                    <option
                                        value="paid"
                                        <?= (($editLecture['access_type'] ?? 'paid') === 'paid')
                                            ? 'selected'
                                            : ''
                                        ?>
                                    >
                                        🔒 Paid
                                    </option>

                                    <option
                                        value="free"
                                        <?= (($editLecture['access_type'] ?? '') === 'free')
                                            ? 'selected'
                                            : ''
                                        ?>
                                    >
                                        🆓 Free
                                    </option>

                                </select>

                            </div>


                            <!-- ORDER -->

                            <div class="col-md-4">

                                <label class="form-label">
                                    Lecture Order *
                                </label>

                                <input
                                    type="number"
                                    name="lecture_order"
                                    class="form-control"
                                    min="1"
                                    value="<?= htmlspecialchars($editLecture['lecture_order'] ?? '') ?>"
                                    required
                                >

                            </div>


                            <!-- STATUS -->

                            <div class="col-md-4">

                                <label class="form-label">
                                    Status
                                </label>

                                <select
                                    name="status"
                                    class="form-select"
                                >

                                    <option
                                        value="active"
                                        <?= (($editLecture['status'] ?? 'active') === 'active')
                                            ? 'selected'
                                            : ''
                                        ?>
                                    >
                                        Active
                                    </option>

                                    <option
                                        value="inactive"
                                        <?= (($editLecture['status'] ?? '') === 'inactive')
                                            ? 'selected'
                                            : ''
                                        ?>
                                    >
                                        Inactive
                                    </option>

                                </select>

                            </div>


                            <!-- BUTTONS -->

                            <div class="col-12">

                                <button
                                    type="submit"
                                    name="save_lecture"
                                    class="btn btn-primary"
                                >

                                    <?= $editLecture
                                        ? "Update Lecture"
                                        : "Add Lecture"
                                    ?>

                                </button>


                                <?php if ($editLecture): ?>

                                    <a
                                        href="lectures.php"
                                        class="btn btn-secondary"
                                    >
                                        Cancel
                                    </a>

                                <?php endif; ?>

                            </div>

                        </div>

                    </form>

                </div>

            </div>


            <!-- FILTER -->

            <div class="card shadow-sm border-0 mb-4">

                <div class="card-body">

                    <form method="GET" class="row g-2">

                        <div class="col-md-10">

                            <select
                                name="course_id"
                                class="form-select"
                            >

                                <option value="0">
                                    📚 All Courses
                                </option>

                                <?php foreach ($courses as $course): ?>

                                    <option
                                        value="<?= $course['id'] ?>"
                                        <?= $filter_course == $course['id']
                                            ? 'selected'
                                            : ''
                                        ?>
                                    >

                                        <?= htmlspecialchars($course['title']) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-md-2">

                            <button
                                class="btn btn-dark w-100"
                                type="submit"
                            >

                                Filter

                            </button>

                        </div>

                    </form>

                </div>

            </div>


            <!-- LECTURE TABLE -->

            <div class="card shadow-sm border-0">

                <div class="card-header bg-white">

                    <h5 class="mb-0">
                        📋 Lecture List
                    </h5>

                </div>


                <div class="card-body p-0">

                    <div class="table-responsive">

                        <table class="table table-hover align-middle mb-0">

                            <thead class="table-dark">

                                <tr>

                                    <th>#</th>

                                    <th>Lecture</th>

                                    <th>Course</th>

                                    <th>Video</th>

                                    <th>Duration</th>

                                    <th>Access</th>

                                    <th>Status</th>

                                    <th>Actions</th>

                                </tr>

                            </thead>


                            <tbody>

                            <?php if (empty($lectures)): ?>

                                <tr>

                                    <td
                                        colspan="8"
                                        class="text-center py-5"
                                    >

                                        No lectures found.

                                    </td>

                                </tr>

                            <?php endif; ?>


                            <?php foreach ($lectures as $lecture): ?>

                                <tr>

                                    <td>

                                        <span class="badge bg-primary">

                                            <?= (int)$lecture['lecture_order'] ?>

                                        </span>

                                    </td>


                                    <td>

                                        <strong>

                                            <?= htmlspecialchars($lecture['title']) ?>

                                        </strong>

                                    </td>


                                    <td>

                                        <?= htmlspecialchars($lecture['course_title']) ?>

                                    </td>


                                    <td>

                                        <a
                                            href="<?= htmlspecialchars($lecture['video_url']) ?>"
                                            target="_blank"
                                            class="btn btn-sm btn-outline-danger"
                                        >

                                            ▶ Preview

                                        </a>

                                    </td>


                                    <td>

                                        <?= htmlspecialchars(
                                            $lecture['duration'] ?: 'N/A'
                                        ) ?>

                                    </td>


                                    <td>

                                        <?php if ($lecture['access_type'] === 'free'): ?>

                                            <span class="badge badge-free">
                                                🆓 Free
                                            </span>

                                        <?php else: ?>

                                            <span class="badge badge-paid">
                                                🔒 Paid
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <td>

                                        <?php if ($lecture['status'] === 'active'): ?>

                                            <span class="badge bg-success">
                                                Active
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-secondary">
                                                Inactive
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <td>

                                        <a
                                            href="lectures.php?edit=<?= $lecture['id'] ?>"
                                            class="btn btn-sm btn-warning"
                                        >

                                            ✏️

                                        </a>


                                        <form
                                            method="POST"
                                            style="display:inline;"
                                            onsubmit="return confirm('Delete this lecture?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="lecture_id"
                                                value="<?= $lecture['id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="delete_lecture"
                                                class="btn btn-sm btn-danger"
                                            >

                                                🗑️

                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>