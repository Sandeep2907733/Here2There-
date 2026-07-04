<?php

session_start();

include("../db.php");

if(!isset($_SESSION['admin_id']))
{
header("location:login.php");
exit();
}

// Total Vehicles
$vehicleQuery = mysqli_query($conn, "SELECT COUNT(*) as total FROM vehicles");
$vehicle      = mysqli_fetch_assoc($vehicleQuery);

// Total Bookings
$bookingQuery = mysqli_query($conn, "SELECT COUNT(*) as total FROM bookings");
$booking      = mysqli_fetch_assoc($bookingQuery);

// Total Users
$userQuery = mysqli_query($conn, "SELECT COUNT(*) as total FROM users");
$user      = mysqli_fetch_assoc($userQuery);

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard — Here2There</title>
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
    overflow-x: hidden;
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

  .sidebar-footer a .nav-icon { font-size: 16px; }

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
    margin-bottom: 40px;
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

  .badge-live {
    display: flex;
    align-items: center;
    gap: 6px;
    background: rgba(16,185,129,0.1);
    border: 1px solid rgba(16,185,129,0.25);
    color: var(--green);
    font-size: 12px;
    font-weight: 600;
    padding: 6px 12px;
    border-radius: 20px;
  }

  .badge-live::before {
    content: '';
    width: 7px; height: 7px;
    border-radius: 50%;
    background: var(--green);
    animation: pulse 2s infinite;
  }

  @keyframes pulse {
    0%, 100% { opacity: 1; transform: scale(1); }
    50%       { opacity: 0.5; transform: scale(0.8); }
  }

  .avatar {
    width: 38px; height: 38px;
    border-radius: 10px;
    background: linear-gradient(135deg, var(--accent1), var(--accent3));
    display: flex; align-items: center; justify-content: center;
    font-size: 16px;
    font-weight: 700;
    color: white;
    font-family: 'Syne', sans-serif;
    cursor: pointer;
  }

  /* ── Section title ── */
  .section-title {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 16px;
  }

  /* ── Stat Cards ── */
  .cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 20px;
    margin-bottom: 36px;
  }

  .card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 28px 28px 24px;
    position: relative;
    overflow: hidden;
    cursor: default;
    transition: transform 0.25s, border-color 0.25s, box-shadow 0.25s;
    animation: fadeUp 0.5s both;
  }

  .card:nth-child(1) { animation-delay: 0.05s; }
  .card:nth-child(2) { animation-delay: 0.12s; }
  .card:nth-child(3) { animation-delay: 0.19s; }

  @keyframes fadeUp {
    from { opacity: 0; transform: translateY(18px); }
    to   { opacity: 1; transform: translateY(0); }
  }

  .card:hover {
    transform: translateY(-4px);
    border-color: var(--card-accent, var(--accent1));
    box-shadow: 0 12px 40px rgba(0,0,0,0.35), 0 0 0 1px var(--card-accent, var(--accent1));
  }

  .card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: var(--card-accent, var(--accent1));
    opacity: 0;
    transition: opacity 0.25s;
  }

  .card:hover::before { opacity: 1; }

  .card-glow {
    position: absolute;
    top: -40px; right: -40px;
    width: 120px; height: 120px;
    border-radius: 50%;
    background: radial-gradient(circle, var(--card-accent, var(--accent1)) 0%, transparent 70%);
    opacity: 0.07;
    pointer-events: none;
  }

  .card--blue  { --card-accent: #3b82f6; }
  .card--cyan  { --card-accent: #06b6d4; }
  .card--violet{ --card-accent: #8b5cf6; }

  .card-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 20px;
  }

  .card-icon {
    width: 44px; height: 44px;
    border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 20px;
    background: rgba(255,255,255,0.04);
    border: 1px solid var(--border);
  }

  .card-trend {
    font-size: 11px;
    font-weight: 600;
    padding: 4px 8px;
    border-radius: 6px;
    background: rgba(16,185,129,0.1);
    color: var(--green);
    border: 1px solid rgba(16,185,129,0.2);
  }

  .card-label {
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 8px;
  }

  .card-value {
    font-family: 'Syne', sans-serif;
    font-size: 44px;
    font-weight: 800;
    color: var(--text);
    line-height: 1;
    letter-spacing: -0.02em;
  }

  .card-sub {
    font-size: 12px;
    color: var(--muted);
    margin-top: 8px;
  }

  /* ── Quick Links ── */
  .quick-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
  }

  .quick-link {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 20px;
    text-decoration: none;
    color: var(--text);
    display: flex;
    align-items: center;
    gap: 14px;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.2s;
    animation: fadeUp 0.5s both;
  }

  .quick-link:nth-child(1){ animation-delay: 0.25s; }
  .quick-link:nth-child(2){ animation-delay: 0.30s; }
  .quick-link:nth-child(3){ animation-delay: 0.35s; }
  .quick-link:nth-child(4){ animation-delay: 0.40s; }

  .quick-link:hover {
    border-color: var(--accent1);
    background: rgba(59,130,246,0.05);
    transform: translateY(-2px);
    color: var(--accent1);
  }

  .quick-link .ql-icon {
    width: 38px; height: 38px;
    border-radius: 10px;
    background: rgba(255,255,255,0.04);
    border: 1px solid var(--border);
    display: flex; align-items: center; justify-content: center;
    font-size: 17px;
    flex-shrink: 0;
    transition: background 0.2s;
  }

  .quick-link:hover .ql-icon {
    background: rgba(59,130,246,0.12);
  }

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

  @media (max-width: 768px) {
    .hamburger { display: flex; }
    .sidebar {
      transform: translateX(-100%);
      transition: transform 0.3s;
    }
    .sidebar.open { transform: translateX(0); }
    .overlay.open { display: block; }
    .main { margin-left: 0; padding: 80px 20px 32px; }
    .topbar { flex-direction: column; align-items: flex-start; gap: 12px; }
    .card-value { font-size: 36px; }
  }
</style>
</head>
<body>

<!-- Mobile hamburger -->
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
      <li>
        <a href="index.php" class="active">
          <span class="nav-icon">📊</span> Dashboard
        </a>
      </li>
      <li>
        <a href="bookings.php">
          <span class="nav-icon">📋</span> Bookings
        </a>
      </li>
    </ul>

    <div class="nav-section" style="margin-top:20px">Fleet</div>
    <ul>
      <li>
        <a href="vehicles.php">
          <span class="nav-icon">🚘</span> Manage Vehicles
        </a>
      </li>
      <li>
        <a href="add_vehicle.php">
          <span class="nav-icon">➕</span> Add Vehicle
        </a>
      </li>
    </ul>

    <div class="nav-section" style="margin-top:20px">Users</div>
    <ul>
      <li>
        <a href="users.php">
          <span class="nav-icon">👥</span> All Users
        </a>
      </li>
    </ul>
  </nav>

  <div class="sidebar-footer">
    <a href="logout.php">
      <span class="nav-icon">🚪</span> Logout
    </a>
  </div>
</aside>

<!-- ── Main Content ── -->
<div class="main">

  <!-- Topbar -->
  <div class="topbar">
    <div class="topbar-left">
      <h1>Dashboard</h1>
      <p><?= date('l, d F Y') ?> · Overview</p>
    </div>
    <div class="topbar-right">
      <div class="badge-live">System Live</div>
      <div class="avatar">A</div>
    </div>
  </div>

  <!-- Stat Cards -->
  <p class="section-title">Overview</p>
  <div class="cards">

    <div class="card card--blue">
      <div class="card-glow"></div>
      <div class="card-top">
        <div class="card-icon">🚘</div>
        <div class="card-trend">Fleet</div>
      </div>
      <div class="card-label">Total Vehicles</div>
      <div class="card-value" id="val-vehicles">0</div>
      <div class="card-sub">Registered in fleet</div>
    </div>

    <div class="card card--cyan">
      <div class="card-glow"></div>
      <div class="card-top">
        <div class="card-icon">📋</div>
        <div class="card-trend">Active</div>
      </div>
      <div class="card-label">Total Bookings</div>
      <div class="card-value" id="val-bookings">0</div>
      <div class="card-sub">All time reservations</div>
    </div>

    <div class="card card--violet">
      <div class="card-glow"></div>
      <div class="card-top">
        <div class="card-icon">👥</div>
        <div class="card-trend">Members</div>
      </div>
      <div class="card-label">Total Users</div>
      <div class="card-value" id="val-users">0</div>
      <div class="card-sub">Registered accounts</div>
    </div>

  </div>

  <!-- Quick Actions -->
  <p class="section-title" style="margin-top:8px">Quick Actions</p>
  <div class="quick-grid">
    <a href="add_vehicle.php" class="quick-link">
      <div class="ql-icon">➕</div> Add Vehicle
    </a>
    <a href="vehicles.php" class="quick-link">
      <div class="ql-icon">🚘</div> Manage Fleet
    </a>
    <a href="bookings.php" class="quick-link">
      <div class="ql-icon">📋</div> View Bookings
    </a>
    <a href="users.php" class="quick-link">
      <div class="ql-icon">👥</div> Manage Users
    </a>
  </div>

</div>

<script>
  // Animate counters
  function animateCount(id, target) {
    var el = document.getElementById(id);
    if (!el || target === 0) { el && (el.textContent = 0); return; }
    var start = 0;
    var duration = 900;
    var startTime = null;
    function step(ts) {
      if (!startTime) startTime = ts;
      var progress = Math.min((ts - startTime) / duration, 1);
      // Ease out
      var eased = 1 - Math.pow(1 - progress, 3);
      el.textContent = Math.floor(eased * target);
      if (progress < 1) requestAnimationFrame(step);
      else el.textContent = target;
    }
    requestAnimationFrame(step);
  }

  animateCount('val-vehicles', <?= intval($vehicle['total']) ?>);
  animateCount('val-bookings', <?= intval($booking['total']) ?>);
  animateCount('val-users',    <?= intval($user['total'])    ?>);

  // Mobile sidebar
  function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('overlay').classList.toggle('open');
  }
</script>
</body>
</html>