<?php
include("db.php");
session_start();
// Default query
$query = "SELECT * FROM vehicles";

// Search functionality
if (isset($_GET['search'])) {

    $query = "SELECT * FROM vehicles WHERE 1=1";

    if (!empty($_GET['vehicle_type'])) {
        $vehicleType = mysqli_real_escape_string($conn, $_GET['vehicle_type']);
        $query .= " AND vehicle_type='$vehicleType'";
    }

    if (!empty($_GET['rental_type'])) {
        $rentalType = mysqli_real_escape_string($conn, $_GET['rental_type']);
        $query .= " AND rental_type='$rentalType'";
    }
}

$result = mysqli_query($conn, $query);
$totalVehicles = mysqli_num_rows($result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Explore Services — Here2ThereRentals</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">

<style>

:root {
  --navy:   #0b1628;
  --navy2:  #162033;
  --gold:   #f5b800;
  --gold2:  #ffcf2e;
  --white:  #ffffff;
  --light:  #f7f8fc;
  --muted:  #8494a9;
  --card-bg:#ffffff;
  --radius: 16px;
  --shadow: 0 8px 40px rgba(11,22,40,0.10);
}

*, *::before, *::after {
  margin: 0; padding: 0;
  box-sizing: border-box;
}

html { scroll-behavior: smooth; }

body {
  background: var(--light);
  font-family: 'DM Sans', sans-serif;
  color: var(--navy);
  overflow-x: hidden;
}

::-webkit-scrollbar { width: 6px; }
::-webkit-scrollbar-track { background: var(--light); }
::-webkit-scrollbar-thumb { background: var(--gold); border-radius: 4px; }

/* ─── NAVBAR ─────────────────────────────── */
nav {
  position: sticky;
  top: 0;
  z-index: 1000;
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0 6%;
  height: 72px;
  background: rgba(11,22,40,0.88);
  backdrop-filter: blur(18px);
  -webkit-backdrop-filter: blur(18px);
  border-bottom: 1px solid rgba(255,255,255,0.06);
}

.logo-area {
  display: flex;
  align-items: center;
  gap: 12px;
  text-decoration: none;
}

.logo-img {
  width: 40px;
  height: 40px;
  border-radius: 10px;
  background: var(--gold);
  display: flex;
  align-items: center;
  justify-content: center;
  font-family: 'Syne', sans-serif;
  font-weight: 800;
  font-size: 15px;
  color: var(--navy);
  flex-shrink: 0;
  letter-spacing: -1px;
}

.logo-text {
  font-family: 'Syne', sans-serif;
  font-weight: 700;
  font-size: 19px;
  color: var(--white);
  letter-spacing: -0.3px;
  line-height: 1.1;
}

.logo-text span {
  display: block;
  font-size: 10px;
  font-weight: 400;
  color: var(--gold);
  letter-spacing: 1.5px;
  text-transform: uppercase;
  font-family: 'DM Sans', sans-serif;
}

nav ul {
  display: flex;
  list-style: none;
  align-items: center;
  gap: 6px;
}

nav ul li a {
  color: rgba(255,255,255,0.75);
  text-decoration: none;
  font-size: 14px;
  font-weight: 500;
  padding: 8px 14px;
  border-radius: 8px;
  transition: all 0.22s;
}

nav ul li a:hover {
  color: var(--white);
  background: rgba(255,255,255,0.08);
}

nav ul li:last-child a {
  background: var(--gold);
  color: var(--navy);
  font-weight: 700;
  padding: 8px 20px;
}

nav ul li:last-child a:hover { background: var(--gold2); }

/* ─── PAGE HERO ───────────────────────────── */
.page-hero {
  background: var(--navy);
  padding: 64px 8% 0;
  position: relative;
  overflow: hidden;
}

.page-hero::before {
  content: '';
  position: absolute;
  width: 500px;
  height: 500px;
  background: radial-gradient(circle, rgba(245,184,0,0.10) 0%, transparent 65%);
  top: -160px;
  right: -60px;
  pointer-events: none;
}

.page-hero::after {
  content: '🔍';
  position: absolute;
  right: 8%;
  bottom: 0;
  font-size: 160px;
  opacity: 0.06;
  line-height: 1;
}

.breadcrumb {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 18px;
}

.breadcrumb a, .breadcrumb span {
  font-size: 13px;
  color: var(--muted);
  text-decoration: none;
  transition: color 0.2s;
}

.breadcrumb a:hover { color: var(--gold); }

.breadcrumb .sep {
  color: rgba(255,255,255,0.20);
  font-size: 12px;
}

.breadcrumb .current { color: var(--gold); }

.page-hero h1 {
  font-family: 'Syne', sans-serif;
  font-size: clamp(32px, 4vw, 52px);
  font-weight: 800;
  color: var(--white);
  letter-spacing: -1px;
  line-height: 1.1;
  margin-bottom: 12px;
}

.page-hero h1 em {
  font-style: normal;
  color: var(--gold);
}

.page-hero p {
  color: var(--muted);
  font-size: 16px;
  font-weight: 300;
  max-width: 500px;
  line-height: 1.6;
  padding-bottom: 48px;
}

/* ─── SEARCH PANEL ────────────────────────── */
.search-panel-wrap {
  padding: 0 8%;
  margin-top: -1px;
}

.search-panel {
  background: var(--white);
  border-radius: var(--radius);
  box-shadow: 0 16px 60px rgba(11,22,40,0.14);
  padding: 32px 36px;
  margin-top: -32px;
  position: relative;
  z-index: 10;
  border: 1px solid rgba(0,0,0,0.05);
}

.search-panel-title {
  font-family: 'Syne', sans-serif;
  font-size: 18px;
  font-weight: 700;
  color: var(--navy);
  margin-bottom: 24px;
  display: flex;
  align-items: center;
  gap: 10px;
}

.search-panel-title::before {
  content: '';
  display: inline-block;
  width: 4px;
  height: 20px;
  background: var(--gold);
  border-radius: 2px;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
  gap: 14px;
  align-items: end;
}

.form-field {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.form-field label {
  font-size: 11px;
  font-weight: 600;
  letter-spacing: 1px;
  text-transform: uppercase;
  color: var(--muted);
}

.form-field input,
.form-field select {
  padding: 11px 14px;
  border: 1.5px solid #e8ecf2;
  border-radius: 10px;
  font-family: 'DM Sans', sans-serif;
  font-size: 14px;
  color: var(--navy);
  background: #fafbfd;
  transition: border-color 0.2s, box-shadow 0.2s;
  outline: none;
  appearance: none;
  -webkit-appearance: none;
}

.form-field input:focus,
.form-field select:focus {
  border-color: var(--gold);
  box-shadow: 0 0 0 3px rgba(245,184,0,0.12);
  background: var(--white);
}

.form-field select {
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%238494a9' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: right 14px center;
  padding-right: 36px;
  cursor: pointer;
}

.btn-search {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 12px 28px;
  background: var(--navy);
  color: var(--white);
  border: none;
  border-radius: 10px;
  font-family: 'Syne', sans-serif;
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.25s;
  height: 44px;
  letter-spacing: 0.2px;
}

.btn-search:hover {
  background: var(--navy2);
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(11,22,40,0.25);
}

/* ─── RESULTS SECTION ─────────────────────── */
.results-section {
  padding: 60px 8%;
}

.results-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  margin-bottom: 32px;
  flex-wrap: wrap;
  gap: 12px;
}

.section-label {
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 2.5px;
  text-transform: uppercase;
  color: var(--gold);
  margin-bottom: 8px;
}

.section-title {
  font-family: 'Syne', sans-serif;
  font-size: clamp(22px, 2.8vw, 34px);
  font-weight: 800;
  color: var(--navy);
  letter-spacing: -0.5px;
}

.results-count {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  background: rgba(245,184,0,0.12);
  border: 1px solid rgba(245,184,0,0.28);
  color: #a07700;
  font-size: 13px;
  font-weight: 600;
  padding: 6px 14px;
  border-radius: 100px;
}

/* ─── VEHICLE GRID ────────────────────────── */
.vehicle-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 24px;
}

