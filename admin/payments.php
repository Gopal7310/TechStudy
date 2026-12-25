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
   Fetch Payments
-------------------------------- */

$stmt = $conn->query("
    SELECT

        p.id,
        p.amount,
        p.payment_id,
        p.order_id,
        p.status,
        p.paid_at,
        p.created_at,

        s.name AS student_name,
        s.email AS student_email,

        c.title AS course_title

    FROM payments p

    INNER JOIN students s
        ON p.student_id = s.id

    INNER JOIN courses c
        ON p.course_id = c.id

    ORDER BY p.created_at DESC
");

$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* --------------------------------
   Statistics
-------------------------------- */

$totalPayments = count($payments);

$successPayments = 0;
$createdPayments = 0;
$failedPayments = 0;

$totalRevenue = 0;


foreach ($payments as $payment) {

    if ($payment['status'] === 'success') {

        $successPayments++;

        $totalRevenue += (float) $payment['amount'];
    }

    if ($payment['status'] === 'created') {
        $createdPayments++;
    }

    if ($payment['status'] === 'failed') {
        $failedPayments++;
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
        Payments | TechStudy Admin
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

        .payment-id {
            font-size: 13px;
            word-break: break-all;
        }

        .order-id {
            font-size: 13px;
            word-break: break-all;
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
                💳 Payment Management
            </h2>


            <!-- =========================
                 STATISTICS
            ========================== -->

            <div class="row mb-4">


                <!-- Total -->

                <div class="col-md-3 mb-3">

                    <div class="stat-card bg-primary">

                        <h6>
                            Total Payments
                        </h6>

                        <h2>
                            <?= $totalPayments ?>
                        </h2>

                    </div>

                </div>


                <!-- Success -->

                <div class="col-md-3 mb-3">

                    <div class="stat-card bg-success">

                        <h6>
                            Successful
                        </h6>

                        <h2>
                            <?= $successPayments ?>
                        </h2>

                    </div>

                </div>


                <!-- Pending -->

                <div class="col-md-3 mb-3">

                    <div class="stat-card bg-warning text-dark">

                        <h6>
                            Created / Pending
                        </h6>

                        <h2>
                            <?= $createdPayments ?>
                        </h2>

                    </div>

                </div>


                <!-- Revenue -->

                <div class="col-md-3 mb-3">

                    <div class="stat-card bg-dark">

                        <h6>
                            Total Revenue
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
                 PAYMENT TABLE
            ========================== -->

            <div class="card p-4">


                <div
                    class="d-flex justify-content-between align-items-center mb-4"
                >

                    <h4 class="mb-0">
                        Payment History
                    </h4>

                    <span class="badge bg-primary">

                        <?= $totalPayments ?>
                        Transactions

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
                                    Course
                                </th>

                                <th>
                                    Amount
                                </th>

                                <th>
                                    Payment ID
                                </th>

                                <th>
                                    Order ID
                                </th>

                                <th>
                                    Status
                                </th>

                                <th>
                                    Paid At
                                </th>

                                <th>
                                    Created
                                </th>

                            </tr>

                        </thead>


                        <tbody>


                            <?php if (
                                count($payments) > 0
                            ): ?>


                                <?php foreach (
                                    $payments as $payment
                                ): ?>


                                    <tr>


                                        <!-- ID -->

                                        <td>
                                            <?= $payment['id'] ?>
                                        </td>


                                        <!-- Student -->

                                        <td>

                                            <strong>

                                                <?= htmlspecialchars(
                                                    $payment[
                                                        'student_name'
                                                    ]
                                                ) ?>

                                            </strong>

                                            <br>

                                            <small
                                                class="text-muted"
                                            >

                                                <?= htmlspecialchars(
                                                    $payment[
                                                        'student_email'
                                                    ]
                                                ) ?>

                                            </small>

                                        </td>


                                        <!-- Course -->

                                        <td>

                                            <?= htmlspecialchars(
                                                $payment[
                                                    'course_title'
                                                ]
                                            ) ?>

                                        </td>


                                        <!-- Amount -->

                                        <td>

                                            <strong>

                                                ₹<?= number_format(
                                                    $payment['amount'],
                                                    2
                                                ) ?>

                                            </strong>

                                        </td>


                                        <!-- Payment ID -->

                                        <td>

                                            <?php if (
                                                !empty(
                                                    $payment[
                                                        'payment_id'
                                                    ]
                                                )
                                            ): ?>

                                                <span
                                                    class="payment-id"
                                                >

                                                    <?= htmlspecialchars(
                                                        $payment[
                                                            'payment_id'
                                                        ]
                                                    ) ?>

                                                </span>

                                            <?php else: ?>

                                                <span
                                                    class="text-muted"
                                                >
                                                    -
                                                </span>

                                            <?php endif; ?>

                                        </td>


                                        <!-- Order ID -->

                                        <td>

                                            <?php if (
                                                !empty(
                                                    $payment[
                                                        'order_id'
                                                    ]
                                                )
                                            ): ?>

                                                <span
                                                    class="order-id"
                                                >

                                                    <?= htmlspecialchars(
                                                        $payment[
                                                            'order_id'
                                                        ]
                                                    ) ?>

                                                </span>

                                            <?php else: ?>

                                                <span
                                                    class="text-muted"
                                                >
                                                    -
                                                </span>

                                            <?php endif; ?>

                                        </td>


                                        <!-- Status -->

                                        <td>

                                            <?php
                                            $status =
                                                $payment['status'];
                                            ?>


                                            <?php if (
                                                $status === 'success'
                                            ): ?>

                                                <span
                                                    class="badge bg-success"
                                                >

                                                    ✓ Success

                                                </span>

                                            <?php elseif (
                                                $status === 'created'
                                            ): ?>

                                                <span
                                                    class="badge bg-warning text-dark"
                                                >

                                                    ⏳ Created

                                                </span>

                                            <?php elseif (
                                                $status === 'failed'
                                            ): ?>

                                                <span
                                                    class="badge bg-danger"
                                                >

                                                    ✕ Failed

                                                </span>

                                            <?php else: ?>

                                                <span
                                                    class="badge bg-secondary"
                                                >

                                                    <?= htmlspecialchars(
                                                        $status
                                                    ) ?>

                                                </span>

                                            <?php endif; ?>

                                        </td>


                                        <!-- Paid At -->

                                        <td>

                                            <?php if (
                                                !empty(
                                                    $payment['paid_at']
                                                )
                                            ): ?>

                                                <?= date(
                                                    'd M Y, h:i A',
                                                    strtotime(
                                                        $payment[
                                                            'paid_at'
                                                        ]
                                                    )
                                                ) ?>

                                            <?php else: ?>

                                                -

                                            <?php endif; ?>

                                        </td>


                                        <!-- Created At -->

                                        <td>

                                            <?= date(
                                                'd M Y, h:i A',
                                                strtotime(
                                                    $payment[
                                                        'created_at'
                                                    ]
                                                )
                                            ) ?>

                                        </td>


                                    </tr>


                                <?php endforeach; ?>


                            <?php else: ?>


                                <tr>

                                    <td
                                        colspan="9"
                                        class="text-center py-5"
                                    >

                                        <h5>
                                            No payment records
                                        </h5>

                                        <p class="text-muted mb-0">
                                            Payment transactions will
                                            appear here.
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