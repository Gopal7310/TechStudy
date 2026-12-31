<?php

require_once "config/database.php";

$courses = $conn
    ->query(
        "SELECT *
         FROM courses
         WHERE status = 'active'
         ORDER BY id DESC"
    )
    ->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<<<<<<< HEAD
<<<<<<< HEAD
<title>Courses - TechStudy- Logixcode</title>
=======
<title>Cour - TechStudy</title>
>>>>>>> 3358761af27418905e73ca6ab6059950f754e489
=======
<title> - Study</title>
>>>>>>> b5967c009afd5fb6543c9f02e7ce94b9033f1557

<link rel="stylesheet"
      href="assets/css/style.css">

<style>

.course-page {

<<<<<<< HEAD
    padding: 10000px 8%;
=======
    padding: 60px 8%;
>>>>>>> eda54fa34296c28089ff0618412c72098aa0ae2e
}

.course-page-header {

    text-align: center;

    margin-bottom: 45px;
}

.course-page-header h1 {

    font-size: 42px;
}

.course-page-header p {

    color: #64748b;
}

.course-container {

    display: grid;

    grid-template-columns:
        repeat(3, 1fr);

    gap: 25px;
}

.course-card {

    background: white;

    border-radius: 15px;

    overflow: hidden;

    box-shadow:
        0 10px 30px rgba(0,0,0,.08);
}

.course-thumbnail {

    height: 180px;

    display: flex;

    justify-content: center;

    align-items: center;

    background: #dbeafe;

    color: #2563eb;

    font-size: 30px;

    font-weight: bold;
}

.course-body {

    padding: 25px;
}

.course-body h2 {

    margin: 8px 0;
}

.course-body p {

    color: #64748b;

    line-height: 1.6;
}

.course-price {

    font-size: 24px;

    font-weight: bold;

    color: #16a34a;

    margin: 18px 0;
}

.view-btn {

    display: inline-block;

    padding: 11px 18px;

    background: #2563eb;

    color: white;

    text-decoration: none;

    border-radius: 7px;
}

@media(max-width:900px) {

    .course-container {

        grid-template-columns: 1fr 1fr;
    }
}

@media(max-width:600px) {

    .course-container {

        grid-template-columns: 1fr;
    }
}

</style>

</head>


<body>


<nav class="navbar">

<div class="logo">

<span>Tech</span>Study

</div>


<ul class="nav-links">

<li>
<a href="index.php">Home</a>
</li>

<li>
<a href="courses.php">Courses</a>
</li>

<li>
<a href="batches.php">Batches</a>
</li>

</ul>


<div class="nav-buttons">

<a
    href="login.php"
    class="login-btn">

Login

</a>

<a
    href="register.php"
    class="register-btn">

Register

</a>

</div>

</nav>


<section class="course-page">


<div class="course-page-header">

<h1>Explore Our Courses</h1>

<p>
Learn programming and development
with TechStudy.
</p>

</div>


<div class="course-container">


<?php if (count($courses) > 0): ?>


<?php foreach ($courses as $course): ?>


<div class="course-card">


<div class="course-thumbnail">

<?php if (!empty($course["thumbnail"])): ?>

<img
    src="<?= htmlspecialchars(
        $course["thumbnail"]
    ) ?>"
    style="width:100%;height:100%;object-fit:cover;"
>

<?php else: ?>

TECHSTUDY

<?php endif; ?>

</div>


<div class="course-body">

<small>
TechStudy Course
</small>

<h2>

<?= htmlspecialchars(
    $course["title"]
) ?>

</h2>


<p>

<?= htmlspecialchars(
    $course["description"]
) ?>

</p>


<div class="course-price">

₹<?= number_format(
    $course["price"],
    2
) ?>

</div>


<a
    href="course-details.php?id=<?= $course["id"] ?>"
    class="view-btn">

View Course

</a>


</div>

</div>


<?php endforeach; ?>


<?php else: ?>


<p>
No courses available currently.
</p>


<?php endif; ?>


</div>

</section>


</body>

</html>