.card {
  background: var(--card-bg);
  border-radius: var(--radius);
  overflow: hidden;
  box-shadow: var(--shadow);
  border: 1px solid rgba(0,0,0,0.05);
  transition: transform 0.30s, box-shadow 0.30s;
  display: flex;
  flex-direction: column;
}

.card:hover {
  transform: translateY(-6px);
  box-shadow: 0 20px 60px rgba(11,22,40,0.14);
}

.card-thumb {
  position: relative;
  overflow: hidden;
  height: 210px;
}

.card-thumb img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.5s ease;
}

.card:hover .card-thumb img { transform: scale(1.06); }

.card-badges {
  position: absolute;
  top: 14px;
  left: 14px;
  right: 14px;
  display: flex;
  gap: 6px;
}

.badge {
  background: rgba(11,22,40,0.75);
  backdrop-filter: blur(8px);
  color: var(--white);
  font-size: 10px;
  font-weight: 600;
  letter-spacing: 0.8px;
  text-transform: uppercase;
  padding: 4px 10px;
  border-radius: 6px;
}

.badge-rental {
  background: rgba(245,184,0,0.90);
  color: var(--navy);
}

.card-content {
  padding: 20px;
  flex: 1;
  display: flex;
  flex-direction: column;
}

.card-content h3 {
  font-family: 'Syne', sans-serif;
  font-size: 17px;
  font-weight: 700;
  color: var(--navy);
  margin-bottom: 10px;
  letter-spacing: -0.2px;
}

