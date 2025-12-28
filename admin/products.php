<?php
require_once '../config/database.php';
session_start();
requireLogin();

$db = new Database();
$connection = $db->getConnection();

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = sanitize($_POST['name']);
                $sku = sanitize($_POST['sku']);
                $price = floatval($_POST['price']);
                $quantity = intval($_POST['quantity']);
                $category_id = intval($_POST['category_id']);
                $supplier_id = intval($_POST['supplier_id']);
                $description = sanitize($_POST['description']);
                $min_stock = intval($_POST['min_stock']);
                
                $query = "INSERT INTO products (name, sku, price, quantity, category_id, supplier_id, description, min_stock) 
                         VALUES (:name, :sku, :price, :quantity, :category_id, :supplier_id, :description, :min_stock)";
                $stmt = $connection->prepare($query);
                $stmt->execute([
                    ':name' => $name,
                    ':sku' => $sku,
                    ':price' => $price,
                    ':quantity' => $quantity,
                    ':category_id' => $category_id,
                    ':supplier_id' => $supplier_id,
                    ':description' => $description,
                    ':min_stock' => $min_stock
                ]);
                
                $_SESSION['success'] = "Product added successfully!";
                break;
                
            case 'update':
                $id = intval($_POST['id']);
                $name = sanitize($_POST['name']);
                $sku = sanitize($_POST['sku']);
                $price = floatval($_POST['price']);
                $quantity = intval($_POST['quantity']);
                $category_id = intval($_POST['category_id']);
                $supplier_id = intval($_POST['supplier_id']);
                $description = sanitize($_POST['description']);
                $min_stock = intval($_POST['min_stock']);
                
                $query = "UPDATE products SET 
                         name = :name, 
                         sku = :sku, 
                         price = :price, 
                         quantity = :quantity, 
                         category_id = :category_id, 
                         supplier_id = :supplier_id, 
                         description = :description, 
                         min_stock = :min_stock 
                         WHERE id = :id";
                $stmt = $connection->prepare($query);
                $stmt->execute([
                    ':id' => $id,
                    ':name' => $name,
                    ':sku' => $sku,
                    ':price' => $price,
                    ':quantity' => $quantity,
                    ':category_id' => $category_id,
                    ':supplier_id' => $supplier_id,
                    ':description' => $description,
                    ':min_stock' => $min_stock
                ]);
                
                $_SESSION['success'] = "Product updated successfully!";
                break;
                
            case 'delete':
                $id = intval($_POST['id']);
                $query = "DELETE FROM products WHERE id = :id";
                $stmt = $connection->prepare($query);
                $stmt->execute([':id' => $id]);
                
                $_SESSION['success'] = "Product deleted successfully!";
                break;
        }
        header("Location: products.php");
        exit();
    }
}

// Get all products with category and supplier info
$query = "SELECT p.*, c.name as category_name, s.name as supplier_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          LEFT JOIN suppliers s ON p.supplier_id = s.id 
          ORDER BY p.created_at DESC";
