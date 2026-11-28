
<?php

session_start();

include "../includes/db.php";

// Check whether customer is logged in
if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit();
}

$customer_id = $_SESSION['customer_id'];

// Get customer's latest details
$query = $conn->prepare(
    "SELECT full_name, email, points_balance
     FROM customers
     WHERE customer_id = ?"
);

$query->bind_param("i", $customer_id);
$query->execute();

$result = $query->get_result();

if ($result->num_rows == 1) {
    $customer = $result->fetch_assoc();
} else {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

$query->close();

?>

<!DOCTYPE html>
<html>
<head>
    <title>Customer Dashboard</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body>

    <h1>Welcome to Loyalty Rewards!</h1>

    <h2>
        Hello,
        <?php echo htmlspecialchars($customer['full_name']); ?>!
    </h2>

    <p>
        Email:
        <?php echo htmlspecialchars($customer['email']); ?>
    </p>

    <h2>Your Loyalty Points</h2>

    <h1>
        <?php echo htmlspecialchars((string)$customer['points_balance']); ?>
        Points
    </h1>

    <hr>

    <h3>What would you like to do?</h3>

    <p>
        <a href="redeem_code.php">Redeem Product Code</a>
    </p>

    <p>
        <a href="rewards.php">View Available Rewards</a>
    </p>

    <p>
        <a href="history.php">View Transaction History</a>
    </p>

    <p>
        <a href="logout.php">Logout</a>
    </p>

</body>
</html>
