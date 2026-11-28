
<?php

session_start();

include "../includes/db.php";

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$customer_id = $_SESSION['customer_id'];
$points_per_code = 10;

if (isset($_POST['redeem'])) {

    $code = strtoupper(trim($_POST['product_code']));

    if ($code == "") {

        $message = "Please enter your product code.";

    } else {

        try {

            $conn->begin_transaction();

            // Find the product code and lock its database row
            $code_hash = hash("sha256", $code);

            $check = $conn->prepare(
                "SELECT code_id, code_status
                 FROM product_codes
                 WHERE code_hash = ?
                 FOR UPDATE"
            );

            $check->bind_param("s", $code_hash);
            $check->execute();

            $result = $check->get_result();

            if ($result->num_rows == 0) {

                $conn->rollback();
                $message = "Invalid product code.";

            } else {

                $product_code = $result->fetch_assoc();

                if ($product_code['code_status'] != "unused") {

                    $conn->rollback();
                    $message = "This product code has already been used or disabled.";

                } else {

                    $code_id = $product_code['code_id'];

                    // Get the customer's current points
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

                    $new_balance = $customer['points_balance'] + $points_per_code;

                    // Mark product code as redeemed
                    $update_code = $conn->prepare(
                        "UPDATE product_codes
                         SET code_status = 'redeemed',
                             redeemed_by = ?,
                             redeemed_at = NOW()
                         WHERE code_id = ?
                           AND code_status = 'unused'"
                    );

                    $update_code->bind_param(
                        "ii",
                        $customer_id,
                        $code_id
                    );

                    $update_code->execute();

                    if ($update_code->affected_rows != 1) {
                        throw new Exception("Code could not be redeemed.");
                    }

                    // Update customer's points
                    $update_points = $conn->prepare(
                        "UPDATE customers
                         SET points_balance = points_balance + ?
                         WHERE customer_id = ?"
                    );

                    $update_points->bind_param(
                        "ii",
                        $points_per_code,
                        $customer_id
                    );

                    $update_points->execute();

                    // Record the points transaction
                    $transaction = $conn->prepare(
                        "INSERT INTO point_transactions
                        (customer_id, product_code_id, transaction_type,
                         points, balance_after, transaction_note)
                        VALUES (?, ?, 'earned', ?, ?, ?)"
                    );

                    $note = "Points earned by redeeming a product code.";

                    $transaction->bind_param(
                        "iiiis",
                        $customer_id,
                        $code_id,
                        $points_per_code,
                        $new_balance,
                        $note
                    );

                    $transaction->execute();

                    $conn->commit();

                    $message = "Congratulations! You earned 10 points. Your new balance is " . $new_balance . " points.";

                    $update_code->close();
                    $update_points->close();
                    $transaction->close();
                    $customer_query->close();
                }
            }

            $check->close();

        } catch (Exception $e) {

            $conn->rollback();

            $message = "Something went wrong while redeeming the code. Please try again.";

        }
    }
}

// Get latest points balance
$balance_query = $conn->prepare(
    "SELECT points_balance FROM customers WHERE customer_id = ?"
);

$balance_query->bind_param("i", $customer_id);
$balance_query->execute();

$balance_result = $balance_query->get_result();
$balance = $balance_result->fetch_assoc();

?>

<!DOCTYPE html>
<html>
<head>
    <title>Redeem Product Code</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body>

    <h1>Redeem Your Product Code</h1>

    <h2>
        Your Current Points:
        <?php echo htmlspecialchars((string)$balance['points_balance']); ?>
    </h2>

    <?php if ($message != "") { ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php } ?>

    <form method="POST">

        <input type="text"
               name="product_code"
               placeholder="Enter your product code"
               required>

        <br><br>

        <button type="submit" name="redeem">
            Redeem Code
        </button>

    </form>

    <p><a href="dashboard.php">Back to Dashboard</a></p>

</body>
</html>
