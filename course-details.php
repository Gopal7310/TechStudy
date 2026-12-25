<?php
require_once "config/database.php";

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid Course ID");
}

$course_id = (int) $_GET['id'];

/* Course Details */
$stmt = $conn->prepare("
    SELECT 
        c.*,
        COUNT(DISTINCT l.id) AS total_lectures,
        COUNT(DISTINCT e.id) AS enrolled_students
    FROM courses c
    LEFT JOIN lectures l 
        ON c.id = l.course_id
    LEFT JOIN enrollments e 
        ON c.id = e.course_id
        AND e.payment_status = 'paid'
    WHERE c.id = ?
    AND c.status = 'active'
    GROUP BY c.id
");

$stmt->execute([$course_id]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    die("Course Not Found");
}

/* Batches */
$batchStmt = $conn->prepare("
    SELECT *
    FROM batches
    WHERE course_id = ?
    AND status = 'active'
    ORDER BY start_date ASC
");

$batchStmt->execute([$course_id]);
$batches = $batchStmt->fetchAll(PDO::FETCH_ASSOC);

/* Student Login Check */
$isLoggedIn = isset($_SESSION['student_id']);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($course['title']) ?> | TechStudy
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background: #f5f7fb;
            font-family: Arial, sans-serif;
        }

        .course-header {
            background: linear-gradient(
                135deg,
                #111827,
                #2563eb
            );
            color: white;
            padding: 60px 0;
        }

        .course-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
        }

        .price {
            font-size: 32px;
            font-weight: bold;
            color: #2563eb;
        }

        .info-box {
            background: #f8fafc;
            padding: 18px;
            border-radius: 10px;
            margin-bottom: 15px;
        }

        .batch-card {
            border: 1px solid #ddd;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            background: white;
        }

        .btn-enroll {
            background: #2563eb;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: bold;
        }

        .btn-enroll:hover {
            background: #1d4ed8;
            color: white;
        }

    </style>

</head>

<body>


<!-- Navbar -->

<nav class="navbar navbar-expand-lg bg-dark navbar-dark">

    <div class="container">

        <a class="navbar-brand fw-bold"
           href="index.php">
            TECHSTUDY
        </a>

        <div>

            <a href="courses.php"
               class="btn btn-outline-light btn-sm">
                All Courses
            </a>

            <?php if ($isLoggedIn): ?>

                <a href="dashboard.php"
                   class="btn btn-primary btn-sm">
                    Dashboard
                </a>

            <?php else: ?>

                <a href="login.php"
                   class="btn btn-primary btn-sm">
                    Login
                </a>

            <?php endif; ?>

        </div>

    </div>

</nav>


<!-- Course Header -->

<section class="course-header">

    <div class="container">

        <div class="row align-items-center">

            <div class="col-md-8">

                <h1 class="fw-bold">

                    <?= htmlspecialchars($course['title']) ?>

                </h1>

                <p class="lead mt-3">

                    <?= htmlspecialchars($course['description']) ?>

                </p>

            </div>

            <div class="col-md-4 text-center">

                <?php if (!empty($course['thumbnail'])): ?>

                    <img
                        src="<?= htmlspecialchars($course['thumbnail']) ?>"
                        class="img-fluid rounded"
                        style="max-height:220px;"
                        alt="Course Thumbnail"
                    >

                <?php endif; ?>

            </div>

        </div>

    </div>

</section>


<!-- Course Details -->

<div class="container py-5">

    <div class="row g-4">


        <!-- Left Side -->

        <div class="col-lg-8">

            <div class="course-card">

                <h3 class="mb-4">
                    Course Overview
                </h3>


                <div class="row">

                    <div class="col-md-4">

                        <div class="info-box">

                            🎥 <strong>
                                <?= $course['total_lectures'] ?>
                            </strong>

                            <br>

                            Total Lectures

                        </div>

                    </div>


                    <div class="col-md-4">

                        <div class="info-box">

                            👨‍🎓 <strong>
                                <?= $course['enrolled_students'] ?>
                            </strong>

                            <br>

                            Students Enrolled

                        </div>

                    </div>


                    <div class="col-md-4">

                        <div class="info-box">

                            📚 <strong>
                                Online
                            </strong>

                            <br>

                            Learning Mode

                        </div>

                    </div>

                </div>


                <hr>


                <h4>
                    About This Course
                </h4>

                <p class="text-muted">

                    <?= nl2br(
                        htmlspecialchars($course['description'])
                    ) ?>

                </p>

            </div>


            <!-- Batches -->

            <div class="course-card mt-4">

                <h3 class="mb-4">
                    Available Online Batches
                </h3>


                <?php if (count($batches) > 0): ?>

                    <?php foreach ($batches as $batch): ?>

                        <div class="batch-card">

                            <h5 class="fw-bold">

                                <?= htmlspecialchars(
                                    $batch['batch_name']
                                ) ?>

                            </h5>

                            <p class="mb-1">

                                📅 Start Date:

                                <?= htmlspecialchars(
                                    $batch['start_date']
                                ) ?>

                            </p>

                            <p class="mb-1">

                                📅 End Date:

                                <?= htmlspecialchars(
                                    $batch['end_date']
                                ) ?>

                            </p>

                            <p class="mb-3">

                                💰 Batch Price:

                                <strong>
                                    ₹<?= number_format(
                                        $batch['price'],
                                        2
                                    ) ?>
                                </strong>

                            </p>


                            <?php if ($isLoggedIn): ?>

                                <a
                                    href="checkout.php?course_id=<?= $course_id ?>&batch_id=<?= $batch['id'] ?>"
                                    class="btn btn-enroll"
                                >
                                    Enroll Now
                                </a>

                            <?php else: ?>

                                <a
                                    href="login.php"
                                    class="btn btn-enroll"
                                >
                                    Login to Enroll
                                </a>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="alert alert-info">

                        No online batch is currently available.

                    </div>

                <?php endif; ?>

            </div>

        </div>


        <!-- Right Side -->

        <div class="col-lg-4">

            <div class="course-card">

                <h5>
                    Course Price
                </h5>

                <div class="price">

                    ₹<?= number_format(
                        $course['price'],
                        2
                    ) ?>

                </div>

                <hr>

                <p>
                    ✅ Recorded Classes
                </p>

                <p>
                    ✅ Online Learning
                </p>

                <p>
                    ✅ Study Material
                </p>

                <p>
                    ✅ Student Dashboard
                </p>

                <p>
                    ✅ Progress Tracking
                </p>


                <?php if ($isLoggedIn): ?>

                    <a
                        href="checkout.php?course_id=<?= $course_id ?>"
                        class="btn btn-enroll w-100 mt-3"
                    >
                        Buy Course
                    </a>

                <?php else: ?>

                    <a
                        href="login.php"
                        class="btn btn-enroll w-100 mt-3"
                    >
                        Login to Buy
                    </a>

                <?php endif; ?>

            </div>

        </div>

    </div>

</div>


</body>

</html>