
<?php

session_start();

include "../includes/db.php";

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit();
}

$customer_id = $_SESSION['customer_id'];

// Get customer's current points
$points_query = $conn->prepare(
    "SELECT points_balance
     FROM customers
     WHERE customer_id = ?"
);

$points_query->bind_param("i", $customer_id);
$points_query->execute();

$points_result = $points_query->get_result();
$customer = $points_result->fetch_assoc();

$current_points = $customer['points_balance'];

// Get customer's transaction history
$history_query = $conn->prepare(
    "SELECT transaction_type, points, balance_after,
            transaction_note, created_at
     FROM point_transactions
     WHERE customer_id = ?
     ORDER BY created_at DESC, transaction_id DESC"
);

$history_query->bind_param("i", $customer_id);
$history_query->execute();

$history = $history_query->get_result();

?>

<!DOCTYPE html>
<html>
<head>
    <title>Transaction History</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body>

    <h1>My Transaction History</h1>

    <h2>
        Current Points:
        <?php echo htmlspecialchars((string)$current_points); ?>
    </h2>

    <hr>

    <?php if ($history->num_rows > 0) { ?>

        <table border="1" cellpadding="10">

            <tr>
                <th>Transaction Type</th>
                <th>Points</th>
                <th>Balance After</th>
                <th>Description</th>
                <th>Date</th>
            </tr>

            <?php while ($transaction = $history->fetch_assoc()) { ?>

                <tr>

                    <td>
                        <?php echo htmlspecialchars($transaction['transaction_type']); ?>
                    </td>

                    <td>
                        <?php
                        if ($transaction['points'] > 0) {
                            echo "+";
                        }

                        echo htmlspecialchars((string)$transaction['points']);
                        ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars((string)$transaction['balance_after']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($transaction['transaction_note'] ?? ""); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($transaction['created_at']); ?>
                    </td>

                </tr>

            <?php } ?>

        </table>

    <?php } else { ?>

        <p>You have no transactions yet.</p>

    <?php } ?>

    <br>

    <p><a href="dashboard.php">Back to Dashboard</a></p>

</body>
</html>
