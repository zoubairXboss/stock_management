<aside class="sidebar">
    <div class="sidebar-header">
        <h2><i class="fas fa-warehouse"></i> Inventory</h2>
    </div>
    <nav class="sidebar-menu">
        <?php
        $current_page = basename($_SERVER['PHP_SELF']);
        $menu_items = [
            'dashboard.php' => ['Dashboard', 'fas fa-tachometer-alt'],
            'products.php' => ['Products', 'fas fa-boxes'],
            'categories.php' => ['Categories', 'fas fa-tags'],
            'suppliers.php' => ['Suppliers', 'fas fa-truck'],
            'stock.php' => ['Stock', 'fas fa-exchange-alt'],
            'reports.php' => ['Reports', 'fas fa-chart-bar']
        ];
        
        foreach ($menu_items as $page => $info) {
            $active = ($current_page == $page) ? 'active' : '';
            echo '<a href="' . $page . '" class="menu-item ' . $active . '">';
            echo '<i class="' . $info[1] . '"></i>';
            echo '<span>' . $info[0] . '</span>';
            echo '</a>';
        }
        ?>
    </nav>
</aside>