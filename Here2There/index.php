<?php
session_start();
include("db.php");

// ── Handle review submission ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }

    $user_name = htmlspecialchars(trim($_SESSION['user_name'] ?? 'Anonymous'));
    $rating    = intval($_POST['rating']);
    $feedback  = htmlspecialchars(trim($_POST['feedback']));

    if ($rating >= 1 && $rating <= 5 && $feedback !== '') {
        $stmt = $conn->prepare("INSERT INTO reviews (user_name, rating, feedback, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("sis", $user_name, $rating, $feedback);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: index.php#reviews");
    exit;
}

// Fetch featured vehicles
$query  = "SELECT * FROM vehicles LIMIT 6";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Here2ThereRentals</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css"/>

<style>
/* ════════════════════════════════════════
   STATIC HERO (replaces carousel)
════════════════════════════════════════ */
.hero {
  position: relative;
  width: 100%;
  height: 92vh;
  min-height: 480px;
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
}

.hero-bg {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
  object-position: center;
  display: block;
}

.hero-overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(
    to bottom,
    rgba(10, 14, 22, 0.55) 0%,
    rgba(10, 14, 22, 0.35) 50%,
    rgba(10, 14, 22, 0.72) 100%
  );
}

.hero-content {
  z-index: 2;
  text-align: center;
  padding: 0 1.5rem;
  max-width: 700px;
}

.hero-badge {
  display: inline-block;
  background: rgba(245, 180, 41, 0.18);
  border: 1px solid rgba(245, 180, 41, 0.45);
  color: #f5b429;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 2px;
  text-transform: uppercase;
  padding: 5px 14px;
  border-radius: 20px;
  margin-bottom: 1.2rem;
}

.hero-content h1 {
  font-family: 'Syne', sans-serif;
  font-size: clamp(2.4rem, 6vw, 4rem);
  font-weight: 800;
  color: #ffffff;
  line-height: 1.08;
  letter-spacing: -1.5px;
  margin: 0 0 1rem;
}

.hero-content h1 em {
  font-style: italic;
  color: #f5b429;
}

.hero-content p {
  font-size: clamp(14px, 2vw, 16px);
  color: rgba(255, 255, 255, 0.65);
  line-height: 1.7;
  margin: 0 0 2rem;
  max-width: 480px;
  margin-left: auto;
  margin-right: auto;
}

.hero-actions {
  display: flex;
  gap: 12px;
  justify-content: center;
  flex-wrap: wrap;
}

