<?php
require_once '../config/database.php';
session_start();
requireLogin();

$db = new Database();
$connection = $db->getConnection();

// Handle stock updates
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $productId = intval($_POST['product_id']);
    $type = $_POST['type']; // 'in' or 'out'
    $quantity = intval($_POST['quantity']);
    $notes = sanitize($_POST['notes']);
    $adminId = $_SESSION['admin_id'];
    
    // Get current quantity
    $query = "SELECT quantity FROM products WHERE id = :id";
    $stmt = $connection->prepare($query);
    $stmt->execute([':id' => $productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($product) {
        $previousQuantity = $product['quantity'];
        
        if ($type == 'out' && $quantity > $previousQuantity) {
            $_SESSION['error'] = "Cannot decrease stock more than available quantity!";
        } else {
            // Calculate new quantity
            $newQuantity = $type == 'in' ? $previousQuantity + $quantity : $previousQuantity - $quantity;
            
            // Update product quantity
            $updateQuery = "UPDATE products SET quantity = :quantity WHERE id = :id";
            $updateStmt = $connection->prepare($updateQuery);
            $updateStmt->execute([':quantity' => $newQuantity, ':id' => $productId]);
            
            // Log stock history
            $logQuery = "INSERT INTO stock_history (product_id, type, quantity, previous_quantity, new_quantity, notes, admin_id) 
                        VALUES (:product_id, :type, :quantity, :previous_quantity, :new_quantity, :notes, :admin_id)";
            $logStmt = $connection->prepare($logQuery);
            $logStmt->execute([
                ':product_id' => $productId,
                ':type' => $type,
                ':quantity' => $quantity,
                ':previous_quantity' => $previousQuantity,
                ':new_quantity' => $newQuantity,
                ':notes' => $notes,
                ':admin_id' => $adminId
            ]);
            
            $_SESSION['success'] = "Stock updated successfully!";
        }
    }
    
    header("Location: stock.php");
    exit();
}

// Get all products
$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          ORDER BY p.name";
$products = $connection->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Get stock history
$historyQuery = "SELECT sh.*, p.name as product_name, a.name as admin_name 
                FROM stock_history sh 
                JOIN products p ON sh.product_id = p.id 
                JOIN admin a ON sh.admin_id = a.id 
                ORDER BY sh.created_at DESC";
$history = $connection->query($historyQuery)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Management - Inventory System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../includes/header.php'; ?>
        
        <div class="content">
            <div class="card">
                <div class="card-header">
                    <h2>Stock Management</h2>
                </div>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success">
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-error">
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>
                
                <div class="card-body">
                    <!-- Low Stock Alert -->
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Low Stock Alert:</strong> 
                        <?php
                        $lowStockQuery = "SELECT COUNT(*) as count FROM products WHERE quantity <= min_stock";
                        $lowStockCount = $connection->query($lowStockQuery)->fetch(PDO::FETCH_ASSOC)['count'];
                        echo $lowStockCount . " product(s) are below minimum stock level!";
                        ?>
                    </div>
                    
                    <!-- Products Table -->
                    <div class="table-responsive">
                        <table class="table" id="stockTable">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>SKU</th>
                                    <th>Current Stock</th>
                                    <th>Min Stock</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td><?php echo htmlspecialchars($product['sku']); ?></td>
                                    <td><?php echo $product['quantity']; ?></td>
                                    <td><?php echo $product['min_stock']; ?></td>
                                    <td>
                                        <?php if ($product['quantity'] == 0): ?>
                                            <span class="badge badge-danger">Out of Stock</span>
                                        <?php elseif ($product['quantity'] <= $product['min_stock']): ?>
                                            <span class="badge badge-warning">Low Stock</span>
                                        <?php else: ?>
                                            <span class="badge badge-success">In Stock</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-success" 
                                                onclick="updateStock(<?php echo $product['id']; ?>, 'in')">
                                            <i class="fas fa-plus"></i> Increase
                                        </button>
                                        <button class="btn btn-sm btn-warning" 
                                                onclick="updateStock(<?php echo $product['id']; ?>, 'out')">
                                            <i class="fas fa-minus"></i> Decrease
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Stock History -->
            <div class="card">
                <div class="card-header">
                    <h2>Stock History</h2>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table" id="historyTable">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Product</th>
                                    <th>Type</th>
                                    <th>Quantity</th>
                                    <th>Previous</th>
                                    <th>New</th>
                                    <th>Admin</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($history as $record): ?>
                                <tr>
                                    <td><?php echo date('Y-m-d H:i', strtotime($record['created_at'])); ?></td>
                                    <td><?php echo htmlspecialchars($record['product_name']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $record['type'] == 'in' ? 'badge-success' : 'badge-danger'; ?>">
                                            <?php echo strtoupper($record['type']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $record['quantity']; ?></td>
                                    <td><?php echo $record['previous_quantity']; ?></td>
                                    <td><?php echo $record['new_quantity']; ?></td>
                                    <td><?php echo htmlspecialchars($record['admin_name']); ?></td>
                                    <td><?php echo htmlspecialchars($record['notes'] ?? 'N/A'); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Stock Update Modal -->
    <div class="modal" id="stockModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Update Stock</h3>
                <button class="close-modal">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" id="product_id" name="product_id">
                    <input type="hidden" id="type" name="type">
                    
                    <div class="form-group">
                        <label id="quantityLabel">Quantity to Add</label>
                        <input type="number" id="quantity" name="quantity" class="form-control" min="1" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes" class="form-control" rows="3" 
                                  placeholder="Enter reason for stock change..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary close-modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Stock</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../assets/js/app.js"></script>
    <script>
    function updateStock(productId, type) {
        const modal = document.getElementById('stockModal');
        const title = document.getElementById('modalTitle');
        const label = document.getElementById('quantityLabel');
        
        document.getElementById('product_id').value = productId;
        document.getElementById('type').value = type;
        
        if (type === 'in') {
            title.textContent = 'Increase Stock';
            label.textContent = 'Quantity to Add';
        } else {
            title.textContent = 'Decrease Stock';
            label.textContent = 'Quantity to Remove';
        }
        
        modal.classList.add('active');
    }
    
    // Initialize search
    searchTable('stockTable', 'searchInput');
    </script>
</body>
</html>