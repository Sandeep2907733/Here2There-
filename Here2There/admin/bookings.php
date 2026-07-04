<?php

session_start();

if(!isset($_SESSION['admin_id']))
{
    header("location:login.php");
    exit();
}

include("../db.php");

// Update status
if(isset($_GET['status']))
{
    $id     = (int)$_GET['id'];
    $status = $_GET['status'];
    $allowed = ['Confirmed', 'Cancelled'];

    if(in_array($status, $allowed)) {
        $stmt = mysqli_prepare($conn, "UPDATE bookings SET status=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, "si", $status, $id);
        mysqli_stmt_execute($stmt);
    }

    header("location:bookings.php");
    exit();
}

// Fetch bookings with vehicle name
$query = "SELECT bookings.*, vehicles.vehicle_name
          FROM bookings
          JOIN vehicles ON bookings.vehicle_id = vehicles.id
          ORDER BY bookings.id DESC";

$result = mysqli_query($conn, $query);

// Count totals
$total = $confirmed = $pending = $cancelled = 0;
$rows  = [];
while($r = mysqli_fetch_assoc($result)) {
    $rows[] = $r;
    $total++;
    if($r['status'] === 'Confirmed')      $confirmed++;
    elseif($r['status'] === 'Pending')    $pending++;
    else                                  $cancelled++;
}

?><!DOCTYPE html>
<html lang="en">
<head>

<title>Manage Bookings</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">

<style>

*, *::before, *::after {
    margin: 0; padding: 0;
    box-sizing: border-box;
}

:root {
    --bg:        #0c0f1a;
    --surface:   #131729;
    --surface2:  #1a1f35;
    --border:    rgba(255,255,255,0.07);
    --accent:    #4f7cff;
    --accent2:   #7c4fff;
    --success:   #3ddc97;
    --danger:    #ff4f6a;
    --danger-bg: rgba(255,79,106,0.10);
    --warning:   #ffb347;
    --text:      #e8ecf7;
    --muted:     rgba(232,236,247,0.45);
    --mono:      'DM Mono', monospace;
    --sans:      'Syne', sans-serif;
}

body {
    background: var(--bg);
    color: var(--text);
    font-family: var(--sans);
    min-height: 100vh;
    overflow-x: hidden;
}

/* Ambient glow blobs */
body::before, body::after {
    content: '';
    position: fixed;
    border-radius: 50%;
    filter: blur(120px);
    pointer-events: none;
    z-index: 0;
}
body::before {
    width: 500px; height: 500px;
    background: rgba(79,124,255,0.10);
    top: -150px; left: -150px;
}
body::after {
    width: 400px; height: 400px;
    background: rgba(124,79,255,0.08);
    bottom: -100px; right: -100px;
}

/* Layout */
.wrapper {
    position: relative;
    z-index: 1;
    max-width: 1300px;
    margin: 0 auto;
    padding: 48px 24px 80px;
}

/* Header */
.page-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    margin-bottom: 28px;
    flex-wrap: wrap;
    gap: 16px;
}

.header-left {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.breadcrumb {
    font-family: var(--mono);
    font-size: 11px;
    letter-spacing: .12em;
    text-transform: uppercase;
    color: var(--muted);
}

h1 {
    font-size: clamp(26px, 4vw, 38px);
    font-weight: 800;
    letter-spacing: -.02em;
    line-height: 1;
    background: linear-gradient(135deg, #fff 30%, rgba(79,124,255,.8));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.badge-count {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(79,124,255,0.12);
    border: 1px solid rgba(79,124,255,0.25);
    color: var(--accent);
    font-family: var(--mono);
    font-size: 12px;
    padding: 5px 12px;
    border-radius: 999px;
}

.badge-count span {
    width: 7px; height: 7px;
    background: var(--accent);
    border-radius: 50%;
    animation: pulse 2s ease-in-out infinite;
}

@keyframes pulse {
    0%, 100% { opacity: 1; transform: scale(1); }
    50%       { opacity: .5; transform: scale(.8); }
}

/* Stat row */
.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 12px;
    margin-bottom: 24px;
}

.stat-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 18px 20px;
    animation: slideUp .4s cubic-bezier(.22,1,.36,1) both;
}
.stat-card:nth-child(1) { animation-delay: .05s; }
.stat-card:nth-child(2) { animation-delay: .10s; }
.stat-card:nth-child(3) { animation-delay: .15s; }
.stat-card:nth-child(4) { animation-delay: .20s; }

.stat-label {
    font-family: var(--mono);
    font-size: 10px;
    letter-spacing: .12em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 8px;
}

.stat-value {
    font-size: 28px;
    font-weight: 800;
    line-height: 1;
    color: var(--text);
}
.stat-card.is-pending  .stat-value { color: var(--warning); }
.stat-card.is-confirmed .stat-value { color: var(--success); }
.stat-card.is-cancelled .stat-value { color: var(--danger); }

