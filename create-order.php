<?php

session_start();

require_once "config/database.php";
require_once "config/razorpay.php";


/* Login Check */

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit;
}

$student_id = $_SESSION['student_id'];


/* Course */

if (!isset($_POST['course_id']) || !is_numeric($_POST['course_id'])) {
    die("Invalid Course");
}

$course_id = (int) $_POST['course_id'];


/* Batch */

$batch_id = null;

if (
    isset($_POST['batch_id']) &&
    is_numeric($_POST['batch_id'])
) {
    $batch_id = (int) $_POST['batch_id'];
}


/*
    IMPORTANT:
    Price database se dobara fetch kar rahe hain.
    Browser se received price par trust nahi karna.
*/

if ($batch_id) {

    $stmt = $conn->prepare("
        SELECT 
            b.id,
            b.course_id,
            b.batch_name,
            b.price
        FROM batches b
        WHERE b.id = ?
        AND b.course_id = ?
        AND b.status = 'active'
    ");

    $stmt->execute([
        $batch_id,
        $course_id
    ]);

    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$item) {
        die("Invalid Batch");
    }

    $amount = (float) $item['price'];

} else {

    $stmt = $conn->prepare("
        SELECT id, title, price
        FROM courses
        WHERE id = ?
        AND status = 'active'
    ");

    $stmt->execute([$course_id]);

    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$item) {
        die("Invalid Course");
    }

    $amount = (float) $item['price'];
}


/* Amount in paise */

$amount_paise = (int) round($amount * 100);


/* Receipt */

$receipt = "TS_" . time() . "_" . $student_id;


/*
    Razorpay Orders API
*/

$url = "https://api.razorpay.com/v1/orders";

$data = [
    "amount" => $amount_paise,
    "currency" => "INR",
    "receipt" => $receipt
];


$ch = curl_init($url);

curl_setopt($ch, CURLOPT_USERPWD,
    $razorpay_key_id . ":" . $razorpay_key_secret
);

curl_setopt($ch, CURLOPT_POST, true);

curl_setopt(
    $ch,
    CURLOPT_POSTFIELDS,
    json_encode($data)
);

curl_setopt(
    $ch,
    CURLOPT_HTTPHEADER,
    [
        "Content-Type: application/json"
    ]
);

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);


$response = curl_exec($ch);

$http_code = curl_getinfo(
    $ch,
    CURLINFO_HTTP_CODE
);

curl_close($ch);


if ($response === false || $http_code >= 400) {

    die("Unable to create payment order.");

}


$order = json_decode(
    $response,
    true
);


if (
    !isset($order['id']) ||
    !isset($order['amount'])
) {

    die("Invalid Razorpay response.");

}


/*
    Store pending payment
*/

$paymentStmt = $conn->prepare("
    INSERT INTO payments
    (
        student_id,
        course_id,
        amount,
        order_id,
        status
    )
    VALUES (?, ?, ?, ?, 'created')
");

$paymentStmt->execute([
    $student_id,
    $course_id,
    $amount,
    $order['id']
]);


/*
    Save order information in session
*/

$_SESSION['payment_order_id'] = $order['id'];
$_SESSION['payment_course_id'] = $course_id;
$_SESSION['payment_batch_id'] = $batch_id;
$_SESSION['payment_amount'] = $amount;


/*
    Go to Razorpay Checkout
*/

?>

<!DOCTYPE html>

<html>

<head>

    <title>Payment | TechStudy</title>

</head>

<body>

    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>

    <script>

        const options = {

            key: "<?= htmlspecialchars($razorpay_key_id) ?>",

            amount: <?= (int) $order['amount'] ?>,

            currency: "INR",

            name: "TechStudy",

            description: "<?= htmlspecialchars(
                $item['title'] ?? $item['batch_name'] ?? 'Course'
            ) ?>",

            order_id: "<?= htmlspecialchars($order['id']) ?>",

            handler: function (response) {

                const form = document.createElement("form");

                form.method = "POST";

                form.action = "payment-success.php";


                const fields = {

                    razorpay_payment_id:
                        response.razorpay_payment_id,

                    razorpay_order_id:
                        response.razorpay_order_id,

                    razorpay_signature:
                        response.razorpay_signature

                };


                for (const key in fields) {

                    const input =
                        document.createElement("input");

                    input.type = "hidden";

                    input.name = key;

                    input.value = fields[key];

                    form.appendChild(input);

                }


                document.body.appendChild(form);

                form.submit();

            },


            modal: {

                ondismiss: function () {

                    window.location.href =
                        "checkout.php?course_id=<?= $course_id ?>";

                }

            }

        };


        const rzp =
            new Razorpay(options);

        rzp.open();

    </script>

</body>

</html>