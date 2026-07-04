<?php

session_start();
include("db.php");

$message = "";

if (isset($_POST['login'])) {

    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    $sql    = "SELECT * FROM users WHERE email='$email'";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) > 0) {

        $user = mysqli_fetch_assoc($result);

        if (password_verify($password, $user['password'])) {

            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];

            header("location:index.php");
            exit();

        } else {
            $message = "Incorrect password";
        }

    } else {
        $message = "User not found";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login · Here2ThereRentals</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css"/>

<style>

/* ── Login page layout ── */
.login-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 2rem 1rem;
  background: #f9f9f7;
  position: relative;
}

.login-page::before {
  content: '';
  position: fixed;
  inset: 0;
  background:
    radial-gradient(ellipse at 20% 20%, rgba(0,0,0,0.04) 0%, transparent 60%),
    radial-gradient(ellipse at 80% 80%, rgba(0,0,0,0.03) 0%, transparent 60%);
  pointer-events: none;
}

/* ── Card ── */
.login-card {
  width: 100%;
  max-width: 440px;
  background: #ffffff;
  border: 1px solid #e8e8e8;
  border-radius: 20px;
  padding: 2.5rem 2.25rem 2.25rem;
  box-shadow: 0 8px 40px rgba(0,0,0,0.08);
  position: relative;
  z-index: 1;
}

/* ── Brand header ── */
.login-brand {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 2rem;
  text-decoration: none;
}

.login-logo-img {
  width: 44px;
  height: 44px;
  border-radius: 10px;
  object-fit: contain;
  background: transparent;
  flex-shrink: 0;
}

.login-brand-name {
  font-family: 'Syne', sans-serif;
  font-weight: 700;
  font-size: 15px;
  color: #111;
  line-height: 1.2;
}

.login-brand-name span {
  display: block;
  font-family: 'DM Sans', sans-serif;
  font-weight: 400;
  font-size: 12px;
  color: #999;
  letter-spacing: 0.03em;
}

/* ── Heading ── */
.login-card h1 {
  font-family: 'Syne', sans-serif;
  font-size: 26px;
  font-weight: 800;
  color: #111;
  margin: 0 0 0.3rem;
}

.login-card .login-sub {
  font-family: 'DM Sans', sans-serif;
  font-size: 14px;
  color: #999;
  margin: 0 0 1.75rem;
}

/* ── Error message ── */
.login-error {
  background: #fff2f2;
  border: 1px solid #ffd0d0;
  border-radius: 10px;
  padding: 0.7rem 1rem;
  font-size: 13.5px;
  color: #c0392b;
  margin-bottom: 1.2rem;
  display: flex;
  align-items: center;
  gap: 8px;
}

.login-error::before {
  content: '⚠';
  font-size: 14px;
}

/* ── Form fields ── */
.field-group {
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
  margin-bottom: 1.4rem;
}

.field-label {
  display: block;
  font-family: 'DM Sans', sans-serif;
  font-size: 12.5px;
  font-weight: 500;
  color: #555;
  margin-bottom: 5px;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.login-card input[type="email"],
.login-card input[type="password"] {
  width: 100%;
  box-sizing: border-box;
  padding: 0.75rem 1rem;
  border: 1px solid #e2e2e2;
  border-radius: 10px;
  font-size: 14.5px;
  font-family: 'DM Sans', sans-serif;
  color: #111;
  background: #fafafa;
  outline: none;
  transition: border-color 0.2s, background 0.2s;
}

.login-card input[type="email"]:focus,
.login-card input[type="password"]:focus {
  border-color: #111;
  background: #fff;
}

/* ── Submit button ── */
.login-btn {
  width: 100%;
  padding: 0.85rem 1rem;
  background: #111;
  color: #fff;
  border: none;
  border-radius: 11px;
  font-family: 'Syne', sans-serif;
  font-size: 15px;
  font-weight: 700;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  transition: background 0.18s, transform 0.12s;
  letter-spacing: 0.02em;
}

.login-btn:hover  { background: #333; }
.login-btn:active { transform: scale(0.98); }
.login-btn svg { transition: transform 0.18s; }
.login-btn:hover svg { transform: translateX(3px); }

/* ── Footer link ── */
.login-footer {
  text-align: center;
  margin-top: 1.5rem;
  font-family: 'DM Sans', sans-serif;
  font-size: 13.5px;
  color: #999;
}

.login-footer a {
  color: #111;
  font-weight: 600;
  text-decoration: none;
  border-bottom: 1px solid #ccc;
  padding-bottom: 1px;
  transition: border-color 0.18s;
}

.login-footer a:hover { border-color: #111; }

/* ── Back to home ── */
.back-home {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-family: 'DM Sans', sans-serif;
  font-size: 12.5px;
  color: #aaa;
  text-decoration: none;
  margin-bottom: 1.5rem;
  transition: color 0.18s;
}

.back-home:hover { color: #555; }

</style>
</head>
<body>

<div class="login-page">
  <div class="login-card">

    <!-- Brand with logo image -->
    <a class="login-brand" href="index.php">
      <img src="assets/logo.png" alt="Here2ThereRentals" class="login-logo-img">
      <div class="login-brand-name">
        Here2ThereRentals
        <span>Sivasagar</span>
      </div>
    </a>

    <!-- Back -->
    <a class="back-home" href="index.php">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      Back to Home
    </a>

    <!-- Heading -->
    <h1>Welcome back</h1>
    <p class="login-sub">Sign in to manage your bookings and leave reviews.</p>

    <!-- Error -->
    <?php if ($message !== ''): ?>
      <div class="login-error"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <!-- Form -->
    <form method="POST">

      <div class="field-group">

        <div>
          <label class="field-label" for="email">Email Address</label>
          <input type="email" id="email" name="email" placeholder="you@example.com" required>
        </div>

        <div>
          <label class="field-label" for="password">Password</label>
          <input type="password" id="password" name="password" placeholder="Enter your password" required>
        </div>

      </div>

      <button type="submit" name="login" class="login-btn">
        Sign In
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
      </button>

    </form>

    <!-- Register link -->
    <div class="login-footer">
      Don't have an account? <a href="register.php">Register</a>
    </div>

  </div>
</div>

</body>
</html>