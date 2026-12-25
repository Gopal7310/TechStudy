<?php

require_once "../config/database.php";
require_once __DIR__ . "/header.php";


// =====================================
// DASHBOARD COUNTS
// =====================================

try {

    // Total Students
    $totalStudents = $conn
        ->query("SELECT COUNT(*) FROM students")
        ->fetchColumn();


    // Active Students
    $activeStudents = $conn
        ->query("SELECT COUNT(*) FROM students WHERE status = 'active'")
        ->fetchColumn();


    // Total Courses
    $totalCourses = $conn
        ->query("SELECT COUNT(*) FROM courses")
        ->fetchColumn();


    // Total Batches
    $totalBatches = $conn
        ->query("SELECT COUNT(*) FROM batches")
        ->fetchColumn();


    // Total Lectures
    $totalLectures = $conn
        ->query("SELECT COUNT(*) FROM lectures")
        ->fetchColumn();


    // Total Enrollments
    $totalEnrollments = $conn
        ->query("SELECT COUNT(*) FROM enrollments")
        ->fetchColumn();


    // Successful Payments
    $totalPayments = $conn
        ->query("
            SELECT COUNT(*)
            FROM payments
            WHERE status = 'success'
        ")
        ->fetchColumn();


    // Total Revenue
    $totalRevenue = $conn
        ->query("
            SELECT COALESCE(SUM(amount), 0)
            FROM payments
            WHERE status = 'success'
        ")
        ->fetchColumn();


} catch (PDOException $e) {

    $totalStudents = 0;
    $activeStudents = 0;
    $totalCourses = 0;
    $totalBatches = 0;
    $totalLectures = 0;
    $totalEnrollments = 0;
    $totalPayments = 0;
    $totalRevenue = 0;

}


// =====================================
// RECENT STUDENTS
// =====================================

try {

    $recentStudents = $conn
        ->query("
            SELECT id, name, email, status, created_at
            FROM students
            ORDER BY id DESC
            LIMIT 5
        ")
        ->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    $recentStudents = [];

}


// =====================================
// RECENT PAYMENTS
// =====================================

try {

    $recentPayments = $conn
        ->query("
            SELECT
                payments.id,
                payments.amount,
                payments.status,
                payments.created_at,
                students.name AS student_name,
                courses.title AS course_title

            FROM payments

            LEFT JOIN students
                ON payments.student_id = students.id

            LEFT JOIN courses
                ON payments.course_id = courses.id

            ORDER BY payments.id DESC

            LIMIT 5
        ")
        ->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    $recentPayments = [];

}

?>

<style>

    /* =================================
       DASHBOARD
    ================================= */

    .dashboard-title {

        font-size: 30px;

        font-weight: 700;

        color: #111827;

        margin-bottom: 5px;

    }

    .dashboard-subtitle {

        color: #6b7280;

        margin-bottom: 30px;

    }


    /* =================================
       STAT CARD
    ================================= */

    .dashboard-card {

        background: white;

        border: 1px solid #e5e7eb;

        border-radius: 15px;

        padding: 22px;

        height: 100%;

        transition: 0.2s;

    }

    .dashboard-card:hover {

        transform: translateY(-3px);

        box-shadow: 0 10px 25px rgba(0,0,0,0.07);

    }


    .dashboard-icon {

        width: 52px;

        height: 52px;

        border-radius: 12px;

        display: flex;

        align-items: center;

        justify-content: center;

        font-size: 25px;

        background: #eff6ff;

        margin-bottom: 15px;

    }


    .dashboard-number {

        font-size: 28px;

        font-weight: 700;

        color: #111827;

    }


    .dashboard-label {

        color: #6b7280;

        margin-top: 4px;

    }


    /* =================================
       SECTION CARD
    ================================= */

    .section-card {

        background: white;

        border: 1px solid #e5e7eb;

        border-radius: 15px;

        overflow: hidden;

    }


    .section-header {

        padding: 20px;

        border-bottom: 1px solid #e5e7eb;

        display: flex;

        justify-content: space-between;

        align-items: center;

    }


    .section-header h5 {

        margin: 0;

        font-weight: 700;

    }


    .section-body {

        padding: 0;

    }


    /* =================================
       TABLE
    ================================= */

    .dashboard-table {

        margin-bottom: 0;

    }


    .dashboard-table th {

        background: #f9fafb;

        color: #374151;

        font-size: 14px;

        white-space: nowrap;

    }


    .dashboard-table td {

        vertical-align: middle;

    }


    /* =================================
       QUICK ACTION
    ================================= */

    .quick-action {

        display: block;

        text-decoration: none;

        background: white;

        border: 1px solid #e5e7eb;

        border-radius: 12px;

        padding: 18px;

        color: #111827;

        transition: 0.2s;

    }


    .quick-action:hover {

        border-color: #2563eb;

        transform: translateY(-2px);

        color: #2563eb;

    }


    .quick-icon {

        font-size: 28px;

        margin-bottom: 8px;

    }


</style>


<!-- =====================================
     DASHBOARD HEADER
===================================== -->

<div>

    <div class="dashboard-title">

        Admin Dashboard

    </div>

    <div class="dashboard-subtitle">

        Welcome to TechStudy Admin Panel 👋

    </div>

</div>


<!-- =====================================
     STAT CARDS
===================================== -->

<div class="row g-4 mb-4">


    <!-- STUDENTS -->

    <div class="col-lg-3 col-md-6">

        <div class="dashboard-card">

            <div class="dashboard-icon">
                👨‍🎓
            </div>

            <div class="dashboard-number">

                <?= (int) $totalStudents; ?>

            </div>

            <div class="dashboard-label">

                Total Students

            </div>

        </div>

    </div>


    <!-- COURSES -->

    <div class="col-lg-3 col-md-6">

        <div class="dashboard-card">

            <div class="dashboard-icon">
                📚
            </div>

            <div class="dashboard-number">

                <?= (int) $totalCourses; ?>

            </div>

            <div class="dashboard-label">

                Total Courses

            </div>

        </div>

    </div>


    <!-- BATCHES -->

    <div class="col-lg-3 col-md-6">

        <div class="dashboard-card">

            <div class="dashboard-icon">
                👥
            </div>

            <div class="dashboard-number">

                <?= (int) $totalBatches; ?>

            </div>

            <div class="dashboard-label">

                Total Batches

            </div>

        </div>

    </div>


    <!-- ENROLLMENTS -->

    <div class="col-lg-3 col-md-6">

        <div class="dashboard-card">

            <div class="dashboard-icon">
                📝
            </div>

            <div class="dashboard-number">

                <?= (int) $totalEnrollments; ?>

            </div>

            <div class="dashboard-label">

                Total Enrollments

            </div>

        </div>

    </div>

</div>



<!-- =====================================
     SECOND ROW
===================================== -->

<div class="row g-4 mb-4">


    <!-- LECTURES -->

    <div class="col-lg-4 col-md-6">

        <div class="dashboard-card">

            <div class="dashboard-icon">
                🎥
            </div>

            <div class="dashboard-number">

                <?= (int) $totalLectures; ?>

            </div>

            <div class="dashboard-label">

                Total Lectures

            </div>

        </div>

    </div>


    <!-- PAYMENTS -->

    <div class="col-lg-4 col-md-6">

        <div class="dashboard-card">

            <div class="dashboard-icon">
                💳
            </div>

            <div class="dashboard-number">

                <?= (int) $totalPayments; ?>

            </div>

            <div class="dashboard-label">

                Successful Payments

            </div>

        </div>

    </div>


    <!-- REVENUE -->

    <div class="col-lg-4 col-md-6">

        <div class="dashboard-card">

            <div class="dashboard-icon">
                💰
            </div>

            <div class="dashboard-number">

                ₹<?= number_format((float) $totalRevenue, 2); ?>

            </div>

            <div class="dashboard-label">

                Total Revenue

            </div>

        </div>

    </div>

</div>



<!-- =====================================
     QUICK ACTIONS
===================================== -->

<div class="section-card mb-4">

    <div class="section-header">

        <h5>
            Quick Actions
        </h5>

    </div>


    <div class="p-4">

        <div class="row g-3">


            <div class="col-lg-3 col-md-6">

                <a
                    href="students.php"
                    class="quick-action"
                >

                    <div class="quick-icon">
                        👨‍🎓
                    </div>

                    <strong>
                        Manage Students
                    </strong>

                    <div class="text-muted small">
                        View and manage students
                    </div>

                </a>

            </div>


            <div class="col-lg-3 col-md-6">

                <a
                    href="courses.php"
                    class="quick-action"
                >

                    <div class="quick-icon">
                        📚
                    </div>

                    <strong>
                        Manage Courses
                    </strong>

                    <div class="text-muted small">
                        Add and manage courses
                    </div>

                </a>

            </div>


            <div class="col-lg-3 col-md-6">

                <a
                    href="batches.php"
                    class="quick-action"
                >

                    <div class="quick-icon">
                        👥
                    </div>

                    <strong>
                        Manage Batches
                    </strong>

                    <div class="text-muted small">
                        Manage online batches
                    </div>

                </a>

            </div>


            <div class="col-lg-3 col-md-6">

                <a
                    href="lectures.php"
                    class="quick-action"
                >

                    <div class="quick-icon">
                        🎥
                    </div>

                    <strong>
                        Manage Lectures
                    </strong>

                    <div class="text-muted small">
                        Add recorded classes
                    </div>

                </a>

            </div>


        </div>

    </div>

</div>



<!-- =====================================
     RECENT STUDENTS
===================================== -->

<div class="section-card mb-4">

    <div class="section-header">

        <h5>
            Recent Students
        </h5>

        <a
            href="students.php"
            class="btn btn-sm btn-primary"
        >
            View All
        </a>

    </div>


    <div class="table-responsive">

        <table class="table dashboard-table">

            <thead>

                <tr>

                    <th>#</th>

                    <th>Name</th>

                    <th>Email</th>

                    <th>Status</th>

                    <th>Registered</th>

                </tr>

            </thead>


            <tbody>


            <?php if (!empty($recentStudents)): ?>


                <?php foreach ($recentStudents as $index => $student): ?>

                    <tr>

                        <td>
                            <?= $index + 1; ?>
                        </td>


                        <td>

                            <strong>

                                <?= htmlspecialchars(
                                    $student['name'] ?? ''
                                ); ?>

                            </strong>

                        </td>


                        <td>

                            <?= htmlspecialchars(
                                $student['email'] ?? ''
                            ); ?>

                        </td>


                        <td>

                            <?php if (
                                ($student['status'] ?? '') === 'active'
                            ): ?>

                                <span class="badge bg-success">
                                    Active
                                </span>

                            <?php else: ?>

                                <span class="badge bg-danger">
                                    Blocked
                                </span>

                            <?php endif; ?>

                        </td>


                        <td>

                            <?php

                            if (!empty($student['created_at'])) {

                                echo date(
                                    "d M Y",
                                    strtotime($student['created_at'])
                                );

                            } else {

                                echo "-";

                            }

                            ?>

                        </td>

                    </tr>

                <?php endforeach; ?>


            <?php else: ?>

                <tr>

                    <td
                        colspan="5"
                        class="text-center py-4 text-muted"
                    >

                        No students found.

                    </td>

                </tr>

            <?php endif; ?>


            </tbody>

        </table>

    </div>

</div>



<!-- =====================================
     RECENT PAYMENTS
===================================== -->

<div class="section-card mb-4">

    <div class="section-header">

        <h5>
            Recent Payments
        </h5>

        <a
            href="payments.php"
            class="btn btn-sm btn-primary"
        >
            View All
        </a>

    </div>


    <div class="table-responsive">

        <table class="table dashboard-table">

            <thead>

                <tr>

                    <th>#</th>

                    <th>Student</th>

                    <th>Course</th>

                    <th>Amount</th>

                    <th>Status</th>

                    <th>Date</th>

                </tr>

            </thead>


            <tbody>


            <?php if (!empty($recentPayments)): ?>


                <?php foreach ($recentPayments as $index => $payment): ?>

                    <tr>

                        <td>
                            <?= $index + 1; ?>
                        </td>


                        <td>

                            <?= htmlspecialchars(
                                $payment['student_name']
                                ?? 'Unknown'
                            ); ?>

                        </td>


                        <td>

                            <?= htmlspecialchars(
                                $payment['course_title']
                                ?? 'Unknown Course'
                            ); ?>

                        </td>


                        <td>

                            <strong>

                                ₹<?= number_format(
                                    (float) (
                                        $payment['amount'] ?? 0
                                    ),
                                    2
                                ); ?>

                            </strong>

                        </td>


                        <td>

                            <?php if (
                                ($payment['status'] ?? '') === 'success'
                            ): ?>

                                <span class="badge bg-success">
                                    Success
                                </span>

                            <?php elseif (
                                ($payment['status'] ?? '') === 'failed'
                            ): ?>

                                <span class="badge bg-danger">
                                    Failed
                                </span>

                            <?php else: ?>

                                <span class="badge bg-warning text-dark">
                                    Created
                                </span>

                            <?php endif; ?>

                        </td>


                        <td>

                            <?php

                            if (!empty($payment['created_at'])) {

                                echo date(
                                    "d M Y",
                                    strtotime($payment['created_at'])
                                );

                            } else {

                                echo "-";

                            }

                            ?>

                        </td>

                    </tr>

                <?php endforeach; ?>


            <?php else: ?>

                <tr>

                    <td
                        colspan="6"
                        class="text-center py-4 text-muted"
                    >

                        No payments found.

                    </td>

                </tr>

            <?php endif; ?>


            </tbody>

        </table>

    </div>

</div>



<!-- =====================================
     CLOSE HEADER LAYOUT
===================================== -->

</div>

</div>

</body>

</html>