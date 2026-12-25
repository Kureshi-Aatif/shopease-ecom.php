<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-col">
                <h3><i class="fas fa-shopping-bag"></i> <?= SITE_NAME ?></h3>
                <p>Your one-stop destination for quality products at the best prices.</p>
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
            <div class="footer-col">
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="<?= SITE_URL ?>/user/dashboard.php">Home</a></li>
                    <li><a href="<?= SITE_URL ?>/user/products.php">Shop</a></li>
                    <li><a href="<?= SITE_URL ?>/user/cart.php">Cart</a></li>
                    <li><a href="<?= SITE_URL ?>/user/orders.php">My Orders</a></li>
                    <li><a href="<?= SITE_URL ?>/user/support.php">Customer Support</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Categories</h4>
                <ul>
                    <li><a href="<?= SITE_URL ?>/user/products.php?cat=electronics">Electronics</a></li>
                    <li><a href="<?= SITE_URL ?>/user/products.php?cat=clothing">Clothing</a></li>
                    <li><a href="<?= SITE_URL ?>/user/products.php?cat=books">Books</a></li>
                    <li><a href="<?= SITE_URL ?>/user/products.php?cat=home-kitchen">Home & Kitchen</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Contact</h4>
                <ul class="contact-list">
                    <li><i class="fas fa-map-marker-alt"></i> 123 Main Street, City</li>
                    <li><i class="fas fa-phone"></i> +91 98765 43210</li>
                    <li><i class="fas fa-envelope"></i> support@shopease.com</li>
                    <li><i class="fas fa-clock"></i> Mon–Sat, 9am–6pm</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.</p>
        </div>
    </div>
</footer>
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
