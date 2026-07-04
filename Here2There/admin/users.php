<?php

session_start();

include("../db.php");

if(!isset($_SESSION['admin_id']))
{
header("location:login.php");
exit();
}


// Delete user

if(isset($_GET['delete']))
{

$id=$_GET['delete'];

$query="DELETE FROM users
WHERE id='$id'";

mysqli_query($conn,$query);

header("location:users.php");

}


// Fetch users

$query="SELECT * FROM users
ORDER BY id DESC";

$result=mysqli_query(
$conn,
$query
);

?>

<!DOCTYPE html>
<html lang="en">
<head>

<title>Manage Users</title>

<meta name="viewport" content="width=device-width,initial-scale=1">

<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">

<style>

    *, *::before, *::after {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    :root {
        --bg:        #0c0f1a;
        --surface:   #131729;
        --surface2:  #1a1f35;
        --border:    rgba(255,255,255,0.07);
        --accent:    #4f7cff;
        --accent2:   #7c4fff;
        --danger:    #ff4f6a;
        --danger-bg: rgba(255,79,106,0.10);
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

    /* ── Layout ── */
    .wrapper {
        position: relative;
        z-index: 1;
        max-width: 1200px;
        margin: 0 auto;
        padding: 48px 24px 80px;
    }

    /* ── Header ── */
    .page-header {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        margin-bottom: 36px;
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
        50% { opacity: .5; transform: scale(.8); }
    }

    /* ── Table card ── */
    .card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 20px;
        overflow: hidden;
        box-shadow:
            0 0 0 1px rgba(255,255,255,0.03),
            0 24px 60px rgba(0,0,0,0.5);
        animation: slideUp .45s cubic-bezier(.22,1,.36,1) both;
    }

    @keyframes slideUp {
        from { opacity: 0; transform: translateY(24px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    .table-scroll {
        overflow-x: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    /* ── Head ── */
    thead tr {
        background: var(--surface2);
        border-bottom: 1px solid var(--border);
    }

    th {
        padding: 14px 20px;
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

    /* ── Body ── */
    tbody tr {
        border-bottom: 1px solid var(--border);
        transition: background .15s ease;
    }

    tbody tr:last-child { border-bottom: none; }

    tbody tr:hover {
        background: rgba(255,255,255,0.03);
    }

    td {
        padding: 16px 20px;
        font-size: 14px;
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

    /* Avatar + name */
    .user-cell {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .avatar {
        width: 36px; height: 36px;
        border-radius: 10px;
        background: linear-gradient(135deg, var(--accent), var(--accent2));
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        font-weight: 700;
        color: #fff;
        flex-shrink: 0;
        letter-spacing: -.01em;
    }

    .user-name {
        font-weight: 600;
        font-size: 14px;
        color: var(--text);
    }

    /* Email */
    .email-cell {
        font-family: var(--mono);
        font-size: 12px;
        color: var(--muted);
    }

    /* Phone */
    .phone-cell {
        font-family: var(--mono);
        font-size: 13px;
        color: var(--text);
    }

    /* Date */
    .date-cell {
        font-family: var(--mono);
        font-size: 12px;
        color: var(--muted);
    }

    /* Action column */
    td:last-child { text-align: center; }

    /* Delete button */
    .btn-delete {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: var(--danger-bg);
        color: var(--danger);
        border: 1px solid rgba(255,79,106,0.22);
        padding: 7px 14px;
        border-radius: 8px;
        font-family: var(--sans);
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        letter-spacing: .02em;
        transition:
            background .15s ease,
            border-color .15s ease,
            transform .1s ease;
    }

    .btn-delete:hover {
        background: rgba(255,79,106,0.20);
        border-color: rgba(255,79,106,0.45);
        transform: translateY(-1px);
    }

    .btn-delete:active {
        transform: translateY(0);
    }

    .btn-delete svg {
        width: 13px; height: 13px;
        flex-shrink: 0;
    }

    /* ── Empty state ── */
    .empty-row td {
        padding: 64px 20px;
        text-align: center;
        color: var(--muted);
        font-size: 14px;
    }

    /* ── Footer bar ── */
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
        background: #3ddc97;
        border-radius: 50%;
        display: inline-block;
        margin-right: 6px;
    }

    /* ── Responsive ── */
    @media (max-width: 640px) {
        th, td { padding: 12px 14px; }
    }

</style>

</head>
<body>

<div class="wrapper">

    <!-- Header -->
    <div class="page-header">
        <div class="header-left">
            <div class="breadcrumb">Admin &rsaquo; Users</div>
            <h1>Manage Users</h1>
        </div>
        <div class="badge-count">
            <span></span>
            <?php
                $count_q = mysqli_query($conn, "SELECT COUNT(*) as total FROM users");
                $count_r = mysqli_fetch_assoc($count_q);
                echo $count_r['total'];
            ?> registered
        </div>
    </div>

    <!-- Card -->
    <div class="card">
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>User</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Joined</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>

                <?php

                $has_rows = false;

                while($row = mysqli_fetch_assoc($result)):
                    $has_rows = true;
                    $initials = strtoupper(substr($row['name'], 0, 1));
                    if(strpos($row['name'], ' ') !== false) {
                        $parts = explode(' ', $row['name']);
                        $initials = strtoupper(substr($parts[0],0,1) . substr($parts[1],0,1));
                    }
                    $date = date('M j, Y', strtotime($row['created_at']));

                ?>

                <tr>
                    <td><span class="id-chip"><?php echo $row['id']; ?></span></td>

                    <td>
                        <div class="user-cell">
                            <div class="avatar"><?php echo htmlspecialchars($initials); ?></div>
                            <span class="user-name"><?php echo htmlspecialchars($row['name']); ?></span>
                        </div>
                    </td>

                    <td><span class="email-cell"><?php echo htmlspecialchars($row['email']); ?></span></td>

                    <td><span class="phone-cell"><?php echo htmlspecialchars($row['phone']); ?></span></td>

                    <td><span class="date-cell"><?php echo $date; ?></span></td>

                    <td>
                        <a class="btn-delete"
                           href="users.php?delete=<?php echo $row['id']; ?>"
                           onclick="return confirm('Delete <?php echo htmlspecialchars($row['name']); ?>? This cannot be undone.')">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/>
                            </svg>
                            Delete
                        </a>
                    </td>
                </tr>

                <?php endwhile; ?>

                <?php if(!$has_rows): ?>
                <tr class="empty-row">
                    <td colspan="6">No users found.</td>
                </tr>
                <?php endif; ?>

                </tbody>
            </table>
        </div>

        <!-- Footer -->
        <div class="card-footer">
            <div><span class="status-dot"></span>Database connected</div>
            <div>Last refreshed: <?php echo date('H:i:s'); ?></div>
        </div>
    </div>

</div>

</body>
</html>