
<?php

session_start();

include "../includes/db.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$edit_reward = null;

// Add a new reward
if (isset($_POST['add_reward'])) {

    $name = trim($_POST['reward_name']);
    $description = trim($_POST['description']);
    $points = (int)$_POST['points_required'];
    $admin_id = $_SESSION['admin_id'];

    if ($name == "" || $points <= 0) {

        $message = "Enter a reward name and valid points.";

    } else {

        $insert = $conn->prepare(
            "INSERT INTO rewards
            (reward_name, description, points_required, created_by)
            VALUES (?, ?, ?, ?)"
        );

        $insert->bind_param(
            "ssii",
            $name,
            $description,
            $points,
            $admin_id
        );

        if ($insert->execute()) {
            $message = "New reward added successfully!";
        } else {
            $message = "Unable to add reward.";
        }

        $insert->close();
    }
}

// Update an existing reward
if (isset($_POST['update_reward'])) {

    $reward_id = (int)$_POST['reward_id'];
    $name = trim($_POST['reward_name']);
    $description = trim($_POST['description']);
    $points = (int)$_POST['points_required'];

    if ($reward_id <= 0 || $name == "" || $points <= 0) {

        $message = "Enter valid reward details.";

    } else {

        $update = $conn->prepare(
            "UPDATE rewards
             SET reward_name = ?,
                 description = ?,
                 points_required = ?
             WHERE reward_id = ?"
        );

        $update->bind_param(
            "ssii",
            $name,
            $description,
            $points,
            $reward_id
        );

        if ($update->execute()) {
            $message = "Reward updated successfully!";
        } else {
            $message = "Unable to update reward.";
        }

        $update->close();
    }
}

// Activate or deactivate a reward
if (isset($_POST['change_status'])) {

    $reward_id = (int)$_POST['reward_id'];
    $new_status = $_POST['new_status'];

    if ($reward_id > 0 &&
        ($new_status == "active" || $new_status == "inactive")) {

        $status_query = $conn->prepare(
            "UPDATE rewards
             SET reward_status = ?
             WHERE reward_id = ?"
        );

        $status_query->bind_param(
            "si",
            $new_status,
            $reward_id
        );

        if ($status_query->execute()) {
            $message = "Reward status updated successfully!";
        } else {
            $message = "Unable to update reward status.";
        }

        $status_query->close();
    }
}

// Get reward details for editing
if (isset($_GET['edit'])) {

    $reward_id = (int)$_GET['edit'];

    $edit_query = $conn->prepare(
        "SELECT reward_id, reward_name, description, points_required
         FROM rewards
         WHERE reward_id = ?"
    );

    $edit_query->bind_param("i", $reward_id);
    $edit_query->execute();

    $edit_result = $edit_query->get_result();

    if ($edit_result->num_rows == 1) {
        $edit_reward = $edit_result->fetch_assoc();
    }

    $edit_query->close();
}

// Get all rewards
$rewards = $conn->query(
    "SELECT * FROM rewards ORDER BY reward_id DESC"
);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Rewards</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body>

    <h1>Manage Rewards</h1>

    <?php if ($message != "") { ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php } ?>

    <h2>
        <?php
        if ($edit_reward != null) {
            echo "Edit Reward";
        } else {
            echo "Add New Reward";
        }
        ?>
    </h2>

    <form method="POST">

        <?php if ($edit_reward != null) { ?>

            <input type="hidden" name="reward_id"
                   value="<?php echo $edit_reward['reward_id']; ?>">

        <?php } ?>

        <input type="text" name="reward_name"
               placeholder="Reward Name"
               value="<?php echo htmlspecialchars($edit_reward['reward_name'] ?? ''); ?>"
               required>

        <br><br>

        <textarea name="description"
                  placeholder="Reward Description"
                  required><?php echo htmlspecialchars($edit_reward['description'] ?? ''); ?></textarea>

        <br><br>

        <input type="number" name="points_required"
               placeholder="Points Required"
               min="1"
               value="<?php echo htmlspecialchars((string)($edit_reward['points_required'] ?? '')); ?>"
               required>

        <br><br>

        <?php if ($edit_reward != null) { ?>

            <button type="submit" name="update_reward">
                Update Reward
            </button>

            <p><a href="manage_rewards.php">Cancel Editing</a></p>

        <?php } else { ?>

            <button type="submit" name="add_reward">
                Add Reward
            </button>

        <?php } ?>

    </form>

    <hr>

    <h2>Existing Rewards</h2>

    <?php if ($rewards->num_rows > 0) { ?>

        <?php while ($reward = $rewards->fetch_assoc()) { ?>

            <div>

                <h3>
                    <?php echo htmlspecialchars($reward['reward_name']); ?>
                </h3>

                <p>
                    <?php echo htmlspecialchars($reward['description'] ?? ''); ?>
                </p>

                <p>
                    Points Required:
                    <?php echo htmlspecialchars((string)$reward['points_required']); ?>
                </p>

                <p>
                    Status:
                    <?php echo htmlspecialchars($reward['reward_status']); ?>
                </p>

                <p>
                    <a href="manage_rewards.php?edit=<?php echo $reward['reward_id']; ?>">
                        Edit Reward
                    </a>
                </p>

                <form method="POST">

                    <input type="hidden" name="reward_id"
                           value="<?php echo $reward['reward_id']; ?>">

                    <?php if ($reward['reward_status'] == "active") { ?>

                        <input type="hidden" name="new_status" value="inactive">

                        <button type="submit" name="change_status">
                            Deactivate Reward
                        </button>

                    <?php } else { ?>

                        <input type="hidden" name="new_status" value="active">

                        <button type="submit" name="change_status">
                            Activate Reward
                        </button>

                    <?php } ?>

                </form>

            </div>

            <hr>

        <?php } ?>

    <?php } else { ?>

        <p>No rewards found.</p>

    <?php } ?>

    <p><a href="dashboard.php">Back to Admin Dashboard</a></p>

</body>
</html>