.card-specs {
  display: flex;
  gap: 14px;
  flex-wrap: wrap;
  margin-bottom: 16px;
}

.spec-item {
  display: flex;
  align-items: center;
  gap: 5px;
  font-size: 12px;
  color: var(--muted);
  font-weight: 500;
}

.spec-item svg {
  flex-shrink: 0;
  opacity: 0.7;
}

.card-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding-top: 14px;
  border-top: 1px solid #f0f0f4;
  margin-top: auto;
}

.price {
  font-family: 'Syne', sans-serif;
  font-size: 22px;
  font-weight: 800;
  color: var(--navy);
  line-height: 1;
}

.price sup {
  font-size: 13px;
  font-weight: 500;
  vertical-align: super;
}

.price small {
  font-size: 12px;
  font-weight: 400;
  color: var(--muted);
  font-family: 'DM Sans', sans-serif;
}

.status-available {
  font-size: 11px;
  font-weight: 600;
  padding: 4px 12px;
  border-radius: 100px;
  background: #e6f9f0;
  color: #15803d;
}

.status-booked {
  font-size: 11px;
  font-weight: 600;
  padding: 4px 12px;
  border-radius: 100px;
  background: #fef2f2;
  color: #dc2626;
}

.book-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  margin-top: 16px;
  padding: 12px;
  background: var(--navy);
  color: var(--white);
  text-decoration: none;
  border-radius: 10px;
  font-weight: 600;
  font-size: 14px;
  transition: all 0.25s;
}

.book-btn:hover {
  background: var(--gold);
  color: var(--navy);
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(245,184,0,0.35);
}

.book-btn svg { transition: transform 0.2s; }
.book-btn:hover svg { transform: translateX(3px); }

/* ─── EMPTY STATE ─────────────────────────── */
.empty-state {
  text-align: center;
  padding: 80px 20px;
  grid-column: 1 / -1;
}

.empty-icon {
  font-size: 64px;
  margin-bottom: 20px;
  display: block;
  opacity: 0.5;
}

.empty-state h3 {
  font-family: 'Syne', sans-serif;
  font-size: 22px;
  font-weight: 700;
  color: var(--navy);
  margin-bottom: 10px;
}

.empty-state p {
  color: var(--muted);
  font-size: 15px;
}

/* ─── FOOTER ──────────────────────────────── */
footer {
  background: var(--navy);
  border-top: 1px solid rgba(255,255,255,0.06);
  padding: 40px 8%;
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 16px;
  margin-top: 20px;
}

.footer-brand {
  display: flex;
  align-items: center;
  gap: 10px;
}

.footer-logo-icon {
  width: 34px;
  height: 34px;
  border-radius: 8px;
  background: var(--gold);
  display: flex;
  align-items: center;
  justify-content: center;
  font-family: 'Syne', sans-serif;
  font-weight: 800;
  font-size: 14px;
  color: var(--navy);
}

.footer-brand-name {
  font-family: 'Syne', sans-serif;
  font-size: 15px;
  font-weight: 700;
  color: var(--white);
}

footer p { color: var(--muted); font-size: 13px; }

.footer-links { display: flex; gap: 20px; }

