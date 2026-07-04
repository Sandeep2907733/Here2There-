<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("location:login.php");
    exit();
}

include("../db.php");

$message     = "";
$messageType = "";

if (isset($_POST['add'])) {
    $vehicle_name = $_POST['vehicle_name'];
    $vehicle_type = $_POST['vehicle_type'];
    $rental_type  = $_POST['rental_type'];
    $price        = $_POST['price'];
    $status       = $_POST['status'];

    // Image Upload
    $imageName = time() . $_FILES['image']['name'];
    $image     = "../uploads" . $imageName;
    move_uploaded_file($_FILES['image']['tmp_name'], $image);

    // Insert data
    $sql = "INSERT INTO vehicles(
                vehicle_name, vehicle_type, rental_type,
                price_per_day, image, availability_status
            ) VALUES(
                '$vehicle_name', '$vehicle_type', '$rental_type',
                '$price', 'uploads$imageName', '$status'
            )";

    if (mysqli_query($conn, $sql)) {
        $message     = "Vehicle added to fleet successfully!";
        $messageType = "success";
    } else {
        $message     = "Error adding vehicle. Please try again.";
        $messageType = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Vehicle — Here2There Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=Manrope:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
  :root {
    --bg:        #080c14;
    --surface:   #0e1420;
    --card:      #111827;
    --border:    #1e2d45;
    --accent1:   #3b82f6;
    --accent2:   #06b6d4;
    --accent3:   #8b5cf6;
    --green:     #10b981;
    --red:       #ef4444;
    --text:      #e2e8f0;
    --muted:     #64748b;
    --sidebar-w: 260px;
  }

  *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

  body {
    font-family: 'Manrope', sans-serif;
    background: var(--bg);
    color: var(--text);
    display: flex;
    min-height: 100vh;
  }

  /* ── Sidebar ── */
  .sidebar {
    width: var(--sidebar-w);
    height: 100vh;
    position: fixed;
    top: 0; left: 0;
    background: var(--surface);
    border-right: 1px solid var(--border);
    display: flex;
    flex-direction: column;
    padding: 28px 20px;
    z-index: 100;
  }

  .logo {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 40px;
    padding: 0 8px;
  }

  .logo-icon {
    width: 36px; height: 36px;
    background: linear-gradient(135deg, var(--accent1), var(--accent2));
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 18px; flex-shrink: 0;
  }

  .logo-text {
    font-family: 'Syne', sans-serif;
    font-weight: 800;
    font-size: 16px;
    line-height: 1.2;
    color: var(--text);
  }

  .logo-text span {
    display: block;
    font-size: 10px;
    font-weight: 400;
    color: var(--muted);
    letter-spacing: 0.1em;
    text-transform: uppercase;
  }

  .nav-section {
    font-size: 10px;
    font-weight: 600;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: var(--muted);
    padding: 0 12px;
    margin-bottom: 8px;
    margin-top: 8px;
  }

  .sidebar nav { flex: 1; }
  .sidebar ul { list-style: none; display: flex; flex-direction: column; gap: 2px; }

  .sidebar ul li a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 11px 12px;
    border-radius: 10px;
    color: var(--muted);
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.2s;
    position: relative;
  }

  .sidebar ul li a .nav-icon {
    width: 32px; height: 32px;
    border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    font-size: 16px;
    background: transparent;
    transition: all 0.2s;
    flex-shrink: 0;
  }

  .sidebar ul li a:hover,
  .sidebar ul li a.active {
    color: var(--text);
    background: rgba(59,130,246,0.08);
  }

  .sidebar ul li a:hover .nav-icon,
  .sidebar ul li a.active .nav-icon {
    background: rgba(59,130,246,0.15);
  }

  .sidebar ul li a.active {
    color: var(--accent1);
  }

  .sidebar ul li a.active::before {
    content: '';
    position: absolute;
    left: 0; top: 50%;
    transform: translateY(-50%);
    width: 3px; height: 60%;
    background: var(--accent1);
    border-radius: 0 3px 3px 0;
  }

  .sidebar-footer {
    border-top: 1px solid var(--border);
    padding-top: 20px;
    margin-top: 12px;
  }

  .sidebar-footer a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 11px 12px;
    border-radius: 10px;
    color: #ef4444;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.2s;
  }

  .sidebar-footer a:hover { background: rgba(239,68,68,0.1); }

  /* ── Main ── */
  .main {
    margin-left: var(--sidebar-w);
    flex: 1;
    padding: 40px 36px;
    min-height: 100vh;
  }

  /* ── Topbar ── */
  .topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 36px;
  }

  .topbar-left {
    display: flex;
    align-items: center;
    gap: 14px;
  }

  .back-btn {
    width: 36px; height: 36px;
    border-radius: 10px;
    background: var(--card);
    border: 1px solid var(--border);
    display: flex; align-items: center; justify-content: center;
    text-decoration: none;
    color: var(--muted);
    font-size: 16px;
    transition: all 0.2s;
  }

  .back-btn:hover { border-color: var(--accent1); color: var(--accent1); }

  .topbar-left h1 {
    font-family: 'Syne', sans-serif;
    font-size: 26px;
    font-weight: 800;
    color: var(--text);
  }

  .topbar-left p {
    font-size: 13px;
    color: var(--muted);
    margin-top: 4px;
  }

  .avatar {
    width: 38px; height: 38px;
    border-radius: 10px;
    background: linear-gradient(135deg, var(--accent1), var(--accent3));
    display: flex; align-items: center; justify-content: center;
    font-size: 16px; font-weight: 700;
    color: white;
    font-family: 'Syne', sans-serif;
  }

  /* ── Alert ── */
  .alert {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 14px 18px;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 500;
    margin-bottom: 28px;
    animation: fadeUp 0.4s both;
  }

  .alert-success {
    background: rgba(16,185,129,0.1);
    border: 1px solid rgba(16,185,129,0.25);
    color: var(--green);
  }

  .alert-error {
    background: rgba(239,68,68,0.1);
    border: 1px solid rgba(239,68,68,0.25);
    color: var(--red);
  }

  /* ── Form Card ── */
  .form-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 36px;
    animation: fadeUp 0.45s both;
  }

  @keyframes fadeUp {
    from { opacity: 0; transform: translateY(16px); }
    to   { opacity: 1; transform: translateY(0); }
  }

  .form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
  }

  .form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
  }

  .form-group.full { grid-column: 1 / -1; }

  .form-group label {
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--muted);
  }

  .form-group label .req {
    color: var(--accent1);
    margin-left: 2px;
  }

  .form-group input,
  .form-group select,
  .form-group textarea {
    background: var(--surface);
    border: 1px solid var(--border);
    color: var(--text);
    border-radius: 10px;
    padding: 12px 14px;
    font-size: 14px;
    font-family: 'Manrope', sans-serif;
    font-weight: 400;
    transition: border-color 0.2s, box-shadow 0.2s;
    width: 100%;
    outline: none;
    appearance: none;
    -webkit-appearance: none;
  }

  .form-group select {
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%2364748b' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 14px center;
    padding-right: 36px;
    cursor: pointer;
  }

  .form-group select option {
    background: var(--card);
    color: var(--text);
  }

  .form-group input:focus,
  .form-group select:focus,
  .form-group textarea:focus {
    border-color: var(--accent1);
    box-shadow: 0 0 0 3px rgba(59,130,246,0.12);
  }

  .form-group input::placeholder,
  .form-group textarea::placeholder {
    color: var(--muted);
  }

  .form-group textarea {
    height: 110px;
    resize: none;
  }

  /* ── File Input ── */
  .file-zone {
    border: 2px dashed var(--border);
    border-radius: 12px;
    padding: 28px 20px;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s;
    position: relative;
  }

  .file-zone:hover,
  .file-zone.drag-over {
    border-color: var(--accent1);
    background: rgba(59,130,246,0.04);
  }

  .file-zone input[type="file"] {
    position: absolute;
    inset: 0;
    opacity: 0;
    cursor: pointer;
    width: 100%;
    height: 100%;
    border: none !important;
    box-shadow: none !important;
    padding: 0 !important;
  }

  .file-zone input[type="file"]:focus { box-shadow: none !important; border: none !important; }

  .file-zone-icon { font-size: 28px; margin-bottom: 8px; }

  .file-zone-text {
    font-size: 14px;
    color: var(--muted);
  }

  .file-zone-text strong {
    color: var(--accent1);
    font-weight: 600;
  }

  .file-zone-hint {
    font-size: 11px;
    color: var(--muted);
    margin-top: 4px;
  }

  #file-name-display {
    font-size: 12px;
    color: var(--green);
    margin-top: 8px;
    font-weight: 500;
    display: none;
  }

  /* ── Divider ── */
  .divider {
    grid-column: 1 / -1;
    height: 1px;
    background: var(--border);
    margin: 4px 0;
  }

  .section-label {
    grid-column: 1 / -1;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: var(--muted);
    padding-top: 4px;
  }

  /* ── Submit ── */
  .form-footer {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 12px;
    margin-top: 28px;
    padding-top: 24px;
    border-top: 1px solid var(--border);
  }

  .btn-secondary {
    padding: 12px 22px;
    border-radius: 10px;
    background: transparent;
    border: 1px solid var(--border);
    color: var(--muted);
    font-size: 14px;
    font-weight: 600;
    font-family: 'Manrope', sans-serif;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.2s;
    display: inline-flex; align-items: center; gap: 8px;
  }

  .btn-secondary:hover { border-color: var(--accent1); color: var(--text); }

  .btn-primary {
    padding: 12px 28px;
    border-radius: 10px;
    background: linear-gradient(135deg, var(--accent1), #2563eb);
    border: none;
    color: white;
    font-size: 14px;
    font-weight: 700;
    font-family: 'Manrope', sans-serif;
    cursor: pointer;
    transition: all 0.25s;
    display: inline-flex; align-items: center; gap: 8px;
    box-shadow: 0 4px 16px rgba(59,130,246,0.3);
    name: add;
  }

  .btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(59,130,246,0.4);
  }

  .btn-primary:active { transform: translateY(0); }

  /* ── Mobile ── */
  .hamburger {
    display: none;
    position: fixed;
    top: 16px; left: 16px;
    z-index: 200;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 8px;
    width: 40px; height: 40px;
    align-items: center; justify-content: center;
    cursor: pointer;
    font-size: 18px;
    color: var(--text);
  }

  .overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.6);
    z-index: 99;
  }

  .logo-area {
  display: flex;
  align-items: center;
  gap: 12px;
  text-decoration: none;
}

