<?php

session_start();
include("../db.php");

$message     = "";
$reg_message = "";
$reg_success = "";

// Handle Login
if (isset($_POST['login'])) {

    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    $query  = "SELECT * FROM admin WHERE email='$email'";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) > 0) {

        $admin = mysqli_fetch_assoc($result);

        if (password_verify($password, $admin['password'])) {

            $_SESSION['admin_id']   = $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];

            header("location:index.php");
            exit();

        } else {
            $message = "Incorrect password";
        }

    } else {
        $message = "Admin not found";
    }
}

// Handle Registration
if (isset($_POST['register'])) {

    $reg_name     = mysqli_real_escape_string($conn, trim($_POST['reg_name']));
    $reg_email    = mysqli_real_escape_string($conn, trim($_POST['reg_email']));
    $reg_password = $_POST['reg_password'];
    $reg_confirm  = $_POST['reg_confirm'];

    if (empty($reg_name) || empty($reg_email) || empty($reg_password)) {
        $reg_message = "All fields are required.";

    } elseif (!filter_var($reg_email, FILTER_VALIDATE_EMAIL)) {
        $reg_message = "Invalid email format.";

    } elseif (strlen($reg_password) < 8) {
        $reg_message = "Password must be at least 8 characters.";

    } elseif ($reg_password !== $reg_confirm) {
        $reg_message = "Passwords do not match.";

    } else {

        $check        = "SELECT id FROM admin WHERE email='$reg_email'";
        $check_result = mysqli_query($conn, $check);

        if (mysqli_num_rows($check_result) > 0) {
            $reg_message = "An admin with this email already exists.";
        } else {

            $hashed = password_hash($reg_password, PASSWORD_DEFAULT);
            $insert = "INSERT INTO admin (name, email, password)
                       VALUES ('$reg_name', '$reg_email', '$hashed')";

            if (mysqli_query($conn, $insert)) {
                $reg_success = "Admin account created! You can now log in.";
            } else {
                $reg_message = "Registration failed. Please try again.";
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
<title>Admin Login · Here2ThereRentals</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">

<style>

* { margin: 0; padding: 0; box-sizing: border-box; }

body {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 2rem 1rem;
  background: #f9f9f7;
  font-family: 'DM Sans', sans-serif;
  position: relative;
}

body::before {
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
  background: #fff;
  border: 1px solid #e8e8e8;
  border-radius: 20px;
  padding: 2.5rem 2.25rem 2.25rem;
  box-shadow: 0 8px 40px rgba(0,0,0,0.08);
  position: relative;
  z-index: 1;
}

/* ── Brand ── */
.login-brand {
  display: flex;
  align-items: center;
  gap: 11px;
  margin-bottom: 2rem;
  text-decoration: none;
}

.brand-logo {
  width: 44px;
  height: 44px;
  border-radius: 10px;
  object-fit: contain;
  background: transparent;
  flex-shrink: 0;
}

.brand-text {
  font-family: 'Syne', sans-serif;
  font-weight: 700;
  font-size: 15px;
  color: #111;
  line-height: 1.2;
}

.brand-text span {
  display: block;
  font-family: 'DM Sans', sans-serif;
  font-weight: 400;
  font-size: 12px;
  color: #999;
  letter-spacing: 0.03em;
}

/* ── Admin badge ── */
.admin-badge {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  background: #f0f0f0;
  color: #555;
  font-size: 11px;
  font-weight: 600;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  padding: 4px 10px;
  border-radius: 20px;
  margin-bottom: 1.1rem;
}

.admin-badge::before {
  content: '🔐';
  font-size: 11px;
}

/* ── Heading ── */
.login-card h1 {
  font-family: 'Syne', sans-serif;
  font-size: 26px;
  font-weight: 800;
  color: #111;
  margin: 0 0 0.3rem;
}

.login-sub {
  font-size: 14px;
  color: #999;
  margin: 0 0 1.75rem;
}

/* ── Alerts ── */
.alert {
  border-radius: 10px;
  padding: 0.7rem 1rem;
  font-size: 13.5px;
  margin-bottom: 1.2rem;
  display: flex;
  align-items: center;
  gap: 8px;
}

.alert-error {
  background: #fff2f2;
  border: 1px solid #ffd0d0;
  color: #c0392b;
}

.alert-error::before { content: '⚠'; font-size: 14px; }

.alert-success {
  background: #f0faf4;
  border: 1px solid #b6e8c8;
  color: #1e7e45;
}

.alert-success::before { content: '✓'; font-size: 14px; font-weight: 700; }

/* ── Fields ── */
.field-group {
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
  margin-bottom: 1.4rem;
}

.field-label {
  display: block;
  font-size: 12px;
  font-weight: 500;
  color: #555;
  margin-bottom: 5px;
  letter-spacing: 0.05em;
  text-transform: uppercase;
}

input[type="email"],
input[type="password"],
input[type="text"] {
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

input:focus {
  border-color: #111;
  background: #fff;
}

/* ── Buttons ── */
.btn-primary {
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

.btn-primary:hover  { background: #333; }
.btn-primary:active { transform: scale(0.98); }
.btn-primary:hover svg { transform: translateX(3px); }
.btn-primary svg { transition: transform 0.18s; }

/* ── Register link ── */
.register-link {
  text-align: center;
  margin-top: 1.5rem;
  font-size: 13.5px;
  color: #999;
}

.register-link button {
  background: none;
  border: none;
  color: #111;
  font-family: 'DM Sans', sans-serif;
  font-size: 13.5px;
  font-weight: 600;
  cursor: pointer;
  padding: 0;
  border-bottom: 1px solid #ccc;
  transition: border-color 0.18s;
}

.register-link button:hover { border-color: #111; }

/* ════════════════════════
   MODAL
════════════════════════ */
.modal-overlay {
  display: none;
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,0.45);
  justify-content: center;
  align-items: center;
  z-index: 999;
  padding: 1rem;
}

.modal-overlay.active { display: flex; }

.modal {
  background: #fff;
  width: 100%;
  max-width: 430px;
  border-radius: 20px;
  padding: 2.25rem 2rem 2rem;
  box-shadow: 0 12px 50px rgba(0,0,0,0.18);
  position: relative;
  animation: slideIn 0.22s ease;
}

@keyframes slideIn {
  from { transform: translateY(-20px); opacity: 0; }
  to   { transform: translateY(0);     opacity: 1; }
}

.modal-close {
  position: absolute;
  top: 14px;
  right: 16px;
  background: #f2f2f2;
  border: none;
  width: 30px;
  height: 30px;
  border-radius: 50%;
  font-size: 16px;
  cursor: pointer;
  color: #666;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background 0.15s, color 0.15s;
  font-family: inherit;
  padding: 0;
}

.modal-close:hover { background: #e0e0e0; color: #111; }

.modal h2 {
  font-family: 'Syne', sans-serif;
  font-size: 20px;
  font-weight: 800;
  color: #111;
  margin: 0 0 0.25rem;
}

.modal .modal-sub {
  font-size: 13px;
  color: #999;
  margin: 0 0 1.5rem;
}

.field-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.75rem;
}

@media (max-width: 480px) {
  .field-row { grid-template-columns: 1fr; }
}

</style>
</head>
<body>

<!-- ══ Login Card ══ -->
<div class="login-card">

  <!-- Brand with logo image -->
  <a class="login-brand" href="../index.php">
    <img src="../assets/logo.png" alt="Here2ThereRentals" class="brand-logo">
    <div class="brand-text">
      Here2ThereRentals
      <span>Sivasagar</span>
    </div>
  </a>

  <div class="admin-badge">Admin Portal</div>

  <h1>Admin Login</h1>
  <p class="login-sub">Restricted access — authorised personnel only.</p>

  <?php if ($message !== ''): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($message); ?></div>
  <?php endif; ?>

  <form method="POST">
    <div class="field-group">

      <div>
        <label class="field-label" for="email">Email Address</label>
        <input type="email" id="email" name="email" placeholder="admin@example.com" required>
      </div>

      <div>
        <label class="field-label" for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="Enter your password" required>
      </div>

    </div>

    <button type="submit" name="login" class="btn-primary">
      Sign In
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
    </button>
  </form>

  <div class="register-link">
    New admin? <button type="button" onclick="openModal()">Create an account</button>
  </div>

</div>


<!-- ══ Registration Modal ══ -->
<div class="modal-overlay <?php echo ($reg_message || $reg_success) ? 'active' : ''; ?>" id="registerModal">
  <div class="modal">

    <button class="modal-close" onclick="closeModal()" aria-label="Close">&#x2715;</button>

    <h2>Register Admin</h2>
    <p class="modal-sub">Fill in your details to create an admin account.</p>

    <?php if ($reg_success !== ''): ?>
      <div class="alert alert-success"><?php echo htmlspecialchars($reg_success); ?></div>
    <?php endif; ?>

    <?php if ($reg_message !== ''): ?>
      <div class="alert alert-error"><?php echo htmlspecialchars($reg_message); ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="field-group">

        <div>
          <label class="field-label" for="reg_name">Full Name</label>
          <input type="text" id="reg_name" name="reg_name" placeholder="e.g. Dipan Kumar" required>
        </div>

        <div>
          <label class="field-label" for="reg_email">Email Address</label>
          <input type="email" id="reg_email" name="reg_email" placeholder="admin@example.com" required>
        </div>

        <div class="field-row">
          <div>
            <label class="field-label" for="reg_password">Password</label>
            <input type="password" id="reg_password" name="reg_password" placeholder="Min. 8 characters" required>
          </div>
          <div>
            <label class="field-label" for="reg_confirm">Confirm</label>
            <input type="password" id="reg_confirm" name="reg_confirm" placeholder="Repeat password" required>
          </div>
        </div>

      </div>

      <button type="submit" name="register" class="btn-primary">
        Create Account
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
      </button>
    </form>

  </div>
</div>


<script>
  function openModal()  { document.getElementById('registerModal').classList.add('active');    }
  function closeModal() { document.getElementById('registerModal').classList.remove('active'); }

  document.getElementById('registerModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
  });
</script>

</body>
</html>