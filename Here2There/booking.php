<?php
session_start();
include("db.php");

define('RAZORPAY_KEY_ID',     'rzp_test_SsmI4QFt1VJxUX');
define('RAZORPAY_KEY_SECRET', 'K6nq00sdLGtw0D3KHbmAz9Nm');

if (!isset($_SESSION['user_id'])) {
    header("location:login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_result = mysqli_query($conn, "SELECT * FROM users WHERE id='$user_id'");
$logged_user = mysqli_fetch_assoc($user_result);

if (!isset($_GET['id'])) die("Vehicle not selected.");
$id = mysqli_real_escape_string($conn, $_GET['id']);

$result  = mysqli_query($conn, "SELECT * FROM vehicles WHERE id='$id'");
$vehicle = mysqli_fetch_assoc($result);
if (!$vehicle) die("Vehicle not found.");

$show_payment  = false;
$show_cash     = false;
$js_order_id   = '';
$js_amount     = 0;
$js_booking_id = 0;
$payment_error = ''; // ✅ FIX: track Razorpay API errors to show user

if (isset($_POST['book'])) {
    $pickup          = mysqli_real_escape_string($conn, $_POST['pickup']);
    $drop            = mysqli_real_escape_string($conn, $_POST['drop']);
    $arrival         = mysqli_real_escape_string($conn, $_POST['arrival']);
    $departure       = mysqli_real_escape_string($conn, $_POST['departure']);
    $pickup_time     = mysqli_real_escape_string($conn, $_POST['pickup_time']);
    $rental          = mysqli_real_escape_string($conn, $_POST['rental']);
    $pay_method      = isset($_POST['pay_method']) ? $_POST['pay_method'] : 'razorpay';
    $is_cash         = ($pay_method === 'cash');

    // Booking purpose — merge "Other" freetext if needed
    $booking_purpose = mysqli_real_escape_string($conn,
        ($_POST['booking_purpose'] === 'Other' && !empty($_POST['booking_purpose_other']))
            ? 'Other: ' . $_POST['booking_purpose_other']
            : $_POST['booking_purpose']
    );

    $customer_name  = mysqli_real_escape_string($conn, $logged_user['name']);
    $customer_email = mysqli_real_escape_string($conn, $logged_user['email']);
    $customer_phone = mysqli_real_escape_string($conn, $logged_user['phone']);

    $start = strtotime($arrival);
    $end   = strtotime($departure);
    $days  = ($end - $start) / 86400;
    if ($days <= 0) $days = 1;
    $total = $days * $vehicle['price_per_day'];

    // ✅ FIX: Validate file uploads before processing
    $aadhaar = "";
    if (isset($_FILES['aadhaar']) && $_FILES['aadhaar']['error'] === 0) {
        $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];
        $ext = strtolower(pathinfo($_FILES['aadhaar']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed_ext) && $_FILES['aadhaar']['size'] <= 5 * 1024 * 1024) {
            $aadhaar_filename = uniqid('aadh_') . '.' . $ext; // ✅ FIX: use unique filename to prevent overwrites
            $aadhaar = "uploads/aadhaar/" . $aadhaar_filename;
            move_uploaded_file($_FILES['aadhaar']['tmp_name'], $aadhaar);
        }
    }

    $license = "";
    if ($rental === "Self Drive" && isset($_FILES['license']) && $_FILES['license']['error'] === 0) {
        $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];
        $ext = strtolower(pathinfo($_FILES['license']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed_ext) && $_FILES['license']['size'] <= 5 * 1024 * 1024) {
            $license_filename = uniqid('lic_') . '.' . $ext; // ✅ FIX: use unique filename
            $license = "uploads/license/" . $license_filename;
            move_uploaded_file($_FILES['license']['tmp_name'], $license);
        }
    }

    $pay_status = $is_cash ? 'cash_pending' : 'pending'; // ✅ FIX: removed duplicate assignment

    $sql = "INSERT INTO bookings (
                user_id, vehicle_id,
                pickup_location, drop_location,
                arrival_date, departure_date,
                pickup_time, booking_purpose,
                rental_option,
                aadhaar_file, driving_license_file,
                total_amount, status,
                customer_name, customer_email, customer_phone
            ) VALUES (
                '$user_id', '$id',
                '$pickup', '$drop',
                '$arrival', '$departure',
                '$pickup_time', '$booking_purpose',
                '$rental',
                '$aadhaar', '$license',
                '$total', '$pay_status',
                '$customer_name', '$customer_email', '$customer_phone'
            )";
    mysqli_query($conn, $sql);
    $booking_id = mysqli_insert_id($conn);

    if ($is_cash) {
        $show_cash     = true;
        $js_booking_id = $booking_id;
    } else {
        $amount_paise = (int)($total * 100);
        $rzp_payload  = json_encode([
            'amount'   => $amount_paise,
            'currency' => 'INR',
            'receipt'  => 'booking_' . $booking_id,
            'notes'    => ['vehicle' => $vehicle['vehicle_name'], 'customer' => $customer_name]
        ]);

        // ✅ FIX: Wrap Razorpay API call in proper error handling
        $ch = curl_init('https://api.razorpay.com/v1/orders');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $rzp_payload,
            CURLOPT_USERPWD        => RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true, // ✅ FIX: keep SSL verification ON for security
        ]);
        $rzp_response = curl_exec($ch);
        $curl_error   = curl_error($ch);
        $http_code    = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // ✅ FIX: Proper error detection — check curl error, HTTP code, AND response body
        if ($curl_error) {
            // Network / SSL / timeout issue
            $payment_error = "Could not reach Razorpay. Please try again. (cURL: $curl_error)";
            // Roll back booking — no point keeping a failed pending booking
            mysqli_query($conn, "DELETE FROM bookings WHERE id=$booking_id");
        } elseif ($http_code !== 200) {
            $rzp_error = json_decode($rzp_response, true);
            $err_desc  = $rzp_error['error']['description'] ?? 'Unknown error';
            $payment_error = "Payment gateway error ($http_code): $err_desc";
            mysqli_query($conn, "DELETE FROM bookings WHERE id=$booking_id");
        } else {
            $rzp_order = json_decode($rzp_response, true);

            if (!empty($rzp_order['id'])) {
                $rzp_oid = mysqli_real_escape_string($conn, $rzp_order['id']);
                mysqli_query($conn, "UPDATE bookings SET razorpay_order_id='$rzp_oid' WHERE id=$booking_id");
                $js_order_id   = $rzp_order['id'];
                $js_amount     = $amount_paise;
                $js_booking_id = $booking_id;
                $show_payment  = true;
            } else {
                // Razorpay returned 200 but no order id — unexpected
                $payment_error = "Unexpected response from payment gateway. Please try again.";
                mysqli_query($conn, "DELETE FROM bookings WHERE id=$booking_id");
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
<title>Book Vehicle &mdash; Here2ThereRentals</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,400;0,700;1,400;1,700&family=Epilogue:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<?php if ($show_payment): ?>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<?php endif; ?>
<style>
:root{--bg:#f5f4f0;--ink:#111318;--ink2:#2a2d38;--card:#fff;--border:#e3e2dc;--muted:#777e94;--gold:#c9920a;--gold-lt:#f5b429;--gold-bg:#fef8ec;--gold-brd:#f5d98a;--green:#0d8a4e;--green-bg:#e8f8f0;--red:#d63b3b;--navy:#0e1828;--r:12px;--r-sm:8px;--sh:0 1px 3px rgba(17,19,24,.06),0 4px 16px rgba(17,19,24,.05);--sh-lg:0 8px 40px rgba(17,19,24,.14)}
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
html{scroll-behavior:smooth}
body{font-family:'Epilogue',sans-serif;background:var(--bg);color:var(--ink);min-height:100vh;display:flex;flex-direction:column;-webkit-font-smoothing:antialiased}
::-webkit-scrollbar{width:5px}::-webkit-scrollbar-track{background:var(--bg)}::-webkit-scrollbar-thumb{background:var(--gold);border-radius:3px}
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
.hero{background:var(--navy);padding:44px 5% 0;position:relative;overflow:hidden}
.hero::before{content:'';position:absolute;top:-60px;right:-40px;width:420px;height:420px;border-radius:50%;background:radial-gradient(circle,rgba(201,146,10,.10) 0%,transparent 65%);pointer-events:none}
.crumb{display:flex;align-items:center;gap:6px;margin-bottom:14px;position:relative;z-index:1}
.crumb a,.crumb span{font-size:12px;color:rgba(255,255,255,.4);text-decoration:none;transition:color .15s}
.crumb a:hover{color:var(--gold-lt)}
.crumb .cur{color:var(--gold-lt);font-weight:600}
.hero h1{font-family:'Fraunces',serif;font-size:clamp(28px,4vw,50px);color:#fff;line-height:1.05;letter-spacing:-1.5px;margin-bottom:8px;position:relative;z-index:1}
.hero h1 em{font-style:italic;color:var(--gold-lt)}
.hero p{color:rgba(255,255,255,.45);font-size:14px;line-height:1.7;max-width:420px;padding-bottom:36px;position:relative;z-index:1}
.steps{display:flex;align-items:center;position:relative;z-index:1;padding-bottom:4px}
.step{display:flex;align-items:center;gap:8px;flex:1}
.step:last-child{flex:0 0 auto}
.step-dot{width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:800;flex-shrink:0;transition:all .3s}
.step-dot.active{background:var(--gold-lt);color:var(--navy);box-shadow:0 0 0 4px rgba(245,180,41,.2)}
.step-dot.idle{background:rgba(255,255,255,.07);color:rgba(255,255,255,.3);border:1.5px solid rgba(255,255,255,.12)}
.step-dot.done{background:var(--green);color:#fff}
.step-lbl{font-size:11.5px;font-weight:600;color:rgba(255,255,255,.35)}
.step-lbl.on{color:rgba(255,255,255,.9)}
.step-line{flex:1;height:1px;background:rgba(255,255,255,.08);margin:0 8px}
main{flex:1;padding:0 5% 80px}
.layout{display:grid;grid-template-columns:320px 1fr;gap:20px;margin-top:28px;position:relative;z-index:10;align-items:start}
.card{background:var(--card);border-radius:var(--r);box-shadow:var(--sh);border:1px solid var(--border);overflow:hidden}
.card-head{display:flex;align-items:center;gap:9px;padding:16px 20px;border-bottom:1px solid var(--border)}
.ch-ico{width:32px;height:32px;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:15px;flex-shrink:0}
.ch-ico.amber{background:#fff4d6}.ch-ico.blue{background:#eef3ff}
.ch-title{font-size:14px;font-weight:800;color:var(--ink);letter-spacing:-.2px}
.card-body{padding:18px 20px}
.v-img{width:100%;height:185px;object-fit:cover;border-radius:9px;margin-bottom:14px;display:block}
.v-tags{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px}
.tag{font-size:10px;font-weight:700;padding:3px 9px;border-radius:5px;text-transform:uppercase;letter-spacing:.6px}
.tag-type{background:var(--bg);color:var(--ink2);border:1px solid var(--border)}
.tag-avail{background:var(--green-bg);color:var(--green)}
.specs{border-top:1px solid var(--border)}
.sr{display:flex;justify-content:space-between;align-items:center;padding:9px 0;border-bottom:1px solid var(--border)}
.sr:last-child{border-bottom:none}
.sk{font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--muted)}
.sv{font-size:13px;font-weight:700;color:var(--ink)}
.rate-box{margin-top:14px;background:var(--navy);border-radius:9px;padding:14px 16px;display:flex;justify-content:space-between;align-items:center}
.rate-lbl{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:1.2px;color:rgba(255,255,255,.4)}
.rate-amt{font-family:'Fraunces',serif;font-size:26px;color:var(--gold-lt);line-height:1;display:flex;align-items:baseline;gap:3px}
.rate-sup{font-size:14px;font-family:'Epilogue',sans-serif;font-weight:700}
.rate-day{font-size:11px;color:rgba(255,255,255,.35);font-family:'Epilogue',sans-serif;font-weight:500;margin-left:2px}
.trust{margin-top:14px;display:flex;flex-direction:column;gap:7px}
.trust-item{display:flex;align-items:center;gap:8px;font-size:12px;color:var(--muted);font-weight:500}
.ti{color:var(--green);font-size:13px}
.sec-lbl{font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:2px;color:var(--muted);margin:0 0 13px;display:flex;align-items:center;gap:7px}
.sec-lbl::before{content:'';width:3px;height:12px;background:var(--gold);border-radius:2px;display:inline-block;flex-shrink:0}
.g2{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px}
.g3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;margin-bottom:12px}
.g1{display:grid;grid-template-columns:1fr;gap:12px;margin-bottom:12px}
.f{display:flex;flex-direction:column;gap:5px}
.f label{font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:1.2px;color:var(--muted)}
.f label .req{color:var(--red);margin-left:1px}
.f input,.f select{padding:10px 12px;border:1.5px solid var(--border);border-radius:var(--r-sm);font-family:'Epilogue',sans-serif;font-size:13.5px;font-weight:500;color:var(--ink);background:#fafafa;outline:none;width:100%;appearance:none;-webkit-appearance:none;transition:border-color .15s,box-shadow .15s,background .15s}
.f input::placeholder{color:#b0b8cc}
.f input:focus,.f select:focus{border-color:var(--gold);box-shadow:0 0 0 3px rgba(201,146,10,.12);background:#fff}
.f select{background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='11' height='7'%3E%3Cpath d='.5.5l5 5 5-5' stroke='%23777e94' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center;padding-right:32px;cursor:pointer}
.f input.auto-field{background:#f0f2f5;color:var(--ink2);cursor:not-allowed;border-color:#dde0e8;border-style:dashed;}
.user-info-banner{display:flex;align-items:center;gap:10px;background:var(--gold-bg);border:1px solid var(--gold-brd);border-radius:var(--r-sm);padding:10px 14px;margin-bottom:14px;font-size:12.5px;color:#7a5500;font-weight:600;line-height:1.5}
.user-info-banner .uib-ico{font-size:17px;flex-shrink:0}
.upload-zone{border:1.5px dashed #cfd4df;border-radius:var(--r-sm);background:#fafafa;padding:14px;text-align:center;cursor:pointer;position:relative;overflow:hidden;transition:border-color .15s,background .15s}
.upload-zone:hover{border-color:var(--gold);background:var(--gold-bg)}
.upload-zone.has-file{border-color:var(--green);border-style:solid;background:var(--green-bg)}
.upload-zone input[type="file"]{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%;border:none;background:none;padding:0}
.uz-ico{font-size:20px;display:block;margin-bottom:3px}
.uz-name{font-size:12.5px;font-weight:600;color:var(--ink)}
.uz-hint{font-size:10.5px;color:var(--muted);margin-top:2px}
.div{border:none;border-top:1px solid var(--border);margin:18px 0}
.estimate{display:flex;align-items:center;gap:9px;background:var(--gold-bg);border:1px solid var(--gold-brd);border-radius:var(--r-sm);padding:10px 14px;margin-bottom:16px;font-size:13px;font-weight:600;color:#7a5500;animation:slideUp .25s ease}
@keyframes slideUp{from{opacity:0;transform:translateY(5px)}to{opacity:1;transform:translateY(0)}}
.pay-box{background:var(--bg);border:1px solid var(--border);border-radius:var(--r-sm);padding:14px;margin-bottom:18px}
.pay-box-title{font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:1.5px;color:var(--muted);margin-bottom:10px}
.pay-methods{display:flex;gap:7px;flex-wrap:wrap}
.pm{display:flex;align-items:center;gap:6px;padding:7px 12px;border-radius:7px;border:1.5px solid var(--border);background:var(--card);font-size:12px;font-weight:700;color:var(--ink);cursor:pointer;transition:all .15s}
.pm:hover{border-color:var(--gold)}
.pm input{display:none}
.pm.sel{border-color:var(--gold);background:var(--gold-bg)}
.pay-note{font-size:11px;color:var(--muted);margin-top:10px;line-height:1.6}
.btn-book{width:100%;padding:14px;background:var(--navy);color:#fff;border:none;border-radius:var(--r-sm);font-family:'Epilogue',sans-serif;font-size:15px;font-weight:800;cursor:pointer;letter-spacing:.1px;display:flex;align-items:center;justify-content:center;gap:9px;transition:all .2s;box-shadow:0 4px 16px rgba(14,24,40,.20)}
.btn-book:hover{background:var(--ink2);transform:translateY(-2px);box-shadow:0 8px 28px rgba(14,24,40,.28)}
.btn-book:active{transform:translateY(0)}
.btn-book.loading{pointer-events:none;opacity:.7}
.btn-note{font-size:11px;color:var(--muted);text-align:center;margin-top:9px}
.btn-note a{color:var(--gold);text-decoration:none}
.cash-info{background:#f0fdf4;border:1.5px solid #a7e9c6;border-radius:var(--r-sm);padding:13px 15px;margin-bottom:16px;display:none}
.cash-info.show{display:block}
.cash-info-title{font-size:12px;font-weight:800;color:#0d8a4e;text-transform:uppercase;letter-spacing:1px;margin-bottom:6px;display:flex;align-items:center;gap:6px}
.cash-info ul{padding-left:18px;font-size:12.5px;color:#166534;line-height:1.9}
/* ✅ FIX: Error banner style */
.error-banner{background:#fff0f0;border:1.5px solid #f5c6c6;border-radius:var(--r-sm);padding:12px 15px;margin-bottom:16px;font-size:13px;font-weight:600;color:var(--red);display:flex;align-items:flex-start;gap:9px;line-height:1.5}
.overlay{display:none;position:fixed;inset:0;z-index:9999;background:rgba(14,24,40,.55);backdrop-filter:blur(6px);align-items:center;justify-content:center}
.overlay.on{display:flex}
.modal{background:var(--card);border-radius:16px;padding:36px 32px;max-width:360px;width:90%;text-align:center;box-shadow:var(--sh-lg);animation:pop .3s cubic-bezier(0.34,1.56,0.64,1)}
@keyframes pop{from{opacity:0;transform:scale(.82)}to{opacity:1;transform:scale(1)}}
.modal-ico{width:60px;height:60px;border-radius:50%;background:var(--green-bg);display:flex;align-items:center;justify-content:center;font-size:26px;margin:0 auto 16px}
.modal h2{font-family:'Fraunces',serif;font-size:24px;color:var(--ink);letter-spacing:-.5px;margin-bottom:7px}
.modal p{font-size:13.5px;color:var(--muted);line-height:1.65;margin-bottom:22px}
.btn-home{display:inline-block;background:var(--navy);color:#fff;padding:11px 26px;border-radius:8px;text-decoration:none;font-weight:700;font-size:13.5px;transition:background .15s}
.btn-home:hover{background:var(--ink2)}
footer{background:var(--navy);border-top:1px solid rgba(255,255,255,.06);padding:24px 5%;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px}
.f-brand{display:flex;align-items:center;gap:8px}
.f-badge{width:30px;height:30px;border-radius:6px;background:var(--gold-lt);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:11px;color:var(--navy)}
.f-name{font-weight:800;font-size:13.5px;color:#fff}
footer p{color:rgba(255,255,255,.35);font-size:12px}
.f-links{display:flex;gap:16px}
.f-links a{color:rgba(255,255,255,.35);font-size:12px;text-decoration:none;transition:color .15s}
.f-links a:hover{color:var(--gold-lt)}
@media(max-width:900px){.layout{grid-template-columns:1fr}main{padding:0 4% 70px}}
@media(max-width:600px){.g2,.g3{grid-template-columns:1fr}nav ul li:not(:last-child){display:none}.hero{padding:32px 4% 0}.steps{display:none}footer{flex-direction:column;align-items:center;text-align:center}}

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
  letter-spacing: -1px;
  user-select: none;
}

.logo-img img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  border-radius: 10px;
}
</style>
</head>
<body>

<nav>
  <a class="logo-area" href="index.php">
    <img src="assets/logo.png" alt="Here2ThereRentals" class="logo-img" style="background:transparent;">
    <div class="logo-name">Here2ThereRentals<small>Sivasagar</small></div>
  </a>
  <ul>
    <li><a href="index.php">Home</a></li>
    <li><a href="services.php">Services</a></li>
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
    <a href="services.php">Vehicles</a><span> &rsaquo; </span>
    <span class="cur">Book</span>
  </div>
  <h1>Book Your <em>Ride</em></h1>
  <p>Fill in your trip details, upload your documents, and pay securely to confirm your reservation.</p>
  <div class="steps">
    <div class="step"><div class="step-dot active" id="dot1">1</div><span class="step-lbl on" id="lbl1">Details</span></div>
    <div class="step-line"></div>
    <div class="step"><div class="step-dot idle" id="dot2">2</div><span class="step-lbl" id="lbl2">Documents</span></div>
    <div class="step-line"></div>
    <div class="step"><div class="step-dot idle" id="dot3">3</div><span class="step-lbl" id="lbl3">Payment</span></div>
  </div>
</div>

<main>
<div class="layout">

  <!-- Left: Vehicle Summary -->
  <div class="card">
    <div class="card-head">
      <div class="ch-ico amber">&#128663;</div>
      <div class="ch-title">Vehicle Summary</div>
    </div>
    <div class="card-body">
      <?php $imgSrc = !empty($vehicle['image']) ? htmlspecialchars(str_replace('\\','/',$vehicle['image'])) : 'https://images.unsplash.com/photo-1502877338535-766e1452684a?w=700&q=80'; ?>
      <img class="v-img" src="<?php echo $imgSrc; ?>" alt="<?php echo htmlspecialchars($vehicle['vehicle_name']); ?>">
      <div class="v-tags">
        <span class="tag tag-type"><?php echo htmlspecialchars($vehicle['vehicle_type']); ?></span>
        <span class="tag tag-avail"><?php echo htmlspecialchars($vehicle['availability_status']); ?></span>
      </div>
      <div class="specs">
        <div class="sr"><span class="sk">Vehicle</span><span class="sv"><?php echo htmlspecialchars($vehicle['vehicle_name']); ?></span></div>
        <div class="sr"><span class="sk">Type</span><span class="sv"><?php echo htmlspecialchars($vehicle['vehicle_type']); ?></span></div>
        <div class="sr"><span class="sk">Rental</span><span class="sv"><?php echo htmlspecialchars($vehicle['rental_type']); ?></span></div>
      </div>
      <div class="rate-box">
        <span class="rate-lbl">Daily Rate</span>
        <div class="rate-amt"><span class="rate-sup">&#8377;</span><?php echo number_format($vehicle['price_per_day']); ?><span class="rate-day">/day</span></div>
      </div>
      <div class="trust">
        <div class="trust-item"><span class="ti">&#10003;</span> Free cancellation within 24 hours</div>
        <div class="trust-item"><span class="ti">&#10003;</span> 256-bit encrypted payment via Razorpay</div>
        <div class="trust-item"><span class="ti">&#10003;</span> Instant booking confirmation</div>
      </div>
    </div>
  </div>

  <!-- Right: Booking Form -->
  <div class="card">
    <div class="card-head">
      <div class="ch-ico blue">&#128203;</div>
      <div class="ch-title">Booking Details</div>
    </div>
    <div class="card-body">

      <?php if (!empty($payment_error)): ?>
      <!-- ✅ FIX: Show error to user instead of silently failing -->
      <div class="error-banner">
        <span>&#9888;</span>
        <div>
          <strong>Payment gateway error.</strong><br>
          <?php echo htmlspecialchars($payment_error); ?><br>
          <small style="font-weight:400;color:#a02020">Please try again, or choose Cash on Pickup.</small>
        </div>
      </div>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data" id="bookForm">

        <!-- ── Your Information ── -->
        <p class="sec-lbl">Your Information</p>
        <div class="user-info-banner">
          <span class="uib-ico">&#128100;</span>
          Your account details are filled automatically from your profile and cannot be edited here.
        </div>

        <div class="g1">
          <div class="f">
            <label>Full Name</label>
            <input type="text" class="auto-field" value="<?php echo htmlspecialchars($logged_user['name']); ?>" readonly tabindex="-1">
          </div>
        </div>
        <div class="g2">
          <div class="f">
            <label>Email</label>
            <input type="text" class="auto-field" value="<?php echo htmlspecialchars($logged_user['email']); ?>" readonly tabindex="-1">
          </div>
          <div class="f">
            <label>Phone</label>
            <input type="text" class="auto-field" value="<?php echo htmlspecialchars($logged_user['phone']); ?>" readonly tabindex="-1">
          </div>
        </div>

        <hr class="div">

        <!-- ── Trip Details ── -->
        <p class="sec-lbl">Trip Details</p>
        <div class="g2">
          <div class="f">
            <label>Pickup Location <span class="req">*</span></label>
            <input type="text" name="pickup" placeholder="e.g. Sivasagar" required value="<?php echo isset($_POST['pickup']) ? htmlspecialchars($_POST['pickup']) : ''; ?>">
          </div>
          <div class="f">
            <label>Drop Location <span class="req">*</span></label>
            <input type="text" name="drop" placeholder="e.g. Jorhat Airport" required value="<?php echo isset($_POST['drop']) ? htmlspecialchars($_POST['drop']) : ''; ?>">
          </div>
        </div>

        <!-- Dates + Time in 3 columns -->
        <div class="g3">
          <div class="f">
            <label>Arrival Date <span class="req">*</span></label>
            <input type="date" name="arrival" id="arrDate" required value="<?php echo isset($_POST['arrival']) ? htmlspecialchars($_POST['arrival']) : ''; ?>">
          </div>
          <div class="f">
            <label>Departure Date <span class="req">*</span></label>
            <input type="date" name="departure" id="depDate" required value="<?php echo isset($_POST['departure']) ? htmlspecialchars($_POST['departure']) : ''; ?>">
          </div>
          <div class="f">
            <label>Pickup Time <span class="req">*</span></label>
            <input type="time" name="pickup_time" required value="<?php echo isset($_POST['pickup_time']) ? htmlspecialchars($_POST['pickup_time']) : ''; ?>">
          </div>
        </div>

        <!-- Rental Type + Booking Purpose in 2 columns -->
        <div class="g2">
          <div class="f">
            <label>Rental Type <span class="req">*</span></label>
            <select name="rental" id="rentalSel" required>
              <option value="">-- Select Rental Type --</option>
              <option value="Self Drive" <?php echo (isset($_POST['rental']) && $_POST['rental']==='Self Drive') ? 'selected' : ''; ?>>Self Drive</option>
              <?php if ($vehicle['vehicle_type'] !== 'Bike' && $vehicle['vehicle_type'] !== 'Scooter'): ?>
              <option value="With Driver" <?php echo (isset($_POST['rental']) && $_POST['rental']==='With Driver') ? 'selected' : ''; ?>>With Driver</option>
              <?php endif; ?>
            </select>
          </div>
          <div class="f">
            <label>Purpose of Booking <span class="req">*</span></label>
            <select name="booking_purpose" id="purposeSel" required>
              <option value="">-- Select Purpose --</option>
              <?php
              $purposes = ['Airport Transfer','Wedding','Outstation Trip','Local Sightseeing','Corporate / Office','Hospital / Medical','Railway Station Transfer','Other'];
              foreach ($purposes as $p):
                $sel = (isset($_POST['booking_purpose']) && $_POST['booking_purpose'] === $p) ? 'selected' : '';
              ?>
              <option value="<?php echo $p; ?>" <?php echo $sel; ?>><?php echo $p; ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- Other purpose free-text — shown only when "Other" is selected -->
        <div class="g1" id="otherPurposeWrap" style="display:none; margin-top:-4px;">
          <div class="f">
            <label>Please Specify <span class="req">*</span></label>
            <input type="text" name="booking_purpose_other" id="otherPurposeInput" placeholder="e.g. Birthday party, Family trip..." value="<?php echo isset($_POST['booking_purpose_other']) ? htmlspecialchars($_POST['booking_purpose_other']) : ''; ?>">
          </div>
        </div>

        <div class="estimate" id="estBox" style="display:none">
          &#128176; Estimated total: <strong id="estVal">--</strong>
        </div>

        <hr class="div">

        <!-- ── Documents ── -->
        <p class="sec-lbl">Documents</p>
        <div class="g2">
          <div class="f">
            <label>Aadhaar Card <span class="req">*</span></label>
            <div class="upload-zone" id="aadhaarZone">
              <input type="file" name="aadhaar" id="aadhaarFile" accept=".jpg,.jpeg,.png,.pdf" required>
              <span class="uz-ico">&#128219;</span>
              <div class="uz-name" id="aadhaarLbl">Upload Aadhaar</div>
              <div class="uz-hint">JPG &middot; PNG &middot; PDF &middot; max 5 MB</div>
            </div>
          </div>
          <div class="f" id="licWrap">
            <label>Driving Licence <span class="req">*</span></label>
            <div class="upload-zone" id="licZone">
              <input type="file" name="license" id="licFile" accept=".jpg,.jpeg,.png,.pdf">
              <span class="uz-ico">&#128196;</span>
              <div class="uz-name" id="licLbl">Upload Licence</div>
              <div class="uz-hint">JPG &middot; PNG &middot; PDF &middot; max 5 MB</div>
            </div>
          </div>
        </div>

        <hr class="div">

        <!-- ── Payment Method ── -->
        <p class="sec-lbl">Payment Method</p>
        <div class="pay-box">
          <div class="pay-box-title">Choose how to pay</div>
          <div class="pay-methods">
            <label class="pm sel" id="pm-online">
              <input type="radio" name="pay_method" value="razorpay" checked>
              &#128179; Cards / UPI / NetBanking
            </label>
            <label class="pm" id="pm-wallet">
              <input type="radio" name="pay_method" value="wallet">
              &#128241; Paytm / PhonePe
            </label>
            <label class="pm" id="pm-cash">
              <input type="radio" name="pay_method" value="cash">
              &#128181; Cash on Pickup
            </label>
          </div>

          <div class="cash-info" id="cashInfo">
            <div class="cash-info-title">&#9432; Cash Payment Instructions</div>
            <ul>
              <li>Pay the full amount in cash at our office before pickup</li>
              <li>Bring this booking confirmation &amp; your Aadhaar card</li>
              <li>Payment must be made at least 1 hour before pickup time</li>
              <li>Office: Sivasagar &mdash; open 8 AM to 8 PM</li>
            </ul>
          </div>

          <p class="pay-note" id="onlineNote">&#128274; Online payments processed securely by <strong>Razorpay</strong>. Your card details are never stored on our servers.</p>
          <p class="pay-note" id="cashNote" style="display:none">&#128204; Your booking will be reserved. Please pay cash at our office in Sivasagar before the pickup time to confirm.</p>
        </div>

        <button type="submit" name="book" class="btn-book" id="submitBtn">
          <span id="btnTxt">Pay &amp; Confirm Booking</span>
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="1" y="4" width="22" height="16" rx="2"/><path d="M1 10h22"/></svg>
        </button>
        <p class="btn-note">By booking you agree to our <a href="#">Terms &amp; Conditions</a></p>

      </form>
    </div>
  </div>

</div>
</main>

<footer>
  <div class="f-brand">
    <a class="logo-area" href="index.php">
      <img src="assets/logo.png" alt="Here2ThereRentals" class="logo-img" style="background:transparent;">
    </a>
    <div class="f-name">Here2ThereRentals</div>
  </div>
  <p>&copy; <?php echo date('Y'); ?> Here2ThereRentals &middot; Sivasagar</p>
  <div class="f-links"><a href="index.php">Home</a><a href="services.php">Services</a><a href="contact.php">Contact</a></div>
</footer>

<!-- Cash booking overlay -->
<div class="overlay" id="cashOverlay">
  <div class="modal">
    <div class="modal-ico" style="background:#fff8e6;border:2px solid #f5d98a">&#128181;</div>
    <h2>Booking <em style="font-style:italic;color:var(--gold)">Reserved!</em></h2>
    <p>Your booking <strong>#<?php echo $show_cash ? $js_booking_id : ''; ?></strong> is saved. Please visit our Sivasagar office and pay in cash before your pickup to confirm the ride.</p>
    <a class="btn-home" href="payment.php">View Booking Details</a>
  </div>
</div>

<script>
(function(){
  var PPD        = <?php echo (int)$vehicle['price_per_day']; ?>;
  var arrDate    = document.getElementById('arrDate');
  var depDate    = document.getElementById('depDate');
  var rentalSel  = document.getElementById('rentalSel');
  var purposeSel = document.getElementById('purposeSel');
  var otherWrap  = document.getElementById('otherPurposeWrap');
  var otherInput = document.getElementById('otherPurposeInput');
  var licWrap    = document.getElementById('licWrap');
  var licFile    = document.getElementById('licFile');
  var estBox     = document.getElementById('estBox');
  var estVal     = document.getElementById('estVal');
  var submitBtn  = document.getElementById('submitBtn');
  var btnTxt     = document.getElementById('btnTxt');
  var today      = new Date().toISOString().split('T')[0];
  arrDate.min    = today;
  depDate.min    = today;

  // ✅ FIX: Restore "Other" purpose field visibility on page reload after error
  if (purposeSel.value === 'Other') {
    otherWrap.style.display = 'block';
    otherInput.required = true;
  }

  // ✅ FIX: Restore rental field licence visibility on page reload after error
  if (rentalSel.value === 'With Driver') {
    licWrap.style.display = 'none';
    licFile.required = false;
  } else if (rentalSel.value === 'Self Drive') {
    licFile.required = true;
  }

  // ✅ FIX: Recalculate estimate on page load (values restored from POST)
  recalc();

  // Rental type — show/hide driving licence
  rentalSel.addEventListener('change', function(){
    licWrap.style.display = (this.value === 'With Driver') ? 'none' : 'block';
    licFile.required      = (this.value === 'Self Drive');
    advanceStep(1);
  });

  // Date change — recalculate estimate
  function recalc(){
    if (!arrDate.value || !depDate.value){ estBox.style.display = 'none'; return; }
    var d = Math.round((new Date(depDate.value) - new Date(arrDate.value)) / 86400000);
    if (d <= 0) d = 1;
    estVal.textContent = '\u20B9' + (d * PPD).toLocaleString('en-IN') + ' for ' + d + ' day' + (d > 1 ? 's' : '');
    estBox.style.display = 'flex';
  }
  arrDate.addEventListener('change', function(){ depDate.min = arrDate.value; recalc(); });
  depDate.addEventListener('change', recalc);

  // File upload labels
  function watchFile(inputId, lblId, zoneId){
    var inp  = document.getElementById(inputId);
    var lbl  = document.getElementById(lblId);
    var zone = document.getElementById(zoneId);
    inp.addEventListener('change', function(){
      if (this.files.length){ lbl.textContent = this.files[0].name; zone.classList.add('has-file'); }
      advanceStep(2);
    });
  }
  watchFile('aadhaarFile', 'aadhaarLbl', 'aadhaarZone');
  watchFile('licFile',     'licLbl',     'licZone');

  // Payment method toggle
  document.querySelectorAll('.pm').forEach(function(el){
    el.addEventListener('click', function(){
      document.querySelectorAll('.pm').forEach(function(e){ e.classList.remove('sel'); });
      el.classList.add('sel');
      var isCash = (el.id === 'pm-cash');
      document.getElementById('cashInfo').classList.toggle('show', isCash);
      document.getElementById('onlineNote').style.display = isCash ? 'none' : 'block';
      document.getElementById('cashNote').style.display   = isCash ? 'block' : 'none';
      btnTxt.textContent = isCash ? 'Reserve with Cash Payment' : 'Pay & Confirm Booking';
    });
  });

  // Purpose of booking — show free-text when "Other"
  purposeSel.addEventListener('change', function(){
    var isOther = (this.value === 'Other');
    otherWrap.style.display = isOther ? 'block' : 'none';
    otherInput.required     = isOther;
  });

  // Step indicator
  function advanceStep(n){
    [1, 2, 3].forEach(function(i){
      document.getElementById('dot' + i).className = 'step-dot ' + (i < n ? 'done' : i === n ? 'active' : 'idle');
      document.getElementById('lbl' + i).className = 'step-lbl' + (i === n ? ' on' : '');
    });
  }

  // Form submit loader
  document.getElementById('bookForm').addEventListener('submit', function(){
    submitBtn.classList.add('loading');
    btnTxt.textContent = 'Processing...';
    advanceStep(3);
  });
})();

<?php if ($show_cash): ?>
// Cash booking — show overlay then redirect to payment.php
window.addEventListener('load', function(){
  document.getElementById('cashOverlay').classList.add('on');
  setTimeout(function(){
    window.location.href = 'payment.php';
  }, 3000);
});
<?php endif; ?>

<?php if ($show_payment && !empty($js_order_id)): ?>
window.addEventListener('load', function(){
  // ✅ FIX: Guard — if Razorpay script failed to load, warn the user instead of crashing
  if (typeof Razorpay === 'undefined') {
    alert('Razorpay payment script failed to load. Please check your internet connection and try again.');
    return;
  }

  var rzp = new Razorpay({
    key:         '<?php echo RAZORPAY_KEY_ID; ?>',
    amount:      <?php echo $js_amount; ?>,
    currency:    'INR',
    name:        'Here2ThereRentals',
    description: 'Booking - <?php echo addslashes($vehicle['vehicle_name']); ?>',
    order_id:    '<?php echo $js_order_id; ?>',
    theme:       { color: '#c9920a' },
    prefill: {
      name:    '<?php echo addslashes($logged_user['name']); ?>',
      email:   '<?php echo addslashes($logged_user['email']); ?>',
      contact: '<?php echo addslashes($logged_user['phone']); ?>'
    },
    handler: function(resp){
      // ✅ FIX: Disable double-submit after successful payment
      document.getElementById('bookForm').style.pointerEvents = 'none';

      fetch('verify_payment.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({
          razorpay_order_id:   resp.razorpay_order_id,
          razorpay_payment_id: resp.razorpay_payment_id,
          razorpay_signature:  resp.razorpay_signature,
          booking_id:          <?php echo $js_booking_id; ?>
        })
      })
      .then(function(r){ return r.json(); })
      .then(function(data){
        window.location.href = 'payment.php';
      })
      .catch(function(){
        // If verify_payment.php throws any error, still redirect — payment went through on Razorpay
        window.location.href = 'payment.php';
      });
    },
    modal: {
      ondismiss: function(){
        // ✅ FIX: Re-enable form if user closes the payment modal without paying
        document.getElementById('submitBtn').classList.remove('loading');
        document.getElementById('btnTxt').textContent = 'Pay & Confirm Booking';
      }
    }
  });
  rzp.open();
  rzp.on('payment.failed', function(r){
    alert('Payment failed: ' + r.error.description + '\n\nYou can try again or choose Cash on Pickup.');
  });
});
<?php endif; ?>
</script>
</body>
</html>