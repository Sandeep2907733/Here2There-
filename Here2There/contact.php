<?php
session_start();
include("db.php");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Contact Us &mdash; Here2ThereRentals</title>
<link rel="stylesheet" href="style.css"/>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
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
    <span class="cur">Contact</span>
  </div>
  <h1>Get in <em>Touch</em></h1>
  <p>Have a question or want to make a booking? We're right here at Sivasagar Komarphodia — reach out anytime.</p>
</div>

<!-- ─── STATS STRIP ─── -->
<div class="stats-strip">
  <div class="stat-item">
    <div class="num">50+</div>
    <div class="lbl">Vehicles</div>
  </div>
  <div class="stat-item">
    <div class="num">1K+</div>
    <div class="lbl">Happy Customers</div>
  </div>
  <div class="stat-item">
    <div class="num">5★</div>
    <div class="lbl">Avg. Rating</div>
  </div>
  <div class="stat-item">
    <div class="num">24/7</div>
    <div class="lbl">Support</div>
  </div>
</div>

<!-- ─── MAIN ─── -->
<div class="main">
  <div class="contact-grid">

    <!-- FORM -->
    <div class="form-card">
      <div class="card-head">
        <div class="card-head-ico">✉️</div>
        <div class="card-head-title">Send Us a Message</div>
      </div>
      <div class="card-body">
        <form id="contactForm">
          <div class="f">
            <label>Your Name</label>
            <input type="text" name="name" placeholder="Arjun Sharma" required>
          </div>
          <div class="f">
            <label>Email Address</label>
            <input type="email" name="email" placeholder="you@email.com" required>
          </div>
          <div class="f">
            <label>Phone Number</label>
            <input type="tel" name="phone" placeholder="+91 98765 43210">
          </div>
          <div class="f">
            <label>Message</label>
            <textarea name="message" placeholder="Tell us about your trip or ask us anything..." required></textarea>
          </div>
          <button type="submit" class="btn-send">
            Send Message
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
          </button>
          <div class="success-msg" id="successMsg">
            ✅ Message sent! We'll get back to you shortly.
          </div>
        </form>
      </div>
    </div>

    <!-- INFO + MAP -->
    <div class="info-card">

      <div class="info-box">
        <div class="card-head">
          <div class="card-head-ico">📋</div>
          <div class="card-head-title">Contact Information</div>
        </div>
        <div class="card-body">

          <div class="info-item">
            <div class="info-ico">📍</div>
            <div class="info-text">
              <div class="info-label">Address</div>
              <div class="info-value">Komarphodia, 1 no. Chaulkara 785667<br>Sivasagar, Assam</div>
            </div>
          </div>

          <div class="info-item">
            <div class="info-ico">📞</div>
            <div class="info-text">
              <div class="info-label">Phone</div>
              <div class="info-value"><a href="tel:+919876543210">+91 88765 85456</a></div>
            </div>
          </div>

          <div class="info-item">
            <div class="info-ico">✉️</div>
            <div class="info-text">
              <div class="info-label">Email</div>
              <div class="info-value"><a href="mailto:here2thererentals@gmail.com">here2thererentals@gmail.com</a></div>
            </div>
          </div>

          <div class="info-item">
            <div class="info-ico">🕐</div>
            <div class="info-text">
              <div class="info-label">Office Hours</div>
              <div class="info-value">
                <div class="hours-grid">
                  <div class="hours-row">
                    <span class="hours-day">Mon – Sat</span>
                    <span class="hours-time">8:00 AM – 8:00 PM</span>
                  </div>
                  <div class="hours-row">
                    <span class="hours-day">Sunday</span>
                    <span class="hours-time">9:00 AM – 6:00 PM</span>
                  </div>
                </div>
              </div>
            </div>
          </div>

        </div>
      </div>

      <!-- MAP -->
      <div class="map-card">
        <div class="card-head">
          <div class="card-head-ico">🗺️</div>
          <div class="card-head-title">Find Us</div>
        </div>
        <iframe
    class="map-frame"
    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d56886.07392287987!2d94.55241159160863!3d26.986538663281834!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x374731536612d789%3A0x49837c01a772a59d!2sHere2There%20Rental%20Car!5e0!3m2!1sen!2sin!4v1782186851683!5m2!1sen!2sin" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
    width="100%"
    height="350"
    style="border:0;"
    allowfullscreen=""
    loading="lazy"
    referrerpolicy="no-referrer-when-downgrade">
</iframe>
      </div>

    </div>
  </div>
</div>

<!-- ─── FOOTER ─── -->
<footer>
  <div class="footer-brand">
     <a class="logo-area" href="#">
    <img src="assets/logo.png" alt="Here2ThereRentals" class="logo-img" style="background:transparent;">
  </a>
    <div class="footer-brand-name">Here2ThereRentals</div>
  </div>
  <p>&copy; <?php echo date('Y'); ?> Here2ThereRentals &middot;Sivasagar, Assam</p>
  <div class="footer-links">
    <a href="index.php">Home</a>
    <a href="gallery.php">Gallery</a>
    <a href="contact.php">Contact</a>
  </div>
</footer>

<script>
document.getElementById('contactForm').addEventListener('submit', function(e) {
  e.preventDefault();
  document.getElementById('successMsg').classList.add('show');
  this.reset();
  setTimeout(() => {
    document.getElementById('successMsg').classList.remove('show');
  }, 5000);
});
</script>

</body>
</html>