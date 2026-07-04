<?php
session_start();
include("db.php");

if (!isset($_SESSION['user_id'])) {
    header("location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$result = mysqli_query($conn, "
    SELECT b.*, v.vehicle_name, v.vehicle_type, v.rental_type, v.image, v.price_per_day
    FROM bookings b
    JOIN vehicles v ON v.id = b.vehicle_id
    WHERE b.user_id = '$user_id'
    ORDER BY b.id DESC
    LIMIT 1
");
$booking = mysqli_fetch_assoc($result);

if (!$booking) {
    die("No booking found.");
}

// Calculate days
$days = 1;
if (!empty($booking['arrival_date']) && !empty($booking['departure_date'])) {
    $d = (strtotime($booking['departure_date']) - strtotime($booking['arrival_date'])) / 86400;
    if ($d > 0) $days = (int)$d;
}

// ✅ FIX: Correctly detect payment status from the 'status' column
$isPaid = ($booking['status'] === 'paid');
$isCash = ($booking['status'] === 'cash_pending');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Booking <?php echo $isPaid ? 'Confirmed' : 'Summary'; ?> &mdash; Here2ThereRentals</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,400;0,700;1,400;1,700&family=Epilogue:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#f5f4f0;--ink:#111318;--ink2:#2a2d38;--card:#fff;
  --border:#e3e2dc;--muted:#777e94;--gold:#c9920a;--gold-lt:#f5b429;
  --gold-bg:#fef8ec;--gold-brd:#f5d98a;--green:#0d8a4e;--green-bg:#e8f8f0;
  --green-brd:#a7e9c6;--red:#d63b3b;--red-bg:#fdf0f0;--navy:#0e1828;
  --r:12px;--r-sm:8px;
  --sh:0 1px 3px rgba(17,19,24,.06),0 4px 16px rgba(17,19,24,.05);
  --sh-lg:0 8px 40px rgba(17,19,24,.12);
}
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
html{scroll-behavior:smooth}
body{font-family:'Epilogue',sans-serif;background:var(--bg);color:var(--ink);min-height:100vh;display:flex;flex-direction:column;-webkit-font-smoothing:antialiased}
::-webkit-scrollbar{width:5px}::-webkit-scrollbar-track{background:var(--bg)}::-webkit-scrollbar-thumb{background:var(--gold);border-radius:3px}

/* NAV */
nav{position:sticky;top:0;z-index:200;height:62px;display:flex;align-items:center;justify-content:space-between;padding:0 5%;background:var(--navy);border-bottom:1px solid rgba(255,255,255,.06)}
.logo{display:flex;align-items:center;gap:10px;text-decoration:none}
.logo-badge{width:34px;height:34px;border-radius:7px;background:var(--gold-lt);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:12px;color:var(--navy)}
.logo-name{font-weight:800;font-size:16px;color:#fff;letter-spacing:-.3px}
.logo-name small{display:block;font-size:9px;font-weight:500;color:rgba(255,255,255,.4);letter-spacing:1.5px;text-transform:uppercase}
nav ul{list-style:none;display:flex;gap:2px;align-items:center}
nav ul li a{color:rgba(255,255,255,.65);text-decoration:none;font-size:13px;font-weight:600;padding:7px 12px;border-radius:6px;transition:all .15s}
nav ul li a:hover{color:#fff;background:rgba(255,255,255,.07)}
nav ul li:last-child a{background:var(--gold);color:var(--navy);font-weight:700}
nav ul li:last-child a:hover{background:var(--gold-lt)}

/* HERO */
.hero{background:var(--navy);padding:48px 5% 52px;position:relative;overflow:hidden;text-align:center}
.hero::before{content:'';position:absolute;top:-80px;left:50%;transform:translateX(-50%);width:500px;height:500px;border-radius:50%;background:radial-gradient(circle,rgba(201,146,10,.12) 0%,transparent 65%);pointer-events:none}

.status-badge{
  display:inline-flex;align-items:center;gap:8px;
  padding:6px 16px;border-radius:20px;
  font-size:11px;font-weight:800;letter-spacing:1.2px;text-transform:uppercase;
  margin-bottom:20px;position:relative;z-index:1;
}
.status-badge.paid{background:var(--green-bg);color:var(--green);border:1px solid var(--green-brd)}
.status-badge.pending{background:var(--red-bg);color:var(--red);border:1px solid #f5c6c6}
.status-badge.cash{background:#fff8e6;color:#92690a;border:1px solid #f5d98a}

.hero-ico{
  width:72px;height:72px;border-radius:50%;
  display:flex;align-items:center;justify-content:center;
  font-size:30px;margin:0 auto 18px;
  position:relative;z-index:1;
}
.hero-ico.paid{background:var(--green-bg);border:2px solid var(--green-brd)}
.hero-ico.pending{background:var(--red-bg);border:2px solid #f5c6c6}
.hero-ico.cash{background:#fff8e6;border:2px solid #f5d98a}

.hero h1{font-family:'Fraunces',serif;font-size:clamp(26px,3.5vw,44px);color:#fff;letter-spacing:-1.2px;margin-bottom:8px;position:relative;z-index:1}
.hero h1 em{font-style:italic;color:var(--gold-lt)}
.hero p{color:rgba(255,255,255,.45);font-size:14px;line-height:1.7;max-width:420px;margin:0 auto;position:relative;z-index:1}

/* CONFETTI dots (paid only) */
.confetti-row{display:flex;justify-content:center;gap:6px;margin-top:16px;position:relative;z-index:1}
.cdot{width:8px;height:8px;border-radius:50%;animation:bounce 1.4s ease-in-out infinite}
.cdot:nth-child(1){background:var(--gold-lt);animation-delay:0s}
.cdot:nth-child(2){background:var(--green);animation-delay:.15s}
.cdot:nth-child(3){background:#fff;animation-delay:.3s}
.cdot:nth-child(4){background:var(--gold-lt);animation-delay:.45s}
.cdot:nth-child(5){background:var(--green);animation-delay:.6s}
@keyframes bounce{0%,100%{transform:translateY(0);opacity:.6}50%{transform:translateY(-8px);opacity:1}}

/* MAIN */
main{flex:1;padding:0 5% 80px}

.layout{
  display:grid;
  grid-template-columns:1fr 340px;
  gap:20px;
  margin-top:-24px;
  position:relative;z-index:10;
  align-items:start;
}

/* CARD */
.card{background:var(--card);border-radius:var(--r);box-shadow:var(--sh);border:1px solid var(--border);overflow:hidden}
.card-head{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid var(--border)}
.card-head-left{display:flex;align-items:center;gap:9px}
.ch-ico{width:32px;height:32px;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:15px;flex-shrink:0}
.ch-ico.amber{background:#fff4d6}
.ch-ico.blue{background:#eef3ff}
.ch-ico.green{background:var(--green-bg)}
.ch-title{font-size:14px;font-weight:800;color:var(--ink);letter-spacing:-.2px}
.card-body{padding:20px}

/* Booking ID pill */
.bid-pill{font-size:11px;font-weight:700;color:var(--muted);background:var(--bg);padding:4px 10px;border-radius:6px;border:1px solid var(--border)}

/* Info grid */
.info-grid{display:grid;grid-template-columns:1fr 1fr;gap:0}
.info-cell{padding:13px 0;border-bottom:1px solid var(--border)}
.info-cell:nth-last-child(-n+2){border-bottom:none}
.info-cell:nth-child(odd){padding-right:20px;border-right:1px solid var(--border);margin-right:0}
.info-cell:nth-child(even){padding-left:20px}
.ic-label{font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:1px;color:var(--muted);margin-bottom:4px}
.ic-value{font-size:13.5px;font-weight:700;color:var(--ink);line-height:1.3}
.ic-value.gold{color:var(--gold)}
.ic-value.green{color:var(--green)}
.ic-value.red{color:var(--red)}

/* Timeline */
.timeline{display:flex;align-items:center;gap:0;margin:16px 0}
.tl-point{text-align:center;flex:0 0 auto}
.tl-dot{width:12px;height:12px;border-radius:50%;background:var(--gold);margin:0 auto 4px}
.tl-label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--muted)}
.tl-date{font-size:13px;font-weight:700;color:var(--ink);margin-top:2px}
.tl-line{flex:1;height:2px;background:linear-gradient(90deg,var(--gold) 0%,var(--gold-brd) 100%);margin:0 10px;position:relative;top:-14px}
.tl-days{position:absolute;top:-18px;left:50%;transform:translateX(-50%);font-size:10px;font-weight:700;color:var(--gold);background:var(--card);padding:0 6px;white-space:nowrap}
.tl-line-wrap{flex:1;position:relative;margin:0 10px;top:-14px}
.tl-line-inner{height:2px;background:linear-gradient(90deg,var(--gold) 0%,var(--gold-brd) 100%)}

/* Documents */
.doc-row{display:flex;align-items:center;justify-content:space-between;padding:11px 0;border-bottom:1px solid var(--border)}
.doc-row:last-child{border-bottom:none}
.doc-left{display:flex;align-items:center;gap:10px}
.doc-ico{width:34px;height:34px;border-radius:7px;background:var(--bg);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0}
.doc-name{font-size:13px;font-weight:600;color:var(--ink)}
.doc-type{font-size:11px;color:var(--muted);margin-top:1px}
.doc-status{font-size:11px;font-weight:700;padding:3px 9px;border-radius:5px}
.doc-status.ok{background:var(--green-bg);color:var(--green)}
.doc-status.na{background:var(--bg);color:var(--muted);border:1px solid var(--border)}

/* Vehicle panel */
.v-img{width:100%;height:175px;object-fit:cover;border-radius:9px;margin-bottom:14px;display:block}
.v-tags{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px}
.tag{font-size:10px;font-weight:700;padding:3px 9px;border-radius:5px;text-transform:uppercase;letter-spacing:.6px}
.tag-type{background:var(--bg);color:var(--ink2);border:1px solid var(--border)}
.tag-avail{background:var(--green-bg);color:var(--green)}
.specs{border-top:1px solid var(--border)}
.sr{display:flex;justify-content:space-between;align-items:center;padding:9px 0;border-bottom:1px solid var(--border)}
.sr:last-child{border-bottom:none}
.sk{font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--muted)}
.sv{font-size:13px;font-weight:700;color:var(--ink)}

/* Amount box */
.amt-box{margin-top:14px;background:var(--navy);border-radius:9px;padding:14px 16px}
.amt-rows{display:flex;flex-direction:column;gap:8px;margin-bottom:12px}
.amt-row{display:flex;justify-content:space-between;align-items:center}
.amt-label{font-size:11.5px;color:rgba(255,255,255,.45);font-weight:500}
.amt-val{font-size:12px;font-weight:600;color:rgba(255,255,255,.7)}
.amt-divider{border:none;border-top:1px solid rgba(255,255,255,.08);margin:4px 0}
.amt-total-row{display:flex;justify-content:space-between;align-items:center}
.amt-total-lbl{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:rgba(255,255,255,.4)}
.amt-total-val{font-family:'Fraunces',serif;font-size:24px;color:var(--gold-lt);line-height:1}

/* Payment status box */
.pay-status-box{margin-top:14px;border-radius:9px;padding:14px 16px;display:flex;align-items:center;gap:12px}
.pay-status-box.paid{background:var(--green-bg);border:1px solid var(--green-brd)}
.pay-status-box.pending{background:var(--red-bg);border:1px solid #f5c6c6}
.pay-status-box.cash{background:#fff8e6;border:1px solid #f5d98a}
.ps-ico{font-size:22px;flex-shrink:0}
.ps-title{font-size:13px;font-weight:800;color:var(--ink)}
.ps-sub{font-size:11.5px;color:var(--muted);margin-top:2px}

/* Actions */
.actions{display:flex;flex-direction:column;gap:10px}
.btn{display:flex;align-items:center;justify-content:center;gap:8px;padding:12px;border-radius:var(--r-sm);font-family:'Epilogue',sans-serif;font-size:13.5px;font-weight:700;cursor:pointer;text-decoration:none;border:none;transition:all .18s;width:100%}
.btn-primary{background:var(--navy);color:#fff;box-shadow:0 4px 14px rgba(14,24,40,.18)}
.btn-primary:hover{background:var(--ink2);transform:translateY(-1px)}
.btn-outline{background:transparent;color:var(--ink);border:1.5px solid var(--border)}
.btn-outline:hover{border-color:var(--gold);color:var(--gold)}
.btn-danger{background:transparent;color:var(--red);border:1.5px solid #f5c6c6}
.btn-danger:hover{background:var(--red-bg)}

/* Print styles */
@media print{nav,footer,.actions{display:none!important}.hero{padding:20px 5%}.layout{grid-template-columns:1fr;margin-top:10px}}

/* FOOTER */
footer{background:var(--navy);border-top:1px solid rgba(255,255,255,.06);padding:24px 5%;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px}
.f-brand{display:flex;align-items:center;gap:8px}
.f-badge{width:30px;height:30px;border-radius:6px;background:var(--gold-lt);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:11px;color:var(--navy)}
.f-name{font-weight:800;font-size:13.5px;color:#fff}
footer p{color:rgba(255,255,255,.35);font-size:12px}
.f-links{display:flex;gap:16px}
.f-links a{color:rgba(255,255,255,.35);font-size:12px;text-decoration:none;transition:color .15s}
.f-links a:hover{color:var(--gold-lt)}

/* Responsive */
@media(max-width:900px){.layout{grid-template-columns:1fr}main{padding:0 4% 70px}}
@media(max-width:600px){nav ul li:not(:last-child){display:none}.info-grid{grid-template-columns:1fr}.info-cell{border-right:none!important;padding-left:0!important}.hero{padding:36px 4% 44px}footer{flex-direction:column;align-items:center;text-align:center}}
</style>
</head>
<body>

<!-- NAV -->
<nav>
  <a class="logo" href="index.php">
    <div class="logo-badge">H2</div>
    <div class="logo-name">Here2ThereRentals<small>Sivasagar Station Chariali</small></div>
  </a>
  <ul>
    <li><a href="index.php">Home</a></li>
    <li><a href="services.php">Services</a></li>
    <li><a href="contact.php">Contact</a></li>
    <li><a href="logout.php">Logout</a></li>
  </ul>
</nav>

<!-- HERO -->
<div class="hero">
  <div class="status-badge <?php echo $isPaid ? 'paid' : ($isCash ? 'cash' : 'pending'); ?>">
    <?php if ($isPaid): ?>&#10003; Payment Confirmed<?php elseif ($isCash): ?>&#128181; Cash Payment Due<?php else: ?>&#9679; Payment Pending<?php endif; ?>
  </div>

  <div class="hero-ico <?php echo $isPaid ? 'paid' : ($isCash ? 'cash' : 'pending'); ?>">
    <?php echo $isPaid ? '&#9989;' : ($isCash ? '&#128181;' : '&#9201;'); ?>
  </div>

  <h1>
    <?php if ($isPaid): ?>Booking <em>Confirmed!</em><?php elseif ($isCash): ?>Booking <em>Reserved!</em><?php else: ?>Booking <em>Pending</em><?php endif; ?>
  </h1>
  <p>
    <?php if ($isPaid): ?>
      Your ride is locked in. We look forward to serving you. Have a great journey!
    <?php elseif ($isCash): ?>
      Your booking is reserved. Please visit our office and pay cash before your pickup time to confirm.
    <?php else: ?>
      Your booking is saved but payment is not yet completed. Please complete payment to confirm.
    <?php endif; ?>
  </p>

  <?php if ($isPaid): ?>
  <div class="confetti-row">
    <div class="cdot"></div><div class="cdot"></div><div class="cdot"></div>
    <div class="cdot"></div><div class="cdot"></div>
  </div>
  <?php endif; ?>
</div>

<!-- MAIN -->
<main>
<div class="layout">

  <!-- LEFT: Booking details -->
  <div style="display:flex;flex-direction:column;gap:20px">

    <!-- Booking summary -->
    <div class="card">
      <div class="card-head">
        <div class="card-head-left">
          <div class="ch-ico blue">&#128203;</div>
          <div class="ch-title">Booking Summary</div>
        </div>
        <span class="bid-pill">ID #<?php echo $booking['id']; ?></span>
      </div>
      <div class="card-body">

        <!-- Date timeline -->
        <div class="timeline">
          <div class="tl-point">
            <div class="tl-dot"></div>
            <div class="tl-label">Arrival</div>
            <div class="tl-date"><?php echo date('d M Y', strtotime($booking['arrival_date'])); ?></div>
          </div>
          <div class="tl-line-wrap">
            <div class="tl-line-inner"></div>
            <span class="tl-days"><?php echo $days; ?> day<?php echo $days > 1 ? 's' : ''; ?></span>
          </div>
          <div class="tl-point">
            <div class="tl-dot"></div>
            <div class="tl-label">Departure</div>
            <div class="tl-date"><?php echo date('d M Y', strtotime($booking['departure_date'])); ?></div>
          </div>
        </div>

        <!-- Info grid -->
        <div class="info-grid">
          <div class="info-cell">
            <div class="ic-label">Customer Name</div>
            <div class="ic-value"><?php echo !empty($booking['customer_name']) ? htmlspecialchars($booking['customer_name']) : '—'; ?></div>
          </div>
          <div class="info-cell">
            <div class="ic-label">Phone</div>
            <div class="ic-value"><?php echo !empty($booking['customer_phone']) ? htmlspecialchars($booking['customer_phone']) : '—'; ?></div>
          </div>
          <div class="info-cell">
            <div class="ic-label">Email</div>
            <div class="ic-value"><?php echo !empty($booking['customer_email']) ? htmlspecialchars($booking['customer_email']) : '—'; ?></div>
          </div>
          <div class="info-cell">
            <div class="ic-label">Pickup Time</div>
            <div class="ic-value"><?php echo !empty($booking['pickup_time']) ? htmlspecialchars($booking['pickup_time']) : '—'; ?></div>
          </div>
          <div class="info-cell">
            <div class="ic-label">Pickup Location</div>
            <div class="ic-value"><?php echo htmlspecialchars($booking['pickup_location']); ?></div>
          </div>
          <div class="info-cell">
            <div class="ic-label">Drop Location</div>
            <div class="ic-value"><?php echo htmlspecialchars($booking['drop_location']); ?></div>
          </div>
          <div class="info-cell">
            <div class="ic-label">Booking Purpose</div>
            <div class="ic-value"><?php echo !empty($booking['booking_purpose']) ? htmlspecialchars($booking['booking_purpose']) : '—'; ?></div>
          </div>
          <div class="info-cell">
            <div class="ic-label">Payment Status</div>
            <div class="ic-value <?php echo $isPaid ? 'green' : ($isCash ? 'gold' : 'red'); ?>">
              <?php echo $isPaid ? '&#10003; Paid' : ($isCash ? '&#128181; Cash Pending' : '&#9679; Pending'); ?>
            </div>
          </div>
          <?php if ($isPaid && !empty($booking['razorpay_payment_id'])): ?>
          <div class="info-cell" style="grid-column:1/-1;border-right:none;padding-left:0">
            <div class="ic-label">Razorpay Payment ID</div>
            <div class="ic-value" style="font-size:11.5px;word-break:break-all">
              <?php echo htmlspecialchars($booking['razorpay_payment_id']); ?>
            </div>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Documents -->
    <div class="card">
      <div class="card-head">
        <div class="card-head-left">
          <div class="ch-ico amber">&#128196;</div>
          <div class="ch-title">Uploaded Documents</div>
        </div>
      </div>
      <div class="card-body">
        <div class="doc-row">
          <div class="doc-left">
            <div class="doc-ico">&#128219;</div>
            <div>
              <div class="doc-name">Aadhaar Card</div>
              <div class="doc-type"><?php echo !empty($booking['aadhaar_file']) ? htmlspecialchars(basename($booking['aadhaar_file'])) : 'Not uploaded'; ?></div>
            </div>
          </div>
          <span class="doc-status <?php echo !empty($booking['aadhaar_file']) ? 'ok' : 'na'; ?>">
            <?php echo !empty($booking['aadhaar_file']) ? '&#10003; Uploaded' : 'Missing'; ?>
          </span>
        </div>
        <div class="doc-row">
          <div class="doc-left">
            <div class="doc-ico">&#128196;</div>
            <div>
              <div class="doc-name">Driving Licence</div>
              <div class="doc-type"><?php echo !empty($booking['driving_license_file']) ? htmlspecialchars(basename($booking['driving_license_file'])) : 'Not required / Not uploaded'; ?></div>
            </div>
          </div>
          <span class="doc-status <?php echo !empty($booking['driving_license_file']) ? 'ok' : 'na'; ?>">
            <?php echo !empty($booking['driving_license_file']) ? '&#10003; Uploaded' : 'N/A'; ?>
          </span>
        </div>
      </div>
    </div>

  </div>

  <!-- RIGHT: Vehicle + amount + actions -->
  <div style="display:flex;flex-direction:column;gap:20px">

    <!-- Vehicle -->
    <div class="card">
      <div class="card-head">
        <div class="card-head-left">
          <div class="ch-ico amber">&#128663;</div>
          <div class="ch-title">Your Vehicle</div>
        </div>
      </div>
      <div class="card-body">
        <?php
          $imgSrc = !empty($booking['image'])
            ? htmlspecialchars(str_replace('\\','/',$booking['image']))
            : 'https://images.unsplash.com/photo-1502877338535-766e1452684a?w=700&q=80';
        ?>
        <img class="v-img" src="<?php echo $imgSrc; ?>" alt="<?php echo htmlspecialchars($booking['vehicle_name']); ?>">

        <div class="v-tags">
          <span class="tag tag-type"><?php echo htmlspecialchars($booking['vehicle_type']); ?></span>
          <span class="tag tag-avail">Available</span>
        </div>

        <div class="specs">
          <div class="sr"><span class="sk">Vehicle</span><span class="sv"><?php echo htmlspecialchars($booking['vehicle_name']); ?></span></div>
          <div class="sr"><span class="sk">Category</span><span class="sv"><?php echo htmlspecialchars($booking['vehicle_type']); ?></span></div>
          <div class="sr"><span class="sk">Rental</span><span class="sv"><?php echo htmlspecialchars($booking['rental_type']); ?></span></div>
        </div>

        <!-- Amount breakdown -->
        <div class="amt-box">
          <div class="amt-rows">
            <div class="amt-row">
              <span class="amt-label">&#8377;<?php echo number_format($booking['price_per_day']); ?> &times; <?php echo $days; ?> day<?php echo $days>1?'s':''; ?></span>
              <span class="amt-val">&#8377;<?php echo number_format($booking['price_per_day'] * $days); ?></span>
            </div>
            <div class="amt-row">
              <span class="amt-label">Platform fee</span>
              <span class="amt-val">&#8377;0</span>
            </div>
          </div>
          <hr class="amt-divider">
          <div class="amt-total-row">
            <span class="amt-total-lbl">Total <?php echo $isPaid ? 'Paid' : 'Due'; ?></span>
            <span class="amt-total-val">&#8377;<?php echo number_format($booking['total_amount']); ?></span>
          </div>
        </div>

        <!-- Payment status indicator -->
        <div class="pay-status-box <?php echo $isPaid ? 'paid' : ($isCash ? 'cash' : 'pending'); ?>">
          <span class="ps-ico"><?php echo $isPaid ? '&#128274;' : ($isCash ? '&#128181;' : '&#9201;'); ?></span>
          <div>
            <div class="ps-title"><?php echo $isPaid ? 'Payment Successful' : ($isCash ? 'Cash Payment Due' : 'Awaiting Payment'); ?></div>
            <div class="ps-sub">
              <?php if ($isPaid): ?>
                via Razorpay &mdash; amount received
              <?php elseif ($isCash): ?>
                Pay cash at our office before pickup
              <?php else: ?>
                Complete payment to confirm booking
              <?php endif; ?>
            </div>
          </div>
        </div>

      </div>
    </div>

    <!-- Actions -->
    <div class="card">
      <div class="card-head">
        <div class="card-head-left">
          <div class="ch-ico green">&#9881;</div>
          <div class="ch-title">Actions</div>
        </div>
      </div>
      <div class="card-body">
        <div class="actions">
          <a class="btn btn-primary" href="javascript:window.print()">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Print / Download Receipt
          </a>
          <a class="btn btn-outline" href="services.php">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
            Book Another Vehicle
          </a>
          <a class="btn btn-outline" href="index.php">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            Back to Home
          </a>
          <?php if (!$isPaid && !$isCash): ?>
          <a class="btn btn-danger" href="booking.php?id=<?php echo $booking['vehicle_id']; ?>">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="1" y="4" width="22" height="16" rx="2"/><path d="M1 10h22"/></svg>
            Retry Payment
          </a>
          <?php endif; ?>
        </div>
        <p style="font-size:11px;color:var(--muted);margin-top:12px;text-align:center;line-height:1.6">
          Need help? Contact us at <strong>here2thererentals@email.com</strong>
        </p>
      </div>
    </div>

  </div>
</div>
</main>

<!-- FOOTER -->
<footer>
  <div class="f-brand"><div class="f-badge">H2</div><div class="f-name">Here2ThereRentals</div></div>
  <p>&copy; <?php echo date('Y'); ?> Here2ThereRentals &middot; Sivasagar</p>
  <div class="f-links"><a href="index.php">Home</a><a href="services.php">Services</a><a href="contact.php">Contact</a></div>
</footer>

</body>
</html>