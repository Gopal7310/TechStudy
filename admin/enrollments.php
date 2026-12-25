<?php

session_start();

require_once "../config/database.php";


/* --------------------------------
   Admin Login Check
-------------------------------- */

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}


/* --------------------------------
   Fetch Enrollments
-------------------------------- */

$stmt = $conn->query("
    SELECT

        e.id,
        e.payment_status,
        e.enrolled_at,

        s.name AS student_name,
        s.email AS student_email,
        s.phone AS student_phone,

        c.title AS course_title,

        b.batch_name,
        b.start_date,
        b.end_date

    FROM enrollments e

    INNER JOIN students s
        ON e.student_id = s.id

    INNER JOIN courses c
        ON e.course_id = c.id

    LEFT JOIN batches b
        ON e.batch_id = b.id

    ORDER BY e.enrolled_at DESC
");

$enrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* --------------------------------
   Statistics
-------------------------------- */

$totalEnrollments = count($enrollments);

$paidEnrollments = 0;
$pendingEnrollments = 0;
$failedEnrollments = 0;

foreach ($enrollments as $enrollment) {

    if ($enrollment['payment_status'] === 'paid') {
        $paidEnrollments++;
    }

    if ($enrollment['payment_status'] === 'pending') {
        $pendingEnrollments++;
    }

    if ($enrollment['payment_status'] === 'failed') {
        $failedEnrollments++;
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
        Enrollments | TechStudy Admin
    </title>


    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <style>

        body {
            background: #f5f7fb;
        }

        .sidebar {
            min-height: 100vh;
            background: #111827;
            padding: 25px 15px;
        }

        .sidebar h3 {
            letter-spacing: 1px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 12px 15px;
            border-radius: 7px;
            margin-bottom: 5px;
        }

        .sidebar a:hover {
            background: #2563eb;
        }

        .content {
            padding: 30px;
        }

        .stat-card {
            border: none;
            border-radius: 15px;
            padding: 20px;
            color: white;
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow:
                0 5px 20px rgba(0, 0, 0, 0.06);
        }

        .student-name {
            font-weight: 600;
        }

        .table th {
            white-space: nowrap;
        }

    </style>

</head>


<body>


<div class="container-fluid">

    <div class="row">


        <!-- =========================
             SIDEBAR
        ========================== -->

        <div class="col-md-2 sidebar">

            <h3 class="text-white text-center mb-4">
                TECHSTUDY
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
                🎓 Batches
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

            <a href="logout.php">
                🚪 Logout
            </a>

        </div>


        <!-- =========================
             MAIN CONTENT
        ========================== -->

        <div class="col-md-10 content">


            <h2 class="mb-4">
                📝 Enrollment Management
            </h2>


            <!-- =========================
                 STATISTICS
            ========================== -->

            <div class="row mb-4">


                <div class="col-md-3 mb-3">

                    <div class="stat-card bg-primary">

                        <h6>
                            Total Enrollments
                        </h6>

                        <h2>
                            <?= $totalEnrollments ?>
                        </h2>

                    </div>

                </div>


                <div class="col-md-3 mb-3">

                    <div class="stat-card bg-success">

                        <h6>
                            Paid
                        </h6>

                        <h2>
                            <?= $paidEnrollments ?>
                        </h2>

                    </div>

                </div>


                <div class="col-md-3 mb-3">

                    <div class="stat-card bg-warning text-dark">

                        <h6>
                            Pending
                        </h6>

                        <h2>
                            <?= $pendingEnrollments ?>
                        </h2>

                    </div>

                </div>


                <div class="col-md-3 mb-3">

                    <div class="stat-card bg-danger">

                        <h6>
                            Failed
                        </h6>

                        <h2>
                            <?= $failedEnrollments ?>
                        </h2>

                    </div>

                </div>


            </div>


            <!-- =========================
                 ENROLLMENT TABLE
            ========================== -->

            <div class="card p-4">


                <div
                    class="d-flex justify-content-between align-items-center mb-4"
                >

                    <h4 class="mb-0">
                        All Enrollments
                    </h4>

                    <span class="badge bg-primary">
                        <?= $totalEnrollments ?> Records
                    </span>

                </div>


                <div class="table-responsive">

                    <table
                        class="table table-hover align-middle"
                    >

                        <thead class="table-dark">

                            <tr>

                                <th>
                                    #
                                </th>

                                <th>
                                    Student
                                </th>

                                <th>
                                    Contact
                                </th>

                                <th>
                                    Course
                                </th>

                                <th>
                                    Batch
                                </th>

                                <th>
                                    Batch Dates
                                </th>

                                <th>
                                    Payment
                                </th>

                                <th>
                                    Enrollment Date
                                </th>

                            </tr>

                        </thead>


                        <tbody>


                            <?php if (
                                count($enrollments) > 0
                            ): ?>


                                <?php foreach (
                                    $enrollments as $enrollment
                                ): ?>


                                    <tr>


                                        <!-- ID -->

                                        <td>
                                            <?= $enrollment['id'] ?>
                                        </td>


                                        <!-- Student -->

                                        <td>

                                            <div class="student-name">

                                                <?= htmlspecialchars(
                                                    $enrollment[
                                                        'student_name'
                                                    ]
                                                ) ?>

                                            </div>

                                            <small class="text-muted">

                                                <?= htmlspecialchars(
                                                    $enrollment[
                                                        'student_email'
                                                    ]
                                                ) ?>

                                            </small>

                                        </td>


                                        <!-- Contact -->

                                        <td>

                                            <?= htmlspecialchars(
                                                $enrollment[
                                                    'student_phone'
                                                ] ?? ''
                                            ) ?>

                                        </td>


                                        <!-- Course -->

                                        <td>

                                            <strong>

                                                <?= htmlspecialchars(
                                                    $enrollment[
                                                        'course_title'
                                                    ]
                                                ) ?>

                                            </strong>

                                        </td>


                                        <!-- Batch -->

                                        <td>

                                            <?php if (
                                                !empty(
                                                    $enrollment[
                                                        'batch_name'
                                                    ]
                                                )
                                            ): ?>

                                                <span
                                                    class="badge bg-info text-dark"
                                                >

                                                    <?= htmlspecialchars(
                                                        $enrollment[
                                                            'batch_name'
                                                        ]
                                                    ) ?>

                                                </span>

                                            <?php else: ?>

                                                <span
                                                    class="text-muted"
                                                >
                                                    Course Only
                                                </span>

                                            <?php endif; ?>

                                        </td>


                                        <!-- Batch Dates -->

                                        <td>

                                            <?php if (
                                                !empty(
                                                    $enrollment[
                                                        'start_date'
                                                    ]
                                                )
                                            ): ?>

                                                <?= date(
                                                    'd M Y',
                                                    strtotime(
                                                        $enrollment[
                                                            'start_date'
                                                        ]
                                                    )
                                                ) ?>

                                                <br>

                                                <small
                                                    class="text-muted"
                                                >

                                                    to

                                                    <?= date(
                                                        'd M Y',
                                                        strtotime(
                                                            $enrollment[
                                                                'end_date'
                                                            ]
                                                        )
                                                    ) ?>

                                                </small>

                                            <?php else: ?>

                                                -

                                            <?php endif; ?>

                                        </td>


                                        <!-- Payment Status -->

                                        <td>

                                            <?php

                                            $status =
                                                $enrollment[
                                                    'payment_status'
                                                ];

                                            ?>


                                            <?php if (
                                                $status === 'paid'
                                            ): ?>

                                                <span
                                                    class="badge bg-success"
                                                >

                                                    ✓ Paid

                                                </span>

                                            <?php elseif (
                                                $status === 'pending'
                                            ): ?>

                                                <span
                                                    class="badge bg-warning text-dark"
                                                >

                                                    ⏳ Pending

                                                </span>

                                            <?php else: ?>

                                                <span
                                                    class="badge bg-danger"
                                                >

                                                    ✕ Failed

                                                </span>

                                            <?php endif; ?>

                                        </td>


                                        <!-- Enrollment Date -->

                                        <td>

                                            <?= date(
                                                'd M Y, h:i A',
                                                strtotime(
                                                    $enrollment[
                                                        'enrolled_at'
                                                    ]
                                                )
                                            ) ?>

                                        </td>


                                    </tr>


                                <?php endforeach; ?>


                            <?php else: ?>


                                <tr>

                                    <td
                                        colspan="8"
                                        class="text-center py-5"
                                    >

                                        <h5>
                                            No enrollments found
                                        </h5>

                                        <p class="text-muted mb-0">
                                            Students will appear here
                                            after enrollment.
                                        </p>

                                    </td>

                                </tr>


                            <?php endif; ?>


                        </tbody>

                    </table>

                </div>

            </div>


        </div>

    </div>

</div>


</body>

</html>