/* Logo image placeholder — replace src with your actual logo file */
.logo-img {
  width: 40px;
  height: 40px;
  border-radius: 10px;
  object-fit: contain;
  background: var(--gold);
  display: flex;
  align-items: center;
  justify-content: center;
  font-family: 'Syne', sans-serif;
  font-weight: 800;
  font-size: 18px;
  color: var(--navy);
  flex-shrink: 0;
  /* Remove the two lines below once you have a real logo image */
  letter-spacing: -1px;
  user-select: none;
}


.logo-img img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  border-radius: 10px;
}

  @media (max-width: 768px) {
    .hamburger { display: flex; }
    .sidebar { transform: translateX(-100%); transition: transform 0.3s; }
    .sidebar.open { transform: translateX(0); }
    .overlay.open { display: block; }
    .main { margin-left: 0; padding: 80px 20px 32px; }
    .form-grid { grid-template-columns: 1fr; }
    .form-group.full { grid-column: 1; }
    .section-label, .divider { grid-column: 1; }
    .topbar { flex-direction: column; align-items: flex-start; gap: 12px; }
    .form-footer { flex-direction: column; }
    .btn-primary, .btn-secondary { width: 100%; justify-content: center; }
  }
</style>
</head>
<body>

<div class="hamburger" id="hamburger" onclick="toggleSidebar()">☰</div>
<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<!-- ── Sidebar ── -->
<aside class="sidebar" id="sidebar">
  <div class="logo">
    <a class="logo-area" href="#">

      <img src="../assets/logo.png" alt="Here2ThereRentals" class="logo-img" style="background:transparent;">
    <div class="logo-text">
      Here2There
      <span>Rentals · Sivasagar</span>
    </div>

  </a>
  </div>
  <nav>
    <div class="nav-section">Main</div>
    <ul>
      <li><a href="index.php"><span class="nav-icon">📊</span> Dashboard</a></li>
      <li><a href="bookings.php"><span class="nav-icon">📋</span> Bookings</a></li>
    </ul>

    <div class="nav-section" style="margin-top:20px">Fleet</div>
    <ul>
      <li><a href="vehicles.php"><span class="nav-icon">🚘</span> Manage Vehicles</a></li>
      <li><a href="add_vehicle.php" class="active"><span class="nav-icon">➕</span> Add Vehicle</a></li>
    </ul>

    <div class="nav-section" style="margin-top:20px">Users</div>
    <ul>
      <li><a href="users.php"><span class="nav-icon">👥</span> All Users</a></li>
    </ul>
  </nav>

  <div class="sidebar-footer">
    <a href="logout.php"><span class="nav-icon">🚪</span> Logout</a>
  </div>
