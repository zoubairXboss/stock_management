<?php
require_once '../config/database.php';
session_start();
requireLogin();

$db = new Database();
$connection = $db->getConnection();

// Get report data
$reportType = $_GET['type'] ?? 'products';

switch ($reportType) {
    case 'products':
        $query = "SELECT p.*, c.name as category_name, s.name as supplier_name 
                  FROM products p 
                  LEFT JOIN categories c ON p.category_id = c.id 
                  LEFT JOIN suppliers s ON p.supplier_id = s.id 
                  ORDER BY p.name";
        $title = "Product List Report";
        break;
        
    case 'lowstock':
        $query = "SELECT p.*, c.name as category_name, s.name as supplier_name 
                  FROM products p 
                  LEFT JOIN categories c ON p.category_id = c.id 
                  LEFT JOIN suppliers s ON p.supplier_id = s.id 
                  WHERE p.quantity <= p.min_stock 
                  ORDER BY p.quantity ASC";
        $title = "Low Stock Report";
        break;
        
    case 'stockhistory':
        $query = "SELECT sh.*, p.name as product_name, a.name as admin_name 
                  FROM stock_history sh 
                  JOIN products p ON sh.product_id = p.id 
                  JOIN admin a ON sh.admin_id = a.id 
                  ORDER BY sh.created_at DESC";
        $title = "Stock History Report";
        break;
        
    case 'categories':
        $query = "SELECT c.*, COUNT(p.id) as product_count 
                  FROM categories c 
                  LEFT JOIN products p ON c.id = p.category_id 
                  GROUP BY c.id 
                  ORDER BY c.name";
        $title = "Categories Report";
        break;
        
    case 'suppliers':
        $query = "SELECT s.*, COUNT(p.id) as product_count 
                  FROM suppliers s 
                  LEFT JOIN products p ON s.id = p.supplier_id 
                  GROUP BY s.id 
                  ORDER BY s.name";
        $title = "Suppliers Report";
        break;
        
    default:
        $query = "SELECT p.*, c.name as category_name, s.name as supplier_name 
                  FROM products p 
                  LEFT JOIN categories c ON p.category_id = c.id 
                  LEFT JOIN suppliers s ON p.supplier_id = s.id 
                  ORDER BY p.name";
        $title = "Product List Report";
        break;
}

$data = $connection->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Get statistics for summary
$statsQuery = "SELECT 
    COUNT(*) as total_products,
    SUM(quantity) as total_items,
    SUM(price * quantity) as total_value,
    SUM(CASE WHEN quantity <= min_stock THEN 1 ELSE 0 END) as low_stock_count
    FROM products";
