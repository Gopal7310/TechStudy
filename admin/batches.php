<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

/* =========================
   ADD BATCH
========================= */

if (isset($_POST['add_batch'])) {

    $course_id  = intval($_POST['course_id']);
    $batch_name = trim($_POST['batch_name']);
    $start_date = $_POST['start_date'];
    $end_date   = $_POST['end_date'];
    $price      = $_POST['price'];

    if ($course_id <= 0 || $batch_name == "" || $start_date == "") {

        $_SESSION['error'] = "Please fill all required fields.";

        header("Location: batches.php");
        exit;
    }

    $stmt = $conn->prepare("
        INSERT INTO batches
        (
            course_id,
            batch_name,
            start_date,
            end_date,
            price,
            status
        )
        VALUES (?, ?, ?, ?, ?, 'active')
    ");

    $stmt->execute([
        $course_id,
        $batch_name,
        $start_date,
        $end_date ?: null,
        $price
    ]);

    $_SESSION['success'] = "Batch added successfully.";

    header("Location: batches.php");
    exit;
}


/* =========================
   UPDATE BATCH
========================= */

if (isset($_POST['update_batch'])) {

    $id         = intval($_POST['batch_id']);
    $course_id  = intval($_POST['course_id']);
    $batch_name = trim($_POST['batch_name']);
    $start_date = $_POST['start_date'];
    $end_date   = $_POST['end_date'];
    $price      = $_POST['price'];

    $stmt = $conn->prepare("
        UPDATE batches
        SET
            course_id = ?,
            batch_name = ?,
            start_date = ?,
            end_date = ?,
            price = ?
        WHERE id = ?
    ");

    $stmt->execute([
        $course_id,
        $batch_name,
        $start_date,
        $end_date ?: null,
        $price,
        $id
    ]);

    $_SESSION['success'] = "Batch updated successfully.";

    header("Location: batches.php");
    exit;
}


/* =========================
   TOGGLE STATUS
========================= */

if (isset($_GET['toggle'])) {

    $id = intval($_GET['toggle']);

    $stmt = $conn->prepare("
        SELECT status
        FROM batches
        WHERE id = ?
    ");

    $stmt->execute([$id]);

    $batch = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($batch) {

        $newStatus =
            ($batch['status'] === 'active')
            ? 'inactive'
            : 'active';

        $update = $conn->prepare("
            UPDATE batches
            SET status = ?
            WHERE id = ?
        ");

        $update->execute([
            $newStatus,
            $id
        ]);
    }

    header("Location: batches.php");
    exit;
}


/* =========================
   DELETE BATCH
========================= */

if (isset($_GET['delete'])) {

    $id = intval($_GET['delete']);

    $check = $conn->prepare("
        SELECT COUNT(*)
        FROM enrollments
        WHERE batch_id = ?
    ");

    $check->execute([$id]);

    $enrolled = $check->fetchColumn();

    if ($enrolled > 0) {

        $_SESSION['error'] =
            "This batch cannot be deleted because students are enrolled.";

    } else {

        $delete = $conn->prepare("
            DELETE FROM batches
            WHERE id = ?
        ");

        $delete->execute([$id]);

        $_SESSION['success'] =
            "Batch deleted successfully.";
    }

    header("Location: batches.php");
    exit;
}


/* =========================
   EDIT BATCH
========================= */

$editBatch = null;

if (isset($_GET['edit'])) {

    $id = intval($_GET['edit']);

    $stmt = $conn->prepare("
        SELECT *
        FROM batches
        WHERE id = ?
    ");

    $stmt->execute([$id]);

    $editBatch = $stmt->fetch(PDO::FETCH_ASSOC);
}


/* =========================
   COUNTS
========================= */

$totalBatches = $conn->query("
    SELECT COUNT(*)
    FROM batches
")->fetchColumn();

$activeBatches = $conn->query("
    SELECT COUNT(*)
    FROM batches
    WHERE status = 'active'
")->fetchColumn();

$totalStudents = $conn->query("
    SELECT COUNT(*)
    FROM enrollments
    WHERE payment_status = 'paid'
")->fetchColumn();


/* =========================
   COURSES
========================= */

$courses = $conn->query("
    SELECT id, title
    FROM courses
    WHERE status = 'active'
    ORDER BY title ASC
")->fetchAll(PDO::FETCH_ASSOC);


/* =========================
   BATCHES
========================= */

$batches = $conn->query("
    SELECT
        b.*,
        c.title AS course_title,

        (
            SELECT COUNT(*)
            FROM enrollments e
            WHERE e.batch_id = b.id
            AND e.payment_status = 'paid'
        ) AS enrolled_students

    FROM batches b

    INNER JOIN courses c
        ON c.id = b.course_id

    ORDER BY b.id DESC
")->fetchAll(PDO::FETCH_ASSOC);


/* =========================
   HEADER
========================= */

require_once __DIR__ . "/includes/header.php";

?>


<!-- PAGE HEADER -->

<div class="d-flex justify-content-between align-items-center mb-4">

    <div>

        <h2 class="fw-bold mb-1">
            Batch Management
        </h2>

        <p class="text-muted mb-0">
            Manage your online course batches
        </p>

    </div>

    <button
        class="btn btn-primary"
        data-bs-toggle="modal"
        data-bs-target="#batchModal"
    >
        + Add Batch
    </button>

</div>


<!-- ALERT -->

<?php if (isset($_SESSION['success'])): ?>

    <div class="alert alert-success">

        <?= htmlspecialchars($_SESSION['success']); ?>

    </div>

    <?php unset($_SESSION['success']); ?>

<?php endif; ?>


<?php if (isset($_SESSION['error'])): ?>

    <div class="alert alert-danger">

        <?= htmlspecialchars($_SESSION['error']); ?>

    </div>

    <?php unset($_SESSION['error']); ?>

<?php endif; ?>


<!-- STAT CARDS -->

<div class="row g-4 mb-4">

    <div class="col-md-4">

        <div class="card border-0 shadow-sm">

            <div class="card-body">

                <small class="text-muted">
                    Total Batches
                </small>

                <h2 class="fw-bold">
                    <?= $totalBatches; ?>
                </h2>

            </div>

        </div>

    </div>


    <div class="col-md-4">

        <div class="card border-0 shadow-sm">

            <div class="card-body">

                <small class="text-muted">
                    Active Batches
                </small>

                <h2 class="fw-bold text-success">
                    <?= $activeBatches; ?>
                </h2>

            </div>

        </div>

    </div>


    <div class="col-md-4">

        <div class="card border-0 shadow-sm">

            <div class="card-body">

                <small class="text-muted">
                    Paid Enrollments
                </small>

                <h2 class="fw-bold text-primary">
                    <?= $totalStudents; ?>
                </h2>

            </div>

        </div>

    </div>

</div>


<!-- BATCH TABLE -->

<div class="card border-0 shadow-sm">

    <div class="card-body">

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead>

                    <tr>

                        <th>#</th>
                        <th>Batch</th>
                        <th>Course</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Price</th>
                        <th>Students</th>
                        <th>Status</th>
                        <th>Action</th>

                    </tr>

                </thead>

                <tbody>

                <?php if (count($batches) > 0): ?>

                    <?php foreach ($batches as $batch): ?>

                        <tr>

                            <td>
                                <?= $batch['id']; ?>
                            </td>

                            <td>

                                <strong>
                                    <?= htmlspecialchars(
                                        $batch['batch_name']
                                    ); ?>
                                </strong>

                            </td>

                            <td>

                                <?= htmlspecialchars(
                                    $batch['course_title']
                                ); ?>

                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $batch['start_date']
                                ); ?>
                            </td>

                            <td>
                                <?= $batch['end_date']
                                    ? htmlspecialchars($batch['end_date'])
                                    : '-'
                                ?>
                            </td>

                            <td>

                                ₹<?= number_format(
                                    $batch['price'],
                                    2
                                ); ?>

                            </td>

                            <td>

                                <span class="badge bg-primary">

                                    <?= $batch['enrolled_students']; ?>

                                </span>

                            </td>

                            <td>

                                <?php if ($batch['status'] === 'active'): ?>

                                    <span class="badge bg-success">
                                        Active
                                    </span>

                                <?php else: ?>

                                    <span class="badge bg-danger">
                                        Inactive
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <a
                                    href="batches.php?edit=<?= $batch['id']; ?>"
                                    class="btn btn-sm btn-warning"
                                >
                                    Edit
                                </a>

                                <a
                                    href="batches.php?toggle=<?= $batch['id']; ?>"
                                    class="btn btn-sm btn-secondary"
                                    onclick="return confirm('Change batch status?')"
                                >
                                    Toggle
                                </a>

                                <a
                                    href="batches.php?delete=<?= $batch['id']; ?>"
                                    class="btn btn-sm btn-danger"
                                    onclick="return confirm('Delete this batch?')"
                                >
                                    Delete
                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>

                        <td
                            colspan="9"
                            class="text-center text-muted py-5"
                        >
                            No batches found.
                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<!-- ADD / EDIT MODAL -->

<div
    class="modal fade"
    id="batchModal"
    tabindex="-1"
>

    <div class="modal-dialog modal-lg">

        <div class="modal-content">

            <div class="modal-header">

                <h5 class="modal-title">

                    <?= $editBatch
                        ? 'Edit Batch'
                        : 'Add New Batch'
                    ?>

                </h5>

                <a
                    href="batches.php"
                    class="btn-close"
                ></a>

            </div>


            <form method="POST">

                <div class="modal-body">

                    <?php if ($editBatch): ?>

                        <input
                            type="hidden"
                            name="batch_id"
                            value="<?= $editBatch['id']; ?>"
                        >

                    <?php endif; ?>


                    <!-- COURSE -->

                    <div class="mb-3">

                        <label class="form-label">
                            Select Course
                        </label>

                        <select
                            name="course_id"
                            class="form-select"
                            required
                        >

                            <option value="">
                                Select Course
                            </option>

                            <?php foreach ($courses as $course): ?>

                                <option
                                    value="<?= $course['id']; ?>"
                                    <?= (
                                        isset($editBatch['course_id']) &&
                                        $editBatch['course_id'] == $course['id']
                                    )
                                        ? 'selected'
                                        : ''
                                    ?>
                                >

                                    <?= htmlspecialchars(
                                        $course['title']
                                    ); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- BATCH NAME -->

                    <div class="mb-3">

                        <label class="form-label">
                            Batch Name
                        </label>

                        <input
                            type="text"
                            name="batch_name"
                            class="form-control"
                            placeholder="Example: Java Batch 2026"
                            required
                            value="<?= htmlspecialchars(
                                $editBatch['batch_name'] ?? ''
                            ); ?>"
                        >

                    </div>


                    <div class="row">

                        <!-- START -->

                        <div class="col-md-4">

                            <div class="mb-3">

                                <label class="form-label">
                                    Start Date
                                </label>

                                <input
                                    type="date"
                                    name="start_date"
                                    class="form-control"
                                    required
                                    value="<?= $editBatch['start_date'] ?? ''; ?>"
                                >

                            </div>

                        </div>


                        <!-- END -->

                        <div class="col-md-4">

                            <div class="mb-3">

                                <label class="form-label">
                                    End Date
                                </label>

                                <input
                                    type="date"
                                    name="end_date"
                                    class="form-control"
                                    value="<?= $editBatch['end_date'] ?? ''; ?>"
                                >

                            </div>

                        </div>


                        <!-- PRICE -->

                        <div class="col-md-4">

                            <div class="mb-3">

                                <label class="form-label">
                                    Batch Price
                                </label>

                                <input
                                    type="number"
                                    name="price"
                                    class="form-control"
                                    min="0"
                                    step="0.01"
                                    value="<?= $editBatch['price'] ?? '0'; ?>"
                                    required
                                >

                            </div>

                        </div>

                    </div>

                </div>


                <div class="modal-footer">

                    <a
                        href="batches.php"
                        class="btn btn-secondary"
                    >
                        Cancel
                    </a>


                    <?php if ($editBatch): ?>

                        <button
                            type="submit"
                            name="update_batch"
                            class="btn btn-primary"
                        >
                            Update Batch
                        </button>

                    <?php else: ?>

                        <button
                            type="submit"
                            name="add_batch"
                            class="btn btn-primary"
                        >
                            Add Batch
                        </button>

                    <?php endif; ?>

                </div>

            </form>

        </div>

    </div>

</div>


<script
src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>


<?php if ($editBatch): ?>

<script>

document.addEventListener("DOMContentLoaded", function () {

    const modal =
        new bootstrap.Modal(
            document.getElementById("batchModal")
        );

    modal.show();

});

</script>

<?php endif; ?>


</div>
</div>

</body>
</html> 