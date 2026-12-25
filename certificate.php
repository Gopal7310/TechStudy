<?php
session_start();

require_once "config/database.php";

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit;
}

$student_id = (int)$_SESSION['student_id'];

$course_id = isset($_GET['course_id'])
    ? (int)$_GET['course_id']
    : 0;

if ($course_id <= 0) {
    die("Invalid course.");
}


/* =========================
   CHECK ENROLLMENT
========================= */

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

if (!$stmt->fetchColumn()) {
    die("You are not enrolled in this course.");
}


/* =========================
   COURSE
========================= */

$stmt = $conn->prepare("
    SELECT
        id,
        title
    FROM courses
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$course_id]);

$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    die("Course not found.");
}


/* =========================
   TOTAL LECTURES
========================= */

$stmt = $conn->prepare("
    SELECT COUNT(*)
    FROM lectures
    WHERE course_id = ?
      AND status = 'active'
");

$stmt->execute([$course_id]);

$totalLectures = (int)$stmt->fetchColumn();


/* =========================
   COMPLETED LECTURES
========================= */

$stmt = $conn->prepare("
    SELECT COUNT(*)
    FROM lecture_progress lp

    INNER JOIN lectures l
        ON lp.lecture_id = l.id

    WHERE lp.student_id = ?
      AND l.course_id = ?
      AND l.status = 'active'
      AND lp.completed = 1
");

$stmt->execute([
    $student_id,
    $course_id
]);

$completedLectures = (int)$stmt->fetchColumn();


/* =========================
   COMPLETION CHECK
========================= */

if (
    $totalLectures <= 0 ||
    $completedLectures < $totalLectures
) {

    $progress = $totalLectures > 0
        ? round(
            ($completedLectures / $totalLectures) * 100
        )
        : 0;

    die(
        "Certificate is available only after completing the course. Current progress: "
        . $progress
        . "%"
    );
}


/* =========================
   GET STUDENT
========================= */

$stmt = $conn->prepare("
    SELECT name
    FROM students
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$student_id]);

$studentName = $stmt->fetchColumn();


/* =========================
   GET / CREATE CERTIFICATE
========================= */

$stmt = $conn->prepare("
    SELECT
        id,
        certificate_id,
        issued_at
    FROM certificates
    WHERE student_id = ?
      AND course_id = ?
    LIMIT 1
");

$stmt->execute([
    $student_id,
    $course_id
]);

$certificate = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$certificate) {

    do {

        $certificateId =
            "TECH-"
            . date("Y")
            . "-"
            . strtoupper(
                substr(
                    bin2hex(random_bytes(6)),
                    0,
                    10
                )
            );

        $check = $conn->prepare("
            SELECT id
            FROM certificates
            WHERE certificate_id = ?
            LIMIT 1
        ");

        $check->execute([$certificateId]);

    } while ($check->fetchColumn());


    $stmt = $conn->prepare("
        INSERT INTO certificates
        (
            certificate_id,
            student_id,
            course_id,
            issued_at
        )
        VALUES (?, ?, ?, NOW())
    ");

    $stmt->execute([
        $certificateId,
        $student_id,
        $course_id
    ]);


    $certificate = [
        'certificate_id' => $certificateId,
        'issued_at' => date('Y-m-d H:i:s')
    ];
}


/* =========================
   VERIFICATION URL
========================= */

$verificationUrl =
    "http://localhost/techstudy/verify-certificate.php?certificate_id="
    . urlencode($certificate['certificate_id']);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>
Certificate - TechStudy
</title>

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">


<!-- QR CODE LIBRARY -->

<script
src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js">
</script>


<style>

body {

    background: #eef1f5;

}


.certificate-wrapper {

    max-width: 1100px;

    margin: 40px auto;

}


.certificate {

    background: white;

    min-height: 700px;

    padding: 55px;

    position: relative;

    border: 12px solid #1d4ed8;

    box-shadow:
        0 10px 40px rgba(0,0,0,.15);

    text-align: center;

}


.certificate-inner {

    border: 3px solid #d4af37;

    min-height: 580px;

    padding: 50px 30px;

}


.brand {

    font-size: 30px;

    font-weight: 800;

    color: #1d4ed8;

}


.certificate-title {

    font-size: 50px;

    font-weight: 800;

    margin-top: 25px;

    letter-spacing: 3px;

}


.subtitle {

    color: #6c757d;

    font-size: 18px;

}


.student-name {

    font-size: 42px;

    font-weight: 700;

    color: #111827;

    margin: 25px 0;

}


.course-name {

    font-size: 28px;

    font-weight: 700;

    color: #1d4ed8;

}


.certificate-id {

    font-family: monospace;

    font-weight: 700;

}


.qr-box {

    position: absolute;

    right: 35px;

    bottom: 30px;

}


.signature {

    margin-top: 45px;

}


@media print {

    body {

        background: white;

    }

    .no-print {

        display: none !important;

    }

    .certificate-wrapper {

        margin: 0;

        max-width: none;

    }

    .certificate {

        box-shadow: none;

        min-height: 100vh;

    }

}

</style>

</head>


<body>


<div class="container no-print mt-4">

<div class="d-flex justify-content-between">

<a
href="dashboard.php"
class="btn btn-outline-secondary"
>
← Dashboard
</a>


<div>

<button
onclick="window.print()"
class="btn btn-primary"
>
🖨️ Print / Save PDF
</button>


<a
href="verify-certificate.php?certificate_id=<?= urlencode($certificate['certificate_id']) ?>"
class="btn btn-success"
>
🔎 Verify
</a>

</div>

</div>

</div>


<div class="certificate-wrapper">

<div class="certificate">

<div class="certificate-inner">


<div class="brand">
🎓 TECHSTUDY
</div>


<div class="subtitle mt-2">
Learn • Code • Grow
</div>


<div class="certificate-title">
CERTIFICATE
</div>


<div class="subtitle">
OF COMPLETION
</div>


<p class="mt-4 mb-0">
This certificate is proudly presented to
</p>


<div class="student-name">

<?= htmlspecialchars($studentName) ?>

</div>


<p>
for successfully completing the course
</p>


<div class="course-name">

<?= htmlspecialchars($course['title']) ?>

</div>


<div class="mt-4">

<strong>
100% Course Completion
</strong>

</div>


<div class="row mt-5 align-items-end">


<div class="col-md-4">

<div class="signature">

____________________

</div>

<small>
TechStudy
</small>

</div>


<div class="col-md-4">

<strong>
Issue Date
</strong>

<br>

<?= date(
    "d M Y",
    strtotime($certificate['issued_at'])
) ?>

</div>


<div class="col-md-4">

<strong>
Certificate ID
</strong>

<br>

<span class="certificate-id">

<?= htmlspecialchars(
    $certificate['certificate_id']
) ?>

</span>

</div>


</div>


<!-- QR -->

<div class="qr-box">

<div id="qrcode"></div>

<small class="d-block mt-1">
Scan to Verify
</small>

</div>


</div>

</div>

</div>


<script>

new QRCode(
    document.getElementById("qrcode"),
    {
        text: <?= json_encode($verificationUrl) ?>,
        width: 90,
        height: 90
    }
);

</script>


</body>

</html>