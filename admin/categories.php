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
                $description = sanitize($_POST['description']);
                
                $query = "INSERT INTO categories (name, description) VALUES (:name, :description)";
                $stmt = $connection->prepare($query);
                $stmt->execute([':name' => $name, ':description' => $description]);
                
                $_SESSION['success'] = "Category added successfully!";
                break;
                
            case 'update':
                $id = intval($_POST['id']);
                $name = sanitize($_POST['name']);
                $description = sanitize($_POST['description']);
                
                $query = "UPDATE categories SET name = :name, description = :description WHERE id = :id";
                $stmt = $connection->prepare($query);
                $stmt->execute([
                    ':id' => $id,
                    ':name' => $name,
                    ':description' => $description
                ]);
                
                $_SESSION['success'] = "Category updated successfully!";
                break;
                
            case 'delete':
                $id = intval($_POST['id']);
                
                // Check if category has products
                $checkQuery = "SELECT COUNT(*) as count FROM products WHERE category_id = :id";
                $checkStmt = $connection->prepare($checkQuery);
                $checkStmt->execute([':id' => $id]);
                $productCount = $checkStmt->fetch(PDO::FETCH_ASSOC)['count'];
                
                if ($productCount > 0) {
                    $_SESSION['error'] = "Cannot delete category. There are $productCount products associated with this category.";
                } else {
                    $query = "DELETE FROM categories WHERE id = :id";
                    $stmt = $connection->prepare($query);
                    $stmt->execute([':id' => $id]);
                    $_SESSION['success'] = "Category deleted successfully!";
                }
                break;
        }
        header("Location: categories.php");
        exit();
    }
}

// Get all categories with product count
$query = "SELECT c.*, COUNT(p.id) as product_count 
          FROM categories c 
          LEFT JOIN products p ON c.id = p.category_id 
          GROUP BY c.id 
          ORDER BY c.name";
$categories = $connection->query($query)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Category Management - Inventory System</title>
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
                    <h2>Category Management</h2>
                    <button class="btn btn-primary" data-modal="addCategoryModal">
                        <i class="fas fa-plus"></i> Add Category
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
                    <div class="table-responsive">
                        <table class="table" id="categoriesTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Description</th>
                                    <th>Products Count</th>
                                    <th>Created Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $category): ?>
                                <tr>
                                    <td><?php echo $category['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($category['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($category['description'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="badge <?php echo $category['product_count'] > 0 ? 'badge-success' : 'badge-secondary'; ?>">
                                            <?php echo $category['product_count']; ?> products
                                        </span>
                                    </td>
                                    <td><?php echo date('Y-m-d', strtotime($category['created_at'])); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-warning edit-category" 
                                                data-id="<?php echo $category['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($category['name']); ?>"
                                                data-description="<?php echo htmlspecialchars($category['description']); ?>">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $category['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" 
                                                    onclick="return confirm('Are you sure you want to delete this category?')">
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
    
    <!-- Add Category Modal -->
    <div class="modal" id="addCategoryModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add New Category</h3>
                <button class="close-modal">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="form-group">
                        <label for="cat_name">Category Name *</label>
                        <input type="text" id="cat_name" name="name" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="cat_description">Description</label>
                        <textarea id="cat_description" name="description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary close-modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Category</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Category Modal -->
    <div class="modal" id="editCategoryModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Category</h3>
                <button class="close-modal">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" id="edit_cat_id" name="id">
                    
                    <div class="form-group">
                        <label for="edit_cat_name">Category Name *</label>
                        <input type="text" id="edit_cat_name" name="name" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_cat_description">Description</label>
                        <textarea id="edit_cat_description" name="description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary close-modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Category</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../assets/js/app.js"></script>
    <script>
    // Handle edit category button clicks
    document.querySelectorAll('.edit-category').forEach(button => {
        button.addEventListener('click', function() {
            const modal = document.getElementById('editCategoryModal');
            const data = this.dataset;
            
            // Fill form fields
            document.getElementById('edit_cat_id').value = data.id;
            document.getElementById('edit_cat_name').value = data.name;
            document.getElementById('edit_cat_description').value = data.description;
            
            // Show modal
            modal.classList.add('active');
        });
    });
    </script>
</body>
</html>