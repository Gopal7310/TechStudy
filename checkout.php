<?php

session_start();

require_once "config/database.php";

/* Student Login Check */

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit;
}

$student_id = $_SESSION['student_id'];


/* Course ID Check */

if (!isset($_GET['course_id']) || !is_numeric($_GET['course_id'])) {
    die("Invalid Course ID");
}

$course_id = (int) $_GET['course_id'];


/* Course Fetch */

$stmt = $conn->prepare("
    SELECT *
    FROM courses
    WHERE id = ?
    AND status = 'active'
");

$stmt->execute([$course_id]);

$course = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$course) {
    die("Course Not Found");
}


/* Batch */

$batch_id = null;
$batch = null;

if (isset($_GET['batch_id']) && is_numeric($_GET['batch_id'])) {

    $batch_id = (int) $_GET['batch_id'];

    $batchStmt = $conn->prepare("
        SELECT *
        FROM batches
        WHERE id = ?
        AND course_id = ?
        AND status = 'active'
    ");

    $batchStmt->execute([
        $batch_id,
        $course_id
    ]);

    $batch = $batchStmt->fetch(PDO::FETCH_ASSOC);

    if (!$batch) {
        die("Batch Not Found");
    }
}


/* Price */

if ($batch) {

    $amount = $batch['price'];

} else {

    $amount = $course['price'];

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
        Checkout | TechStudy
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background: #f5f7fb;
        }

        .checkout-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
        }

        .course-title {
            font-size: 24px;
            font-weight: bold;
        }

        .price {
            font-size: 30px;
            font-weight: bold;
            color: #2563eb;
        }

        .pay-btn {
            background: #2563eb;
            color: white;
            border: none;
            padding: 13px;
            border-radius: 8px;
            width: 100%;
            font-weight: bold;
        }

        .pay-btn:hover {
            background: #1d4ed8;
        }

    </style>

</head>

<body>


<!-- Navbar -->

<nav class="navbar navbar-dark bg-dark">

    <div class="container">

        <a
            href="index.php"
            class="navbar-brand fw-bold"
        >
            TECHSTUDY
        </a>

        <a
            href="dashboard.php"
            class="btn btn-outline-light btn-sm"
        >
            Dashboard
        </a>

    </div>

</nav>


<!-- Checkout -->

<div class="container py-5">

    <div class="row justify-content-center">

        <div class="col-lg-8">

            <div class="checkout-card">

                <h2 class="mb-4">
                    Checkout
                </h2>


                <!-- Student -->

                <div class="alert alert-info">

                    👤 Logged in as:

                    <strong>
                        <?= htmlspecialchars(
                            $_SESSION['student_name']
                        ) ?>
                    </strong>

                </div>


                <!-- Course -->

                <h5>
                    Course Details
                </h5>

                <hr>


                <div class="mb-3">

                    <div class="course-title">

                        <?= htmlspecialchars(
                            $course['title']
                        ) ?>

                    </div>

                </div>


                <?php if ($batch): ?>

                    <div class="mb-3">

                        <strong>
                            Online Batch:
                        </strong>

                        <?= htmlspecialchars(
                            $batch['batch_name']
                        ) ?>

                    </div>

                    <div class="mb-3">

                        <strong>
                            Start Date:
                        </strong>

                        <?= htmlspecialchars(
                            $batch['start_date']
                        ) ?>

                    </div>

                <?php endif; ?>


                <hr>


                <!-- Price -->

                <div class="d-flex justify-content-between">

                    <span>
                        Course Fee
                    </span>

                    <strong>
                        ₹<?= number_format(
                            $amount,
                            2
                        ) ?>
                    </strong>

                </div>


                <div class="d-flex justify-content-between mt-2">

                    <span>
                        Discount
                    </span>

                    <strong>
                        ₹0.00
                    </strong>

                </div>


                <hr>


                <div class="d-flex justify-content-between">

                    <h5>
                        Total
                    </h5>

                    <div class="price">

                        ₹<?= number_format(
                            $amount,
                            2
                        ) ?>

                    </div>

                </div>


                <!-- Payment -->

                <form action="create-order.php" method="POST">

    <input
        type="hidden"
        name="course_id"
        value="<?= $course_id ?>"
    >

    <?php if ($batch): ?>

        <input
            type="hidden"
            name="batch_id"
            value="<?= $batch_id ?>"
        >

    <?php endif; ?>


    <button
        type="submit"
        class="pay-btn"
    >

        💳 Proceed to Payment

    </button>

</form>


                <div class="text-center mt-3">

                    <small class="text-muted">

                        🔒 Secure payment powered by Razorpay

                    </small>

                </div>

            </div>

        </div>

    </div>

</div>


<script>

function startPayment() {

    alert(
        "Payment Gateway will be connected in the next step."
    );

}

</script>


</body>

</html>