/* Table card */
.card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 20px;
    overflow: hidden;
    box-shadow:
        0 0 0 1px rgba(255,255,255,0.03),
        0 24px 60px rgba(0,0,0,0.5);
    animation: slideUp .45s .22s cubic-bezier(.22,1,.36,1) both;
}

@keyframes slideUp {
    from { opacity: 0; transform: translateY(24px); }
    to   { opacity: 1; transform: translateY(0); }
}

.table-scroll { overflow-x: auto; }

table {
    width: 100%;
    border-collapse: collapse;
}

thead tr {
    background: var(--surface2);
    border-bottom: 1px solid var(--border);
}

th {
    padding: 14px 18px;
    text-align: left;
    font-size: 10px;
    font-family: var(--mono);
    letter-spacing: .12em;
    text-transform: uppercase;
    color: var(--muted);
    white-space: nowrap;
    font-weight: 500;
}
th:last-child { text-align: center; }

tbody tr {
    border-bottom: 1px solid var(--border);
    transition: background .15s ease;
}
tbody tr:last-child { border-bottom: none; }
tbody tr:hover { background: rgba(255,255,255,0.03); }

td {
    padding: 15px 18px;
    font-size: 13.5px;
    vertical-align: middle;
    white-space: nowrap;
}

/* ID chip */
.id-chip {
    font-family: var(--mono);
    font-size: 12px;
    color: var(--muted);
    background: rgba(255,255,255,0.05);
    border: 1px solid var(--border);
    padding: 3px 9px;
    border-radius: 6px;
}

/* Vehicle cell */
.vehicle-cell {
    display: flex;
    align-items: center;
    gap: 10px;
}
.vehicle-icon {
    width: 34px; height: 34px;
    border-radius: 9px;
    background: rgba(79,124,255,0.12);
    border: 1px solid rgba(79,124,255,0.20);
    display: flex; align-items: center; justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
}
.vehicle-name {
    font-weight: 600;
    color: var(--text);
    font-size: 13.5px;
}

/* Route */
.location-pair { display: flex; flex-direction: column; gap: 3px; }
.loc-row {
    display: flex;
    align-items: center;
    gap: 6px;
    font-family: var(--mono);
    font-size: 11.5px;
}
.loc-row.from { color: var(--text); }
.loc-row.to   { color: var(--muted); }
.loc-dot {
    width: 6px; height: 6px;
    border-radius: 50%;
    flex-shrink: 0;
}
.loc-row.from .loc-dot { background: var(--accent); }
.loc-row.to   .loc-dot { background: rgba(255,255,255,0.20); }

/* Dates */
.date-range { display: flex; flex-direction: column; gap: 3px; }
.date-row {
    font-family: var(--mono);
    font-size: 11.5px;
}
.date-row .lbl { color: var(--muted); margin-right: 4px; }
.date-row .val { color: var(--text); }

/* Rental badge */
.rental-badge {
    display: inline-block;
    font-family: var(--mono);
    font-size: 10px;
    letter-spacing: .08em;
    text-transform: uppercase;
    padding: 3px 9px;
    border-radius: 99px;
    background: rgba(79,124,255,0.10);
    color: var(--accent);
    border: 1px solid rgba(79,124,255,0.22);
}

/* Amount */
.amount {
    font-family: var(--mono);
    font-size: 14px;
    font-weight: 500;
    color: var(--text);
}

/* Status badges */
.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-family: var(--mono);
    font-size: 11px;
    padding: 4px 11px;
    border-radius: 99px;
    letter-spacing: .06em;
}
.status-badge::before {
    content: '';
    width: 6px; height: 6px;
    border-radius: 50%;
    flex-shrink: 0;
}
.badge-pending {
    background: rgba(255,179,71,0.10);
    color: var(--warning);
    border: 1px solid rgba(255,179,71,0.22);
}
.badge-pending::before { background: var(--warning); }

.badge-confirmed {
    background: rgba(61,220,151,0.10);
    color: var(--success);
    border: 1px solid rgba(61,220,151,0.22);
}
.badge-confirmed::before { background: var(--success); }

.badge-cancelled {
    background: var(--danger-bg);
    color: var(--danger);
    border: 1px solid rgba(255,79,106,0.22);
}
.badge-cancelled::before { background: var(--danger); }

/* Action buttons */
td.action-col { text-align: center; }
.actions { display: inline-flex; gap: 8px; align-items: center; }

.btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 7px 13px;
    border-radius: 8px;
    font-family: var(--sans);
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    letter-spacing: .02em;
    border: 1px solid transparent;
    transition: opacity .15s, transform .1s;
}
.btn:hover  { opacity: .82; transform: translateY(-1px); }
.btn:active { transform: translateY(0); }

.btn svg { width: 12px; height: 12px; flex-shrink: 0; }

