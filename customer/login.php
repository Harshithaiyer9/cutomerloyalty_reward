
<?php

session_start();

include "../includes/db.php";

$message = "";

if (isset($_POST['login'])) {

    $email = strtolower(trim($_POST['email']));
    $password = $_POST['password'];

    if ($email == "" || $password == "") {

        $message = "Please enter your email and password.";

    } else {

        $query = $conn->prepare(
            "SELECT customer_id, full_name, email, password_hash, account_status
             FROM customers
             WHERE email = ?"
        );

        $query->bind_param("s", $email);
        $query->execute();

        $result = $query->get_result();

        if ($result->num_rows == 1) {

            $customer = $result->fetch_assoc();

            if (password_verify($password, $customer['password_hash'])) {

                if ($customer['account_status'] == "active") {

                    session_regenerate_id(true);

                    $_SESSION['customer_id'] = $customer['customer_id'];
                    $_SESSION['customer_name'] = $customer['full_name'];
                    $_SESSION['customer_email'] = $customer['email'];

                    header("Location: dashboard.php");
                    exit();

                } else {

                    $message = "Your account is currently blocked.";

                }

            } else {

                $message = "Invalid email or password.";

            }

        } else {

            $message = "Invalid email or password.";

        }

        $query->close();
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Customer Login</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body>

    <h2>Customer Login</h2>

    <?php if ($message != "") { ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php } ?>

    <form method="POST" action="">

        <input type="email" name="email"
               placeholder="Email Address" required>

        <br><br>

        <input type="password" name="password"
               placeholder="Password" required>

        <br><br>

        <button type="submit" name="login">Login</button>

    </form>

    <p>Don't have an account?
        <a href="register.php">Register here</a>
    </p>

</body>
</html>
