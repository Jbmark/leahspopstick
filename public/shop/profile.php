
<?php
session_start();

require_once __DIR__ . '/../../config/database.php';

// Require customer login
if (!isset($_SESSION['customer']['customer_id'])) {
    header('Location: login.php');
    exit;
}

$customerId = (int) $_SESSION['customer']['customer_id'];

$error = '';
$success = '';

if (!isset($_SESSION['profile_csrf'])) {
    $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
}

// Get the latest customer information
$stmt = $pdo->prepare("
    SELECT customer_id, customer_name, contact_number,
           email, address, email_verified
    FROM customers
    WHERE customer_id = ?
    LIMIT 1
");

$stmt->execute([$customerId]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    unset($_SESSION['customer']);
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['profile_csrf'], $token)) {
        $error = 'Invalid request. Please refresh the page and try again.';
    } else {

        $name = trim($_POST['customer_name'] ?? '');
        $contact = trim($_POST['contact_number'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $address = trim($_POST['address'] ?? '');

        if ($name === '' || $email === '') {
            $error = 'Customer name and email are required.';
        } elseif (strlen($name) > 150 || strlen($email) > 150) {
            $error = 'Name or email exceeds the allowed length.';
        } elseif (strlen($contact) > 30) {
            $error = 'Contact number is too long.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {

            try {
                // Check if another customer uses this email
                $check = $pdo->prepare("
                    SELECT customer_id
                    FROM customers
                    WHERE LOWER(email) = ?
                    AND customer_id != ?
                    LIMIT 1
                ");

                $check->execute([$email, $customerId]);

                if ($check->fetch()) {
                    $error = 'This email address is already being used by another account.';
                } else {

                    $emailChanged = (
                        strtolower($customer['email'] ?? '') !== $email
                    );

                    if ($emailChanged) {
                        $update = $pdo->prepare("
                            UPDATE customers
                            SET customer_name = ?,
                                contact_number = ?,
                                email = ?,
                                address = ?,
                                email_verified = 0
                            WHERE customer_id = ?
                        ");
                    } else {
                        $update = $pdo->prepare("
                            UPDATE customers
                            SET customer_name = ?,
                                contact_number = ?,
                                email = ?,
                                address = ?
                            WHERE customer_id = ?
                        ");
                    }

                    $update->execute([
                        $name,
                        $contact !== '' ? $contact : null,
                        $email,
                        $address !== '' ? $address : null,
                        $customerId
                    ]);

                    // Refresh customer information
                    $stmt->execute([$customerId]);
                    $customer = $stmt->fetch(PDO::FETCH_ASSOC);

                    $_SESSION['customer'] = [
                        'customer_id' => $customer['customer_id'],
                        'customer_name' => $customer['customer_name'],
                        'contact_number' => $customer['contact_number'],
                        'email' => $customer['email'],
                        'address' => $customer['address']
                    ];

                    $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));

                    $success = 'Your profile has been updated successfully.';

                    if ($emailChanged) {
                        $success .= ' Your new email is currently unverified.';
                    }
                }

            } catch (PDOException $e) {
                $error = 'Unable to update your profile. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile | Leah's Popstick</title>

    <link rel="stylesheet" href="../css/shop.css">

    <style>
        body {
            background: #F5F7F2;
            color: #333333;
        }

        .profile-container {
            box-sizing: border-box;
            width: calc(100% - 32px);
            max-width: 600px;
            margin: 40px auto;
            padding: 30px;
            background: #FFFFFF;
            border: 1px solid #E5E9F0;
            border-radius: 14px;
            box-shadow: 0 6px 24px rgba(27, 94, 32, 0.08);
        }

        .profile-container h1 {
            color: #1B5E20;
            margin-top: 0;
        }

        .profile-container p {
            color: #666666;
            line-height: 1.5;
        }

        .profile-form label {
            display: block;
            margin: 17px 0 7px;
            font-weight: 600;
            font-size: 14px;
        }

        .profile-form input,
        .profile-form textarea {
            box-sizing: border-box;
            width: 100%;
            padding: 12px;
            border: 1px solid #D5DCCF;
            border-radius: 8px;
            font: inherit;
            background: #FFFFFF;
        }

        .profile-form input:focus,
        .profile-form textarea:focus {
            outline: none;
            border-color: #6B8E3B;
        }

        .profile-form textarea {
            resize: vertical;
        }

        .profile-form button {
            width: 100%;
            margin-top: 24px;
            padding: 13px;
            border: none;
            border-radius: 8px;
            background: #1B5E20;
            color: white;
            font-weight: 600;
            cursor: pointer;
        }

        .profile-form button:hover {
            background: #154A19;
        }

        .profile-message {
            padding: 12px;
            margin: 15px 0;
            border-radius: 8px;
            font-size: 14px;
        }

        .profile-error {
            background: #FCEBEC;
            color: #842029;
        }

        .profile-success {
            background: #EAF6EE;
            color: #155724;
        }

        .profile-back {
            display: inline-block;
            margin-top: 20px;
            color: #1B5E20;
            text-decoration: none;
            font-weight: 600;
        }

        @media (max-width: 480px) {
            .profile-container {
                padding: 22px 18px;
                margin: 24px auto;
            }
        }
    </style>
</head>

<body>

<!-- CUSTOMER NAVIGATION -->

<nav class="shop-navbar">

    <a href="index.php" class="nav-brand">
        <img
            src="images/leah-logo.png"
            alt="Leah Wooden Products"
            class="brand-logo"
        >
        <span class="brand-name">Leah Wooden Products</span>
    </a>

    <div class="nav-links">

        <a href="index.php">
            Home
        </a>

        <a href="index.php#catalog">
            Products
        </a>

        <a href="order.php" class="nav-track-btn">
            Place an Order
        </a>

        <a href="track.php">
            Track Order
        </a>

<?php if (isset($customer) && is_array($customer)) { ?>

            <span class="customer-welcome">
                Hi, <?= htmlspecialchars(
                    $customer['customer_name'] ?? 'Customer',
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>
            </span>

            <a href="profile.php">
                My Profile
            </a>

            <a href="logout.php">
                Log Out
            </a>

        <?php } else { ?>

            <a href="login.php">
                Customer Login
            </a>

            <a href="register.php">
                Register
            </a>

        <?php } ?>

    </div>

</nav>

<div class="profile-container">

    <h1>My Profile</h1>

    <p>View and update your customer account information.</p>

    <?php if ($error !== ''): ?>
        <div class="profile-message profile-error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="profile-message profile-success">
            <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form class="profile-form" method="POST" action="profile.php">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['profile_csrf'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="customer_name">Full Name / Business Name</label>
        <input
            type="text"
            id="customer_name"
            name="customer_name"
            maxlength="150"
            value="<?= htmlspecialchars($customer['customer_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <label for="email">Email Address</label>
        <input
            type="email"
            id="email"
            name="email"
            maxlength="150"
            value="<?= htmlspecialchars($customer['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <label for="contact_number">Contact Number</label>
        <input
            type="text"
            id="contact_number"
            name="contact_number"
            maxlength="30"
            value="<?= htmlspecialchars($customer['contact_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="address">Customer Address</label>
        <textarea
            id="address"
            name="address"
            rows="3"
        ><?= htmlspecialchars($customer['address'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

        <button type="submit">Save Changes</button>

    </form>

    <a href="index.php" class="profile-back">
        ← Back to Products
    </a>

</div>

</body>
</html>
