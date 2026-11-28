
<?php

session_start();

include "../includes/db.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";

// Block or unblock a customer
if (isset($_POST['change_status'])) {

    $customer_id = (int)$_POST['customer_id'];
    $new_status = $_POST['new_status'];

    if ($customer_id > 0 &&
        ($new_status == "active" || $new_status == "blocked")) {

        $update = $conn->prepare(
            "UPDATE customers
             SET account_status = ?
             WHERE customer_id = ?"
        );

        $update->bind_param("si", $new_status, $customer_id);

        if ($update->execute()) {
            $message = "Customer status updated successfully!";
        } else {
            $message = "Unable to update customer status.";
        }

        $update->close();
    }
}

// Fetch all customers
$customers = $conn->query(
    "SELECT customer_id, full_name, email,
            points_balance, account_status, created_at
     FROM customers
     ORDER BY customer_id DESC"
);

?>

<!DOCTYPE html>
<html>
<head>
    <title>View Customers</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body>

    <h1>Customer Management</h1>

    <?php if ($message != "") { ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php } ?>

    <h2>Registered Customers</h2>

    <?php if ($customers->num_rows > 0) { ?>

        <table border="1" cellpadding="10">

            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Points</th>
                <th>Status</th>
                <th>Joined On</th>
                <th>Action</th>
            </tr>

            <?php while ($customer = $customers->fetch_assoc()) { ?>

                <tr>

                    <td>
                        <?php echo $customer['customer_id']; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($customer['full_name']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($customer['email']); ?>
                    </td>

                    <td>
                        <?php echo $customer['points_balance']; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($customer['account_status']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($customer['created_at']); ?>
                    </td>

                    <td>

                        <form method="POST">

                            <input type="hidden" name="customer_id"
                                   value="<?php echo $customer['customer_id']; ?>">

                            <?php if ($customer['account_status'] == "active") { ?>

                                <input type="hidden" name="new_status"
                                       value="blocked">

                                <button type="submit" name="change_status">
                                    Block
                                </button>

                            <?php } else { ?>

                                <input type="hidden" name="new_status"
                                       value="active">

                                <button type="submit" name="change_status">
                                    Unblock
                                </button>

                            <?php } ?>

                        </form>

                    </td>

                </tr>

            <?php } ?>

        </table>

    <?php } else { ?>

        <p>No customers registered yet.</p>

    <?php } ?>

    <br>

    <a href="dashboard.php">Back to Admin Dashboard</a>

</body>
</html>
