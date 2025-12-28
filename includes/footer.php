<?php if (defined('SHOW_FOOTER') && SHOW_FOOTER): ?>
<footer class="footer">
    <div class="footer-content">
        <p>&copy; <?php echo date('Y'); ?> Inventory Management System. All rights reserved.</p>
        <p>Version 1.0.0 | <a href="#" class="footer-link">Help</a> | <a href="#" class="footer-link">Privacy Policy</a></p>
    </div>
</footer>

<style>
.footer {
    margin-top: auto;
    padding: 20px;
    background: var(--secondary-color);
    color: white;
    text-align: center;
    border-top: 1px solid rgba(255,255,255,0.1);
}

.footer-content {
    max-width: 1200px;
    margin: 0 auto;
}

.footer p {
    margin: 5px 0;
    color: #bdc3c7;
    font-size: 14px;
}

.footer-link {
    color: var(--primary-color);
    text-decoration: none;
    transition: var(--transition);
}

.footer-link:hover {
    color: white;
    text-decoration: underline;
}
</style>
<?php endif; ?>