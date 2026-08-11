<?php
session_start();
require_once 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$username = htmlspecialchars($_SESSION['username']);
$role = htmlspecialchars($_SESSION['role']);

// Pre-fetch data for Chart.js if user is admin
$productNames = [];
$stockLevels = [];

if ($role === 'admin') {
    $sql = "SELECT name, stock_quantity FROM Products ORDER BY id DESC LIMIT 15";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $productNames[] = $row['name'];
            $stockLevels[] = $row['stock_quantity'];
        }
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - BusinessFlow</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; }
        .navbar-brand { font-weight: bold; letter-spacing: 0.5px; }
        .rounded-4 { border-radius: 1rem !important; }
        .insight-card { border-left: 4px solid #ffc107; }
        .sales-card { border-left: 4px solid #198754; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <?php include 'navbar.php'; ?>

    <!-- Main Content -->
    <div class="container mt-5 mb-5">
        
        <?php if ($role === 'admin'): ?>
            <!-- ADMIN DASHBOARD: Analytics & AI Widgets -->
            <div class="row g-4">
                
                <!-- Left Column: Chart.js -->
                <div class="col-md-7 col-lg-8">
                    <div class="card shadow-sm border-0 rounded-4 h-100">
                        <div class="card-body p-4">
                            <h5 class="fw-bold text-dark mb-4"><i class="bi bi-bar-chart-fill text-primary me-2"></i>Real-Time Stock Levels</h5>
                            <canvas id="stockChart" height="120"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Right Column: AI Widgets Stacked -->
                <div class="col-md-5 col-lg-4 d-flex flex-column gap-4">
                    
                    <!-- Top Card: Smart Stock Insights -->
                    <div class="card shadow-sm border-0 rounded-4 insight-card h-50">
                        <div class="card-body p-4 d-flex flex-column">
                            <h6 class="fw-bold text-uppercase text-muted small mb-3"><i class="bi bi-lightning-charge-fill text-warning me-2"></i>Smart Stock Insights</h6>
                            
                            <div id="stock-insight-content" class="flex-grow-1 d-flex align-items-center justify-content-center text-center">
                                <!-- Spinner while loading -->
                                <div class="text-secondary">
                                    <div class="spinner-border text-warning mb-2" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                    <p class="small mb-0">Analyzing stock data...</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Bottom Card: AI Daily Sales Summary -->
                    <div class="card shadow-sm border-0 rounded-4 sales-card h-50">
                        <div class="card-body p-4 d-flex flex-column">
                            <h6 class="fw-bold text-uppercase text-muted small mb-3"><i class="bi bi-graph-up-arrow text-success me-2"></i>AI Daily Sales Summary</h6>
                            
                            <div id="sales-summary-content" class="flex-grow-1 d-flex align-items-center justify-content-center text-center">
                                <!-- Spinner while loading -->
                                <div class="text-secondary">
                                    <div class="spinner-border text-success mb-2" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                    <p class="small mb-0">Generating summary...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        <?php else: ?>
            <!-- CASHIER DASHBOARD: Basic Welcome Screen -->
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card shadow-sm border-0 rounded-4 text-center py-5">
                        <div class="card-body p-5">
                            <i class="bi bi-shop display-1 text-primary opacity-50 mb-3 d-block"></i>
                            <h2 class="fw-bold text-dark mb-3">Welcome, <?php echo $username; ?>!</h2>
                            <p class="text-muted fs-5 mb-4">
                                You are logged in as a <strong>Cashier</strong>. Use the POS system to process transactions and assist customers.
                            </p>
                            <a href="pos.php" class="btn btn-primary btn-lg rounded-pill px-5 fw-bold shadow-sm">Go to POS Terminal</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <?php if ($role === 'admin'): ?>
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // 1. Initialize Chart.js
            Chart.register(ChartDataLabels);
            const ctx = document.getElementById('stockChart').getContext('2d');
            
            // Data passed from PHP
            const labels = <?php echo json_encode($productNames); ?>;
            const dataValues = <?php echo json_encode($stockLevels); ?>;
            
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Stock Quantity',
                        data: dataValues,
                        backgroundColor: [
                            'rgba(255, 99, 132, 0.8)',
                            'rgba(54, 162, 235, 0.8)',
                            'rgba(255, 206, 86, 0.8)',
                            'rgba(75, 192, 192, 0.8)',
                            'rgba(153, 102, 255, 0.8)',
                            'rgba(255, 159, 64, 0.8)'
                        ],
                        borderColor: [
                            'rgba(255, 99, 132, 1)',
                            'rgba(54, 162, 235, 1)',
                            'rgba(255, 206, 86, 1)',
                            'rgba(75, 192, 192, 1)',
                            'rgba(153, 102, 255, 1)',
                            'rgba(255, 159, 64, 1)'
                        ],
                        borderWidth: 1,
                        borderRadius: 6,
                        maxBarThickness: 45
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { display: false },
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            color: '#333',
                            font: {
                                weight: 'bold',
                                size: 12
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { borderDash: [2, 4] },
                            // Add some padding to top so datalabels don't get cut off
                            grace: '10%'
                        },
                        x: {
                            grid: { display: false }
                        }
                    }
                }
            });

            // 2. Fetch AI Stock Insights
            fetch('ai_stock_insights.php')
                .then(response => response.json())
                .then(data => {
                    const insightBox = document.getElementById('stock-insight-content');
                    if (data.success) {
                        insightBox.className = "flex-grow-1";
                        insightBox.innerHTML = `<p class="fs-6 text-dark mb-0">${data.insight}</p>`;
                    } else {
                        insightBox.innerHTML = `<p class="text-danger small mb-0">Failed to load insight: ${data.error}</p>`;
                    }
                })
                .catch(error => {
                    console.error('Error fetching stock insights:', error);
                    document.getElementById('stock-insight-content').innerHTML = `<p class="text-danger small mb-0">Network error.</p>`;
                });

            // 3. Fetch AI Sales Summary
            fetch('ai_sales_summary.php')
                .then(response => response.json())
                .then(data => {
                    const summaryBox = document.getElementById('sales-summary-content');
                    if (data.success) {
                        summaryBox.className = "flex-grow-1 text-start";
                        summaryBox.innerHTML = `<div class="text-dark">${data.summary}</div>`;
                    } else {
                        summaryBox.innerHTML = `<p class="text-danger small mb-0">Failed to load summary: ${data.error}</p>`;
                    }
                })
                .catch(error => {
                    console.error('Error fetching sales summary:', error);
                    document.getElementById('sales-summary-content').innerHTML = `<p class="text-danger small mb-0">Network error.</p>`;
                });
        });
    </script>
    <?php endif; ?>
</body>
</html>