.btn-confirm {
    background: rgba(61,220,151,0.10);
    color: var(--success);
    border-color: rgba(61,220,151,0.22);
}
.btn-cancel {
    background: var(--danger-bg);
    color: var(--danger);
    border-color: rgba(255,79,106,0.22);
}

/* Empty */
.empty-row td {
    padding: 64px 20px;
    text-align: center;
    color: var(--muted);
    font-size: 14px;
}

/* Footer */
.card-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 24px;
    background: var(--surface2);
    border-top: 1px solid var(--border);
    font-family: var(--mono);
    font-size: 11px;
    color: var(--muted);
    gap: 12px;
    flex-wrap: wrap;
}

.status-dot {
    width: 7px; height: 7px;
    background: var(--success);
    border-radius: 50%;
    display: inline-block;
    margin-right: 6px;
}

@media (max-width: 640px) {
    th, td { padding: 12px 12px; }
}

</style>
</head>
<body>

<div class="wrapper">

    <!-- Header -->
    <div class="page-header">
        <div class="header-left">
            <div class="breadcrumb">Admin &rsaquo; Bookings</div>
            <h1>Manage Bookings</h1>
        </div>
        <div class="badge-count">
            <span></span>
            <?php echo $total; ?> total
        </div>
    </div>

    <!-- Stat cards -->
    <div class="stats">
        <div class="stat-card">
            <div class="stat-label">All Bookings</div>
            <div class="stat-value"><?php echo $total; ?></div>
        </div>
        <div class="stat-card is-pending">
            <div class="stat-label">Pending</div>
            <div class="stat-value"><?php echo $pending; ?></div>
        </div>
        <div class="stat-card is-confirmed">
            <div class="stat-label">Confirmed</div>
            <div class="stat-value"><?php echo $confirmed; ?></div>
        </div>
        <div class="stat-card is-cancelled">
            <div class="stat-label">Cancelled</div>
            <div class="stat-value"><?php echo $cancelled; ?></div>
        </div>
    </div>

    <!-- Table card -->
    <div class="card">
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Vehicle</th>
                        <th>Route</th>
                        <th>Dates</th>
                        <th>Rental</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>

                <?php if(empty($rows)): ?>
                <tr class="empty-row"><td colspan="8">No bookings found.</td></tr>
                <?php endif; ?>

                <?php foreach($rows as $row):

                    $statusClass = match($row['status']) {
                        'Confirmed' => 'badge-confirmed',
                        'Cancelled' => 'badge-cancelled',
                        default     => 'badge-pending',
                    };

                    $arrFmt = date('d M Y', strtotime($row['arrival_date']));
                    $depFmt = date('d M Y', strtotime($row['departure_date']));

                ?>
                <tr>

                    <td><span class="id-chip"><?php echo $row['id']; ?></span></td>

                    <td>
                        <div class="vehicle-cell">
                            <div class="vehicle-icon">🚗</div>
                            <span class="vehicle-name"><?php echo htmlspecialchars($row['vehicle_name']); ?></span>
                        </div>
                    </td>

                    <td>
                        <div class="location-pair">
                            <div class="loc-row from">
                                <span class="loc-dot"></span>
                                <?php echo htmlspecialchars($row['pickup_location']); ?>
                            </div>
                            <div class="loc-row to">
                                <span class="loc-dot"></span>
                                <?php echo htmlspecialchars($row['drop_location']); ?>
                            </div>
                        </div>
                    </td>

                    <td>
                        <div class="date-range">
                            <div class="date-row"><span class="lbl">ARR</span><span class="val"><?php echo $arrFmt; ?></span></div>
                            <div class="date-row"><span class="lbl">DEP</span><span class="val"><?php echo $depFmt; ?></span></div>
                        </div>
                    </td>

                    <td><span class="rental-badge"><?php echo htmlspecialchars($row['rental_option']); ?></span></td>

                    <td><span class="amount">₹<?php echo number_format($row['total_amount'], 2); ?></span></td>

                    <td>
                        <span class="status-badge <?php echo $statusClass; ?>">
                            <?php echo htmlspecialchars($row['status']); ?>
                        </span>
                    </td>

                    <td class="action-col">
                        <div class="actions">
                            <a class="btn btn-confirm"
                               href="bookings.php?id=<?php echo $row['id']; ?>&status=Confirmed"
                               onclick="return confirm('Confirm this booking?')">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                                Confirm
                            </a>
                            <a class="btn btn-cancel"
                               href="bookings.php?id=<?php echo $row['id']; ?>&status=Cancelled"
                               onclick="return confirm('Cancel this booking?')">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                                </svg>
                                Cancel
                            </a>
                        </div>
                    </td>

                </tr>
                <?php endforeach; ?>

                </tbody>
            </table>
        </div>

        <div class="card-footer">
            <div><span class="status-dot"></span>Database connected</div>
            <div>Last refreshed: <?php echo date('H:i:s'); ?></div>
        </div>
    </div>

</div>

</body>
</html>