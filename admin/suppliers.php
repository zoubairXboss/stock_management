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
                $email = sanitize($_POST['email']);
                $phone = sanitize($_POST['phone']);
                $address = sanitize($_POST['address']);
                
                $query = "INSERT INTO suppliers (name, email, phone, address) 
                         VALUES (:name, :email, :phone, :address)";
                $stmt = $connection->prepare($query);
                $stmt->execute([
                    ':name' => $name,
                    ':email' => $email,
                    ':phone' => $phone,
                    ':address' => $address
                ]);
                
                $_SESSION['success'] = "Supplier added successfully!";
                break;
                
            case 'update':
                $id = intval($_POST['id']);
                $name = sanitize($_POST['name']);
                $email = sanitize($_POST['email']);
                $phone = sanitize($_POST['phone']);
                $address = sanitize($_POST['address']);
                
                $query = "UPDATE suppliers SET 
                         name = :name, 
                         email = :email, 
                         phone = :phone, 
                         address = :address 
                         WHERE id = :id";
                $stmt = $connection->prepare($query);
                $stmt->execute([
                    ':id' => $id,
                    ':name' => $name,
                    ':email' => $email,
                    ':phone' => $phone,
                    ':address' => $address
                ]);
                
                $_SESSION['success'] = "Supplier updated successfully!";
                break;
                
            case 'delete':
                $id = intval($_POST['id']);
                
                // Check if supplier has products
                $checkQuery = "SELECT COUNT(*) as count FROM products WHERE supplier_id = :id";
                $checkStmt = $connection->prepare($checkQuery);
                $checkStmt->execute([':id' => $id]);
                $productCount = $checkStmt->fetch(PDO::FETCH_ASSOC)['count'];
                
                if ($productCount > 0) {
                    $_SESSION['error'] = "Cannot delete supplier. There are $productCount products associated with this supplier.";
                } else {
                    $query = "DELETE FROM suppliers WHERE id = :id";
                    $stmt = $connection->prepare($query);
                    $stmt->execute([':id' => $id]);
                    $_SESSION['success'] = "Supplier deleted successfully!";
                }
                break;
        }
        header("Location: suppliers.php");
        exit();
    }
}

// Get all suppliers with product count
$query = "SELECT s.*, COUNT(p.id) as product_count 
          FROM suppliers s 
          LEFT JOIN products p ON s.id = p.supplier_id 
          GROUP BY s.id 
          ORDER BY s.name";
$suppliers = $connection->query($query)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supplier Management - Inventory System</title>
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
                    <h2>Supplier Management</h2>
                    <button class="btn btn-primary" data-modal="addSupplierModal">
                        <i class="fas fa-plus"></i> Add Supplier
                    </button>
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
                    <div class="search-box" style="margin-bottom: 20px;">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchSuppliers" placeholder="Search suppliers...">
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table" id="suppliersTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Contact Info</th>
                                    <th>Address</th>
                                    <th>Products</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($suppliers as $supplier): ?>
                                <tr>
                                    <td><?php echo $supplier['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($supplier['name']); ?></strong>
                                    </td>
                                    <td>
                                        <div><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($supplier['email'] ?? 'N/A'); ?></div>
                                        <div><i class="fas fa-phone"></i> <?php echo htmlspecialchars($supplier['phone'] ?? 'N/A'); ?></div>
                                    </td>
                                    <td><?php echo htmlspecialchars($supplier['address'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="badge <?php echo $supplier['product_count'] > 0 ? 'badge-success' : 'badge-secondary'; ?>">
                                            <?php echo $supplier['product_count']; ?> products
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-warning edit-supplier" 
                                                data-id="<?php echo $supplier['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($supplier['name']); ?>"
                                                data-email="<?php echo htmlspecialchars($supplier['email']); ?>"
                                                data-phone="<?php echo htmlspecialchars($supplier['phone']); ?>"
                                                data-address="<?php echo htmlspecialchars($supplier['address']); ?>">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $supplier['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" 
                                                    onclick="return confirm('Are you sure you want to delete this supplier?')">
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
    
    <!-- Add Supplier Modal -->
    <div class="modal" id="addSupplierModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add New Supplier</h3>
                <button class="close-modal">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="form-group">
                        <label for="sup_name">Supplier Name *</label>
                        <input type="text" id="sup_name" name="name" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="sup_email">Email</label>
                        <input type="email" id="sup_email" name="email" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label for="sup_phone">Phone</label>
                        <input type="text" id="sup_phone" name="phone" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label for="sup_address">Address</label>
                        <textarea id="sup_address" name="address" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary close-modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Supplier</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Supplier Modal -->
    <div class="modal" id="editSupplierModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Supplier</h3>
                <button class="close-modal">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" id="edit_sup_id" name="id">
                    
                    <div class="form-group">
                        <label for="edit_sup_name">Supplier Name *</label>
                        <input type="text" id="edit_sup_name" name="name" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_sup_email">Email</label>
                        <input type="email" id="edit_sup_email" name="email" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_sup_phone">Phone</label>
                        <input type="text" id="edit_sup_phone" name="phone" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_sup_address">Address</label>
                        <textarea id="edit_sup_address" name="address" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary close-modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Supplier</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../assets/js/app.js"></script>
    <script>
    // Handle edit supplier button clicks
    document.querySelectorAll('.edit-supplier').forEach(button => {
        button.addEventListener('click', function() {
            const modal = document.getElementById('editSupplierModal');
            const data = this.dataset;
            
            // Fill form fields
            document.getElementById('edit_sup_id').value = data.id;
            document.getElementById('edit_sup_name').value = data.name;
            document.getElementById('edit_sup_email').value = data.email;
            document.getElementById('edit_sup_phone').value = data.phone;
            document.getElementById('edit_sup_address').value = data.address;
            
            // Show modal
            modal.classList.add('active');
        });
    });
    
    // Initialize search
    searchTable('suppliersTable', 'searchSuppliers');
    </script>
</body>
</html>