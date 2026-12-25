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
   Basic Statistics
-------------------------------- */

$totalStudents = (int) $conn->query("
    SELECT COUNT(*)
    FROM students
")->fetchColumn();


$totalCourses = (int) $conn->query("
    SELECT COUNT(*)
    FROM courses
")->fetchColumn();


$totalBatches = (int) $conn->query("
    SELECT COUNT(*)
    FROM batches
")->fetchColumn();


$totalEnrollments = (int) $conn->query("
    SELECT COUNT(*)
    FROM enrollments
    WHERE payment_status = 'paid'
")->fetchColumn();


$totalRevenue = (float) $conn->query("
    SELECT COALESCE(SUM(amount), 0)
    FROM payments
    WHERE status = 'success'
")->fetchColumn();


/* --------------------------------
   Monthly Revenue
-------------------------------- */

$monthlyRevenueStmt = $conn->query("
    SELECT

        DATE_FORMAT(paid_at, '%Y-%m') AS month,
        SUM(amount) AS revenue

    FROM payments

    WHERE
        status = 'success'
        AND paid_at IS NOT NULL

    GROUP BY
        DATE_FORMAT(paid_at, '%Y-%m')

    ORDER BY month ASC
");

$monthlyRevenue =
    $monthlyRevenueStmt->fetchAll(PDO::FETCH_ASSOC);


/* --------------------------------
   Monthly Enrollments
-------------------------------- */

$monthlyEnrollmentStmt = $conn->query("
    SELECT

        DATE_FORMAT(enrolled_at, '%Y-%m') AS month,
        COUNT(*) AS total

    FROM enrollments

    WHERE payment_status = 'paid'

    GROUP BY
        DATE_FORMAT(enrolled_at, '%Y-%m')

    ORDER BY month ASC
");

$monthlyEnrollments =
    $monthlyEnrollmentStmt->fetchAll(PDO::FETCH_ASSOC);


/* --------------------------------
   Course-wise Enrollment
-------------------------------- */

$courseEnrollmentStmt = $conn->query("
    SELECT

        c.title,

        COUNT(e.id) AS total_students

    FROM courses c

    LEFT JOIN enrollments e
        ON c.id = e.course_id
        AND e.payment_status = 'paid'

    GROUP BY
        c.id,
        c.title

    ORDER BY
        total_students DESC
");

$courseEnrollments =
    $courseEnrollmentStmt->fetchAll(PDO::FETCH_ASSOC);


/* --------------------------------
   Recent Payments
-------------------------------- */

$recentPaymentStmt = $conn->query("
    SELECT

        p.amount,
        p.payment_id,
        p.paid_at,

        s.name AS student_name,

        c.title AS course_title

    FROM payments p

    INNER JOIN students s
        ON p.student_id = s.id

    INNER JOIN courses c
        ON p.course_id = c.id

    WHERE p.status = 'success'

    ORDER BY p.paid_at DESC

    LIMIT 10
");

$recentPayments =
    $recentPaymentStmt->fetchAll(PDO::FETCH_ASSOC);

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
        Reports | TechStudy Admin
    </title>


    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <script
        src="https://cdn.jsdelivr.net/npm/chart.js"
    ></script>


    <style>

        body {
            background: #f5f7fb;
        }

        .sidebar {
            min-height: 100vh;
            background: #111827;
            padding: 25px 15px;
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
            padding: 22px;
            color: white;
            box-shadow:
                0 5px 20px rgba(0,0,0,0.08);
        }

        .report-card {
            border: none;
            border-radius: 15px;
            box-shadow:
                0 5px 20px rgba(0,0,0,0.06);
        }

        .chart-box {
            height: 350px;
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

            <a href="reports.php">
                📈 Reports
            </a>

            <a href="logout.php">
                🚪 Logout
            </a>

        </div>


        <!-- =========================
             CONTENT
        ========================== -->

        <div class="col-md-10 content">


            <h2 class="mb-4">
                📈 Reports & Analytics
            </h2>


            <!-- =========================
                 STAT CARDS
            ========================== -->

            <div class="row mb-4">


                <div class="col-md-4 mb-3">

                    <div class="stat-card bg-primary">

                        <h6>
                            👨‍🎓 Total Students
                        </h6>

                        <h2>
                            <?= $totalStudents ?>
                        </h2>

                    </div>

                </div>


                <div class="col-md-4 mb-3">

                    <div class="stat-card bg-success">

                        <h6>
                            📚 Total Courses
                        </h6>

                        <h2>
                            <?= $totalCourses ?>
                        </h2>

                    </div>

                </div>


                <div class="col-md-4 mb-3">

                    <div class="stat-card bg-info text-dark">

                        <h6>
                            🎓 Total Batches
                        </h6>

                        <h2>
                            <?= $totalBatches ?>
                        </h2>

                    </div>

                </div>


                <div class="col-md-4 mb-3">

                    <div class="stat-card bg-warning text-dark">

                        <h6>
                            📝 Paid Enrollments
                        </h6>

                        <h2>
                            <?= $totalEnrollments ?>
                        </h2>

                    </div>

                </div>


                <div class="col-md-4 mb-3">

                    <div class="stat-card bg-dark">

                        <h6>
                            💰 Total Revenue
                        </h6>

                        <h2>
                            ₹<?= number_format(
                                $totalRevenue,
                                2
                            ) ?>
                        </h2>

                    </div>

                </div>


            </div>


            <!-- =========================
                 CHARTS
            ========================== -->

            <div class="row">


                <!-- Revenue Chart -->

                <div class="col-md-6 mb-4">

                    <div class="card report-card p-4">

                        <h4 class="mb-4">
                            💰 Monthly Revenue
                        </h4>


                        <div class="chart-box">

                            <canvas
                                id="revenueChart"
                            ></canvas>

                        </div>

                    </div>

                </div>


                <!-- Enrollment Chart -->

                <div class="col-md-6 mb-4">

                    <div class="card report-card p-4">

                        <h4 class="mb-4">
                            📝 Monthly Enrollments
                        </h4>


                        <div class="chart-box">

                            <canvas
                                id="enrollmentChart"
                            ></canvas>

                        </div>

                    </div>

                </div>


            </div>


            <!-- =========================
                 COURSE REPORT
            ========================== -->

            <div class="card report-card p-4 mb-4">


                <h4 class="mb-4">
                    📚 Course-wise Enrollments
                </h4>


                <div class="table-responsive">

                    <table
                        class="table table-hover"
                    >

                        <thead class="table-dark">

                            <tr>

                                <th>
                                    #
                                </th>

                                <th>
                                    Course
                                </th>

                                <th>
                                    Paid Students
                                </th>

                            </tr>

                        </thead>


                        <tbody>


                            <?php if (
                                count($courseEnrollments) > 0
                            ): ?>


                                <?php foreach (
                                    $courseEnrollments
                                    as $index => $course
                                ): ?>

                                    <tr>

                                        <td>
                                            <?= $index + 1 ?>
                                        </td>

                                        <td>

                                            <strong>

                                                <?= htmlspecialchars(
                                                    $course['title']
                                                ) ?>

                                            </strong>

                                        </td>

                                        <td>

                                            <span
                                                class="badge bg-primary"
                                            >

                                                <?= $course[
                                                    'total_students'
                                                ] ?>

                                            </span>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>


                            <?php else: ?>

                                <tr>

                                    <td
                                        colspan="3"
                                        class="text-center"
                                    >

                                        No enrollment data.

                                    </td>

                                </tr>

                            <?php endif; ?>


                        </tbody>

                    </table>

                </div>

            </div>


            <!-- =========================
                 RECENT PAYMENTS
            ========================== -->

            <div class="card report-card p-4">


                <h4 class="mb-4">
                    💳 Recent Successful Payments
                </h4>


                <div class="table-responsive">

                    <table
                        class="table table-hover"
                    >

                        <thead class="table-dark">

                            <tr>

                                <th>
                                    Student
                                </th>

                                <th>
                                    Course
                                </th>

                                <th>
                                    Amount
                                </th>

                                <th>
                                    Payment ID
                                </th>

                                <th>
                                    Date
                                </th>

                            </tr>

                        </thead>


                        <tbody>


                            <?php if (
                                count($recentPayments) > 0
                            ): ?>


                                <?php foreach (
                                    $recentPayments
                                    as $payment
                                ): ?>

                                    <tr>

                                        <td>

                                            <?= htmlspecialchars(
                                                $payment[
                                                    'student_name'
                                                ]
                                            ) ?>

                                        </td>


                                        <td>

                                            <?= htmlspecialchars(
                                                $payment[
                                                    'course_title'
                                                ]
                                            ) ?>

                                        </td>


                                        <td>

                                            <strong>

                                                ₹<?= number_format(
                                                    $payment[
                                                        'amount'
                                                    ],
                                                    2
                                                ) ?>

                                            </strong>

                                        </td>


                                        <td>

                                            <small>

                                                <?= htmlspecialchars(
                                                    $payment[
                                                        'payment_id'
                                                    ]
                                                ) ?>

                                            </small>

                                        </td>


                                        <td>

                                            <?= date(
                                                'd M Y, h:i A',
                                                strtotime(
                                                    $payment[
                                                        'paid_at'
                                                    ]
                                                )
                                            ) ?>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>


                            <?php else: ?>

                                <tr>

                                    <td
                                        colspan="5"
                                        class="text-center"
                                    >

                                        No successful payments yet.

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


<script>

/* --------------------------------
   Revenue Chart
-------------------------------- */

const revenueLabels = <?= json_encode(
    array_column(
        $monthlyRevenue,
        'month'
    )
) ?>;


const revenueData = <?= json_encode(
    array_map(
        'floatval',
        array_column(
            $monthlyRevenue,
            'revenue'
        )
    )
) ?>;


new Chart(
    document.getElementById(
        'revenueChart'
    ),
    {

        type: 'line',

        data: {

            labels: revenueLabels,

            datasets: [

                {

                    label: 'Revenue (₹)',

                    data: revenueData,

                    tension: 0.3,

                    fill: true

                }

            ]

        },

        options: {

            responsive: true,

            maintainAspectRatio: false,

            scales: {

                y: {

                    beginAtZero: true

                }

            }

        }

    }
);


/* --------------------------------
   Enrollment Chart
-------------------------------- */

const enrollmentLabels = <?= json_encode(
    array_column(
        $monthlyEnrollments,
        'month'
    )
) ?>;


const enrollmentData = <?= json_encode(
    array_map(
        'intval',
        array_column(
            $monthlyEnrollments,
            'total'
        )
    )
) ?>;


new Chart(
    document.getElementById(
        'enrollmentChart'
    ),
    {

        type: 'bar',

        data: {

            labels: enrollmentLabels,

            datasets: [

                {

                    label: 'Enrollments',

                    data: enrollmentData

                }

            ]

        },

        options: {

            responsive: true,

            maintainAspectRatio: false,

            scales: {

                y: {

                    beginAtZero: true,

                    ticks: {

                        precision: 0

                    }

                }

            }

        }

    }
);

</script>


</body>

</html>