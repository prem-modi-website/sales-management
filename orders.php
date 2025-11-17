<?php
// -------------------- SESSION CHECK --------------------
session_start();
if (!isset($_SESSION['email']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// -------------------- DB CONNECTION --------------------
include "db.php";

// -------------------- GET FILTERS AND SORT --------------------
$filters = [];
$whereClauses = [];

$region        = isset($_GET['region']) ? $_GET['region'] : '';
$country       = isset($_GET['country']) ? $_GET['country'] : '';
$sales_channel = isset($_GET['sales_channel']) ? $_GET['sales_channel'] : '';
$item_type     = isset($_GET['item_type']) ? $_GET['item_type'] : '';
$start_date    = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date      = isset($_GET['end_date']) ? $_GET['end_date'] : '';

$sort_by       = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'order_id';
$sort_order    = isset($_GET['sort_order']) ? $_GET['sort_order'] : 'DESC';

$allowed_sort = ['order_date', 'total_revenue', 'total_profit'];
if (!in_array($sort_by, $allowed_sort)) $sort_by = 'order_id';
$sort_order = strtoupper($sort_order) === 'ASC' ? 'ASC' : 'DESC';

// -------------------- SERVER-SIDE DATE VALIDATION --------------------
if ($start_date && $end_date) {
    if (strtotime($end_date) < strtotime($start_date)) {
        die("<script>alert('End date must be greater than or equal to Start date.'); window.history.back();</script>");
    }
}

// -------------------- BUILD WHERE CLAUSE --------------------
if ($region) $whereClauses[] = "region = '" . $conn->real_escape_string($region) . "'";
if ($country) $whereClauses[] = "country = '" . $conn->real_escape_string($country) . "'";
if ($sales_channel) $whereClauses[] = "sales_channel = '" . $conn->real_escape_string($sales_channel) . "'";
if ($item_type) $whereClauses[] = "item_type = '" . $conn->real_escape_string($item_type) . "'";
if ($start_date) $whereClauses[] = "order_date >= '" . $conn->real_escape_string($start_date) . "'";
if ($end_date) $whereClauses[] = "order_date <= '" . $conn->real_escape_string($end_date) . "'";

$whereSQL = '';
if (count($whereClauses) > 0) {
    $whereSQL = "WHERE " . implode(' AND ', $whereClauses);
}

// -------------------- CSV EXPORT --------------------
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="sales_orders.csv"');
    $output = fopen('php://output', 'w');

    // CSV Header
    fputcsv($output, ['OrderID', 'Region', 'Country', 'Item Type', 'Sales Channel', 'Priority', 'Order Date', 'Ship Date', 'Units Sold', 'Unit Price', 'Unit Cost', 'Total Revenue', 'Total Cost', 'Total Profit']);

    $query = "SELECT order_id, region, country, item_type, sales_channel, order_priority,
                     order_date, ship_date, units_sold, unit_price, unit_cost,
                     total_revenue, total_cost, total_profit
              FROM sales
              $whereSQL
              ORDER BY $sort_by $sort_order";
    $result = $conn->query($query);

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            fputcsv($output, [
                $row['order_id'],
                $row['region'],
                $row['country'],
                $row['item_type'],
                $row['sales_channel'],
                $row['order_priority'],
                date('d M Y', strtotime($row['order_date'])),
                date('d M Y', strtotime($row['ship_date'])),
                $row['units_sold'],
                $row['unit_price'],
                $row['unit_cost'],
                $row['total_revenue'],
                $row['total_cost'],
                $row['total_profit']
            ]);
        }
    }
    fclose($output);
    exit();
}

