<?php
require_once '../config/database.php';
session_start();
requireLogin();


$db = new Database();
$connection = $db->getConnection();

// Get dashboard statistics
$queries = [
    'total_products' => "SELECT COUNT(*) as count FROM products",
    'total_categories' => "SELECT COUNT(*) as count FROM categories",
    'total_suppliers' => "SELECT COUNT(*) as count FROM suppliers",
    'low_stock' => "SELECT COUNT(*) as count FROM products WHERE quantity <= min_stock",
    'total_value' => "SELECT SUM(price * quantity) as count FROM products"
];

$stats = [];
foreach ($queries as $key => $query) {
    $stmt = $connection->query($query);
    $stats[$key] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
}

// Get recent stock activity
$activityQuery = "SELECT sh.*, p.name as product_name, a.name as admin_name 
                  FROM stock_history sh 
                  JOIN products p ON sh.product_id = p.id 
                  JOIN admin a ON sh.admin_id = a.id 
                  ORDER BY sh.created_at DESC LIMIT 10";
$activityStmt = $connection->query($activityQuery);
$recentActivity = $activityStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Inventory System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../includes/header.php'; ?>
        
        <div class="content">
            <h1>Dashboard</h1>
            
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon products">
                        <i class="fas fa-boxes"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_products']; ?></h3>
                        <p>Total Products</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon categories">
                        <i class="fas fa-tags"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_categories']; ?></h3>
                        <p>Categories</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon suppliers">
                        <i class="fas fa-truck"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_suppliers']; ?></h3>
                        <p>Suppliers</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon alerts">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['low_stock']; ?></h3>
                        <p>Low Stock Alerts</p>
                    </div>
                </div>
            </div>
            
            <!-- Inventory Value -->
            <div class="card">
                <div class="card-header">
                    <h2>Total Inventory Value</h2>
                </div>
                <div class="card-body">
                    <h3 style="font-size: 32px; color: var(--primary-color);">
                        $<?php echo number_format($stats['total_value'], 2); ?>
                    </h3>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="card">
                <div class="card-header">
                    <h2>Recent Stock Activity</h2>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Product</th>
                                    <th>Type</th>
                                    <th>Quantity</th>
                                    <th>Admin</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentActivity as $activity): ?>
                                <tr>
                                    <td><?php echo date('Y-m-d H:i', strtotime($activity['created_at'])); ?></td>
                                    <td><?php echo htmlspecialchars($activity['product_name']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $activity['type'] == 'in' ? 'badge-success' : 'badge-danger'; ?>">
                                            <?php echo strtoupper($activity['type']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $activity['quantity']; ?></td>
                                    <td><?php echo htmlspecialchars($activity['admin_name']); ?></td>
                                    <td><?php echo htmlspecialchars($activity['notes'] ?? 'N/A'); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/app.js"></script>
</body>
</html>