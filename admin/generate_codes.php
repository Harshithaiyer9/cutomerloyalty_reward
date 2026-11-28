
<?php

session_start();

include "../includes/db.php";

// Check whether admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$generated_codes = array();

if (isset($_POST['generate'])) {

    $product_name = trim($_POST['product_name']);
    $batch_number = trim($_POST['batch_number']);
    $quantity = (int) $_POST['quantity'];

    if ($product_name == "" || $quantity < 1 || $quantity > 100) {

        $message = "Enter a product name and a quantity between 1 and 100.";

    } else {

        try {

            $conn->begin_transaction();

            $insert = $conn->prepare(
                "INSERT INTO product_codes
                (code_hash, code_last4, product_name, batch_number, generated_by)
                VALUES (?, ?, ?, ?, ?)"
            );

            for ($i = 1; $i <= $quantity; $i++) {

                // Generate a random 12-character code
                $code = strtoupper(bin2hex(random_bytes(6)));

                // Create SHA-256 hash of the code
                $code_hash = hash("sha256", $code);

                // Store the last four characters for identification
                $code_last4 = substr($code, -4);

                $admin_id = $_SESSION['admin_id'];

                $insert->bind_param(
                    "ssssi",
                    $code_hash,
                    $code_last4,
                    $product_name,
                    $batch_number,
                    $admin_id
                );

                $insert->execute();

                // Keep original code temporarily for admin display
                $generated_codes[] = $code;
            }

            $conn->commit();

            $message = "Product codes generated successfully!";

            $insert->close();

        } catch (Exception $e) {

            $conn->rollback();

            $generated_codes = array();

            $message = "Code generation failed. Please try again.";

        }
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Generate Product Codes</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body>

    <h1>Generate Product Codes</h1>

    <?php if ($message != "") { ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php } ?>

    <form method="POST">

        <input type="text" name="product_name"
               placeholder="Product Name" required>

        <br><br>

        <input type="text" name="batch_number"
               placeholder="Batch Number (Optional)">

        <br><br>

        <input type="number" name="quantity"
               placeholder="Number of Codes"
               min="1" max="100" required>

        <br><br>

        <button type="submit" name="generate">
            Generate Codes
        </button>

    </form>

    <?php if (count($generated_codes) > 0) { ?>

        <h2>Generated Product Codes</h2>

        <p>Copy or print these codes and place them inside product boxes.</p>

        <p><strong>Important:</strong> These original codes are displayed only now. Save them before leaving this page.</p>

        <?php foreach ($generated_codes as $code) { ?>

            <p>
                <strong><?php echo htmlspecialchars($code); ?></strong>
            </p>

        <?php } ?>

    <?php } ?>

    <p><a href="dashboard.php">Back to Dashboard</a></p>

</body>
</html>
