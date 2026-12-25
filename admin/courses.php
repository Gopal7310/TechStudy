<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

/* =========================
   ADD COURSE
========================= */

if (isset($_POST['add_course'])) {

    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $price = $_POST['price'];
    $thumbnail = trim($_POST['thumbnail']);

    if ($title == "") {
        $_SESSION['error'] = "Course title is required.";
        header("Location: courses.php");
        exit;
    }

    $stmt = $conn->prepare("
        INSERT INTO courses
        (title, description, price, thumbnail, status)
        VALUES (?, ?, ?, ?, 'active')
    ");

    $stmt->execute([
        $title,
        $description,
        $price,
        $thumbnail
    ]);

    $_SESSION['success'] = "Course added successfully.";

    header("Location: courses.php");
    exit;
}


/* =========================
   UPDATE COURSE
========================= */

if (isset($_POST['update_course'])) {

    $id = intval($_POST['course_id']);

    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $price = $_POST['price'];
    $thumbnail = trim($_POST['thumbnail']);

    $stmt = $conn->prepare("
        UPDATE courses
        SET title = ?,
            description = ?,
            price = ?,
            thumbnail = ?
        WHERE id = ?
    ");

    $stmt->execute([
        $title,
        $description,
        $price,
        $thumbnail,
        $id
    ]);

    $_SESSION['success'] = "Course updated successfully.";

    header("Location: courses.php");
    exit;
}


/* =========================
   TOGGLE STATUS
========================= */

if (isset($_GET['toggle'])) {

    $id = intval($_GET['toggle']);

    $stmt = $conn->prepare("
        SELECT status
        FROM courses
        WHERE id = ?
    ");

    $stmt->execute([$id]);

    $course = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($course) {

        $newStatus =
            ($course['status'] == 'active')
            ? 'inactive'
            : 'active';

        $update = $conn->prepare("
            UPDATE courses
            SET status = ?
            WHERE id = ?
        ");

        $update->execute([
            $newStatus,
            $id
        ]);
    }

    header("Location: courses.php");
    exit;
}


/* =========================
   DELETE COURSE
========================= */

if (isset($_GET['delete'])) {

    $id = intval($_GET['delete']);

    try {

        $stmt = $conn->prepare("
            DELETE FROM courses
            WHERE id = ?
        ");

        $stmt->execute([$id]);

        $_SESSION['success'] = "Course deleted successfully.";

    } catch (PDOException $e) {

        $_SESSION['error'] =
            "Course cannot be deleted because it is already used.";

    }

    header("Location: courses.php");
    exit;
}


/* =========================
   EDIT COURSE
========================= */

$editCourse = null;

if (isset($_GET['edit'])) {

    $id = intval($_GET['edit']);

    $stmt = $conn->prepare("
        SELECT *
        FROM courses
        WHERE id = ?
    ");

    $stmt->execute([$id]);

    $editCourse = $stmt->fetch(PDO::FETCH_ASSOC);
}


/* =========================
   COURSE COUNTS
========================= */

$totalCourses = $conn->query("
    SELECT COUNT(*)
    FROM courses
")->fetchColumn();

$activeCourses = $conn->query("
    SELECT COUNT(*)
    FROM courses
    WHERE status = 'active'
")->fetchColumn();

$inactiveCourses = $conn->query("
    SELECT COUNT(*)
    FROM courses
    WHERE status = 'inactive'
")->fetchColumn();


/* =========================
   FETCH COURSES
========================= */

$courses = $conn->query("
    SELECT
        c.*,

        (
            SELECT COUNT(*)
            FROM enrollments e
            WHERE e.course_id = c.id
            AND e.payment_status = 'paid'
        ) AS students,

        (
            SELECT COUNT(*)
            FROM lectures l
            WHERE l.course_id = c.id
        ) AS lectures

    FROM courses c

    ORDER BY c.id DESC
")->fetchAll(PDO::FETCH_ASSOC);


/* =========================
   HEADER
========================= */



require_once "../config/database.php";
require_once __DIR__ . "/header.php";

?>


<!-- PAGE HEADER -->

<div class="d-flex justify-content-between align-items-center mb-4">

    <div>

        <h2 class="fw-bold mb-1">
            Courses Management
        </h2>

        <p class="text-muted mb-0">
            Manage TechStudy courses
        </p>

    </div>

    <button
        class="btn btn-primary"
        data-bs-toggle="modal"
        data-bs-target="#courseModal"
    >

        <i class="bi bi-plus-lg"></i>

        Add Course

    </button>

</div>


<!-- ALERTS -->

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

                <div class="text-muted">
                    Total Courses
                </div>

                <h2 class="fw-bold mt-2">
                    <?= $totalCourses; ?>
                </h2>

            </div>

        </div>

    </div>


    <div class="col-md-4">

        <div class="card border-0 shadow-sm">

            <div class="card-body">

                <div class="text-muted">
                    Active Courses
                </div>

                <h2 class="fw-bold text-success mt-2">
                    <?= $activeCourses; ?>
                </h2>

            </div>

        </div>

    </div>


    <div class="col-md-4">

        <div class="card border-0 shadow-sm">

            <div class="card-body">

                <div class="text-muted">
                    Inactive Courses
                </div>

                <h2 class="fw-bold text-danger mt-2">
                    <?= $inactiveCourses; ?>
                </h2>

            </div>

        </div>

    </div>

</div>


<!-- COURSE TABLE -->

<div class="card border-0 shadow-sm">

    <div class="card-body">

        <div class="table-responsive">

            <table class="table align-middle">

                <thead>

                    <tr>

                        <th>ID</th>

                        <th>Course</th>

                        <th>Price</th>

                        <th>Students</th>

                        <th>Lectures</th>

                        <th>Status</th>

                        <th>Actions</th>

                    </tr>

                </thead>

                <tbody>

                <?php if (count($courses) > 0): ?>

                    <?php foreach ($courses as $course): ?>

                        <tr>

                            <td>
                                #<?= $course['id']; ?>
                            </td>

                            <td>

                                <strong>
                                    <?= htmlspecialchars($course['title']); ?>
                                </strong>

                                <?php if (!empty($course['description'])): ?>

                                    <br>

                                    <small class="text-muted">

                                        <?= htmlspecialchars(
                                            substr(
                                                $course['description'],
                                                0,
                                                80
                                            )
                                        ); ?>

                                    </small>

                                <?php endif; ?>

                            </td>

                            <td>

                                ₹<?= number_format(
                                    $course['price'],
                                    2
                                ); ?>

                            </td>

                            <td>

                                <span class="badge bg-primary">

                                    <?= $course['students']; ?>

                                </span>

                            </td>

                            <td>

                                <span class="badge bg-info">

                                    <?= $course['lectures']; ?>

                                </span>

                            </td>

                            <td>

                                <?php if ($course['status'] == 'active'): ?>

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
                                    href="courses.php?edit=<?= $course['id']; ?>"
                                    class="btn btn-sm btn-warning"
                                >
                                    Edit
                                </a>


                                <a
                                    href="courses.php?toggle=<?= $course['id']; ?>"
                                    class="btn btn-sm btn-secondary"
                                    onclick="return confirm('Change course status?')"
                                >
                                    Toggle
                                </a>


                                <a
                                    href="courses.php?delete=<?= $course['id']; ?>"
                                    class="btn btn-sm btn-danger"
                                    onclick="return confirm('Are you sure you want to delete this course?')"
                                >
                                    Delete
                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>

                        <td
                            colspan="7"
                            class="text-center text-muted py-5"
                        >

                            No courses found.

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
    id="courseModal"
    tabindex="-1"
>

    <div class="modal-dialog modal-lg">

        <div class="modal-content">

            <div class="modal-header">

                <h5 class="modal-title">

                    <?= $editCourse
                        ? 'Edit Course'
                        : 'Add New Course'
                    ?>

                </h5>

                <a
                    href="courses.php"
                    class="btn-close"
                ></a>

            </div>


            <form method="POST">

                <div class="modal-body">

                    <?php if ($editCourse): ?>

                        <input
                            type="hidden"
                            name="course_id"
                            value="<?= $editCourse['id']; ?>"
                        >

                    <?php endif; ?>


                    <div class="mb-3">

                        <label class="form-label">
                            Course Title
                        </label>

                        <input
                            type="text"
                            name="title"
                            class="form-control"
                            required
                            value="<?= htmlspecialchars(
                                $editCourse['title'] ?? ''
                            ); ?>"
                        >

                    </div>


                    <div class="mb-3">

                        <label class="form-label">
                            Description
                        </label>

                        <textarea
                            name="description"
                            class="form-control"
                            rows="5"
                        ><?= htmlspecialchars(
                            $editCourse['description'] ?? ''
                        ); ?></textarea>

                    </div>


                    <div class="row">

                        <div class="col-md-6">

                            <div class="mb-3">

                                <label class="form-label">
                                    Price
                                </label>

                                <input
                                    type="number"
                                    name="price"
                                    class="form-control"
                                    min="0"
                                    step="0.01"
                                    required
                                    value="<?= $editCourse['price'] ?? '0'; ?>"
                                >

                            </div>

                        </div>


                        <div class="col-md-6">

                            <div class="mb-3">

                                <label class="form-label">
                                    Thumbnail URL
                                </label>

                                <input
                                    type="text"
                                    name="thumbnail"
                                    class="form-control"
                                    placeholder="https://..."
                                    value="<?= htmlspecialchars(
                                        $editCourse['thumbnail'] ?? ''
                                    ); ?>"
                                >

                            </div>

                        </div>

                    </div>

                </div>


                <div class="modal-footer">

                    <a
                        href="courses.php"
                        class="btn btn-secondary"
                    >
                        Cancel
                    </a>


                    <?php if ($editCourse): ?>

                        <button
                            type="submit"
                            name="update_course"
                            class="btn btn-primary"
                        >
                            Update Course
                        </button>

                    <?php else: ?>

                        <button
                            type="submit"
                            name="add_course"
                            class="btn btn-primary"
                        >
                            Add Course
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


<?php

if ($editCourse) {
    echo "
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            var modal = new bootstrap.Modal(
                document.getElementById('courseModal')
            );

            modal.show();

        });
    </script>
    ";
}

?>


</div>
</div>

</body>
</html>