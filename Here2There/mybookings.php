<?php
session_start();
include("db.php");

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=my_bookings.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

$bookings_result = mysqli_query($conn, "
    SELECT b.*, v.vehicle_name, v.vehicle_type, v.image, v.price_per_day, v.rental_type
    FROM bookings b
    JOIN vehicles v ON b.vehicle_id = v.id
    WHERE b.user_id = $user_id
    ORDER BY b.id DESC
");
$bookings = [];
while ($row = mysqli_fetch_assoc($bookings_result)) {
    $bookings[] = $row;
}

function statusBadge($status) {
    $map = [
        'pending'      => ['label' => 'Pending Payment', 'class' => 'badge-warn'],
        'cash_pending' => ['label' => 'Cash Pending',    'class' => 'badge-cash'],
        'paid'         => ['label' => 'Paid',            'class' => 'badge-ok'],
        'confirmed'    => ['label' => 'Confirmed',       'class' => 'badge-ok'],
        'cancelled'    => ['label' => 'Cancelled',       'class' => 'badge-err'],
    ];
    $s = $map[$status] ?? ['label' => ucfirst($status), 'class' => 'badge-idle'];
    return '<span class="badge ' . $s['class'] . '">' . $s['label'] . '</span>';
}

function dayCount($arrival, $departure) {
    $d = (strtotime($departure) - strtotime($arrival)) / 86400;
    return $d > 0 ? (int)$d : 1;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Bookings &mdash; Here2ThereRentals</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,400;0,700;1,400;1,700&family=Epilogue:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{
  --bg:#f5f4f0;--ink:#111318;--ink2:#2a2d38;--card:#fff;--border:#e3e2dc;
  --muted:#777e94;--gold:#c9920a;--gold-lt:#f5b429;--gold-bg:#fef8ec;--gold-brd:#f5d98a;
  --green:#0d8a4e;--green-bg:#e8f8f0;--green-brd:#a7e9c6;
  --red:#d63b3b;--red-bg:#fef2f2;--red-brd:#fecaca;
  --warn:#b45309;--warn-bg:#fffbeb;--warn-brd:#fde68a;
  --blue:#1d4ed8;--blue-bg:#eff6ff;--blue-brd:#bfdbfe;
  --navy:#0e1828;
  --r:12px;--r-sm:8px;
  --sh:0 1px 3px rgba(17,19,24,.06),0 4px 16px rgba(17,19,24,.05);
  --sh-lg:0 8px 40px rgba(17,19,24,.14)
}
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
html{scroll-behavior:smooth}
body{font-family:'Epilogue',sans-serif;background:var(--bg);color:var(--ink);min-height:100vh;display:flex;flex-direction:column;-webkit-font-smoothing:antialiased}
::-webkit-scrollbar{width:5px}::-webkit-scrollbar-track{background:var(--bg)}::-webkit-scrollbar-thumb{background:var(--gold);border-radius:3px}

/* NAV */
nav{position:sticky;top:0;z-index:200;height:62px;display:flex;align-items:center;justify-content:space-between;padding:0 5%;background:var(--navy);border-bottom:1px solid rgba(255,255,255,.06)}
.logo{display:flex;align-items:center;gap:10px;text-decoration:none}
.logo-badge{width:34px;height:34px;border-radius:7px;background:var(--gold-lt);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:12px;color:var(--navy);letter-spacing:-.5px}
.logo-name{font-weight:800;font-size:16px;color:#fff;letter-spacing:-.3px}
.logo-name small{display:block;font-size:9px;font-weight:500;color:rgba(255,255,255,.4);letter-spacing:1.5px;text-transform:uppercase}
nav ul{list-style:none;display:flex;gap:2px;align-items:center}
nav ul li a{color:rgba(255,255,255,.65);text-decoration:none;font-size:13px;font-weight:600;padding:7px 12px;border-radius:6px;transition:all .15s}
nav ul li a:hover{color:#fff;background:rgba(255,255,255,.07)}
nav ul li:last-child a{background:var(--gold);color:var(--navy);font-weight:700}
nav ul li:last-child a:hover{background:var(--gold-lt)}
nav ul li.active a{color:#fff}

/* HERO */
.hero{background:var(--navy);padding:44px 5% 40px;position:relative;overflow:hidden}
.hero::before{content:'';position:absolute;top:-60px;right:-40px;width:420px;height:420px;border-radius:50%;background:radial-gradient(circle,rgba(201,146,10,.10) 0%,transparent 65%);pointer-events:none}
.crumb{display:flex;align-items:center;gap:6px;margin-bottom:14px;position:relative;z-index:1}
.crumb a,.crumb span{font-size:12px;color:rgba(255,255,255,.4);text-decoration:none;transition:color .15s}
.crumb a:hover{color:var(--gold-lt)}
.crumb .cur{color:var(--gold-lt);font-weight:600}
.hero-inner{display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:16px;position:relative;z-index:1}
.hero h1{font-family:'Fraunces',serif;font-size:clamp(28px,4vw,48px);color:#fff;line-height:1.05;letter-spacing:-1.5px;margin-bottom:6px}
.hero h1 em{font-style:italic;color:var(--gold-lt)}
.hero p{color:rgba(255,255,255,.45);font-size:14px;line-height:1.7;max-width:380px}
.stats{display:flex;gap:16px;flex-wrap:wrap}
.stat-pill{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);border-radius:10px;padding:10px 18px;text-align:center}
.stat-num{font-family:'Fraunces',serif;font-size:24px;color:var(--gold-lt);line-height:1}
.stat-lbl{font-size:10px;font-weight:600;color:rgba(255,255,255,.35);text-transform:uppercase;letter-spacing:1px;margin-top:3px}

/* MAIN */
main{flex:1;padding:28px 5% 80px}

/* FILTER BAR */
.filter-bar{display:flex;align-items:center;gap:10px;margin-bottom:22px;flex-wrap:wrap}
.filter-btn{padding:7px 16px;border-radius:20px;border:1.5px solid var(--border);background:var(--card);font-family:'Epilogue',sans-serif;font-size:12px;font-weight:700;color:var(--muted);cursor:pointer;transition:all .15s;letter-spacing:.3px}
.filter-btn:hover{border-color:var(--gold);color:var(--gold)}
.filter-btn.on{background:var(--navy);border-color:var(--navy);color:#fff}
.search-wrap{margin-left:auto;position:relative}
.search-wrap input{padding:8px 14px 8px 36px;border:1.5px solid var(--border);border-radius:8px;font-family:'Epilogue',sans-serif;font-size:13px;color:var(--ink);background:var(--card);outline:none;width:220px;transition:border-color .15s,width .2s}
.search-wrap input:focus{border-color:var(--gold);width:260px}
.search-ico{position:absolute;left:11px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:13px;pointer-events:none}

/* BOOKING CARD */
.bookings-list{display:flex;flex-direction:column;gap:16px}
.bk{background:var(--card);border-radius:var(--r);box-shadow:var(--sh);border:1px solid var(--border);overflow:hidden;display:grid;grid-template-columns:160px 1fr auto;transition:box-shadow .2s,transform .2s;animation:fadeUp .3s ease both}
@keyframes fadeUp{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
.bk:hover{box-shadow:var(--sh-lg);transform:translateY(-2px)}
.bk-img{position:relative;overflow:hidden}
.bk-img img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .35s}
.bk:hover .bk-img img{transform:scale(1.05)}
.bk-img-overlay{position:absolute;inset:0;background:linear-gradient(135deg,rgba(14,24,40,.35) 0%,transparent 60%)}
.bk-id-badge{position:absolute;top:10px;left:10px;background:rgba(14,24,40,.75);backdrop-filter:blur(4px);border-radius:5px;padding:3px 8px;font-size:10px;font-weight:700;color:#fff;letter-spacing:.5px}

.bk-body{padding:18px 20px;display:flex;flex-direction:column;gap:10px;min-width:0}
.bk-top{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
.bk-name{font-family:'Fraunces',serif;font-size:18px;font-weight:700;color:var(--ink);letter-spacing:-.3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.bk-type{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:var(--muted);margin-top:1px}

.bk-route{display:flex;align-items:center;gap:8px;font-size:13px}
.bk-loc{font-weight:600;color:var(--ink)}
.bk-arrow{color:var(--gold);font-size:14px;flex-shrink:0}

.bk-meta{display:flex;gap:18px;flex-wrap:wrap}
.bm{display:flex;flex-direction:column;gap:2px}
.bm-k{font-size:9.5px;font-weight:800;text-transform:uppercase;letter-spacing:1.2px;color:var(--muted)}
.bm-v{font-size:13px;font-weight:700;color:var(--ink)}

.bk-side{padding:18px 20px;border-left:1px solid var(--border);display:flex;flex-direction:column;align-items:flex-end;justify-content:space-between;gap:12px;min-width:170px}
.bk-amount{text-align:right}
.ba-lbl{font-size:9.5px;font-weight:700;text-transform:uppercase;letter-spacing:1.2px;color:var(--muted);margin-bottom:2px}
.ba-val{font-family:'Fraunces',serif;font-size:26px;color:var(--ink);letter-spacing:-.5px;line-height:1}
.ba-sub{font-size:11px;color:var(--muted);margin-top:2px}

.bk-actions{display:flex;flex-direction:column;gap:7px;width:100%}
.btn-sm{display:block;width:100%;padding:8px 14px;border-radius:var(--r-sm);font-family:'Epilogue',sans-serif;font-size:12px;font-weight:700;cursor:pointer;text-align:center;text-decoration:none;border:none;transition:all .15s;letter-spacing:.1px}
.btn-primary{background:var(--navy);color:#fff}
.btn-primary:hover{background:var(--ink2)}
.btn-ghost{background:transparent;color:var(--muted);border:1.5px solid var(--border)}
.btn-ghost:hover{border-color:var(--red);color:var(--red)}
.btn-gold{background:var(--gold-bg);color:var(--gold);border:1.5px solid var(--gold-brd)}
.btn-gold:hover{background:var(--gold);color:#fff}

/* BADGES */
.badge{display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:20px;font-size:10.5px;font-weight:700;letter-spacing:.4px;text-transform:uppercase}
.badge::before{content:'';width:6px;height:6px;border-radius:50%;flex-shrink:0}
.badge-ok{background:var(--green-bg);color:var(--green);border:1px solid var(--green-brd)}
.badge-ok::before{background:var(--green)}
.badge-warn{background:var(--warn-bg);color:var(--warn);border:1px solid var(--warn-brd)}
.badge-warn::before{background:var(--warn)}
.badge-cash{background:#fff8e6;color:#92680a;border:1px solid #f5d98a}
.badge-cash::before{background:#f5b429}
.badge-err{background:var(--red-bg);color:var(--red);border:1px solid var(--red-brd)}
.badge-err::before{background:var(--red)}
.badge-idle{background:var(--bg);color:var(--muted);border:1px solid var(--border)}
.badge-idle::before{background:var(--muted)}

/* EMPTY STATE */
.empty{text-align:center;padding:80px 20px}
.empty-ico{font-size:54px;display:block;margin-bottom:16px;opacity:.35}
.empty h3{font-family:'Fraunces',serif;font-size:22px;color:var(--ink);margin-bottom:8px}
.empty p{color:var(--muted);font-size:14px;line-height:1.7;max-width:320px;margin:0 auto 22px}
.btn-cta{display:inline-block;background:var(--navy);color:#fff;padding:11px 26px;border-radius:8px;text-decoration:none;font-weight:700;font-size:13.5px;transition:background .15s}
.btn-cta:hover{background:var(--ink2)}

/* DETAIL DRAWER */
.drawer-bg{display:none;position:fixed;inset:0;z-index:400;background:rgba(14,24,40,.55);backdrop-filter:blur(6px);align-items:flex-end;justify-content:center}
.drawer-bg.on{display:flex}
.drawer{background:var(--card);border-radius:16px 16px 0 0;width:100%;max-width:700px;max-height:88vh;overflow-y:auto;padding:28px;animation:slideUp .3s cubic-bezier(.22,1,.36,1)}
@keyframes slideUp{from{transform:translateY(40px);opacity:0}to{transform:translateY(0);opacity:1}}
.drawer-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:22px}
.drawer-title{font-family:'Fraunces',serif;font-size:22px;color:var(--ink);letter-spacing:-.3px}
.drawer-close{width:32px;height:32px;border-radius:50%;background:var(--bg);border:none;cursor:pointer;font-size:17px;color:var(--muted);display:flex;align-items:center;justify-content:center;transition:background .15s}
.drawer-close:hover{background:var(--border)}
.dl-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:20px}
.dl-item{background:var(--bg);border-radius:var(--r-sm);padding:13px 15px}
.dl-k{font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:1.3px;color:var(--muted);margin-bottom:5px}
.dl-v{font-size:14px;font-weight:700;color:var(--ink)}
.dl-full{grid-column:1/-1}
.drawer-img{width:100%;height:200px;object-fit:cover;border-radius:var(--r-sm);margin-bottom:18px}
.drawer-section{font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:2px;color:var(--muted);margin:20px 0 12px;display:flex;align-items:center;gap:7px}
.drawer-section::before{content:'';width:3px;height:12px;background:var(--gold);border-radius:2px;display:inline-block;flex-shrink:0}
.docs-row{display:flex;gap:10px;flex-wrap:wrap}
.doc-pill{display:inline-flex;align-items:center;gap:7px;background:var(--bg);border:1px solid var(--border);border-radius:7px;padding:7px 13px;font-size:12.5px;font-weight:600;color:var(--ink);text-decoration:none;transition:all .15s}
.doc-pill:hover{border-color:var(--gold);color:var(--gold)}
.doc-pill .di{font-size:15px}

/* FOOTER */
footer{background:var(--navy);border-top:1px solid rgba(255,255,255,.06);padding:24px 5%;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px}
.f-brand{display:flex;align-items:center;gap:8px}
.f-badge{width:30px;height:30px;border-radius:6px;background:var(--gold-lt);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:11px;color:var(--navy)}
.f-name{font-weight:800;font-size:13.5px;color:#fff}
footer p{color:rgba(255,255,255,.35);font-size:12px}
.f-links{display:flex;gap:16px}
.f-links a{color:rgba(255,255,255,.35);font-size:12px;text-decoration:none;transition:color .15s}
.f-links a:hover{color:var(--gold-lt)}

@media(max-width:800px){
  .bk{grid-template-columns:120px 1fr}
  .bk-side{grid-column:1/-1;flex-direction:row;border-left:none;border-top:1px solid var(--border);align-items:center}
  .bk-actions{flex-direction:row;width:auto}
  .btn-sm{width:auto}
}
@media(max-width:600px){
  .bk{grid-template-columns:1fr}
  .bk-img{height:160px}
  .dl-grid{grid-template-columns:1fr}
  .dl-full{grid-column:1}
  nav ul li:not(:last-child){display:none}
  .hero{padding:28px 4% 32px}
  .stats{display:none}
  .search-wrap{margin-left:0;width:100%}
  .search-wrap input{width:100%}
  .search-wrap input:focus{width:100%}
}

/* ── RECEIPT (screen preview hidden, shown only on print) ── */
#receipt{display:none}
.rct-wrap{max-width:680px;margin:0 auto;font-family:'Epilogue',sans-serif;color:#111}
.rct-header{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:24px;padding-bottom:18px;border-bottom:2px solid #111}
.rct-logo{display:flex;align-items:center;gap:12px}
.rct-badge{width:40px;height:40px;border-radius:8px;background:#f5b429;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:13px;color:#0e1828}
.rct-brand{font-family:'Fraunces',serif;font-size:18px;font-weight:700;color:#0e1828;letter-spacing:-.3px}
.rct-sub{font-size:11px;color:#777;margin-top:2px}
.rct-title-block{text-align:right}
.rct-title{font-size:11px;font-weight:800;letter-spacing:3px;text-transform:uppercase;color:#777;margin-bottom:4px}
.rct-ref{font-family:'Fraunces',serif;font-size:22px;font-weight:700;color:#0e1828}
.rct-status-bar{padding:9px 16px;border-radius:6px;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:1px;margin-bottom:22px;display:inline-block}
.rct-status-bar.ok{background:#e8f8f0;color:#0d8a4e;border:1px solid #a7e9c6}
.rct-status-bar.warn{background:#fffbeb;color:#b45309;border:1px solid #fde68a}
.rct-status-bar.cash{background:#fff8e6;color:#92680a;border:1px solid #f5d98a}
.rct-status-bar.err{background:#fef2f2;color:#d63b3b;border:1px solid #fecaca}
.rct-section-label{font-size:9.5px;font-weight:800;text-transform:uppercase;letter-spacing:2px;color:#777;margin:20px 0 10px;display:flex;align-items:center;gap:8px}
.rct-section-label::after{content:'';flex:1;height:1px;background:#e3e2dc}
.rct-grid{display:grid;grid-template-columns:1fr 1fr;gap:1px;background:#e3e2dc;border:1px solid #e3e2dc;border-radius:8px;overflow:hidden;margin-bottom:4px}
.rct-cell{background:#fff;padding:11px 14px}
.rct-cell-full{grid-column:1/-1}
.rck{font-size:9.5px;font-weight:800;text-transform:uppercase;letter-spacing:1px;color:#aaa;margin-bottom:4px}
.rcv{font-size:13.5px;font-weight:700;color:#111}
.rct-total-box{margin-top:22px;background:#0e1828;border-radius:10px;padding:18px 22px;display:flex;justify-content:space-between;align-items:center}
.rct-total-label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:1.5px;color:rgba(255,255,255,.45)}
.rct-total-amt{font-family:'Fraunces',serif;font-size:30px;color:#f5b429;letter-spacing:-.5px}
.rct-footer{margin-top:22px;padding-top:16px;border-top:1px solid #e3e2dc;font-size:12px;color:#555;line-height:1.7;text-align:center}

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

@media print{
  body > *{display:none !important}
  #receipt{display:block !important}
  .rct-wrap{padding:20px}
  @page{margin:18mm 14mm}
}
</style>
</head>
<body>

<nav>
    <a class="logo" href="#">
    <img src="assets/logo.png" alt="Here2ThereRentals" class="logo-img" style="background:transparent;">   
    <div class="logo-name">Here2ThereRentals<small>Sivasagar</small></div>
  </a>
  <ul>
    <li><a href="index.php">Home</a></li>
    <li class="active"><a href="my_bookings.php">My Bookings</a></li>
      <li><a href="gallery.php">Gallery</a></li>
    <li><a href="contact.php">Contact</a></li>
    <?php if (isset($_SESSION['user_id'])): ?>
    <li><a href="logout.php">Logout</a></li>
    <?php else: ?>
    <li><a href="login.php">Login</a></li>
    <?php endif; ?>
  </ul>
</nav>

<div class="hero">
  <div class="crumb">
    <a href="index.php">Home</a><span> &rsaquo; </span>
    <span class="cur">My Bookings</span>
  </div>
  <div class="hero-inner">
    <div>
      <h1>Your <em>Bookings</em></h1>
      <p>Track upcoming trips, review past rides, and manage your reservations all in one place.</p>
    </div>
    <?php
      $total_count = count($bookings);
      $paid_count  = count(array_filter($bookings, fn($b) => in_array($b['status'], ['paid','confirmed'])));
      $pending_count = count(array_filter($bookings, fn($b) => in_array($b['status'], ['pending','cash_pending'])));
    ?>
    <div class="stats">
      <div class="stat-pill">
        <div class="stat-num"><?php echo $total_count; ?></div>
        <div class="stat-lbl">Total Bookings</div>
      </div>
      <div class="stat-pill">
        <div class="stat-num"><?php echo $paid_count; ?></div>
        <div class="stat-lbl">Confirmed</div>
      </div>
      <div class="stat-pill">
        <div class="stat-num"><?php echo $pending_count; ?></div>
        <div class="stat-lbl">Pending</div>
      </div>
    </div>
  </div>
</div>

<main>
  <div class="filter-bar">
    <button class="filter-btn on" data-filter="all">All</button>
    <button class="filter-btn" data-filter="paid">Confirmed</button>
    <button class="filter-btn" data-filter="pending">Pending</button>
    <button class="filter-btn" data-filter="cash_pending">Cash Pending</button>
    <button class="filter-btn" data-filter="cancelled">Cancelled</button>
    <div class="search-wrap">
      <span class="search-ico">&#128269;</span>
      <input type="text" id="searchInput" placeholder="Search by vehicle, name&hellip;">
    </div>
  </div>

  <?php if (empty($bookings)): ?>
  <div class="empty">
    <span class="empty-ico">&#128663;</span>
    <h3>No bookings yet</h3>
    <p>You haven&rsquo;t made any reservations. Browse our fleet and book your first ride today.</p>
    <a href="services.php" class="btn-cta">Browse Vehicles</a>
  </div>
  <?php else: ?>
  <div class="bookings-list" id="bookingsList">
    <?php foreach ($bookings as $i => $b):
      $imgSrc = !empty($b['image']) ? htmlspecialchars(str_replace('\\','/',$b['image'])) : 'https://images.unsplash.com/photo-1502877338535-766e1452684a?w=700&q=80';
      $days   = dayCount($b['arrival_date'], $b['departure_date']);
      $total  = !empty($b['total_amount']) ? $b['total_amount'] : ($days * $b['price_per_day']);
    ?>
    <div class="bk" data-status="<?php echo htmlspecialchars($b['status']); ?>"
         data-search="<?php echo strtolower(htmlspecialchars($b['vehicle_name'].' '.$b['customer_name'].' '.$b['pickup_location'].' '.$b['drop_location'])); ?>"
         style="animation-delay:<?php echo $i * 0.05; ?>s">

      <div class="bk-img">
        <img src="<?php echo $imgSrc; ?>" alt="<?php echo htmlspecialchars($b['vehicle_name']); ?>" loading="lazy">
        <div class="bk-img-overlay"></div>
        <div class="bk-id-badge">#<?php echo $b['id']; ?></div>
      </div>

      <div class="bk-body">
        <div class="bk-top">
          <div>
            <div class="bk-name"><?php echo htmlspecialchars($b['vehicle_name']); ?></div>
            <div class="bk-type"><?php echo htmlspecialchars($b['vehicle_type']); ?> &middot; <?php echo htmlspecialchars($b['rental_type']); ?></div>
          </div>
          <?php echo statusBadge($b['status']); ?>
        </div>

        <div class="bk-route">
          <span class="bk-loc">&#128205; <?php echo htmlspecialchars($b['pickup_location']); ?></span>
          <span class="bk-arrow">&#8594;</span>
          <span class="bk-loc">&#128205; <?php echo htmlspecialchars($b['drop_location']); ?></span>
        </div>

        <div class="bk-meta">
          <div class="bm">
            <span class="bm-k">Customer</span>
            <span class="bm-v"><?php echo htmlspecialchars($b['customer_name'] ?? '—'); ?></span>
          </div>
          <div class="bm">
            <span class="bm-k">Arrival</span>
            <span class="bm-v"><?php echo date('d M Y', strtotime($b['arrival_date'])); ?></span>
          </div>
          <div class="bm">
            <span class="bm-k">Departure</span>
            <span class="bm-v"><?php echo date('d M Y', strtotime($b['departure_date'])); ?></span>
          </div>
          <div class="bm">
            <span class="bm-k">Duration</span>
            <span class="bm-v"><?php echo $days; ?> day<?php echo $days > 1 ? 's' : ''; ?></span>
          </div>
        </div>
      </div>

      <div class="bk-side">
        <div class="bk-amount">
          <div class="ba-lbl">Total Amount</div>
          <div class="ba-val">&#8377;<?php echo number_format($total); ?></div>
          <div class="ba-sub">&#8377;<?php echo number_format($b['price_per_day']); ?>/day &times; <?php echo $days; ?></div>
        </div>
        <div class="bk-actions">
          <button class="btn-sm btn-primary view-btn"
            data-id="<?php echo $b['id']; ?>"
            data-vehicle="<?php echo htmlspecialchars($b['vehicle_name']); ?>"
            data-type="<?php echo htmlspecialchars($b['vehicle_type']); ?>"
            data-rental="<?php echo htmlspecialchars($b['rental_type']); ?>"
            data-name="<?php echo htmlspecialchars($b['customer_name'] ?? ''); ?>"
            data-email="<?php echo htmlspecialchars($b['customer_email'] ?? ''); ?>"
            data-phone="<?php echo htmlspecialchars($b['customer_phone'] ?? ''); ?>"
            data-pickup="<?php echo htmlspecialchars($b['pickup_location']); ?>"
            data-drop="<?php echo htmlspecialchars($b['drop_location']); ?>"
            data-arrival="<?php echo date('d M Y', strtotime($b['arrival_date'])); ?>"
            data-departure="<?php echo date('d M Y', strtotime($b['departure_date'])); ?>"
            data-days="<?php echo $days; ?>"
            data-total="<?php echo number_format($total); ?>"
            data-status="<?php echo htmlspecialchars($b['status']); ?>"
            data-img="<?php echo $imgSrc; ?>"
            data-aadhaar="<?php echo htmlspecialchars($b['aadhaar_file'] ?? ''); ?>"
            data-license="<?php echo htmlspecialchars($b['driving_license_file'] ?? ''); ?>"
            data-order="<?php echo htmlspecialchars($b['razorpay_order_id'] ?? ''); ?>"
          >View Details</button>
          <?php if (in_array($b['status'], ['pending','cash_pending'])): ?>
          <a href="book.php?id=<?php echo $b['vehicle_id']; ?>" class="btn-sm btn-gold">Pay Now</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="empty" id="noResults" style="display:none">
    <span class="empty-ico">&#128269;</span>
    <h3>No results found</h3>
    <p>Try adjusting your filter or search term.</p>
  </div>
  <?php endif; ?>
</main>

<footer>
  <div class="f-brand"><div class="f-badge">H2</div><div class="f-name">Here2ThereRentals</div></div>
  <p>&copy; <?php echo date('Y'); ?> Here2ThereRentals &middot; Sivasagar</p>
  <div class="f-links"><a href="index.php">Home</a><a href="services.php">Services</a><a href="contact.php">Contact</a></div>
</footer>

<!-- DETAIL DRAWER -->
<div class="drawer-bg" id="drawerBg">
  <div class="drawer" id="drawer">
    <div class="drawer-head">
      <div class="drawer-title" id="dTitle">Booking Details</div>
      <button class="drawer-close" id="drawerClose">&#10005;</button>
    </div>
    <img id="dImg" src="" alt="" class="drawer-img">
    <p class="drawer-section">Vehicle</p>
    <div class="dl-grid">
      <div class="dl-item"><div class="dl-k">Vehicle Name</div><div class="dl-v" id="dVehicle"></div></div>
      <div class="dl-item"><div class="dl-k">Type</div><div class="dl-v" id="dType"></div></div>
      <div class="dl-item"><div class="dl-k">Rental Mode</div><div class="dl-v" id="dRental"></div></div>
      <div class="dl-item"><div class="dl-k">Booking ID</div><div class="dl-v" id="dId"></div></div>
    </div>
    <p class="drawer-section">Customer</p>
    <div class="dl-grid">
      <div class="dl-item"><div class="dl-k">Name</div><div class="dl-v" id="dName"></div></div>
      <div class="dl-item"><div class="dl-k">Email</div><div class="dl-v" id="dEmail"></div></div>
      <div class="dl-item"><div class="dl-k">Phone</div><div class="dl-v" id="dPhone"></div></div>
      <div class="dl-item"><div class="dl-k">Payment Status</div><div class="dl-v" id="dStatus"></div></div>
    </div>
    <p class="drawer-section">Trip</p>
    <div class="dl-grid">
      <div class="dl-item"><div class="dl-k">Pickup</div><div class="dl-v" id="dPickup"></div></div>
      <div class="dl-item"><div class="dl-k">Drop</div><div class="dl-v" id="dDrop"></div></div>
      <div class="dl-item"><div class="dl-k">Arrival</div><div class="dl-v" id="dArrival"></div></div>
      <div class="dl-item"><div class="dl-k">Departure</div><div class="dl-v" id="dDeparture"></div></div>
      <div class="dl-item"><div class="dl-k">Duration</div><div class="dl-v" id="dDays"></div></div>
      <div class="dl-item"><div class="dl-k">Total Paid</div><div class="dl-v" id="dTotal"></div></div>
    </div>
    <p class="drawer-section" id="docsSection">Documents</p>
    <div class="docs-row" id="docsRow"></div>
    <div id="orderRow" style="margin-top:14px;display:none">
      <p class="drawer-section">Razorpay Reference</p>
      <div class="dl-grid">
        <div class="dl-item dl-full"><div class="dl-k">Order ID</div><div class="dl-v" id="dOrder" style="font-size:12px;word-break:break-all"></div></div>
      </div>
    </div>

    <div style="margin-top:24px;padding-top:18px;border-top:1px solid var(--border);display:flex;gap:10px;">
      <button class="btn-sm btn-primary" id="printReceiptBtn" style="flex:1;padding:11px;">&#128424; Print / Save Receipt</button>
      <button class="btn-sm btn-ghost" id="drawerClose2" style="flex:0 0 auto;padding:11px 18px;">Close</button>
    </div>
  </div>
</div>

<!-- PRINTABLE RECEIPT (hidden on screen, visible only when printing) -->
<div id="receipt" style="display:none">
  <div class="rct-wrap">
    <div class="rct-header">
      <div class="rct-logo">
        <div class="rct-badge">H2</div>
        <div>
          <div class="rct-brand">Here2ThereRentals</div>
          <div class="rct-sub">Sivasagar Station Chariali, Assam</div>
        </div>
      </div>
      <div class="rct-title-block">
        <div class="rct-title">BOOKING RECEIPT</div>
        <div class="rct-ref" id="rRef"></div>
      </div>
    </div>

    <div class="rct-status-bar" id="rStatusBar"></div>

    <div class="rct-section-label">Vehicle &amp; Trip</div>
    <div class="rct-grid">
      <div class="rct-cell"><div class="rck">Vehicle</div><div class="rcv" id="rVehicle"></div></div>
      <div class="rct-cell"><div class="rck">Type</div><div class="rcv" id="rType"></div></div>
      <div class="rct-cell"><div class="rck">Rental Mode</div><div class="rcv" id="rRental"></div></div>
      <div class="rct-cell"><div class="rck">Duration</div><div class="rcv" id="rDays"></div></div>
      <div class="rct-cell"><div class="rck">Pickup Location</div><div class="rcv" id="rPickup"></div></div>
      <div class="rct-cell"><div class="rck">Drop Location</div><div class="rcv" id="rDrop"></div></div>
      <div class="rct-cell"><div class="rck">Arrival Date</div><div class="rcv" id="rArrival"></div></div>
      <div class="rct-cell"><div class="rck">Departure Date</div><div class="rcv" id="rDeparture"></div></div>
    </div>

    <div class="rct-section-label">Customer Details</div>
    <div class="rct-grid">
      <div class="rct-cell"><div class="rck">Full Name</div><div class="rcv" id="rName"></div></div>
      <div class="rct-cell"><div class="rck">Email Address</div><div class="rcv" id="rEmail"></div></div>
      <div class="rct-cell"><div class="rck">Phone Number</div><div class="rcv" id="rPhone"></div></div>
      <div class="rct-cell"><div class="rck">Payment Status</div><div class="rcv" id="rStatus"></div></div>
    </div>

    <div id="rOrderWrap">
      <div class="rct-section-label">Payment Reference</div>
      <div class="rct-grid">
        <div class="rct-cell rct-cell-full"><div class="rck">Razorpay Order ID</div><div class="rcv" id="rOrder" style="font-size:11px;word-break:break-all"></div></div>
      </div>
    </div>

    <div class="rct-total-box">
      <div class="rct-total-label">Total Amount</div>
      <div class="rct-total-amt" id="rTotal"></div>
    </div>

    <div class="rct-footer">
      <p>Thank you for choosing <strong>Here2ThereRentals</strong>. Please carry this receipt and a valid photo ID at the time of vehicle pickup.</p>
      <p style="margin-top:6px;color:#aaa;font-size:10px;">Generated on <span id="rDate"></span> &middot; Here2ThereRentals &middot; Sivasagar &middot; Open 8 AM – 8 PM</p>
    </div>
  </div>
</div>

<script>
(function(){
  // FILTER
  document.querySelectorAll('.filter-btn').forEach(function(btn){
    btn.addEventListener('click', function(){
      document.querySelectorAll('.filter-btn').forEach(function(b){b.classList.remove('on');});
      btn.classList.add('on');
      filterBookings();
    });
  });

  document.getElementById('searchInput').addEventListener('input', filterBookings);

  function filterBookings(){
    var f = document.querySelector('.filter-btn.on').dataset.filter;
    var q = document.getElementById('searchInput').value.toLowerCase().trim();
    var cards = document.querySelectorAll('.bk');
    var visible = 0;
    cards.forEach(function(c){
      var statusMatch = (f === 'all') || (c.dataset.status === f);
      var searchMatch = !q || c.dataset.search.includes(q);
      var show = statusMatch && searchMatch;
      c.style.display = show ? '' : 'none';
      if(show) visible++;
    });
    document.getElementById('noResults').style.display = visible === 0 ? 'block' : 'none';
  }

  // DRAWER
  var drawerBg = document.getElementById('drawerBg');
  var drawerClose = document.getElementById('drawerClose');
  var currentData = null;

  document.querySelectorAll('.view-btn').forEach(function(btn){
    btn.addEventListener('click', function(){
      var d = btn.dataset;
      currentData = d;
      document.getElementById('dTitle').textContent = 'Booking #' + d.id;
      document.getElementById('dImg').src = d.img;
      document.getElementById('dImg').alt = d.vehicle;
      document.getElementById('dVehicle').textContent = d.vehicle;
      document.getElementById('dType').textContent = d.type;
      document.getElementById('dRental').textContent = d.rental;
      document.getElementById('dId').textContent = '#' + d.id;
      document.getElementById('dName').textContent = d.name || '—';
      document.getElementById('dEmail').textContent = d.email || '—';
      document.getElementById('dPhone').textContent = d.phone || '—';
      document.getElementById('dPickup').textContent = d.pickup;
      document.getElementById('dDrop').textContent = d.drop;
      document.getElementById('dArrival').textContent = d.arrival;
      document.getElementById('dDeparture').textContent = d.departure;
      document.getElementById('dDays').textContent = d.days + ' day' + (d.days > 1 ? 's' : '');
      document.getElementById('dTotal').textContent = '₹' + d.total;

      // Status badge
      var smap = {
        paid:'<span class="badge badge-ok">Paid</span>',
        confirmed:'<span class="badge badge-ok">Confirmed</span>',
        pending:'<span class="badge badge-warn">Pending Payment</span>',
        cash_pending:'<span class="badge badge-cash">Cash Pending</span>',
        cancelled:'<span class="badge badge-err">Cancelled</span>'
      };
      document.getElementById('dStatus').innerHTML = smap[d.status] || d.status;

      // Docs
      var docsRow = document.getElementById('docsRow');
      docsRow.innerHTML = '';
      if(d.aadhaar){
        docsRow.innerHTML += '<a class="doc-pill" href="'+d.aadhaar+'" target="_blank"><span class="di">&#128219;</span> Aadhaar Card</a>';
      }
      if(d.license){
        docsRow.innerHTML += '<a class="doc-pill" href="'+d.license+'" target="_blank"><span class="di">&#128196;</span> Driving Licence</a>';
      }
      if(!d.aadhaar && !d.license){
        docsRow.innerHTML = '<span style="font-size:13px;color:var(--muted)">No documents uploaded.</span>';
      }

      // Order ID
      var orderRow = document.getElementById('orderRow');
      if(d.order){
        document.getElementById('dOrder').textContent = d.order;
        orderRow.style.display = 'block';
      } else {
        orderRow.style.display = 'none';
      }

      drawerBg.classList.add('on');
      document.body.style.overflow = 'hidden';
    });
  });

  function closeDrawer(){
    drawerBg.classList.remove('on');
    document.body.style.overflow = '';
  }
  drawerClose.addEventListener('click', closeDrawer);
  document.getElementById('drawerClose2').addEventListener('click', closeDrawer);
  drawerBg.addEventListener('click', function(e){
    if(e.target === drawerBg) closeDrawer();
  });
  document.addEventListener('keydown', function(e){
    if(e.key === 'Escape') closeDrawer();
  });

  // PRINT RECEIPT
  document.getElementById('printReceiptBtn').addEventListener('click', function(){
    var d = currentData;
    if(!d) return;

    document.getElementById('rRef').textContent = 'Booking #' + d.id;
    document.getElementById('rVehicle').textContent = d.vehicle;
    document.getElementById('rType').textContent = d.type;
    document.getElementById('rRental').textContent = d.rental;
    document.getElementById('rDays').textContent = d.days + ' day' + (d.days > 1 ? 's' : '');
    document.getElementById('rPickup').textContent = d.pickup;
    document.getElementById('rDrop').textContent = d.drop;
    document.getElementById('rArrival').textContent = d.arrival;
    document.getElementById('rDeparture').textContent = d.departure;
    document.getElementById('rName').textContent = d.name || '—';
    document.getElementById('rEmail').textContent = d.email || '—';
    document.getElementById('rPhone').textContent = d.phone || '—';
    document.getElementById('rTotal').textContent = '₹' + d.total;
    document.getElementById('rDate').textContent = new Date().toLocaleDateString('en-IN', {day:'numeric',month:'long',year:'numeric'});

    var slabels = {paid:'✔ Paid',confirmed:'✔ Confirmed',pending:'⏳ Pending Payment',cash_pending:'💵 Cash Pending',cancelled:'✘ Cancelled'};
    var sclasses = {paid:'ok',confirmed:'ok',pending:'warn',cash_pending:'cash',cancelled:'err'};
    var sb = document.getElementById('rStatusBar');
    sb.textContent = slabels[d.status] || d.status;
    sb.className = 'rct-status-bar ' + (sclasses[d.status] || '');

    document.getElementById('rStatus').textContent = slabels[d.status] || d.status;

    var orderWrap = document.getElementById('rOrderWrap');
    if(d.order){
      document.getElementById('rOrder').textContent = d.order;
      orderWrap.style.display = 'block';
    } else {
      orderWrap.style.display = 'none';
    }

    window.print();
  });
})();
</script>
</body>
</html>