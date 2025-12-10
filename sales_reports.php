<?php
session_start();
include 'db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

$filter = $_GET['filter'] ?? 'month';
$start = $_GET['start'] ?? '';
$end = $_GET['end'] ?? '';

$where = "1=1";
if ($start && $end) {
    $where = "o.created_at BETWEEN '".$conn->real_escape_string($start)."' AND '".$conn->real_escape_string($end)."'";
} else {
    if ($filter === 'day') {
        $where = "DATE(o.created_at) = CURDATE()";
    } elseif ($filter === 'week') {
        $where = "YEARWEEK(o.created_at, 1) = YEARWEEK(CURDATE(), 1)";
    } else {
        $where = "MONTH(o.created_at) = MONTH(CURDATE()) AND YEAR(o.created_at)=YEAR(CURDATE())";
    }
}

// total amount
$q = $conn->query("SELECT COUNT(*) AS count, IFNULL(SUM(o.total_amount),0) AS total FROM orders o WHERE $where");
$summary = $q->fetch_assoc();

// breakdown by day (last 30 days or filtered period)
$breakdown = $conn->query("SELECT DATE(o.created_at) AS date, COUNT(*) AS orders_count, SUM(o.total_amount) AS total FROM orders o WHERE $where GROUP BY DATE(o.created_at) ORDER BY DATE(o.created_at) DESC LIMIT 100");
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Sales & Reports</title><style>body{font-family:Arial;padding:18px}</style></head>
<body>
  <h2>Sales & Reports</h2>
  <p><a href="admin_dashboard.php">← Back</a></p>

  <form method="get">
    <label>
      Preset:
      <select name="filter">
        <option value="day" <?= $filter=='day'?'selected':'' ?>>Today</option>
        <option value="week" <?= $filter=='week'?'selected':'' ?>>This Week</option>
        <option value="month" <?= $filter=='month'?'selected':'' ?>>This Month</option>
      </select>
    </label>
    &nbsp; Or custom:
    <label>Start: <input type="date" name="start" value="<?= htmlspecialchars($start) ?>"></label>
    <label>End: <input type="date" name="end" value="<?= htmlspecialchars($end) ?>"></label>
    <button type="submit">Apply</button>
  </form>

  <h3>Summary</h3>
  <p>Total Orders: <?= $summary['count'] ?> — Total Amount: <?= number_format($summary['total'],2) ?></p>

  <h3>Breakdown</h3>
  <table border="1" cellpadding="6">
    <thead><tr><th>Date</th><th>Orders</th><th>Total</th></tr></thead>
    <tbody>
      <?php while($b = $breakdown->fetch_assoc()): ?>
        <tr>
          <td><?= $b['date'] ?></td>
          <td><?= $b['orders_count'] ?></td>
          <td><?= number_format($b['total'],2) ?></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>

</body>
</html>