.footer-links a {
  color: var(--muted);
  text-decoration: none;
  font-size: 13px;
  transition: color 0.2s;
}

.footer-links a:hover { color: var(--gold); }

/* ─── RESPONSIVE ──────────────────────────── */
@media (max-width: 900px) {
  .search-panel { padding: 24px 22px; }
}

@media (max-width: 640px) {
  nav { padding: 0 5%; }
  .logo-text span { display: none; }
  nav ul { gap: 2px; }
  nav ul li a { font-size: 13px; padding: 7px 10px; }

  .page-hero { padding: 48px 5% 0; }
  .search-panel-wrap { padding: 0 5%; }
  .results-section { padding: 48px 5%; }

  .search-panel { padding: 22px 18px; margin-top: -24px; }
  footer { flex-direction: column; align-items: center; text-align: center; }
}

</style>
</head>
<body>

<!-- ─── NAVBAR ─── -->
<nav>
  <a class="logo-area" href="index.php">
    <img src="assets/logo.png" alt="Here2ThereRentals" class="logo-img" style="background:transparent;">
    <div class="logo-text">
      Here2There
      <span>Rentals · Sivasagar</span>
    </div>
  </a>

  <ul>
    <li><a href="index.php">Home</a></li>
    <li><a href="gallery.php">Gallery</a></li>
    <li><a href="contact.php">Contact</a></li>
   <?php if (isset($_SESSION['user_id'])): ?>
  <li><a href="logout.php">Logout</a></li>
<?php else: ?>
  <li><a href="login.php">Login</a></li>
<?php endif; ?>
  </ul>
</nav>


<!-- ─── PAGE HERO ─── -->
<div class="page-hero">
  <div class="breadcrumb">
    <a href="index.php">Home</a>
    <span class="sep">›</span>
    <span class="current">Explore Services</span>
  </div>
  <h1>Find Your <em>Perfect</em><br>Rental Vehicle</h1>
  <p>Search from our fleet of cars and bikes at Sivasagar. Self-drive or with a driver — your choice.</p>
</div>


<!-- ─── SEARCH PANEL ─── -->
<div class="search-panel-wrap">
  <div class="search-panel">

    <div class="search-panel-title">Search &amp; Filter</div>

    <form method="GET">
      <div class="form-grid">

        <div class="form-field">
          <label>Pickup Location</label>
          <input type="text" name="pickup" placeholder="e.g. Sivasagar Station"
            value="<?php echo isset($_GET['pickup']) ? htmlspecialchars($_GET['pickup']) : ''; ?>">
        </div>

        <div class="form-field">
          <label>Drop Location</label>
          <input type="text" name="drop" placeholder="e.g. Jorhat"
            value="<?php echo isset($_GET['drop']) ? htmlspecialchars($_GET['drop']) : ''; ?>">
        </div>

        <div class="form-field">
          <label>Arrival Date</label>
          <input type="date" name="arrival"
            value="<?php echo isset($_GET['arrival']) ? htmlspecialchars($_GET['arrival']) : ''; ?>">
        </div>

        <div class="form-field">
          <label>Departure Date</label>
          <input type="date" name="departure"
            value="<?php echo isset($_GET['departure']) ? htmlspecialchars($_GET['departure']) : ''; ?>">
        </div>

        <div class="form-field">
          <label>Vehicle Type</label>
          <select name="vehicle_type" id="vehicleTypeSelect">
            <option value="">All Types</option>
            <option value="Car"   <?php echo (isset($_GET['vehicle_type']) && $_GET['vehicle_type']==='Car')   ? 'selected' : ''; ?>>Car</option>
            <option value="Bike"  <?php echo (isset($_GET['vehicle_type']) && $_GET['vehicle_type']==='Bike')  ? 'selected' : ''; ?>>Bike</option>
          </select>
        </div>

        <div class="form-field">
          <label>Rental Type</label>
          <select name="rental_type" id="rentalTypeSelect">
            <option value="">All Rentals</option>
            <option value="Self Drive"   <?php echo (isset($_GET['rental_type']) && $_GET['rental_type']==='Self Drive')   ? 'selected' : ''; ?>>Self Drive</option>
            <?php if (!isset($_GET['vehicle_type']) || $_GET['vehicle_type'] !== 'Bike'): ?>
            <option value="With Driver"  <?php echo (isset($_GET['rental_type']) && $_GET['rental_type']==='With Driver')  ? 'selected' : ''; ?>>With Driver</option>
            <?php endif; ?>
          </select>
        </div>

        <div class="form-field" style="justify-content:flex-end;">
          <button type="submit" name="search" class="btn-search">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
            Search
          </button>
        </div>

      </div>
    </form>

  </div>
