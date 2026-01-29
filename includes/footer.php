    </div> <!-- End Content -->
    <div style="text-align: center; padding: 20px; color: #6b7280; font-size: 0.9rem;">
        Developed By <a href="https://skill.monster">Naqash Afzal</a>
    </div>
</div> <!-- End Main Content -->

<!-- Mobile Bottom Navigation -->
<div class="mobile-bottom-nav">
    <a href="index.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">
        <i class="fas fa-home"></i>
        <span>Home</span>
    </a>
    <a href="pos.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'pos.php' ? 'active' : '' ?>">
        <i class="fas fa-cash-register"></i>
        <span>POS</span>
    </a>
    <a href="products.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : '' ?>">
        <i class="fas fa-box"></i>
        <span>Products</span>
    </a>
    <a href="#" class="nav-item" id="mobileMenuBtn">
        <i class="fas fa-bars"></i>
        <span>Menu</span>
    </a>
    <a href="#" class="nav-item" id="darkModeToggle">
        <i class="fas fa-moon"></i>
        <span>Theme</span>
    </a>
</div>

<script src="assets/js/script.js"></script>
</body>
</html>
