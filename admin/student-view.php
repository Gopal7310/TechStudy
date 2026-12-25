<?php

session_start();

require_once "../config/database.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$studentId = (int)($_GET['id'] ?? 0);

if ($studentId <= 0) {
    header("Location: students.php");
    exit;
}


/* =========================
   STUDENT
========================= */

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

$stmt->execute([$studentId]);

$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    header("Location: students.php");
    exit;
}


/* =========================
   ENROLLMENTS
========================= */

$stmt = $conn->prepare("
    SELECT
        e.id,
        e.payment_status,
        e.enrolled_at,

        c.id AS course_id,
        c.title AS course_title,
        c.thumbnail,
        c.price

    FROM enrollments e

    LEFT JOIN courses c
        ON e.course_id = c.id

    WHERE e.student_id = ?

    ORDER BY e.id DESC
");

$stmt->execute([$studentId]);

$enrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================
   PAYMENTS
========================= */

$stmt = $conn->prepare("
    SELECT
        p.id,
        p.amount,
        p.payment_id,
        p.order_id,
        p.status,
        p.paid_at,
        p.created_at,

        c.title AS course_title

    FROM payments p

    LEFT JOIN courses c
        ON p.course_id = c.id

    WHERE p.student_id = ?

    ORDER BY p.id DESC

    LIMIT 20
");

$stmt->execute([$studentId]);

$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================
   CERTIFICATES
========================= */

$stmt = $conn->prepare("
    SELECT
        cert.id,
        cert.certificate_id,
        cert.issued_at,
        c.title AS course_title

    FROM certificates cert

    LEFT JOIN courses c
        ON cert.course_id = c.id

    WHERE cert.student_id = ?

    ORDER BY cert.id DESC
");

$stmt->execute([$studentId]);

$certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================
   PROGRESS
========================= */

$courseProgress = [];

foreach ($enrollments as $enrollment) {

    $courseId = (int)$enrollment['course_id'];

    if ($courseId <= 0) {
        continue;
    }

    /* Total lectures */

    $stmt = $conn->prepare("
        SELECT COUNT(*)
        FROM lectures
        WHERE course_id = ?
        AND status = 'active'
    ");

    $stmt->execute([$courseId]);

    $totalLectures = (int)$stmt->fetchColumn();


    /* Completed lectures */

    $stmt = $conn->prepare("
        SELECT COUNT(*)

        FROM lecture_progress lp

        INNER JOIN lectures l
            ON lp.lecture_id = l.id

        WHERE lp.student_id = ?
        AND l.course_id = ?
        AND lp.completed = 1
        AND l.status = 'active'
    ");

    $stmt->execute([
        $studentId,
        $courseId
    ]);

    $completedLectures = (int)$stmt->fetchColumn();


    if ($totalLectures > 0) {

        $progress = round(
            ($completedLectures / $totalLectures) * 100
        );

    } else {

        $progress = 0;

    }


    $courseProgress[$courseId] = [
        'total' => $totalLectures,
        'completed' => $completedLectures,
        'progress' => $progress
    ];
}


/* =========================
   TOTAL PAYMENT
========================= */

$totalPaid = 0;

foreach ($payments as $payment) {

    if ($payment['status'] === 'success') {

        $totalPaid += (float)$payment['amount'];

    }
}

?>

<?php include "includes/header.php"; ?>


<!-- Back -->

<div class="mb-3">

    <a
        href="students.php"
        class="btn btn-light border">

        ← Back to Students

    </a>

</div>


<!-- Student Profile -->

<div class="profile-card mb-4">

    <div class="profile-left">


        <?php if (
            !empty($student['profile_image'])
        ): ?>

            <img
                src="../<?= htmlspecialchars(
                    $student['profile_image']
                ) ?>"
                class="profile-image">

        <?php else: ?>

            <div class="profile-avatar">

                <?= strtoupper(
                    substr(
                        $student['name'],
                        0,
                        1
                    )
                ) ?>

            </div>

        <?php endif; ?>


        <div class="profile-info">

            <h2>

                <?= htmlspecialchars(
                    $student['name']
                ) ?>

            </h2>

            <p>

                <?= htmlspecialchars(
                    $student['email']
                ) ?>

            </p>

            <div class="profile-meta">

                <span>
                    📞
                    <?= htmlspecialchars(
                        $student['phone'] ?: 'No phone'
                    ) ?>
                </span>

                <span>
                    📅 Joined
                    <?= date(
                        "d M Y",
                        strtotime(
                            $student['created_at']
                        )
                    ) ?>
                </span>

            </div>

        </div>

    </div>


    <div>

        <?php if (
            $student['status'] === 'active'
        ): ?>

            <span class="profile-status active">

                ● Active

            </span>

        <?php else: ?>

            <span class="profile-status blocked">

                ● Blocked

            </span>

        <?php endif; ?>

    </div>

</div>


<!-- Summary -->

<div class="row g-4 mb-4">


    <div class="col-lg-3 col-md-6">

        <div class="summary-card">

            <div class="summary-icon">
                📚
            </div>

            <div>

                <small>
                    Enrolled Courses
                </small>

                <h3>
                    <?= count($enrollments) ?>
                </h3>

            </div>

        </div>

    </div>


    <div class="col-lg-3 col-md-6">

        <div class="summary-card">

            <div class="summary-icon">
                💳
            </div>

            <div>

                <small>
                    Payments
                </small>

                <h3>
                    <?= count($payments) ?>
                </h3>

            </div>

        </div>

    </div>


    <div class="col-lg-3 col-md-6">

        <div class="summary-card">

            <div class="summary-icon">
                💰
            </div>

            <div>

                <small>
                    Total Paid
                </small>

                <h3>
                    ₹<?= number_format(
                        $totalPaid,
                        0
                    ) ?>
                </h3>

            </div>

        </div>

    </div>


    <div class="col-lg-3 col-md-6">

        <div class="summary-card">

            <div class="summary-icon">
                🏆
            </div>

            <div>

                <small>
                    Certificates
                </small>

                <h3>
                    <?= count($certificates) ?>
                </h3>

            </div>

        </div>

    </div>

</div>


<!-- Courses -->

<div class="details-card mb-4">

    <div class="details-heading">

        <div>

            <h5>
                📚 Enrolled Courses
            </h5>

            <small>
                Course-wise learning progress
            </small>

        </div>

    </div>


    <?php if (empty($enrollments)): ?>

        <div class="empty-box">

            <div>📚</div>

            <h5>
                No courses enrolled
            </h5>

            <p>
                This student has not enrolled in any course yet.
            </p>

        </div>

    <?php else: ?>

        <div class="course-list">

            <?php foreach ($enrollments as $enrollment): ?>

                <?php

                $courseId =
                    (int)$enrollment['course_id'];

                $progress =
                    $courseProgress[$courseId]
                    ?? [
                        'total' => 0,
                        'completed' => 0,
                        'progress' => 0
                    ];

                ?>

                <div class="course-item">

                    <div class="course-info">

                        <div class="course-thumb">

                            <?php if (
                                !empty(
                                    $enrollment['thumbnail']
                                )
                            ): ?>

                                <img
                                    src="../<?= htmlspecialchars(
                                        $enrollment['thumbnail']
                                    ) ?>">

                            <?php else: ?>

                                📚

                            <?php endif; ?>

                        </div>


                        <div>

                            <h6>

                                <?= htmlspecialchars(
                                    $enrollment['course_title']
                                ) ?>

                            </h6>

                            <small>

                                Enrolled:
                                <?= date(
                                    "d M Y",
                                    strtotime(
                                        $enrollment['enrolled_at']
                                    )
                                ) ?>

                            </small>

                        </div>

                    </div>


                    <div class="course-progress">

                        <div class="progress-info">

                            <span>

                                <?= $progress['completed'] ?>
                                /
                                <?= $progress['total'] ?>
                                Lectures

                            </span>

                            <strong>

                                <?= $progress['progress'] ?>%

                            </strong>

                        </div>

                        <div class="progress">

                            <div
                                class="progress-bar"
                                style="width: <?= $progress['progress'] ?>%">

                            </div>

                        </div>

                    </div>


                    <div>

                        <?php if (
                            $enrollment['payment_status']
                            === 'paid'
                        ): ?>

                            <span class="badge bg-success">
                                Paid
                            </span>

                        <?php else: ?>

                            <span class="badge bg-warning text-dark">

                                <?= htmlspecialchars(
                                    ucfirst(
                                        $enrollment[
                                            'payment_status'
                                        ]
                                    )
                                ) ?>

                            </span>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</div>


<!-- Payments -->

<div class="details-card mb-4">

    <div class="details-heading">

        <h5>
            💳 Payment History
        </h5>

        <a href="payments.php">
            View All Payments
        </a>

    </div>


    <div class="table-responsive">

        <table class="table align-middle">

            <thead>

                <tr>

                    <th>Course</th>

                    <th>Amount</th>

                    <th>Payment ID</th>

                    <th>Status</th>

                    <th>Date</th>

                </tr>

            </thead>

            <tbody>

            <?php if (empty($payments)): ?>

                <tr>

                    <td
                        colspan="5"
                        class="text-center text-muted py-4">

                        No payment history found.

                    </td>

                </tr>

            <?php else: ?>

                <?php foreach ($payments as $payment): ?>

                    <tr>

                        <td>

                            <?= htmlspecialchars(
                                $payment['course_title']
                                ?? '-'
                            ) ?>

                        </td>

                        <td>

                            <strong>

                                ₹<?= number_format(
                                    $payment['amount'],
                                    2
                                ) ?>

                            </strong>

                        </td>

                        <td>

                            <small>

                                <?= htmlspecialchars(
                                    $payment['payment_id']
                                    ?? '-'
                                ) ?>

                            </small>

                        </td>

                        <td>

                            <?php if (
                                $payment['status']
                                === 'success'
                            ): ?>

                                <span class="badge bg-success">
                                    Success
                                </span>

                            <?php elseif (
                                $payment['status']
                                === 'failed'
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

                            <?= date(
                                "d M Y",
                                strtotime(
                                    $payment['created_at']
                                )
                            ) ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>


<!-- Certificates -->

<div class="details-card mb-4">

    <div class="details-heading">

        <h5>
            🏆 Certificates
        </h5>

    </div>


    <?php if (empty($certificates)): ?>

        <div class="empty-box">

            <div>🏆</div>

            <h5>
                No certificates
            </h5>

            <p>
                This student has not received any certificate yet.
            </p>

        </div>

    <?php else: ?>

        <div class="certificate-list">

            <?php foreach ($certificates as $certificate): ?>

                <div class="certificate-item">

                    <div class="certificate-icon">
                        🏆
                    </div>

                    <div>

                        <strong>

                            <?= htmlspecialchars(
                                $certificate['course_title']
                            ) ?>

                        </strong>

                        <small>

                            Certificate ID:
                            <?= htmlspecialchars(
                                $certificate['certificate_id']
                            ) ?>

                        </small>

                    </div>

                    <div class="certificate-date">

                        <?= date(
                            "d M Y",
                            strtotime(
                                $certificate['issued_at']
                            )
                        ) ?>

                    </div>

                    <a
                        href="../verify-certificate.php?certificate_id=<?= urlencode($certificate['certificate_id']) ?>"
                        target="_blank"
                        class="btn btn-sm btn-outline-primary">

                        Verify

                    </a>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</div>


<style>

.profile-card {

    background: white;

    border: 1px solid #eef0f4;

    border-radius: 18px;

    padding: 28px;

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 20px;

    box-shadow: 0 4px 18px rgba(15,23,42,.04);

}

.profile-left {

    display: flex;

    align-items: center;

    gap: 20px;

}

.profile-avatar {

    width: 90px;

    height: 90px;

    border-radius: 50%;

    background: #2563eb;

    color: white;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 34px;

    font-weight: 800;

}

.profile-image {

    width: 90px;

    height: 90px;

    border-radius: 50%;

    object-fit: cover;

}

.profile-info h2 {

    margin: 0 0 5px;

    font-weight: 800;

}

.profile-info p {

    margin: 0 0 10px;

    color: #64748b;

}

.profile-meta {

    display: flex;

    flex-wrap: wrap;

    gap: 15px;

    color: #64748b;

    font-size: 13px;

}

.profile-status {

    padding: 8px 14px;

    border-radius: 20px;

    font-size: 13px;

    font-weight: 600;

}

.profile-status.active {

    background: #dcfce7;

    color: #166534;

}

.profile-status.blocked {

    background: #fee2e2;

    color: #991b1b;

}


/* Summary */

.summary-card {

    background: white;

    border: 1px solid #eef0f4;

    border-radius: 15px;

    padding: 20px;

    display: flex;

    align-items: center;

    gap: 14px;

}

.summary-icon {

    width: 48px;

    height: 48px;

    border-radius: 12px;

    background: #eff6ff;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 21px;

}

.summary-card small {

    color: #64748b;

}

.summary-card h3 {

    margin: 3px 0 0;

    font-weight: 800;

}


/* Details */

.details-card {

    background: white;

    border: 1px solid #eef0f4;

    border-radius: 16px;

    padding: 22px;

    box-shadow: 0 4px 18px rgba(15,23,42,.04);

}

.details-heading {

    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 20px;

}

.details-heading h5 {

    margin: 0;

    font-weight: 700;

}

.details-heading a {

    font-size: 13px;

    text-decoration: none;

}


/* Course */

.course-list {

    display: flex;

    flex-direction: column;

    gap: 12px;

}

.course-item {

    display: grid;

    grid-template-columns: 1.4fr 1fr auto;

    align-items: center;

    gap: 20px;

    padding: 15px;

    background: #f8fafc;

    border-radius: 12px;

}

.course-info {

    display: flex;

    align-items: center;

    gap: 12px;

}

.course-thumb {

    width: 55px;

    height: 45px;

    border-radius: 8px;

    background: #dbeafe;

    display: flex;

    align-items: center;

    justify-content: center;

    overflow: hidden;

}

.course-thumb img {

    width: 100%;

    height: 100%;

    object-fit: cover;

}

.course-info h6 {

    margin: 0 0 4px;

    font-weight: 700;

}

.course-info small {

    color: #94a3b8;

}

.progress-info {

    display: flex;

    justify-content: space-between;

    font-size: 12px;

    margin-bottom: 6px;

}

.progress-info span {

    color: #64748b;

}

.progress {

    height: 7px;

    border-radius: 10px;

}

.progress-bar {

    background: #2563eb;

    border-radius: 10px;

}


/* Certificates */

.certificate-list {

    display: flex;

    flex-direction: column;

    gap: 10px;

}

.certificate-item {

    display: flex;

    align-items: center;

    gap: 14px;

    padding: 14px;

    background: #f8fafc;

    border-radius: 12px;

}

.certificate-icon {

    width: 45px;

    height: 45px;

    border-radius: 10px;

    background: #fef3c7;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 20px;

}

.certificate-item strong {

    display: block;

}

.certificate-item small {

    display: block;

    color: #94a3b8;

    margin-top: 3px;

}

.certificate-date {

    margin-left: auto;

    color: #64748b;

    font-size: 13px;

}


/* Empty */

.empty-box {

    text-align: center;

    padding: 35px;

    color: #94a3b8;

}

.empty-box > div {

    font-size: 40px;

}

.empty-box h5 {

    color: #475569;

    margin: 8px 0;

}

.empty-box p {

    margin: 0;

}


/* Mobile */

@media (max-width: 768px) {

    .profile-card {

        flex-direction: column;

        align-items: flex-start;

    }

    .profile-left {

        align-items: flex-start;

    }

    .course-item {

        grid-template-columns: 1fr;

    }

    .certificate-item {

        flex-wrap: wrap;

    }

    .certificate-date {

        margin-left: 0;

    }

}

</style>


<script
src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>


</div>

</div>

</body>
</html>