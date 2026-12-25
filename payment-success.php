<?php

session_start();

require_once "config/database.php";
require_once "config/razorpay.php";


/* --------------------------------
   1. Student Login Check
-------------------------------- */

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit;
}

$student_id = $_SESSION['student_id'];


/* --------------------------------
   2. Payment Data Check
-------------------------------- */

if (
    !isset($_POST['razorpay_payment_id']) ||
    !isset($_POST['razorpay_order_id']) ||
    !isset($_POST['razorpay_signature'])
) {
    die("Invalid payment response.");
}


$payment_id = trim($_POST['razorpay_payment_id']);
$order_id = trim($_POST['razorpay_order_id']);
$signature = trim($_POST['razorpay_signature']);


/* --------------------------------
   3. Verify Order Session
-------------------------------- */

if (
    !isset($_SESSION['payment_order_id']) ||
    $_SESSION['payment_order_id'] !== $order_id
) {
    die("Invalid payment order.");
}


$course_id = $_SESSION['payment_course_id'] ?? null;
$batch_id = $_SESSION['payment_batch_id'] ?? null;
$amount = $_SESSION['payment_amount'] ?? 0;


if (!$course_id || !$amount) {
    die("Payment session expired.");
}


/* --------------------------------
   4. Razorpay Signature Verification
-------------------------------- */

$generated_signature = hash_hmac(
    'sha256',
    $order_id . "|" . $payment_id,
    $razorpay_key_secret
);


if (!hash_equals(
    $generated_signature,
    $signature
)) {

    /*
       Signature failed
    */

    $updatePayment = $conn->prepare("
        UPDATE payments
        SET
            payment_id = ?,
            status = 'failed'
        WHERE order_id = ?
        AND student_id = ?
    ");

    $updatePayment->execute([
        $payment_id,
        $order_id,
        $student_id
    ]);


    die("Payment verification failed.");
}


/* --------------------------------
   5. Transaction Start
-------------------------------- */

try {

    $conn->beginTransaction();


    /* --------------------------------
       6. Update Payment
    -------------------------------- */

    $paymentStmt = $conn->prepare("
        UPDATE payments
        SET
            payment_id = ?,
            status = 'success',
            paid_at = NOW()
        WHERE order_id = ?
        AND student_id = ?
    ");

    $paymentStmt->execute([
        $payment_id,
        $order_id,
        $student_id
    ]);


    /* --------------------------------
       7. Check Existing Enrollment
    -------------------------------- */

    $checkEnrollment = $conn->prepare("
        SELECT id
        FROM enrollments
        WHERE student_id = ?
        AND course_id = ?
        LIMIT 1
    ");

    $checkEnrollment->execute([
        $student_id,
        $course_id
    ]);

    $existingEnrollment =
        $checkEnrollment->fetch(PDO::FETCH_ASSOC);


    /* --------------------------------
       8. Create Enrollment
    -------------------------------- */

    if (!$existingEnrollment) {

        $enrollStmt = $conn->prepare("
            INSERT INTO enrollments
            (
                student_id,
                course_id,
                batch_id,
                payment_status
            )
            VALUES (?, ?, ?, 'paid')
        ");

        $enrollStmt->execute([
            $student_id,
            $course_id,
            $batch_id
        ]);

    }


    /* --------------------------------
       9. Commit
    -------------------------------- */

    $conn->commit();


    /* --------------------------------
       10. Clear Payment Session
    -------------------------------- */

    unset($_SESSION['payment_order_id']);
    unset($_SESSION['payment_course_id']);
    unset($_SESSION['payment_batch_id']);
    unset($_SESSION['payment_amount']);


} catch (Exception $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    die(
        "Payment processed, but enrollment could not be completed."
    );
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
        Payment Successful | TechStudy
    </title>


    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <style>

        body {
            background: #f5f7fb;
        }

        .success-card {
            background: white;
            max-width: 600px;
            margin: 100px auto;
            padding: 45px;
            text-align: center;
            border-radius: 20px;
            box-shadow: 0 10px 35px rgba(0,0,0,0.10);
        }

        .success-icon {
            font-size: 70px;
        }

        .success-title {
            color: #198754;
            font-weight: bold;
        }

        .payment-id {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 8px;
            word-break: break-all;
        }

        .dashboard-btn {
            background: #2563eb;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
        }

        .dashboard-btn:hover {
            background: #1d4ed8;
            color: white;
        }

    </style>

</head>


<body>


<div class="container">

    <div class="success-card">


        <div class="success-icon">
            ✅
        </div>


        <h1 class="success-title">
            Payment Successful!
        </h1>


        <p class="mt-3">

            Congratulations!

            Your payment has been verified successfully.

        </p>


        <p>

            Your course enrollment is now active.

        </p>


        <hr>


        <p>
            <strong>
                Payment ID
            </strong>
        </p>


        <div class="payment-id">

            <?= htmlspecialchars($payment_id) ?>

        </div>


        <div class="mt-4">

            <a
                href="dashboard.php"
                class="dashboard-btn"
            >

                Go to Student Dashboard

            </a>

        </div>


    </div>

</div>


</body>

</html>