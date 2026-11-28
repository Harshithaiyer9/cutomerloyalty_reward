
<?php

session_start();

include "../includes/db.php";

$message = "";

if (isset($_POST['login'])) {

    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if ($username == "" || $password == "") {

        $message = "Please enter your username and password.";

    } else {

        $query = $conn->prepare(
            "SELECT admin_id, full_name, username, password_hash, account_status
             FROM admins
             WHERE username = ?"
        );

        $query->bind_param("s", $username);
        $query->execute();

        $result = $query->get_result();

        if ($result->num_rows == 1) {

            $admin = $result->fetch_assoc();

            if (password_verify($password, $admin['password_hash'])) {

                if ($admin['account_status'] == "active") {

                    session_regenerate_id(true);

                    $_SESSION['admin_id'] = $admin['admin_id'];
                    $_SESSION['admin_name'] = $admin['full_name'];
                    $_SESSION['admin_username'] = $admin['username'];

                    header("Location: dashboard.php");
                    exit();

                } else {

                    $message = "Your admin account is disabled.";

                }

            } else {

                $message = "Invalid username or password.";

            }

        } else {

            $message = "Invalid username or password.";

        }

        $query->close();
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Login</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body>

    <h1>Admin Login</h1>

    <?php if ($message != "") { ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php } ?>

    <form method="POST">

        <input type="text" name="username"
               placeholder="Admin Username" required>

        <br><br>

        <input type="password" name="password"
               placeholder="Password" required>

        <br><br>

        <button type="submit" name="login">Login</button>

    </form>

</body>
</html>
