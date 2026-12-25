<?php

require_once "config/database.php";

$name = "TechStudy Admin";
$email = "admin@techstudy.com";
$password = "admin123";

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

try {

    // Check admin exists
    $stmt = $conn->prepare("SELECT id FROM admins WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);

    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin) {

        // Existing admin ka password update
        $stmt = $conn->prepare("
            UPDATE admins
            SET name = ?, password = ?
            WHERE email = ?
        ");

        $stmt->execute([
            $name,
            $hashedPassword,
            $email
        ]);

        echo "<h2>✅ Admin password updated successfully!</h2>";

    } else {

        // Admin nahi hai to create karo
        $stmt = $conn->prepare("
            INSERT INTO admins (name, email, password)
            VALUES (?, ?, ?)
        ");

        $stmt->execute([
            $name,
            $email,
            $hashedPassword
        ]);

        echo "<h2>✅ Admin created successfully!</h2>";
    }

    echo "<p><b>Email:</b> admin@techstudy.com</p>";
    echo "<p><b>Password:</b> admin123</p>";
    echo '<p><a href="admin/login.php">Go to Admin Login</a></p>';

} catch (PDOException $e) {

    echo "<h3>❌ Database Error</h3>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
}
?>