</div>


<!-- ─── RESULTS ─── -->
<section class="results-section">

  <div class="results-header">
    <div>
      <div class="section-label">
        <?php echo isset($_GET['search']) ? 'Search Results' : 'Our Fleet'; ?>
      </div>
      <div class="section-title">Available Vehicles</div>
    </div>
    <div class="results-count">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M9 17H5a2 2 0 0 0-2 2v1h18v-1a2 2 0 0 0-2-2h-4"/><rect x="7" y="3" width="10" height="13" rx="2"/></svg>
      <?php echo $totalVehicles; ?> vehicle<?php echo $totalVehicles !== 1 ? 's' : ''; ?> found
    </div>
  </div>

  <div class="vehicle-grid">

    <?php if ($totalVehicles === 0): ?>

    <div class="empty-state">
      <span class="empty-icon">🔍</span>
      <h3>No vehicles found</h3>
      <p>Try adjusting your search filters to see more results.</p>
    </div>

    <?php else: ?>

    <?php while ($row = mysqli_fetch_assoc($result)): ?>

    <div class="card">

      <div class="card-thumb">
        <img
          src="<?php echo !empty($row['image']) ? $row['image'] : 'https://images.unsplash.com/photo-1502877338535-766e1452684a?w=600&q=80'; ?>"
          alt="<?php echo htmlspecialchars($row['vehicle_name']); ?>">
        <div class="card-badges">
          <span class="badge"><?php echo htmlspecialchars($row['vehicle_type']); ?></span>
          <span class="badge badge-rental"><?php echo htmlspecialchars($row['rental_type']); ?></span>
        </div>
      </div>

      <div class="card-content">

        <h3><?php echo htmlspecialchars($row['vehicle_name']); ?></h3>

        <div class="card-footer">
          <div class="price">
            <sup>₹</sup><?php echo $row['price_per_day']; ?><small>/day</small>
          </div>
          <?php if ($row['availability_status'] === 'Available'): ?>
            <span class="status-available">✓ Available</span>
          <?php else: ?>
            <span class="status-booked">✕ Booked</span>
          <?php endif; ?>
        </div>

        <?php if ($row['availability_status'] === 'Available'): ?>
        <a class="book-btn" href="booking.php?id=<?php echo $row['id']; ?>">
          Book Now
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
        </a>
        <?php endif; ?>

      </div>

    </div>

    <?php endwhile; ?>
    <?php endif; ?>

  </div>

</section>


<!-- ─── FOOTER ─── -->
<footer>
  <div class="footer-brand">
   <a class="logo-area" href="index.php">
    <img src="assets/logo.png" alt="Here2ThereRentals" class="logo-img" style="background:transparent;">
        </a>
    <div class="footer-brand-name">Here2ThereRentals</div>
  </div>
  <p>© <?php echo date('Y'); ?> Here2ThereRentals · Sivasagar</p>
  <div class="footer-links">
    <a href="index.php">Home</a>
    <a href="gallery.php">Gallery</a>
    <a href="contact.php">Contact</a>
  </div>
</footer>


<script>
(function () {

  const vehicleSelect = document.getElementById('vehicleTypeSelect');
  const rentalSelect  = document.getElementById('rentalTypeSelect');

  function updateRentalOptions() {
    const current = rentalSelect.value;

    if (vehicleSelect.value === 'Bike') {
      rentalSelect.innerHTML =
        '<option value="">All Rentals</option>' +
        '<option value="Self Drive">Self Drive</option>';
    } else {
      rentalSelect.innerHTML =
        '<option value="">All Rentals</option>' +
        '<option value="Self Drive">Self Drive</option>' +
        '<option value="With Driver">With Driver</option>';
      // Restore previous selection if still valid
      if (current) rentalSelect.value = current;
    }
  }

  vehicleSelect.addEventListener('change', updateRentalOptions);

})();
</script>

</body>
</html>