$products = $connection->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Get categories and suppliers for dropdowns
$categories = $connection->query("SELECT * FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$suppliers = $connection->query("SELECT * FROM suppliers ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Management - Inventory System</title>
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
                    <h2>Product Management</h2>
                    <button class="btn btn-primary" data-modal="addProductModal">
                        <i class="fas fa-plus"></i> Add Product
                    </button>
                </div>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success">
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>
                
                <div class="card-body">
                    <!-- Search and Filter -->
                    <div class="search-filter" style="margin-bottom: 20px;">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="searchInput" placeholder="Search products...">
                        </div>
                    </div>
                    
                    <!-- Products Table -->
                    <div class="table-responsive">
                        <table class="table" id="productsTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>SKU</th>
                                    <th>Price</th>
                                    <th>Quantity</th>
                                    <th>Category</th>
                                    <th>Supplier</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><?php echo $product['id']; ?></td>
                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td><?php echo htmlspecialchars($product['sku']); ?></td>
                                    <td>$<?php echo number_format($product['price'], 2); ?></td>
                                    <td>
                                        <?php echo $product['quantity']; ?>
                                        <?php if ($product['quantity'] <= $product['min_stock']): ?>
                                            <span class="badge badge-danger">Low Stock</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($product['category_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($product['supplier_name'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="badge <?php echo $product['quantity'] > 0 ? 'badge-success' : 'badge-danger'; ?>">
                                            <?php echo $product['quantity'] > 0 ? 'In Stock' : 'Out of Stock'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-warning edit-product" 
                                                data-id="<?php echo $product['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($product['name']); ?>"
                                                data-sku="<?php echo htmlspecialchars($product['sku']); ?>"
                                                data-price="<?php echo $product['price']; ?>"
                                                data-quantity="<?php echo $product['quantity']; ?>"
                                                data-category="<?php echo $product['category_id']; ?>"
                                                data-supplier="<?php echo $product['supplier_id']; ?>"
                                                data-description="<?php echo htmlspecialchars($product['description']); ?>"
                                                data-minstock="<?php echo $product['min_stock']; ?>">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" 
                                                    onclick="return confirm('Are you sure you want to delete this product?')">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Product Modal -->
    <div class="modal" id="addProductModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add New Product</h3>
                <button class="close-modal">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="form-group">
                        <label for="name">Product Name *</label>
                        <input type="text" id="name" name="name" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="sku">SKU *</label>
                        <input type="text" id="sku" name="sku" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="price">Price *</label>
                        <input type="number" id="price" name="price" class="form-control" step="0.01" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="quantity">Quantity *</label>
                        <input type="number" id="quantity" name="quantity" class="form-control" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="category_id">Category</label>
                        <select id="category_id" name="category_id" class="form-control">
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>">
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="supplier_id">Supplier</label>
                        <select id="supplier_id" name="supplier_id" class="form-control">
                            <option value="">Select Supplier</option>
                            <?php foreach ($suppliers as $supplier): ?>
                                <option value="<?php echo $supplier['id']; ?>">
                                    <?php echo htmlspecialchars($supplier['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="min_stock">Minimum Stock Level</label>
                        <input type="number" id="min_stock" name="min_stock" class="form-control" min="0" value="10">
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary close-modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Product</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Product Modal -->
    <div class="modal" id="editProductModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Product</h3>
                <button class="close-modal">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" id="edit_id" name="id">
                    
                    <div class="form-group">
                        <label for="edit_name">Product Name *</label>
                        <input type="text" id="edit_name" name="name" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_sku">SKU *</label>
                        <input type="text" id="edit_sku" name="sku" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_price">Price *</label>
                        <input type="number" id="edit_price" name="price" class="form-control" step="0.01" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_quantity">Quantity *</label>
                        <input type="number" id="edit_quantity" name="quantity" class="form-control" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_category_id">Category</label>
                        <select id="edit_category_id" name="category_id" class="form-control">
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>">
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_supplier_id">Supplier</label>
                        <select id="edit_supplier_id" name="supplier_id" class="form-control">
                            <option value="">Select Supplier</option>
                            <?php foreach ($suppliers as $supplier): ?>
                                <option value="<?php echo $supplier['id']; ?>">
                                    <?php echo htmlspecialchars($supplier['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_min_stock">Minimum Stock Level</label>
                        <input type="number" id="edit_min_stock" name="min_stock" class="form-control" min="0">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_description">Description</label>
                        <textarea id="edit_description" name="description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary close-modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Product</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../assets/js/app.js"></script>
    <script>
    // Initialize search
    searchTable('productsTable', 'searchInput');
    
    // Handle edit product button clicks
    document.querySelectorAll('.edit-product').forEach(button => {
        button.addEventListener('click', function() {
            const modal = document.getElementById('editProductModal');
            const data = this.dataset;
            
            // Fill form fields
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_name').value = data.name;
            document.getElementById('edit_sku').value = data.sku;
            document.getElementById('edit_price').value = data.price;
            document.getElementById('edit_quantity').value = data.quantity;
            document.getElementById('edit_category_id').value = data.category;
            document.getElementById('edit_supplier_id').value = data.supplier;
            document.getElementById('edit_min_stock').value = data.minstock;
            document.getElementById('edit_description').value = data.description;
            
            // Show modal
            modal.classList.add('active');
        });
    });
    </script>
</body>
</html>