<?php

// Admin login page

if (!defined("BASE_PATH")) {
    define("BASE_PATH", dirname(dirname(dirname(__DIR__))));
}
require_once BASE_PATH . "/common/bootstrap.php";

// If already logged in, redirect to dashboard
if (!empty($_SESSION["admin_id"])) {
    header("Location: " . BASE_URL . "admin/dashboard");
    exit();
}

$error = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrf_verify()) {
        $error = "Session expired. Please try again.";
    } else {
        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";

        // Check lockout (5 failures in 15 minutes)
        $lockout_window = 15 * 60; // 15 minutes in seconds
        $now = time();
        $failures = $_SESSION["login_failures"] ?? [];

        // Filter out old failures outside the window
        $failures = array_filter($failures, function ($ts) use (
            $now,
            $lockout_window,
        ) {
            return $now - $ts < $lockout_window;
        });

        if (count($failures) >= 5) {
            $error = "Too many attempts. Try again in 15 minutes.";
        } elseif (empty($email) || empty($password)) {
            $error = "Invalid credentials.";
        } else {
            // Attempt login via auth.php function
            $mysqli = get_db();
            $stmt = $mysqli->prepare(
                "SELECT id, password_hash FROM admins WHERE email = ?",
            );
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $admin = $result->fetch_assoc();
            $stmt->close();
            $password_ok = false;   
            
            if ($admin) {
                $password_ok = password_verify($password, $admin["password_hash"]);
            }

            if ($admin && $password_ok) {
                // Success - regenerate session ID to prevent fixation
                session_regenerate_id(true);
                $_SESSION["admin_id"] = $admin["id"];
                $_SESSION["admin_email"] = $email;

                // Clear failure counter on success
                unset($_SESSION["login_failures"]);

                header("Location: " . BASE_URL . "admin/dashboard");
                exit();
            } else {
                // Record failure
                $failures[] = $now;
                $_SESSION["login_failures"] = $failures;
                // Generic error - never reveal which field was wrong
                $error = "Invalid credentials.";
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
  <title>Admin Login - The Coastal Curator</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Noto+Serif:ital,wght@0,400;0,700;1,400&family=Manrope:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet">
  <base href="<?= BASE_URL ?>">
  <link rel="stylesheet" href="<?= BASE_URL ?>public/css/style.css?v=<?= asset_ver(
    BASE_PATH . "/public/css/style.css",
) ?>">
</head>
<body>

<div class="login-page">
  <!-- Decorative orbs -->
  <div class="login-page__orb login-page__orb--1"></div>
  <div class="login-page__orb login-page__orb--2"></div>

  <div class="login-card">
    <div class="login-card__header">
      <p class="login-card__eyebrow">The National Art Gallery of Maldives</p>
      <h1 class="login-card__title">The <em>Coastal</em> Curator</h1>
    </div>

    <?php if ($error): ?>
    <div class="login-card__error">
      <?= esc($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="<?= BASE_URL ?>admin/login">
      <?= csrf_field() ?>

      <div class="form-field">
        <label class="form-field__label" for="email">Email Address</label>
        <input
          class="form-field__input"
          type="email"
          id="email"
          name="email"
          placeholder="admin@coastalcurator.mv"
          autocomplete="email"
          required
        >
      </div>

      <div class="form-field">
        <label class="form-field__label" for="password">Password</label>
        <input
          class="form-field__input"
          type="password"
          id="password"
          name="password"
          placeholder="Enter your password (qwerty123)"
          autocomplete="current-password"
          required
        >
      </div>

      <button type="submit" class="btn btn-primary login-card__submit">
        Sign In
      </button>
    </form>
  </div>
</div>

</body>
</html>
