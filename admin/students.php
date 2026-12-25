<?php

require_once "../config/database.php";
require_once __DIR__ . "/header.php";


// ===============================
// BLOCK / UNBLOCK STUDENT
// ===============================

if (isset($_GET['toggle']) && isset($_GET['id'])) {

    $studentId = (int) $_GET['id'];

    try {

        // Current status get karo
        $stmt = $conn->prepare(
            "SELECT status FROM students WHERE id = ?"
        );

        $stmt->execute([$studentId]);

        $student = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($student) {

            $newStatus = ($student['status'] === 'active')
                ? 'blocked'
                : 'active';

            $update = $conn->prepare(
                "UPDATE students SET status = ? WHERE id = ?"
            );

            $update->execute([
                $newStatus,
                $studentId
            ]);
        }

    } catch (PDOException $e) {

        echo "<div class='alert alert-danger'>
                Database Error: " .
                htmlspecialchars($e->getMessage()) .
              "</div>";
    }

}


// ===============================
// SEARCH
// ===============================

$search = trim($_GET['search'] ?? '');


// ===============================
// STUDENT DATA
// ===============================

try {

    if ($search !== '') {

        $stmt = $conn->prepare("
            SELECT *
            FROM students
            WHERE name LIKE ?
               OR email LIKE ?
               OR phone LIKE ?
            ORDER BY id DESC
        ");

        $searchValue = "%" . $search . "%";

        $stmt->execute([
            $searchValue,
            $searchValue,
            $searchValue
        ]);

    } else {

        $stmt = $conn->query("
            SELECT *
            FROM students
            ORDER BY id DESC
        ");
    }

    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);


} catch (PDOException $e) {

    $students = [];

    echo "<div class='alert alert-danger'>
            Database Error: " .
            htmlspecialchars($e->getMessage()) .
          "</div>";
}


// ===============================
// COUNTS
// ===============================

try {

    $totalStudents = $conn
        ->query("SELECT COUNT(*) FROM students")
        ->fetchColumn();

    $activeStudents = $conn
        ->query("SELECT COUNT(*) FROM students WHERE status = 'active'")
        ->fetchColumn();

    $blockedStudents = $conn
        ->query("SELECT COUNT(*) FROM students WHERE status = 'blocked'")
        ->fetchColumn();

} catch (PDOException $e) {

    $totalStudents = 0;
    $activeStudents = 0;
    $blockedStudents = 0;
}

?>

<style>

    .page-title {
        font-size: 28px;
        font-weight: bold;
        color: #111827;
    }

    .page-subtitle {
        color: #6b7280;
        margin-bottom: 25px;
    }

    .stat-card {
        background: white;
        border-radius: 14px;
        padding: 22px;
        border: 1px solid #e5e7eb;
        height: 100%;
    }

    .stat-icon {
        font-size: 30px;
        margin-bottom: 10px;
    }

    .stat-number {
        font-size: 28px;
        font-weight: bold;
        color: #111827;
    }

    .stat-label {
        color: #6b7280;
    }

    .table-card {
        background: white;
        border-radius: 14px;
        border: 1px solid #e5e7eb;
        overflow: hidden;
    }

    .table-card-header {
        padding: 20px;
        border-bottom: 1px solid #e5e7eb;
    }

    .student-table th {
        background: #f9fafb;
        color: #374151;
        white-space: nowrap;
    }

    .student-table td {
        vertical-align: middle;
    }

    .student-avatar {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        background: #2563eb;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
    }

    .search-box {
        max-width: 350px;
    }

</style>


<!-- ================= PAGE HEADER ================= -->

<div class="d-flex justify-content-between align-items-center mb-2">

    <div>

        <div class="page-title">
            Students Management
        </div>

        <div class="page-subtitle">
            Manage all registered TechStudy students
        </div>

    </div>

</div>


<!-- ================= STAT CARDS ================= -->

<div class="row g-4 mb-4">

    <div class="col-md-4">

        <div class="stat-card">

            <div class="stat-icon">
                👨‍🎓
            </div>

            <div class="stat-number">
                <?= (int) $totalStudents; ?>
            </div>

            <div class="stat-label">
                Total Students
            </div>

        </div>

    </div>


    <div class="col-md-4">

        <div class="stat-card">

            <div class="stat-icon">
                🟢
            </div>

            <div class="stat-number">
                <?= (int) $activeStudents; ?>
            </div>

            <div class="stat-label">
                Active Students
            </div>

        </div>

    </div>


    <div class="col-md-4">

        <div class="stat-card">

            <div class="stat-icon">
                🔴
            </div>

            <div class="stat-number">
                <?= (int) $blockedStudents; ?>
            </div>

            <div class="stat-label">
                Blocked Students
            </div>

        </div>

    </div>

</div>


<!-- ================= STUDENTS TABLE ================= -->

<div class="table-card">

    <div class="table-card-header">

        <div class="row align-items-center g-3">

            <div class="col-md-6">

                <h5 class="mb-0">
                    All Students
                </h5>

            </div>


            <div class="col-md-6">

                <form
                    method="GET"
                    class="d-flex gap-2 justify-content-md-end"
                >

                    <input
                        type="text"
                        name="search"
                        class="form-control search-box"
                        placeholder="Search student..."
                        value="<?= htmlspecialchars($search); ?>"
                    >

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Search
                    </button>

                    <?php if ($search !== ''): ?>

                        <a
                            href="students.php"
                            class="btn btn-secondary"
                        >
                            Clear
                        </a>

                    <?php endif; ?>

                </form>

            </div>

        </div>

    </div>


    <div class="table-responsive">

        <table class="table table-hover mb-0 student-table">

            <thead>

                <tr>

                    <th>#</th>

                    <th>Student</th>

                    <th>Email</th>

                    <th>Phone</th>

                    <th>Status</th>

                    <th>Registered</th>

                    <th>Action</th>

                </tr>

            </thead>


            <tbody>

            <?php if (count($students) > 0): ?>

                <?php foreach ($students as $index => $student): ?>

                    <?php

                    $name = $student['name'] ?? 'Student';

                    $firstLetter = strtoupper(
                        substr($name, 0, 1)
                    );

                    $status = $student['status'] ?? 'active';

                    ?>

                    <tr>

                        <td>
                            <?= $index + 1; ?>
                        </td>


                        <td>

                            <div class="d-flex align-items-center gap-3">

                                <div class="student-avatar">

                                    <?= htmlspecialchars($firstLetter); ?>

                                </div>

                                <div>

                                    <strong>
                                        <?= htmlspecialchars($name); ?>
                                    </strong>

                                </div>

                            </div>

                        </td>


                        <td>
                            <?= htmlspecialchars(
                                $student['email'] ?? ''
                            ); ?>
                        </td>


                        <td>
                            <?= htmlspecialchars(
                                $student['phone'] ?? ''
                            ); ?>
                        </td>


                        <td>

                            <?php if ($status === 'active'): ?>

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


                        <td>

                            <div class="d-flex gap-2">

                                <a
                                    href="student-view.php?id=<?= (int) $student['id']; ?>"
                                    class="btn btn-sm btn-primary"
                                >
                                    View
                                </a>


                                <?php if ($status === 'active'): ?>

                                    <a
                                        href="students.php?toggle=1&id=<?= (int) $student['id']; ?>"
                                        class="btn btn-sm btn-danger"
                                        onclick="return confirm('Block this student?');"
                                    >
                                        Block
                                    </a>

                                <?php else: ?>

                                    <a
                                        href="students.php?toggle=1&id=<?= (int) $student['id']; ?>"
                                        class="btn btn-sm btn-success"
                                        onclick="return confirm('Unblock this student?');"
                                    >
                                        Unblock
                                    </a>

                                <?php endif; ?>

                            </div>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>

                    <td
                        colspan="7"
                        class="text-center py-5"
                    >

                        <div style="font-size: 45px;">
                            👨‍🎓
                        </div>

                        <h5 class="mt-3">
                            No Students Found
                        </h5>

                        <p class="text-muted mb-0">
                            There are no registered students yet.
                        </p>

                    </td>

                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>


<!-- ================= CLOSE HEADER LAYOUT ================= -->

</div>

</div>

</body>

</html>