$stats = $connection->query($statsQuery)->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Inventory System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    .report-header {
        background: white;
        padding: 20px;
        border-radius: var(--border-radius);
        box-shadow: var(--box-shadow);
        margin-bottom: 20px;
    }
    
    .report-summary {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-bottom: 30px;
    }
    
    .summary-card {
        background: white;
        padding: 20px;
        border-radius: var(--border-radius);
        box-shadow: var(--box-shadow);
        text-align: center;
    }
    
    .summary-value {
        font-size: 28px;
        font-weight: bold;
        color: var(--primary-color);
        margin-bottom: 10px;
    }
    
    .summary-label {
        color: var(--gray-color);
        font-size: 14px;
    }
    
    .report-actions {
        display: flex;
        gap: 10px;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }
    
    .report-type-btn {
        padding: 10px 20px;
        border: 2px solid var(--primary-color);
        background: white;
        color: var(--primary-color);
        border-radius: var(--border-radius);
        cursor: pointer;
        transition: var(--transition);
        font-weight: 500;
    }
    
    .report-type-btn:hover,
    .report-type-btn.active {
        background: var(--primary-color);
        color: white;
    }
    
    .export-options {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        margin-bottom: 20px;
    }
    </style>
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../includes/header.php'; ?>
        
        <div class="content">
            <div class="report-header">
                <h1>Reports & Analytics</h1>
                <p>Generate and export various inventory reports</p>
            </div>
            
            <!-- Report Summary -->
            <div class="report-summary">
                <div class="summary-card">
                    <div class="summary-value"><?php echo $stats['total_products']; ?></div>
                    <div class="summary-label">Total Products</div>
                </div>
                <div class="summary-card">
                    <div class="summary-value"><?php echo number_format($stats['total_items']); ?></div>
                    <div class="summary-label">Total Items in Stock</div>
                </div>
                <div class="summary-card">
                    <div class="summary-value">$<?php echo number_format($stats['total_value'], 2); ?></div>
                    <div class="summary-label">Total Inventory Value</div>
                </div>
                <div class="summary-card">
                    <div class="summary-value" style="color: var(--danger-color);">
                        <?php echo $stats['low_stock_count']; ?>
                    </div>
                    <div class="summary-label">Low Stock Items</div>
                </div>
            </div>
            
            <!-- Report Type Selector -->
            <div class="report-actions">
                <a href="?type=products" 
                   class="report-type-btn <?php echo $reportType == 'products' ? 'active' : ''; ?>">
                    <i class="fas fa-box"></i> Products List
                </a>
                <a href="?type=lowstock" 
                   class="report-type-btn <?php echo $reportType == 'lowstock' ? 'active' : ''; ?>">
                    <i class="fas fa-exclamation-triangle"></i> Low Stock
                </a>
                <a href="?type=stockhistory" 
                   class="report-type-btn <?php echo $reportType == 'stockhistory' ? 'active' : ''; ?>">
                    <i class="fas fa-history"></i> Stock History
                </a>
                <a href="?type=categories" 
                   class="report-type-btn <?php echo $reportType == 'categories' ? 'active' : ''; ?>">
                    <i class="fas fa-tags"></i> Categories
                </a>
                <a href="?type=suppliers" 
                   class="report-type-btn <?php echo $reportType == 'suppliers' ? 'active' : ''; ?>">
                    <i class="fas fa-truck"></i> Suppliers
                </a>
            </div>
            
            <!-- Export Options -->
            <div class="export-options">
                <button class="btn btn-primary" onclick="exportToPDF('reportTable', '<?php echo $title; ?>')">
                    <i class="fas fa-file-pdf"></i> Export to PDF
                </button>
                <button class="btn btn-success" onclick="exportToCSV('reportTable', '<?php echo $title; ?>')">
                    <i class="fas fa-file-csv"></i> Export to CSV
                </button>
                <button class="btn btn-secondary" onclick="printReport()">
                    <i class="fas fa-print"></i> Print Report
                </button>
            </div>
            
            <!-- Report Data -->
            <div class="card">
                <div class="card-header">
                    <h2><?php echo $title; ?></h2>
                    <span class="badge badge-primary"><?php echo count($data); ?> records</span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table" id="reportTable">
                            <thead>
                                <?php if ($reportType == 'products'): ?>
                                <tr>
                                    <th>ID</th>
                                    <th>Product Name</th>
                                    <th>SKU</th>
                                    <th>Price</th>
                                    <th>Quantity</th>
                                    <th>Category</th>
                                    <th>Supplier</th>
                                    <th>Stock Status</th>
                                </tr>
                                <?php elseif ($reportType == 'lowstock'): ?>
                                <tr>
                                    <th>ID</th>
                                    <th>Product Name</th>
                                    <th>Current Stock</th>
                                    <th>Min Stock</th>
                                    <th>Required</th>
                                    <th>Category</th>
                                    <th>Supplier</th>
                                    <th>Status</th>
                                </tr>
                                <?php elseif ($reportType == 'stockhistory'): ?>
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
                                <?php elseif ($reportType == 'categories'): ?>
                                <tr>
                                    <th>ID</th>
                                    <th>Category Name</th>
                                    <th>Description</th>
                                    <th>Products</th>
                                    <th>Created Date</th>
                                </tr>
                                <?php elseif ($reportType == 'suppliers'): ?>
                                <tr>
                                    <th>ID</th>
                                    <th>Supplier Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Address</th>
                                    <th>Products</th>
                                </tr>
                                <?php endif; ?>
                            </thead>
                            <tbody>
                                <?php if ($reportType == 'products'): ?>
                                    <?php foreach ($data as $product): ?>
                                    <tr>
                                        <td><?php echo $product['id']; ?></td>
                                        <td><?php echo htmlspecialchars($product['name']); ?></td>
                                        <td><?php echo htmlspecialchars($product['sku']); ?></td>
                                        <td>$<?php echo number_format($product['price'], 2); ?></td>
                                        <td><?php echo $product['quantity']; ?></td>
                                        <td><?php echo htmlspecialchars($product['category_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($product['supplier_name'] ?? 'N/A'); ?></td>
                                        <td>
                                            <?php if ($product['quantity'] == 0): ?>
                                                <span class="badge badge-danger">Out of Stock</span>
                                            <?php elseif ($product['quantity'] <= $product['min_stock']): ?>
                                                <span class="badge badge-warning">Low Stock</span>
                                            <?php else: ?>
                                                <span class="badge badge-success">In Stock</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    
                                <?php elseif ($reportType == 'lowstock'): ?>
                                    <?php foreach ($data as $product): ?>
                                    <tr>
                                        <td><?php echo $product['id']; ?></td>
                                        <td><?php echo htmlspecialchars($product['name']); ?></td>
                                        <td><?php echo $product['quantity']; ?></td>
                                        <td><?php echo $product['min_stock']; ?></td>
                                        <td>
                                            <?php 
                                            $required = $product['min_stock'] - $product['quantity'];
                                            echo $required > 0 ? $required : 0;
                                            ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($product['category_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($product['supplier_name'] ?? 'N/A'); ?></td>
                                        <td>
                                            <?php if ($product['quantity'] == 0): ?>
                                                <span class="badge badge-danger">Out of Stock</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">Low Stock</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    
                                <?php elseif ($reportType == 'stockhistory'): ?>
                                    <?php foreach ($data as $record): ?>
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
                                    
                                <?php elseif ($reportType == 'categories'): ?>
                                    <?php foreach ($data as $category): ?>
                                    <tr>
                                        <td><?php echo $category['id']; ?></td>
                                        <td><?php echo htmlspecialchars($category['name']); ?></td>
                                        <td><?php echo htmlspecialchars($category['description'] ?? 'N/A'); ?></td>
                                        <td><?php echo $category['product_count']; ?></td>
                                        <td><?php echo date('Y-m-d', strtotime($category['created_at'])); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                    
                                <?php elseif ($reportType == 'suppliers'): ?>
                                    <?php foreach ($data as $supplier): ?>
                                    <tr>
                                        <td><?php echo $supplier['id']; ?></td>
                                        <td><?php echo htmlspecialchars($supplier['name']); ?></td>
                                        <td><?php echo htmlspecialchars($supplier['email'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($supplier['phone'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($supplier['address'] ?? 'N/A'); ?></td>
                                        <td><?php echo $supplier['product_count']; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if (empty($data)): ?>
                        <div class="alert alert-warning" style="text-align: center;">
                            <i class="fas fa-info-circle"></i> No data found for this report.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Report Summary at Bottom -->
            <?php if (!empty($data)): ?>
            <div class="card">
                <div class="card-header">
                    <h3>Report Summary</h3>
                </div>
                <div class="card-body">
                    <div class="summary-details">
                        <p><strong>Report Type:</strong> <?php echo $title; ?></p>
                        <p><strong>Generated On:</strong> <?php echo date('F j, Y, g:i a'); ?></p>
                        <p><strong>Generated By:</strong> <?php echo htmlspecialchars($_SESSION['admin_name']); ?></p>
                        <p><strong>Total Records:</strong> <?php echo count($data); ?></p>
                        
                        <?php if ($reportType == 'products'): ?>
                        <?php
                        $totalValue = array_sum(array_map(function($p) {
                            return $p['price'] * $p['quantity'];
                        }, $data));
                        ?>
                        <p><strong>Total Inventory Value:</strong> $<?php echo number_format($totalValue, 2); ?></p>
                        <?php elseif ($reportType == 'lowstock'): ?>
                        <p><strong>Action Required:</strong> Please restock the items listed above.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="../assets/js/app.js"></script>
    <script>
    // Export functions
    function exportToPDF(tableId, title) {
        alert('PDF export would be implemented with jsPDF library\nTable: ' + tableId + '\nTitle: ' + title);
        // In production, implement jsPDF integration
    }
    
    function exportToCSV(tableId, title) {
        const table = document.getElementById(tableId);
        if (!table) return;
        
        let csv = [];
        // Get headers
        const headers = [];
        table.querySelectorAll('thead th').forEach(th => {
            headers.push(th.textContent.trim());
        });
        csv.push(headers.join(','));
        
        // Get rows
        table.querySelectorAll('tbody tr').forEach(row => {
            const rowData = [];
            row.querySelectorAll('td').forEach(td => {
                // Remove badge HTML and get only text
                let text = td.textContent.trim();
                // Clean up badge text
                text = text.replace(/[\n\r]+/g, ' ').replace(/\s+/g, ' ');
                rowData.push('"' + text + '"');
            });
            csv.push(rowData.join(','));
        });
        
        const csvContent = csv.join('\n');
        const blob = new Blob([csvContent], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = title.replace(/[^a-z0-9]/gi, '_').toLowerCase() + '_' + 
                    new Date().toISOString().slice(0,10) + '.csv';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);
        
        showNotification('CSV file downloaded successfully!', 'success');
    }
    
    function printReport() {
        window.print();
    }
    
    // Initialize search for tables
    searchTable('reportTable', 'searchInput');
    </script>
</body>
</html>