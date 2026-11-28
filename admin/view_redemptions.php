
<?php

session_start();

include "../includes/db.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";

// Update redemption status
if (isset($_POST['update_status'])) {

    $redemption_id = (int)$_POST['redemption_id'];
    $new_status = $_POST['redemption_status'];

    if ($redemption_id <= 0 ||
        !in_array($new_status, array("processing", "fulfilled", "cancelled"))) {

        $message = "Invalid redemption details.";

    } else {

        try {

            $conn->begin_transaction();

            // Lock the redemption record
            $check = $conn->prepare(
                "SELECT customer_id, points_used, redemption_status
                 FROM redemptions
                 WHERE redemption_id = ?
                 FOR UPDATE"
            );

            $check->bind_param("i", $redemption_id);
            $check->execute();

            $result = $check->get_result();

            if ($result->num_rows != 1) {
                throw new Exception("Redemption request not found.");
            }

            $redemption = $result->fetch_assoc();
            $check->close();

            $old_status = $redemption['redemption_status'];

            // Do not allow changes after fulfilment or cancellation
            if ($old_status == "fulfilled" || $old_status == "cancelled") {
                throw new Exception("This request has already been completed or cancelled.");
            }

            if ($new_status == "cancelled") {

                $customer_id = (int)$redemption['customer_id'];
                $points = (int)$redemption['points_used'];

                // Lock customer record
                $customer_query = $conn->prepare(
                    "SELECT points_balance
                     FROM customers
                     WHERE customer_id = ?
                     FOR UPDATE"
                );

                $customer_query->bind_param("i", $customer_id);
                $customer_query->execute();

                $customer_result = $customer_query->get_result();

                if ($customer_result->num_rows != 1) {
                    throw new Exception("Customer not found.");
                }

                $customer = $customer_result->fetch_assoc();
                $customer_query->close();

                $new_balance = (int)$customer['points_balance'] + $points;

                // Return points to customer
                $refund = $conn->prepare(
                    "UPDATE customers
                     SET points_balance = ?
                     WHERE customer_id = ?"
                );

                $refund->bind_param("ii", $new_balance, $customer_id);
                $refund->execute();
                $refund->close();

                // Record the refund in transaction history
                $note = "Points refunded for cancelled redemption #" . $redemption_id;

                $transaction = $conn->prepare(
                    "INSERT INTO point_transactions
                     (customer_id, redemption_id, transaction_type,
                      points, balance_after, transaction_note)
                     VALUES (?, ?, 'adjustment', ?, ?, ?)"
                );

                $transaction->bind_param(
                    "iiiis",
                    $customer_id,
                    $redemption_id,
                    $points,
                    $new_balance,
                    $note
                );

                $transaction->execute();
                $transaction->close();
            }

            // Update redemption status
            $update = $conn->prepare(
                "UPDATE redemptions
                 SET redemption_status = ?
                 WHERE redemption_id = ?"
            );

            $update->bind_param("si", $new_status, $redemption_id);
            $update->execute();
            $update->close();

            $conn->commit();

            if ($new_status == "cancelled") {
                $message = "Request cancelled and customer points refunded successfully!";
            } else {
                $message = "Redemption status updated successfully!";
            }

        } catch (Exception $e) {

            $conn->rollback();
            $message = $e->getMessage();
        }
    }
}

// Fetch all redemption requests
$redemptions = $conn->query(
    "SELECT r.redemption_id,
            r.points_used,
            r.redemption_status,
            r.requested_at,
            c.full_name,
            c.email,
            rw.reward_name
     FROM redemptions r
     JOIN customers c ON r.customer_id = c.customer_id
     JOIN rewards rw ON r.reward_id = rw.reward_id
     ORDER BY r.requested_at DESC"
);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Redemptions</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body>

    <h1>Reward Redemption Management</h1>

    <?php if ($message != "") { ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php } ?>

    <h2>Customer Reward Requests</h2>

    <?php if ($redemptions->num_rows > 0) { ?>

        <table border="1" cellpadding="10">

            <tr>
                <th>Request ID</th>
                <th>Customer</th>
                <th>Email</th>
                <th>Reward</th>
                <th>Points Used</th>
                <th>Requested On</th>
                <th>Status</th>
                <th>Update Status</th>
            </tr>

            <?php while ($redemption = $redemptions->fetch_assoc()) { ?>

                <tr>

                    <td>
                        <?php echo $redemption['redemption_id']; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($redemption['full_name']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($redemption['email']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($redemption['reward_name']); ?>
                    </td>

                    <td>
                        <?php echo $redemption['points_used']; ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($redemption['requested_at']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($redemption['redemption_status']); ?>
                    </td>

                    <td>

                        <?php if (
                            $redemption['redemption_status'] == "pending" ||
                            $redemption['redemption_status'] == "processing"
                        ) { ?>

                            <form method="POST">

                                <input type="hidden" name="redemption_id"
                                       value="<?php echo $redemption['redemption_id']; ?>">

                                <select name="redemption_status" required>

                                    <option value="processing">
                                        Processing
                                    </option>

                                    <option value="fulfilled">
                                        Fulfilled
                                    </option>

                                    <option value="cancelled">
                                        Cancelled
                                    </option>

                                </select>

                                <button type="submit" name="update_status">
                                    Update
                                </button>

                            </form>

                        <?php } else { ?>

                            No further action

                        <?php } ?>

                    </td>

                </tr>

            <?php } ?>

        </table>

    <?php } else { ?>

        <p>No redemption requests found.</p>

    <?php } ?>

    <br>

    <a href="dashboard.php">Back to Admin Dashboard</a>

</body>
</html>
