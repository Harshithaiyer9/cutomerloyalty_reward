
<?php

session_start();

include "../includes/db.php";

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit();
}

$customer_id = $_SESSION['customer_id'];

$points_query = $conn->prepare(
    "SELECT points_balance FROM customers WHERE customer_id = ?"
);

$points_query->bind_param("i", $customer_id);
$points_query->execute();

$points_result = $points_query->get_result();
$customer = $points_result->fetch_assoc();

$current_points = $customer['points_balance'];

$rewards = $conn->query(
    "SELECT reward_id, reward_name, description, points_required
     FROM rewards
     WHERE reward_status = 'active'
     ORDER BY points_required ASC"
);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Available Rewards</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body>

    <h1>Available Rewards</h1>

    <h2>
        Your Points:
        <?php echo htmlspecialchars((string)$current_points); ?>
    </h2>

    <h3>Choose Your Reward</h3>

    <?php if ($rewards->num_rows > 0) { ?>

        <?php while ($reward = $rewards->fetch_assoc()) { ?>

            <div>

                <h2>
                    <?php echo htmlspecialchars($reward['reward_name']); ?>
                </h2>

                <p>
                    <?php echo htmlspecialchars($reward['description'] ?? ""); ?>
                </p>

                <p>
                    Required Points:
                    <?php echo htmlspecialchars((string)$reward['points_required']); ?>
                </p>

                <?php if ($current_points >= $reward['points_required']) { ?>

                    <p>You have enough points!</p>

                    <form method="POST" action="redeem_reward.php">

                        <input type="hidden" name="reward_id"
                               value="<?php echo $reward['reward_id']; ?>">

                        <button type="submit" name="redeem_reward">
                            Redeem This Reward
                        </button>

                    </form>

                <?php } else { ?>

                    <p>You need more points to claim this reward.</p>

                <?php } ?>

            </div>

            <hr>

        <?php } ?>

    <?php } else { ?>

        <p>No rewards are currently available.</p>

    <?php } ?>

    <p><a href="dashboard.php">Back to Dashboard</a></p>

</body>
</html>
