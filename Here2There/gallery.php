<?php
session_start();
include("db.php");

// Fetch all vehicles
$query = "SELECT * FROM vehicles";
$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Vehicle Gallery &mdash; Here2ThereRentals</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css"/>
<style>
/* ─── PAGE HEADER ─── */
.page-header {
  background:var(--navy);
  padding:64px 8% 56px;
  position:relative; overflow:hidden;
}
.page-header::before {
  content:'';
  position:absolute; width:500px; height:500px;
  background:radial-gradient(circle,rgba(245,184,0,0.10) 0%,transparent 70%);
  top:-180px; right:-80px; pointer-events:none;
}
.crumb { display:flex; align-items:center; gap:6px; margin-bottom:16px; position:relative; z-index:1; }
.crumb a, .crumb span { font-size:12px; color:rgba(255,255,255,0.40); text-decoration:none; transition:color .15s; }
.crumb a:hover { color:var(--gold); }
.crumb .cur { color:var(--gold); font-weight:600; }
.page-header h1 {
  font-family:'Syne',sans-serif;
  font-size:clamp(32px,5vw,56px);
  font-weight:800; color:var(--white);
  letter-spacing:-1.5px; line-height:1.06;
  margin-bottom:10px; position:relative; z-index:1;
}
.page-header h1 em { font-style:normal; color:var(--gold); }
.page-header p { color:rgba(255,255,255,0.50); font-size:15px; line-height:1.7; max-width:440px; position:relative; z-index:1; }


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
    <li><a href="mybookings.php">My Bookings</a></li>
    <li><a href="gallery.php">Gallery</a></li>
    <li><a href="contact.php">Contact</a></li>
    <?php if (isset($_SESSION['user_id'])): ?>
      <li><a href="logout.php">Logout</a></li>
    <?php else: ?>
      <li><a href="login.php">Login</a></li>
    <?php endif; ?>
  </ul>
</nav>

<!-- ─── PAGE HEADER ─── -->
<div class="page-header">
  <div class="crumb">
    <a href="index.php">Home</a>
    <span> &rsaquo; </span>
    <span class="cur">Gallery</span>
  </div>
  <h1>Our <em>Fleet</em></h1>
  <p>Browse every vehicle we have available — cars, bikes, Scooters and more. Find the perfect ride for your trip.</p>
</div>

<!-- ─── FILTER BAR ─── -->
<div class="filter-bar">
  <button class="filter-btn active" data-filter="all">All Vehicles</button>
  <button class="filter-btn" data-filter="Car">Cars</button>
  <button class="filter-btn" data-filter="Bike">Bikes</button>
  <button class="filter-btn" data-filter="Scooty">Scooty</button>
</div>

<!-- ─── GALLERY ─── -->
<section class="gallery-section">

  <div class="gallery-meta">
    <p class="count">Showing <strong id="visibleCount">0</strong> vehicles</p>
  </div>

  <div class="cards" id="cardGrid">

    <?php
    $vehicles = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $vehicles[] = $row;
    }

    if (count($vehicles) === 0):
    ?>
      <div class="empty">
        <span class="empty-ico">🚗</span>
        <h3>No vehicles found</h3>
        <p>Check back soon — we're adding more to the fleet.</p>
      </div>
    <?php else: ?>
      <?php foreach ($vehicles as $row):
        $img = !empty($row['image']) ? htmlspecialchars(str_replace('\\','/',$row['image'])) : 'https://images.unsplash.com/photo-1502877338535-766e1452684a?w=600&q=80';
        $type = htmlspecialchars($row['vehicle_type']);
        $avail = htmlspecialchars($row['availability_status']);
        $availClass = (strtolower($avail) === 'available') ? '' : 'unavailable';
      ?>
      <div class="card" data-type="<?php echo $type; ?>">

        <div class="card-thumb">
          <img src="<?php echo $img; ?>" alt="<?php echo htmlspecialchars($row['vehicle_name']); ?>">
          <span class="card-type-badge"><?php echo $type; ?></span>
          <span class="card-avail-badge <?php echo $availClass; ?>"><?php echo $avail; ?></span>
        </div>

        <div class="card-content">
          <h3><?php echo htmlspecialchars($row['vehicle_name']); ?></h3>
          <p class="card-meta"><?php echo $type; ?> &middot; <?php echo htmlspecialchars($row['rental_type'] ?? 'Self Drive / With Driver'); ?></p>

          <div class="card-footer">
            <div class="price">
              <sup>₹</sup><?php echo number_format($row['price_per_day']); ?>
              <small>/day</small>
            </div>
            <a href="booking.php?id=<?php echo $row['id']; ?>" class="btn-book">
              Book
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
            </a>
          </div>
        </div>

      </div>
      <?php endforeach; ?>
    <?php endif; ?>

  </div>
</section>

<!-- ─── FOOTER ─── -->
<footer>
  <div class="footer-brand">
     <a class="logo-area" href="#">
    <img src="assets/logo.png" alt="Here2ThereRentals" class="logo-img" style="background:transparent;">
  </a>
    <div class="footer-brand-name">Here2ThereRentals</div>
  </div>
  <p>&copy; <?php echo date('Y'); ?> Here2ThereRentals &middot; Sivasagar,Assam</p>
  <div class="footer-links">
    <a href="index.php">Home</a>
    <a href="gallery.php">Gallery</a>
    <a href="contact.php">Contact</a>
  </div>
</footer>

<script>
(function () {
  const btns  = document.querySelectorAll('.filter-btn');
  const cards = document.querySelectorAll('#cardGrid .card');
  const countEl = document.getElementById('visibleCount');

  function updateCount() {
    let visible = 0;
    cards.forEach(c => { if (c.style.display !== 'none') visible++; });
    countEl.textContent = visible;
  }

  btns.forEach(btn => {
    btn.addEventListener('click', () => {
      btns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const filter = btn.dataset.filter;
      cards.forEach(card => {
        const match = filter === 'all' || card.dataset.type === filter;
        card.style.display = match ? '' : 'none';
      });
      updateCount();
    });
  });

  updateCount();
})();
</script>

</body>
</html>