// -------------------- PAGINATION --------------------
$limit = 10; // rows per page
$page  = isset($_GET['page']) && is_numeric($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// -------------------- FETCH DATA --------------------
$main_result = [];
$error_message = '';

try {
    $count_sql = "SELECT COUNT(*) AS total FROM sales $whereSQL";
    $count_result = $conn->query($count_sql);
    if (!$count_result) throw new Exception("Count Query Failed: " . $conn->error);
    $total_rows = $count_result->fetch_assoc()['total'];
    $total_pages = ($total_rows > 0) ? ceil($total_rows / $limit) : 1;

    $query = "SELECT order_id, region, country, item_type, sales_channel, order_priority,
                     order_date, ship_date, units_sold, unit_price, unit_cost,
                     total_revenue, total_cost, total_profit
              FROM sales
              $whereSQL
              ORDER BY $sort_by $sort_order
              LIMIT $limit OFFSET $offset";

    $result = $conn->query($query);
    if (!$result) throw new Exception("Data Query Failed: " . $conn->error);

    $main_result = ($result->num_rows > 0) ? $result->fetch_all(MYSQLI_ASSOC) : [];

} catch (Exception $e) {
    $error_message = $e->getMessage();
    $main_result = [];
}

// -------------------- FETCH DISTINCT VALUES FOR FILTERS --------------------
$regions = $conn->query("SELECT DISTINCT region FROM sales")->fetch_all(MYSQLI_ASSOC);
$countries = $conn->query("SELECT DISTINCT country FROM sales")->fetch_all(MYSQLI_ASSOC);
$sales_channels = $conn->query("SELECT DISTINCT sales_channel FROM sales")->fetch_all(MYSQLI_ASSOC);
$item_types = $conn->query("SELECT DISTINCT item_type FROM sales")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
<title>Sales Orders</title>
<?php  include('css.php'); ?>
</head>
<body>
<div class="container-scroller">
<?php include('sidebar.php'); ?>
<div class="container-fluid page-body-wrapper">
<?php include('navigationbar.php'); ?>

<div class="main-panel">
<div class="content-wrapper">

<div class="page-header">
<h3 class="page-title"> Sales Orders List </h3>
</div>

<div class="row">
<div class="col-lg-12 grid-margin stretch-card">
<div class="card">
<div class="card-body">

<h4 class="card-title">All Orders</h4>

<!-- FILTER FORM -->
<form method="get" class="form-inline mb-3" id="filterForm">
    <select name="region" class="form-control mr-2">
        <option value="">All Regions</option>
        <?php foreach($regions as $r): ?>
            <option value="<?= $r['region'] ?>" <?= ($region==$r['region'])?'selected':'' ?>><?= $r['region'] ?></option>
        <?php endforeach; ?>
    </select>

    <select name="country" class="form-control mr-2">
        <option value="">All Countries</option>
        <?php foreach($countries as $c): ?>
            <option value="<?= $c['country'] ?>" <?= ($country==$c['country'])?'selected':'' ?>><?= $c['country'] ?></option>
        <?php endforeach; ?>
    </select>

    <select name="sales_channel" class="form-control mr-2">
        <option value="">All Channels</option>
        <?php foreach($sales_channels as $s): ?>
            <option value="<?= $s['sales_channel'] ?>" <?= ($sales_channel==$s['sales_channel'])?'selected':'' ?>><?= $s['sales_channel'] ?></option>
        <?php endforeach; ?>
    </select>

    <select name="item_type" class="form-control mr-2">
        <option value="">All Item Types</option>
        <?php foreach($item_types as $i): ?>
            <option value="<?= $i['item_type'] ?>" <?= ($item_type==$i['item_type'])?'selected':'' ?>><?= $i['item_type'] ?></option>
        <?php endforeach; ?>
    </select>

    <input type="date" name="start_date" class="form-control mr-2" value="<?= $start_date ?>">
    <input type="date" name="end_date" class="form-control mr-2" value="<?= $end_date ?>">

    <select name="sort_by" class="form-control mr-2">
        <option value="order_date" <?= ($sort_by=='order_date')?'selected':'' ?>>Order Date</option>
        <option value="total_revenue" <?= ($sort_by=='total_revenue')?'selected':'' ?>>Revenue</option>
        <option value="total_profit" <?= ($sort_by=='total_profit')?'selected':'' ?>>Profit</option>
    </select>

    <select name="sort_order" class="form-control mr-2">
        <option value="ASC" <?= ($sort_order=='ASC')?'selected':'' ?>>Ascending</option>
        <option value="DESC" <?= ($sort_order=='DESC')?'selected':'' ?>>Descending</option>
    </select>

    <button type="submit" class="btn btn-primary">Filter</button>
</form>

<!-- TOTAL RECORDS -->
<p><strong>Total Records: <?= $total_rows ?></strong></p>

<!-- EXPORT BUTTON -->
<a href="<?= $_SERVER['PHP_SELF'] . '?' . http_build_query($_GET) ?>&export=csv" class="btn btn-success mb-3">Export CSV</a>

<div class="table-responsive">
<table class="table table-bordered table-hover">
<thead>
<tr>
<th>#</th>
<th>Order ID</th>
<th>Region</th>
<th>Country</th>
<th>Item Type</th>
<th>Sales Channel</th>
<th>Priority</th>
<th>Order Date</th>
<th>Ship Date</th>
<th>Units Sold</th>
<th>Unit Price</th>
<th>Unit Cost</th>
<th>Total Revenue</th>
<th>Total Cost</th>
<th>Total Profit</th>
</tr>
</thead>
<tbody>
<?php
if ($error_message != '') {
    echo "<tr><td colspan='15' class='text-danger text-center'>Error: {$error_message}</td></tr>";
} elseif (count($main_result) === 0) {
    echo "<tr><td colspan='15' class='text-center text-warning'>No orders found.</td></tr>";
} else {
    $row_no = $offset + 1;
    foreach ($main_result as $row) {
        echo "<tr>
            <td>{$row_no}</td>
            <td>{$row['order_id']}</td>
            <td>{$row['region']}</td>
            <td>{$row['country']}</td>
            <td>{$row['item_type']}</td>
            <td>{$row['sales_channel']}</td>
            <td>{$row['order_priority']}</td>
            <td>" . date('d M Y', strtotime($row['order_date'])) . "</td>
            <td>" . date('d M Y', strtotime($row['ship_date'])) . "</td>
            <td>{$row['units_sold']}</td>
            <td>{$row['unit_price']}</td>
            <td>{$row['unit_cost']}</td>
            <td>{$row['total_revenue']}</td>
            <td>{$row['total_cost']}</td>
            <td>{$row['total_profit']}</td>
        </tr>";
        $row_no++;
    }
}
?>
</tbody>
</table>
</div>

<!-- PAGINATION -->
<div class="mt-3 text-center">
<?php if ($page > 1): ?>
    <a href="?<?= http_build_query(array_merge($_GET, ['page'=>$page-1])) ?>" class="btn btn-outline-primary btn-sm">Prev</a>
<?php endif; ?>

<?php for ($i = 1; $i <= $total_pages; $i++): ?>
    <?php $active = ($i == $page) ? "btn-primary" : "btn-outline-primary"; ?>
    <a href="?<?= http_build_query(array_merge($_GET, ['page'=>$i])) ?>" class="btn <?= $active ?> btn-sm"><?= $i ?></a>
<?php endfor; ?>

<?php if ($page < $total_pages): ?>
    <a href="?<?= http_build_query(array_merge($_GET, ['page'=>$page+1])) ?>" class="btn btn-outline-primary btn-sm">Next</a>
<?php endif; ?>
</div>

</div>
</div>
</div>
</div>

</div>

<!-- FOOTER -->
<footer class="footer">
<div class="d-sm-flex justify-content-center justify-content-sm-between">
<span class="text-muted text-center text-sm-left d-block d-sm-inline-block">
© 2025 Sales Dashboard
</span>
</div>
</footer>

</div>
</div>
</div>

<!-- JS -->
<?php include('js.php'); ?>
<!-- CLIENT-SIDE VALIDATION -->
<script>
document.getElementById('filterForm').addEventListener('submit', function(e) {
    const form = e.target;
    const region = form.region.value.trim();
    const country = form.country.value.trim();
    const sales_channel = form.sales_channel.value.trim();
    const item_type = form.item_type.value.trim();
    const start_date = form.start_date.value.trim();
    const end_date = form.end_date.value.trim();

    if (!region && !country && !sales_channel && !item_type && !(start_date && end_date)) {
        alert('Please select at least one filter or provide a valid date range.');
        e.preventDefault();
        return false;
    }

    if ((start_date && !end_date) || (!start_date && end_date)) {
        alert('Please provide both start and end dates for the date range.');
        e.preventDefault();
        return false;
    }

    if (start_date && end_date) {
        const start = new Date(start_date);
        const end = new Date(end_date);
        if (end < start) {
            alert('End date must be greater than or equal to Start date.');
            e.preventDefault();
            return false;
        }
    }
});
</script>
</body>
</html>