</aside>

<!-- ── Main ── -->
<div class="main">

  <div class="topbar">
    <div class="topbar-left">
      <a href="vehicles.php" class="back-btn" title="Back">←</a>
      <div>
        <h1>Add Vehicle</h1>
        <p>Register a new vehicle to the fleet</p>
      </div>
    </div>
    <div class="avatar">A</div>
  </div>

  <?php if ($message !== ""): ?>
    <div class="alert alert-<?= $messageType ?>">
      <?= $messageType === 'success' ? '✅' : '❌' ?>
      <?= htmlspecialchars($message) ?>
    </div>
  <?php endif; ?>

  <div class="form-card">
    <form method="POST" enctype="multipart/form-data">
      <div class="form-grid">

        <!-- Vehicle Info -->
        <div class="section-label">Vehicle Information</div>

        <div class="form-group full">
          <label>Vehicle Name <span class="req">*</span></label>
          <input type="text" name="vehicle_name" placeholder="e.g. Toyota Innova Crysta" required>
        </div>

        <div class="form-group">
          <label>Vehicle Type <span class="req">*</span></label>
          <select name="vehicle_type" required>
            <option value="">Select type…</option>
            <option value="Car">🚗 Car</option>
            <option value="Bike">🏍️ Bike</option>
            <option value="Scooty">🏍️ Scooty</option>
          </select>
        </div>

        <div class="form-group">
          <label>Rental Type <span class="req">*</span></label>
          <select name="rental_type" required>
            <option value="">Select rental…</option>
            <option value="Self Drive">🔑 Self Drive</option>
            <option value="With Driver">👨‍✈️ With Driver</option>
            <option value="Both">👨‍✈️ Available Both</option>
          </select>
        </div>

    

        <!-- Pricing & Status -->
        <div class="divider"></div>
        <div class="section-label">Pricing & Availability</div>

        <div class="form-group">
          <label>Price Per Day (₹) <span class="req">*</span></label>
          <input type="number" name="price" placeholder="e.g. 1500" required min="0">
        </div>

        <div class="form-group">
          <label>Availability Status</label>
          <select name="status">
            <option value="Available">✅ Available</option>
            <option value="Booked">📅 Booked</option>
            <option value="Under Maintenance">🔧 Under Maintenance</option>
          </select>
        </div>

        <!-- Image Upload -->
        <div class="form-group full">
          <label>Vehicle Image <span class="req">*</span></label>
          <div class="file-zone" id="file-zone">
            <input type="file" name="image" accept="image/*" required id="file-input">
            <div class="file-zone-icon">📷</div>
            <div class="file-zone-text"><strong>Click to upload</strong> or drag & drop</div>
            <div class="file-zone-hint">PNG, JPG, WEBP up to 10MB</div>
            <div id="file-name-display"></div>
          </div>
        </div>

      </div>

      <div class="form-footer">
        <a href="vehicles.php" class="btn-secondary">← Cancel</a>
        <button type="submit" name="add" class="btn-primary">
          ➕ Add Vehicle
        </button>
      </div>
    </form>
  </div>

</div>

<script>
  // File input display
  document.getElementById('file-input').addEventListener('change', function () {
    var display = document.getElementById('file-name-display');
    if (this.files && this.files[0]) {
      display.textContent = '✅ ' + this.files[0].name;
      display.style.display = 'block';
    }
  });

  // Drag & drop styling
  var zone = document.getElementById('file-zone');
  zone.addEventListener('dragover',  function(e){ e.preventDefault(); zone.classList.add('drag-over'); });
  zone.addEventListener('dragleave', function()  { zone.classList.remove('drag-over'); });
  zone.addEventListener('drop',      function(e){
    e.preventDefault(); zone.classList.remove('drag-over');
    var display = document.getElementById('file-name-display');
    if (e.dataTransfer.files[0]) {
      document.getElementById('file-input').files = e.dataTransfer.files;
      display.textContent = '✅ ' + e.dataTransfer.files[0].name;
      display.style.display = 'block';
    }
  });

  // Mobile sidebar
  function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('overlay').classList.toggle('open');
  }
</script>
</body>
</html>