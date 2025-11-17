<?php
// -------------------- SESSION CHECK --------------------
session_start();
if (!isset($_SESSION['email']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// -------------------- DB CONNECTION --------------------
include "db.php";

// -------------------- FETCH SUMMARY DATA --------------------

// Total Orders
$totalOrders = $conn->query("SELECT COUNT(*) as total_orders FROM sales")->fetch_assoc()['total_orders'];

// Total Revenue
$totalRevenue = $conn->query("SELECT SUM(total_revenue) as total_revenue FROM sales")->fetch_assoc()['total_revenue'];

// Total Profit
$totalProfit = $conn->query("SELECT SUM(total_profit) as total_profit FROM sales")->fetch_assoc()['total_profit'];

// Orders by Region
$regionData = [];
$regionResult = $conn->query("SELECT region, COUNT(*) as order_count FROM sales GROUP BY region");
while($row = $regionResult->fetch_assoc()){
    $regionData[] = $row;
}

// Prepare data for Chart.js
$regions = [];
$regionCounts = [];
foreach($regionData as $rd){
    $regions[] = $rd['region'];
    $regionCounts[] = (int)$rd['order_count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Sales Dashboard</title>

    <!-- CSS -->
     <?php  include('css.php'); ?>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        .card-summary {
            text-align: center;
            padding: 20px;
            border-radius: 10px;
        }
        .summary-value {
            font-size: 28px;
            font-weight: bold;
        }
        .summary-label {
            font-size: 16px;
            color: #666;
        }
        .chart-container {
            position: relative;
            height: 400px;
            width: 100%;
        }
        @media(max-width:767px){
            .card-summary { margin-bottom: 15px; }
        }
    </style>
</head>

<body>
<div class="container-scroller">

    <?php include('sidebar.php'); ?>

    <div class="container-fluid page-body-wrapper">

        <?php include('navigationbar.php'); ?>

        <div class="main-panel">
            <div class="content-wrapper">

                <div class="row">
                    <!-- Total Orders -->
                    <div class="col-md-4 col-sm-6">
                        <div class="card card-summary bg-primary text-white">
                            <div class="summary-value"><?= number_format($totalOrders) ?></div>
                            <div class="summary-label">Total Orders</div>
                        </div>
                    </div>

                    <!-- Total Revenue -->
                    <div class="col-md-4 col-sm-6">
                        <div class="card card-summary bg-success text-white">
                            <div class="summary-value">₹ <?= number_format($totalRevenue,2) ?></div>
                            <div class="summary-label">Total Revenue</div>
                        </div>
                    </div>

                    <!-- Total Profit -->
                    <div class="col-md-4 col-sm-6">
                        <div class="card card-summary bg-warning text-white">
                            <div class="summary-value">₹ <?= number_format($totalProfit,2) ?></div>
                            <div class="summary-label">Total Profit</div>
                        </div>
                    </div>
                </div>

                <!-- Orders by Region Chart -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <h4 class="card-title">Orders by Region</h4>
                                <div class="chart-container">
                                    <canvas id="regionChart"></canvas>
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

<!-- Chart.js Script -->
<script>
    const ctx = document.getElementById('regionChart').getContext('2d');
    const regionChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($regions) ?>,
            datasets: [{
                label: 'Orders Count',
                data: <?= json_encode($regionCounts) ?>,
                backgroundColor: 'rgba(75, 192, 192, 0.6)',
                borderColor: 'rgba(75, 192, 192, 1)',
                borderWidth: 1,
                borderRadius: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                title: {
                    display: true,
                    text: 'Orders by Region'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    },
                    title: {
                        display: true,
                        text: 'Number of Orders'
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Region'
                    }
                }
            }
        }
    });
</script>

</body>
</html>
