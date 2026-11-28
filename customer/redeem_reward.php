
<?php

session_start();

include "../includes/db.php";

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";

$customer_id = $_SESSION['customer_id'];

if (isset($_POST['redeem_reward'])) {

    $reward_id = (int)$_POST['reward_id'];

    if ($reward_id <= 0) {

        $message = "Invalid reward selected.";

    } else {

        try {

            $conn->begin_transaction();

            // Lock the customer record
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
                throw new Exception("Customer account not found.");
            }

            $customer = $customer_result->fetch_assoc();

            $current_points = (int)$customer['points_balance'];

            // Get and lock the selected reward
            $reward_query = $conn->prepare(
                "SELECT reward_name, points_required
                 FROM rewards
                 WHERE reward_id = ?
                 AND reward_status = 'active'
                 FOR UPDATE"
            );

            $reward_query->bind_param("i", $reward_id);
            $reward_query->execute();

            $reward_result = $reward_query->get_result();

            if ($reward_result->num_rows != 1) {
                throw new Exception("This reward is unavailable.");
            }

            $reward = $reward_result->fetch_assoc();

            $required_points = (int)$reward['points_required'];
            $reward_name = $reward['reward_name'];

            // Check available points
            if ($current_points < $required_points) {

                throw new Exception("You do not have enough points for this reward.");

            }

            $new_balance = $current_points - $required_points;

            // Create redemption request
            $redemption = $conn->prepare(
                "INSERT INTO redemptions
                (customer_id, reward_id, points_used, redemption_status)
                VALUES (?, ?, ?, 'pending')"
            );

            $redemption->bind_param(
                "iii",
                $customer_id,
                $reward_id,
                $required_points
            );

            $redemption->execute();

            $redemption_id = $conn->insert_id;

            // Deduct points
            $update_points = $conn->prepare(
                "UPDATE customers
                 SET points_balance = points_balance - ?
                 WHERE customer_id = ?
                 AND points_balance >= ?"
            );

            $update_points->bind_param(
                "iii",
                $required_points,
                $customer_id,
                $required_points
            );

            $update_points->execute();

            if ($update_points->affected_rows != 1) {
                throw new Exception("Points deduction failed.");
            }

            // Record the points transaction
            $transaction = $conn->prepare(
                "INSERT INTO point_transactions
                (customer_id, redemption_id, transaction_type,
                 points, balance_after, transaction_note)
                VALUES (?, ?, 'redeemed', ?, ?, ?)"
            );

            $negative_points = -$required_points;

            $note = "Points used for reward: " . $reward_name;

            $transaction->bind_param(
                "iiiis",
                $customer_id,
                $redemption_id,
                $negative_points,
                $new_balance,
                $note
            );

            $transaction->execute();

            // Save all changes together
            $conn->commit();

            $message = "Congratulations! Your reward request for " .
                       $reward_name . " has been submitted successfully. " .
                       "Your remaining balance is " . $new_balance . " points.";

            $redemption->close();
            $update_points->close();
            $transaction->close();
            $customer_query->close();
            $reward_query->close();

        } catch (Exception $e) {

            $conn->rollback();

            $message = $e->getMessage();

        }
    }

} else {

    $message = "Please select a reward from the rewards catalogue.";

}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Reward Redemption</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body>

    <h1>Reward Redemption</h1>

    <p><?php echo htmlspecialchars($message); ?></p>

    <p>
        <a href="rewards.php">Back to Rewards</a>
    </p>

    <p>
        <a href="dashboard.php">Customer Dashboard</a>
    </p>

</body>
</html>