.btn-primary {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: #f5b429;
  color: #0e1828;
  font-family: 'Syne', sans-serif;
  font-weight: 700;
  font-size: 14px;
  padding: 13px 26px;
  border-radius: 10px;
  text-decoration: none;
  transition: background 0.18s, transform 0.14s;
}
.btn-primary:hover { background: #e0a020; transform: translateY(-2px); }

.btn-secondary {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: rgba(255,255,255,0.10);
  color: #fff;
  border: 1.5px solid rgba(255,255,255,0.30);
  font-family: 'Syne', sans-serif;
  font-weight: 600;
  font-size: 14px;
  padding: 13px 26px;
  border-radius: 10px;
  text-decoration: none;
  backdrop-filter: blur(6px);
  transition: background 0.18s, border-color 0.18s;
}
.btn-secondary:hover { background: rgba(255,255,255,0.18); border-color: rgba(255,255,255,0.55); }

/* ════════════════════════════════════════
   REVIEWS SECTION
════════════════════════════════════════ */
.reviews {
  padding: 5rem 2rem 4rem;
  background: #f9f9f7;
}

.review-container {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
  gap: 1.1rem;
  margin-top: 2rem;
}

.review-card {
  background: #ffffff;
  border: 1px solid #ebebeb;
  border-radius: 16px;
  padding: 1.35rem 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 10px;
  transition: box-shadow 0.22s, border-color 0.22s;
}

.review-card:hover {
  border-color: #d5d5d5;
  box-shadow: 0 6px 22px rgba(0,0,0,0.07);
}

.rv-top {
  display: flex;
  align-items: center;
  gap: 11px;
}

.rv-avatar {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 13px;
  font-weight: 700;
  flex-shrink: 0;
  letter-spacing: 0.03em;
}

.rv-top h4 {
  margin: 0 0 2px;
  font-size: 14.5px;
  font-weight: 600;
  color: #1a1a1a;
}

.rv-date {
  font-size: 11.5px;
  color: #aaa;
}

.rv-stars {
  display: flex;
  gap: 3px;
}

.rv-stars .star {
  font-size: 15px;
  line-height: 1;
}

.rv-stars .star.on  { color: #f0aa00; }
.rv-stars .star.off { color: #e0e0e0; }

.rv-text {
  font-size: 13.5px;
  color: #555;
  line-height: 1.65;
  margin: 0;
  padding-top: 10px;
  border-top: 1px solid #f2f2f2;
}

.review-form-wrap {
  margin-top: 3rem;
  background: #ffffff;
  border: 1px solid #e5e5e5;
  border-radius: 18px;
  padding: 2rem 2rem 1.75rem;
  max-width: 640px;
  margin-left: auto;
  margin-right: auto;
  box-shadow: 0 4px 24px rgba(0,0,0,0.05);
}

.review-form-wrap h3 {
  margin: 0 0 0.3rem;
  font-size: 18px;
  font-weight: 700;
  color: #111;
}

.review-form-wrap .rf-sub {
  font-size: 13px;
  color: #999;
  margin: 0 0 1.5rem;
}

.star-picker {
  display: flex;
  flex-direction: row-reverse;
  justify-content: flex-end;
  gap: 4px;
  margin-bottom: 1.2rem;
}

.star-picker input { display: none; }

.star-picker label {
  font-size: 28px;
  color: #ddd;
  cursor: pointer;
  transition: color 0.15s, transform 0.12s;
  line-height: 1;
}

.star-picker label:hover,
.star-picker label:hover ~ label,
.star-picker input:checked ~ label {
  color: #f0aa00;
}

.star-picker label:hover { transform: scale(1.2); }

.review-form-wrap textarea {
  width: 100%;
  box-sizing: border-box;
  border: 1px solid #e0e0e0;
  border-radius: 10px;
  padding: 0.85rem 1rem;
  font-size: 14px;
  font-family: inherit;
  color: #222;
  resize: vertical;
  min-height: 100px;
  outline: none;
  transition: border-color 0.2s;
  background: #fafafa;
}

.review-form-wrap textarea:focus {
  border-color: #aaa;
  background: #fff;
}

.rf-submit {
  margin-top: 1rem;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: #111;
  color: #fff;
  border: none;
  border-radius: 10px;
  padding: 0.7rem 1.5rem;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.18s, transform 0.12s;
  font-family: inherit;
}

.rf-submit:hover  { background: #333; }
.rf-submit:active { transform: scale(0.97); }

.rv-login-nudge {
  text-align: center;
  padding: 1.75rem 1.5rem;
  background: #fff;
  border: 1px dashed #ddd;
  border-radius: 14px;
  max-width: 420px;
  margin: 2.5rem auto 0;
}

.rv-login-nudge p {
  margin: 0 0 0.9rem;
  font-size: 14px;
  color: #666;
}

.rv-login-nudge a {
  display: inline-block;
  background: #111;
  color: #fff;
  text-decoration: none;
  padding: 0.6rem 1.4rem;
  border-radius: 9px;
  font-size: 13.5px;
  font-weight: 600;
  transition: background 0.18s;
}

.rv-login-nudge a:hover { background: #333; }
</style>

</head>
<body>

<!-- ─── NAVBAR ─── -->
<nav>
  <a class="logo-area" href="#">
    <img src="assets/logo.png" alt="Here2ThereRentals" class="logo-img" style="background:transparent;">
    <div class="logo-text">
      Here2There
      <span>Rentals · Sivasagar</span>
    </div>
  </a>

  <ul>
    <li><a href="#">Home</a></li>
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


<!-- ─── HERO (static image, no carousel) ─── -->
<div class="hero">
  <img
    class="hero-bg"
    src="https://images.unsplash.com/photo-1533473359331-0135ef1b58bf?w=1400&q=80"
    alt="Here2ThereRentals hero">
  <div class="hero-overlay"></div>

  <div class="hero-content">
    <div class="hero-badge">Available Now</div>
    <h1>Drive Your Journey<br>With <em>Comfort</em></h1>
    <p>Premium car &amp; bike rentals at Sivasagar — reliable, affordable, ready when you are.</p>
    <div class="hero-actions">
      <a href="services.php" class="btn-primary">
        Explore Vehicles
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
      </a>
      <a href="contact.php" class="btn-secondary">Contact Us</a>
    </div>
  </div>
</div>


<!-- ─── STATS STRIP ─── -->
<div class="stats-strip">
  <div class="stat-item">
    <div class="num">50+</div>
    <div class="label">Vehicles</div>
  </div>
  <div class="stat-item">
    <div class="num">1K+</div>
    <div class="label">Happy Customers</div>
  </div>
  <div class="stat-item">
    <div class="num">5★</div>
    <div class="label">Avg. Rating</div>
  </div>
  <div class="stat-item">
    <div class="num">24/7</div>
    <div class="label">Support</div>
  </div>
</div>


<!-- ─── FEATURED VEHICLES ─── -->
<section class="featured">

  <div class="section-header">
    <div>
      <div class="section-label">Our Fleet</div>
      <div class="section-title">Featured Vehicles</div>
    </div>
    <a href="gallery.php" class="view-all">
      View All
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
    </a>
  </div>

  <div class="cards">
    <?php while ($row = mysqli_fetch_assoc($result)): ?>
    <div class="card">
      <div class="card-thumb">
        <img
          src="<?php echo !empty($row['image']) ? $row['image'] : 'https://images.unsplash.com/photo-1502877338535-766e1452684a?w=600&q=80'; ?>"
          alt="<?php echo htmlspecialchars($row['vehicle_name']); ?>">
        <span class="card-type-badge"><?php echo htmlspecialchars($row['vehicle_type']); ?></span>
      </div>
      <div class="card-content">
        <h3><?php echo htmlspecialchars($row['vehicle_name']); ?></h3>
        <p class="card-meta"><?php echo htmlspecialchars($row['vehicle_type']); ?></p>
        <div class="card-footer">
          <div class="price">
            <sup>₹</sup><?php echo $row['price_per_day']; ?>
            <small>/day</small>
          </div>
          <span class="status-pill"><?php echo htmlspecialchars($row['availability_status']); ?></span>
        </div>
      </div>
    </div>
    <?php endwhile; ?>
  </div>

</section>


<!-- ─── WHY US ─── -->
<section class="why">

  <div class="section-label">Our Promise</div>
  <div class="section-title">Why Choose Us?</div>

  <div class="why-grid">

    <div class="why-card">
      <span class="why-icon">🚗</span>
      <h4>Wide Vehicle Collection</h4>
      <p>From premium cars to convenient bikes and scooties, find the right ride for every need. Enjoy flexibility, comfort, and affordable rental options in one place.</p>
    </div>

    <div class="why-card">
      <span class="why-icon">💰</span>
      <h4>Affordable Pricing</h4>
      <p>Transparent daily rates with no hidden charges. Best value in Sivasagar, guaranteed.</p>
    </div>

    <div class="why-card">
      <span class="why-icon">⚡</span>
      <h4>Easy &amp; Fast Booking</h4>
      <p>Book online in minutes. Instant confirmation and flexible pickup times.</p>
    </div>

    <div class="why-card">
      <span class="why-icon">🛡️</span>
      <h4>Safe &amp; Insured</h4>
      <p>All vehicles are fully serviced, sanitized, and insured before every rental.</p>
    </div>

  </div>

</section>


<!-- ─── CTA BANNER ─── -->
<div class="cta-banner">
  <h2>
    Ready for your next ride?
    <span>Book your vehicle today at Sivasagar</span>
  </h2>
  <a href="services.php" class="btn-dark">
    Book Now
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
  </a>
</div>


<!-- ─── REVIEWS ─── -->
<section class="reviews" id="reviews">

  <div class="section-label">Customer Reviews</div>
  <div class="section-title">What Our Customers Say</div>

  <div class="review-container">
    <?php
    $reviews = mysqli_query(
        $conn,
        "SELECT * FROM reviews ORDER BY created_at DESC LIMIT 6"
    );

    $avatar_colors = [
        ['bg' => '#E1F5EE', 'color' => '#0F6E56'],
        ['bg' => '#FAECE7', 'color' => '#993C1D'],
        ['bg' => '#E6F1FB', 'color' => '#185FA5'],
        ['bg' => '#FBEAF0', 'color' => '#993556'],
        ['bg' => '#EAF3DE', 'color' => '#3B6D11'],
        ['bg' => '#FAEEDA', 'color' => '#854F0B'],
    ];
    $ci = 0;

    while ($review = mysqli_fetch_assoc($reviews)):
        $parts    = explode(' ', trim($review['user_name']));
        $initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
        $ac       = $avatar_colors[$ci % count($avatar_colors)];
        $ci++;
        $date_str = !empty($review['created_at']) ? date('M Y', strtotime($review['created_at'])) : '';
    ?>

    <div class="review-card">
      <div class="rv-top">
        <div class="rv-avatar" style="background:<?php echo $ac['bg']; ?>; color:<?php echo $ac['color']; ?>;">
          <?php echo htmlspecialchars($initials); ?>
        </div>
        <div>
          <h4><?php echo htmlspecialchars($review['user_name']); ?></h4>
          <?php if ($date_str): ?>
            <span class="rv-date"><?php echo $date_str; ?></span>
          <?php endif; ?>
        </div>
      </div>

      <div class="rv-stars">
        <?php for ($i = 1; $i <= 5; $i++): ?>
          <span class="star <?php echo $i <= $review['rating'] ? 'on' : 'off'; ?>">★</span>
        <?php endfor; ?>
      </div>

      <p class="rv-text"><?php echo htmlspecialchars($review['feedback']); ?></p>
    </div>

    <?php endwhile; ?>
  </div>


  <!-- ── Write a Review (logged in) ── -->
  <?php if (isset($_SESSION['user_id'])): ?>

  <div class="review-form-wrap">
    <h3>Share Your Experience</h3>
    <p class="rf-sub">Logged in as <strong><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'you'); ?></strong></p>

    <form method="POST" action="index.php#reviews">
      <div class="star-picker">
        <?php for ($s = 5; $s >= 1; $s--): ?>
          <input type="radio" name="rating" id="star<?php echo $s; ?>" value="<?php echo $s; ?>"
                 <?php echo $s === 5 ? 'checked' : ''; ?>>
          <label for="star<?php echo $s; ?>" title="<?php echo $s; ?> star<?php echo $s > 1 ? 's' : ''; ?>">★</label>
        <?php endfor; ?>
      </div>

      <textarea name="feedback" placeholder="Tell us about your experience..." required maxlength="500"></textarea>

      <button type="submit" name="submit_review" class="rf-submit">
        Post Review
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
      </button>
    </form>
  </div>

  <?php else: ?>

  <div class="rv-login-nudge">
    <p>Had a great experience? Log in to leave a review!</p>
    <a href="login.php">Login to Review</a>
  </div>

  <?php endif; ?>

</section>


<!-- ─── FOOTER ─── -->
<footer>
  <div class="footer-brand">
    <a class="logo-area" href="#">
      <img src="assets/logo.png" alt="Here2ThereRentals" class="logo-img" style="background:transparent;">
    </a>
    <div class="footer-brand-name">Here2ThereRentals</div>
  </div>

  <p>© <?php echo date('Y'); ?> Here2ThereRentals · Sivasagar</p>

  <div class="footer-links">
    <a href="#">Home</a>
    <a href="gallery.php">Gallery</a>
    <a href="contact.php">Contact</a>
  </div>
</footer>

</body>
</html>