
<?php

session_start();

include "../includes/db.php";

// Check admin login
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Get total customers
$customer_result = $conn->query(
    "SELECT COUNT(*) AS total FROM customers"
);
$customer_data = $customer_result->fetch_assoc();

// Get total product codes
$code_result = $conn->query(
    "SELECT COUNT(*) AS total FROM product_codes"
);
$code_data = $code_result->fetch_assoc();

// Get unused product codes
$unused_result = $conn->query(
    "SELECT COUNT(*) AS total FROM product_codes
     WHERE code_status = 'unused'"
);
$unused_data = $unused_result->fetch_assoc();

// Get redeemed product codes
$redeemed_result = $conn->query(
    "SELECT COUNT(*) AS total FROM product_codes
     WHERE code_status = 'redeemed'"
);
$redeemed_data = $redeemed_result->fetch_assoc();

// Get active rewards
$reward_result = $conn->query(
    "SELECT COUNT(*) AS total FROM rewards
     WHERE reward_status = 'active'"
);
$reward_data = $reward_result->fetch_assoc();

?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body>

    <h1>Factory Owner Dashboard</h1>

    <h2>
        Welcome,
        <?php echo htmlspecialchars($_SESSION['admin_name']); ?>!
    </h2>

    <h3>Programme Overview</h3>

    <p>Total Customers:
        <?php echo $customer_data['total']; ?>
    </p>

    <p>Total Product Codes:
        <?php echo $code_data['total']; ?>
    </p>

    <p>Unused Codes:
        <?php echo $unused_data['total']; ?>
    </p>

    <p>Redeemed Codes:
        <?php echo $redeemed_data['total']; ?>
    </p>

    <p>Active Rewards:
        <?php echo $reward_data['total']; ?>
    </p>

    <hr>

    <h3>Manage Loyalty Programme</h3>

    <p><a href="generate_codes.php">Generate Product Codes</a></p>

    <p><a href="manage_rewards.php">Manage Rewards</a></p>

    <p><a href="view_customers.php">View Customers</a></p>

    <p><a href="view_redemptions.php">View Redemptions</a></p>

    <p><a href="logout.php">Logout</a></p>

</body>
</html>
