<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("location:login.php");
    exit();
}

include("../db.php");

// Update vehicle status
if (isset($_POST['update_status'])) {
    $id     = intval($_POST['vehicle_id']);
    $status = mysqli_real_escape_string($conn, $_POST['new_status']);
    mysqli_query($conn, "UPDATE vehicles SET availability_status='$status' WHERE id='$id'");
    header("location:vehicles.php");
    exit();
}

// Delete vehicle
if (isset($_GET['delete'])) {
    $id    = intval($_GET['delete']);
    $query = "DELETE FROM vehicles WHERE id='$id'";
    mysqli_query($conn, $query);
    header("location:vehicles.php");
    exit();
}

// Fetch vehicles
$query  = "SELECT * FROM vehicles";
$result = mysqli_query($conn, $query);
$total  = mysqli_num_rows($result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Vehicles — Here2There Admin</title>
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
    --yellow:    #f59e0b;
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

  .sidebar ul li a.active { color: var(--accent1); }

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
    color: var(--red);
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
    flex-wrap: wrap;
    gap: 16px;
  }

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

  .topbar-right {
    display: flex;
    align-items: center;
    gap: 12px;
  }

  .btn-add {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 11px 20px;
    background: linear-gradient(135deg, var(--accent1), #2563eb);
    border-radius: 10px;
    color: white;
    text-decoration: none;
    font-size: 14px;
    font-weight: 700;
    font-family: 'Manrope', sans-serif;
    transition: all 0.25s;
    box-shadow: 0 4px 16px rgba(59,130,246,0.3);
  }

  .btn-add:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(59,130,246,0.4);
  }

  .avatar {
    width: 38px; height: 38px;
    border-radius: 10px;
    background: linear-gradient(135deg, var(--accent1), var(--accent3));
    display: flex; align-items: center; justify-content: center;
    font-size: 16px; font-weight: 700;
    color: white;
    font-family: 'Syne', sans-serif;
    flex-shrink: 0;
  }

  /* ── Table Card ── */
  .table-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 20px;
    overflow: hidden;
    animation: fadeUp 0.45s both;
  }

  @keyframes fadeUp {
    from { opacity: 0; transform: translateY(16px); }
    to   { opacity: 1; transform: translateY(0); }
  }

  .table-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px 24px;
    border-bottom: 1px solid var(--border);
    flex-wrap: wrap;
    gap: 12px;
  }

  .table-header-left {
    font-family: 'Syne', sans-serif;
    font-size: 16px;
    font-weight: 700;
    color: var(--text);
    display: flex;
    align-items: center;
    gap: 10px;
  }

  .count-badge {
    font-family: 'Manrope', sans-serif;
    font-size: 12px;
    font-weight: 600;
    padding: 3px 10px;
    border-radius: 20px;
    background: rgba(59,130,246,0.12);
    color: var(--accent1);
    border: 1px solid rgba(59,130,246,0.2);
  }

  /* Search */
  .search-wrap { position: relative; }

  .search-wrap input {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 9px;
    padding: 9px 14px 9px 36px;
    color: var(--text);
    font-size: 13px;
    font-family: 'Manrope', sans-serif;
    outline: none;
    width: 210px;
    transition: border-color 0.2s;
  }

  .search-wrap input:focus { border-color: var(--accent1); }
  .search-wrap input::placeholder { color: var(--muted); }

  .search-wrap .search-icon {
    position: absolute;
    left: 11px; top: 50%;
    transform: translateY(-50%);
    font-size: 15px;
    color: var(--muted);
    pointer-events: none;
  }

  /* Table */
  .table-scroll { overflow-x: auto; }

  table {
    width: 100%;
    border-collapse: collapse;
    min-width: 780px;
  }

  thead tr { border-bottom: 1px solid var(--border); }

  thead th {
    padding: 13px 20px;
    text-align: left;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: var(--muted);
    white-space: nowrap;
    background: var(--surface);
  }

  thead th:first-child { padding-left: 24px; }
  thead th:last-child  { text-align: center; }

  tbody tr {
    border-bottom: 1px solid var(--border);
    transition: background 0.15s;
  }

  tbody tr:last-child { border-bottom: none; }
  tbody tr:hover { background: rgba(255,255,255,0.025); }

  tbody td {
    padding: 16px 20px;
    font-size: 14px;
    color: var(--text);
    vertical-align: middle;
  }

  tbody td:first-child { padding-left: 24px; }
  tbody td:last-child  { text-align: center; }

  .id-cell {
    font-family: 'Syne', sans-serif;
    font-size: 13px;
    font-weight: 700;
    color: var(--muted);
  }

  .vehicle-img {
    width: 80px;
    height: 54px;
    object-fit: cover;
    border-radius: 10px;
    border: 1px solid var(--border);
    display: block;
  }

  .name-cell { font-weight: 600; }
  .name-sub  { font-size: 12px; color: var(--muted); margin-top: 2px; }

  .type-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 12px;
    font-weight: 600;
    padding: 4px 10px;
    border-radius: 6px;
    background: rgba(255,255,255,0.05);
    border: 1px solid var(--border);
    color: var(--text);
  }

  .price-cell {
    font-family: 'Syne', sans-serif;
    font-weight: 700;
    color: var(--accent2);
    font-size: 15px;
  }

  .price-cell span {
    font-size: 11px;
    color: var(--muted);
    font-weight: 400;
    font-family: 'Manrope', sans-serif;
    display: block;
  }

  /* Status badge (read-only display) */
  .status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 11px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
  }

  .status-badge::before {
    content: '';
    width: 6px; height: 6px;
    border-radius: 50%;
  }

  .status-available {
    background: rgba(16,185,129,0.1);
    border: 1px solid rgba(16,185,129,0.25);
    color: var(--green);
  }
  .status-available::before { background: var(--green); }

  .status-booked {
    background: rgba(59,130,246,0.1);
    border: 1px solid rgba(59,130,246,0.25);
    color: var(--accent1);
  }
  .status-booked::before { background: var(--accent1); }

  .status-maintenance {
    background: rgba(245,158,11,0.1);
    border: 1px solid rgba(245,158,11,0.25);
    color: var(--yellow);
  }
  .status-maintenance::before { background: var(--yellow); }

  /* ── Status select dropdown ── */
  .status-select {
    background: var(--surface);
    border: 1px solid var(--border);
    color: var(--text);
    border-radius: 8px;
    padding: 7px 28px 7px 10px;
    font-size: 12px;
    font-family: 'Manrope', sans-serif;
    font-weight: 600;
    cursor: pointer;
    outline: none;
    appearance: none;
    -webkit-appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='10' viewBox='0 0 10 10'%3E%3Cpath fill='%2364748b' d='M5 7L0 2h10z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 9px center;
    transition: border-color 0.2s, box-shadow 0.2s;
    min-width: 150px;
  }

  .status-select:hover { border-color: var(--accent1); }
  .status-select:focus { border-color: var(--accent1); box-shadow: 0 0 0 3px rgba(59,130,246,0.12); }

  .status-select option { background: var(--card); color: var(--text); }

  /* Color the dropdown to match the status */
  .status-select.sel-available {
    border-color: rgba(16,185,129,0.4);
    color: var(--green);
    background-color: rgba(16,185,129,0.08);
  }

  .status-select.sel-booked {
    border-color: rgba(59,130,246,0.4);
    color: var(--accent1);
    background-color: rgba(59,130,246,0.08);
  }

  .status-select.sel-maintenance {
    border-color: rgba(245,158,11,0.4);
    color: var(--yellow);
    background-color: rgba(245,158,11,0.08);
  }

  /* Action buttons */
  .action-wrap {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    flex-wrap: wrap;
  }

  .btn-delete {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    border-radius: 8px;
    background: rgba(239,68,68,0.1);
    border: 1px solid rgba(239,68,68,0.2);
    color: var(--red);
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
    transition: all 0.2s;
    cursor: pointer;
    white-space: nowrap;
  }

  .btn-delete:hover {
    background: rgba(239,68,68,0.2);
    border-color: rgba(239,68,68,0.4);
    transform: translateY(-1px);
  }

  /* Saving indicator */
  .saving-pill {
    display: none;
    font-size: 11px;
    color: var(--accent1);
    font-weight: 600;
    align-items: center;
    gap: 4px;
    animation: pulse 0.8s ease-in-out infinite alternate;
  }

  @keyframes pulse { from { opacity: 0.5; } to { opacity: 1; } }

  /* Empty state */
  .empty-state {
    text-align: center;
    padding: 64px 24px;
  }

  .empty-state .empty-icon {
    font-size: 48px;
    margin-bottom: 16px;
    opacity: 0.4;
  }

  .empty-state h3 {
    font-family: 'Syne', sans-serif;
    font-size: 18px;
    font-weight: 700;
    margin-bottom: 8px;
    color: var(--text);
  }

  .empty-state p {
    font-size: 14px;
    color: var(--muted);
    margin-bottom: 24px;
  }

  /* ── Delete modal ── */
  .modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.7);
    z-index: 500;
    align-items: center;
    justify-content: center;
  }

  .modal-overlay.open { display: flex; }

  .modal {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 36px 32px;
    max-width: 400px;
    width: 90%;
    text-align: center;
    animation: fadeUp 0.25s both;
  }

  .modal-icon {
    width: 56px; height: 56px;
    border-radius: 16px;
    background: rgba(239,68,68,0.12);
    border: 1px solid rgba(239,68,68,0.2);
    display: flex; align-items: center; justify-content: center;
    font-size: 26px;
    margin: 0 auto 20px;
  }

  .modal h3 {
    font-family: 'Syne', sans-serif;
    font-size: 20px;
    font-weight: 800;
    margin-bottom: 10px;
  }

  .modal p {
    font-size: 14px;
    color: var(--muted);
    margin-bottom: 28px;
    line-height: 1.6;
  }

  .modal-actions {
    display: flex;
    gap: 12px;
    justify-content: center;
  }

  .modal-cancel {
    padding: 11px 22px;
    border-radius: 10px;
    background: transparent;
    border: 1px solid var(--border);
    color: var(--muted);
    font-size: 14px;
    font-weight: 600;
    font-family: 'Manrope', sans-serif;
    cursor: pointer;
    transition: all 0.2s;
  }

  .modal-cancel:hover { border-color: var(--accent1); color: var(--text); }

  .modal-confirm {
    padding: 11px 22px;
    border-radius: 10px;
    background: var(--red);
    border: none;
    color: white;
    font-size: 14px;
    font-weight: 700;
    font-family: 'Manrope', sans-serif;
    cursor: pointer;
    transition: all 0.2s;
    text-decoration: none;
    display: inline-block;
  }

  .modal-confirm:hover { background: #dc2626; transform: translateY(-1px); }

  /* Mobile hamburger */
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

  .logo-img {
    width: 40px; height: 40px;
    border-radius: 10px;
    object-fit: contain;
    flex-shrink: 0;
  }

  .logo-img img {
    width: 100%; height: 100%;
    object-fit: contain;
    border-radius: 10px;
  }

  @media (max-width: 768px) {
    .hamburger { display: flex; }
    .sidebar { transform: translateX(-100%); transition: transform 0.3s; }
    .sidebar.open { transform: translateX(0); }
    .overlay.open { display: block; }
    .main { margin-left: 0; padding: 80px 16px 32px; }
    .topbar { flex-direction: column; align-items: flex-start; }
    .search-wrap input { width: 160px; }
    .status-select { min-width: 120px; }
    .action-wrap { flex-direction: column; gap: 6px; }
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
      <li><a href="vehicles.php" class="active"><span class="nav-icon">🚘</span> Manage Vehicles</a></li>
      <li><a href="add_vehicle.php"><span class="nav-icon">➕</span> Add Vehicle</a></li>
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
      <h1>Manage Vehicles</h1>
      <p>View, search, and manage your entire fleet</p>
    </div>
    <div class="topbar-right">
      <a href="add_vehicle.php" class="btn-add">➕ Add Vehicle</a>
      <div class="avatar">A</div>
    </div>
  </div>

  <!-- Table Card -->
  <div class="table-card">
    <div class="table-header">
      <div class="table-header-left">
        Fleet
        <span class="count-badge"><?= $total ?> vehicles</span>
      </div>
      <div class="search-wrap">
        <span class="search-icon">🔍</span>
        <input type="text" id="search-input" placeholder="Search vehicles…" oninput="filterTable()">
      </div>
    </div>

    <div class="table-scroll">
      <?php if ($total === 0): ?>
        <div class="empty-state">
          <div class="empty-icon">🚘</div>
          <h3>No vehicles found</h3>
          <p>Your fleet is empty. Add your first vehicle to get started.</p>
          <a href="add_vehicle.php" class="btn-add">➕ Add Vehicle</a>
        </div>
      <?php else: ?>
      <table id="vehicle-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Image</th>
            <th>Vehicle</th>
            <th>Type</th>
            <th>Rental</th>
            <th>Price / Day</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = mysqli_fetch_assoc($result)): ?>
          <?php
            $s          = $row['availability_status'];
            $sel_class  = 'sel-available';
            if ($s === 'Booked')            $sel_class = 'sel-booked';
            if ($s === 'Under Maintenance') $sel_class = 'sel-maintenance';

            $type_icon = '🚗';
            if ($row['vehicle_type'] === 'Bike')    $type_icon = '🏍️';
            if ($row['vehicle_type'] === 'Scooter') $type_icon = '🛵';
          ?>
          <tr>
            <td><span class="id-cell">#<?= $row['id'] ?></span></td>

            <td>
              <img src="../<?= htmlspecialchars($row['image']) ?>"
                   alt="<?= htmlspecialchars($row['vehicle_name']) ?>"
                   class="vehicle-img">
            </td>

            <td>
              <div class="name-cell"><?= htmlspecialchars($row['vehicle_name']) ?></div>
              <div class="name-sub"><?= htmlspecialchars($row['brand'] ?? '') ?> <?= htmlspecialchars($row['model'] ?? '') ?></div>
            </td>

            <td>
              <span class="type-badge">
                <?= $type_icon ?>
                <?= htmlspecialchars($row['vehicle_type']) ?>
              </span>
            </td>

            <td style="color:var(--muted); font-size:13px;">
              <?= htmlspecialchars($row['rental_type']) ?>
            </td>

            <td>
              <div class="price-cell">
                ₹<?= number_format($row['price_per_day']) ?>
                <span>per day</span>
              </div>
            </td>

            <!-- ── Status column: inline dropdown ── -->
            <td>
              <form method="POST" style="display:inline" id="status-form-<?= $row['id'] ?>">
                <input type="hidden" name="vehicle_id" value="<?= $row['id'] ?>">
                <input type="hidden" name="update_status" value="1">
                <select
                  name="new_status"
                  class="status-select <?= $sel_class ?>"
                  id="sel-<?= $row['id'] ?>"
                  onchange="submitStatusForm(<?= $row['id'] ?>, this)">
                  <option value="Available"         <?= $s === 'Available'          ? 'selected' : '' ?>>✅ Available</option>
                  <option value="Booked"            <?= $s === 'Booked'             ? 'selected' : '' ?>>📅 Booked</option>
                  <option value="Under Maintenance" <?= $s === 'Under Maintenance'  ? 'selected' : '' ?>>🔧 Maintenance</option>
                </select>
                <span class="saving-pill" id="saving-<?= $row['id'] ?>">⏳ Saving…</span>
              </form>
            </td>

            <td>
              <div class="action-wrap">
                <a class="btn-delete"
                   href="#"
                   onclick="confirmDelete(<?= $row['id'] ?>, '<?= htmlspecialchars(addslashes($row['vehicle_name'])) ?>')">
                  🗑️ Delete
                </a>
              </div>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- ── Delete Confirmation Modal ── -->
<div class="modal-overlay" id="delete-modal">
  <div class="modal">
    <div class="modal-icon">🗑️</div>
    <h3>Delete Vehicle?</h3>
    <p id="modal-msg">This will permanently remove the vehicle from your fleet. This action cannot be undone.</p>
    <div class="modal-actions">
      <button class="modal-cancel" onclick="closeModal()">Cancel</button>
      <a class="modal-confirm" id="modal-confirm-btn" href="#">Yes, Delete</a>
    </div>
  </div>
</div>

<script>
  // ── Status change: show saving indicator then submit ──
  function submitStatusForm(id, select) {
    // Update dropdown colour immediately
    select.className = 'status-select';
    var val = select.value;
    if (val === 'Available')         select.classList.add('sel-available');
    else if (val === 'Booked')       select.classList.add('sel-booked');
    else                             select.classList.add('sel-maintenance');

    // Show saving pill
    var pill = document.getElementById('saving-' + id);
    pill.style.display = 'inline-flex';

    // Submit after brief delay so user sees the indicator
    setTimeout(function() {
      document.getElementById('status-form-' + id).submit();
    }, 400);
  }

  // ── Delete modal ──
  function confirmDelete(id, name) {
    document.getElementById('modal-msg').textContent =
      'Are you sure you want to delete "' + name + '"? This cannot be undone.';
    document.getElementById('modal-confirm-btn').href = 'vehicles.php?delete=' + id;
    document.getElementById('delete-modal').classList.add('open');
  }

  function closeModal() {
    document.getElementById('delete-modal').classList.remove('open');
  }

  document.getElementById('delete-modal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
  });

  // ── Live search ──
  function filterTable() {
    var q    = document.getElementById('search-input').value.toLowerCase();
    var rows = document.querySelectorAll('#vehicle-table tbody tr');
    rows.forEach(function(row) {
      row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  }

  // ── Mobile sidebar ──
  function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('overlay').classList.toggle('open');
  }
</script>
</body>
</html>