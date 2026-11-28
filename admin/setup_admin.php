
<?php

include "../includes/db.php";

$message = "";

$count_result = $conn->query("SELECT COUNT(*) AS total FROM admins");
$count_row = $count_result->fetch_assoc();
$admin_exists = ($count_row['total'] > 0);

if (isset($_POST['create_admin']) && !$admin_exists) {

    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $email = strtolower(trim($_POST['email']));
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($full_name == "" || $username == "" || $email == "" ||
        $password == "" || $confirm_password == "") {

        $message = "Please fill in all fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Enter a valid email address.";

    } elseif ($password != $confirm_password) {

        $message = "Passwords do not match.";

    } elseif (strlen($password) < 8) {

        $message = "Password must contain at least 8 characters.";

    } else {

        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $insert = $conn->prepare(
            "INSERT INTO admins (full_name, username, email, password_hash)
             VALUES (?, ?, ?, ?)"
        );

        $insert->bind_param(
            "ssss",
            $full_name,
            $username,
            $email,
            $password_hash
        );

        if ($insert->execute()) {
            $message = "Admin account created successfully! You can now log in.";
            $admin_exists = true;
        } else {
            $message = "Could not create admin account. Check whether the username or email is already used.";
        }

        $insert->close();
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Setup</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body>

    <h1>Admin Account Setup</h1>

    <?php if ($message != "") { ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php } ?>

    <?php if (!$admin_exists) { ?>

        <form method="POST">

            <input type="text" name="full_name"
                   placeholder="Full Name" required>

            <br><br>

            <input type="text" name="username"
                   placeholder="Admin Username" required>

            <br><br>

            <input type="email" name="email"
                   placeholder="Admin Email" required>

            <br><br>

            <input type="password" name="password"
                   placeholder="Password (minimum 8 characters)" required>

            <br><br>

            <input type="password" name="confirm_password"
                   placeholder="Confirm Password" required>

            <br><br>

            <button type="submit" name="create_admin">
                Create Admin Account
            </button>

        </form>

    <?php } else { ?>

        <p>An admin account already exists.</p>
        <p><a href="login.php">Go to Admin Login</a></p>

    <?php } ?>

</body>
</html>
