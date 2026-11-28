
<?php

include "../includes/db.php";

$message = "";

if (isset($_POST['register'])) {

    $full_name = trim($_POST['full_name']);
    $email = strtolower(trim($_POST['email']));
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($full_name == "" || $email == "" || $password == "" || $confirm_password == "") {

        $message = "Please fill in all fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";

    } elseif ($password != $confirm_password) {

        $message = "Passwords do not match.";

    } elseif (strlen($password) < 8) {

        $message = "Password must contain at least 8 characters.";

    } else {

        $check_email = $conn->prepare("SELECT customer_id FROM customers WHERE email = ?");
        $check_email->bind_param("s", $email);
        $check_email->execute();
        $result = $check_email->get_result();

        if ($result->num_rows > 0) {

            $message = "This email is already registered.";

        } else {

            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $insert = $conn->prepare(
                "INSERT INTO customers (full_name, email, password_hash)
                 VALUES (?, ?, ?)"
            );

            $insert->bind_param("sss", $full_name, $email, $password_hash);

            if ($insert->execute()) {

                $message = "Registration successful! You can now log in.";

            } else {

                $message = "Registration failed. Please try again.";

            }

            $insert->close();
        }

        $check_email->close();
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Customer Registration</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body>

    <h2>Customer Registration</h2>

    <?php if ($message != "") { ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php } ?>

    <form method="POST" action="">

        <input type="text" name="full_name"
               placeholder="Full Name" required>

        <br><br>

        <input type="email" name="email"
               placeholder="Email Address" required>

        <br><br>

        <input type="password" name="password"
               placeholder="Password (minimum 8 characters)" required>

        <br><br>

        <input type="password" name="confirm_password"
               placeholder="Confirm Password" required>

        <br><br>

        <button type="submit" name="register">Register</button>

    </form>

    <p>Already have an account?
        <a href="login.php">Login here</a>
    </p>

</body>
</html>
