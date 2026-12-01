    </main>

    <!-- Footer -->
    <footer class="site-footer">
        <div class="footer-content">
            <div class="footer-section">
                <a href="<?= e(url('index.php')) ?>" class="footer-logo">
                    <i class="fa-solid fa-paw"></i> Can Dostum
                </a>
                <p>Her can bir yuvayı hak eder. Sokak hayvanlarını sahiplenin, sevin.</p>
            </div>
            <div class="footer-section">
                <h4>Menü</h4>
                <ul>
                    <li><a href="<?= e(url('index.php')) ?>">Anasayfa</a></li>
                    <li><a href="<?= e(url('listings.php')) ?>">İlanlar</a></li>
                    <?php if (isLoggedIn()): ?>
                        <li><a href="<?= e(url('create-listing.php')) ?>">İlan Ver</a></li>
                        <li><a href="<?= e(url('my-listings.php')) ?>">İlanlarım</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            <div class="footer-section">
                <h4>İletişim</h4>
                <p><i class="fa-solid fa-envelope"></i> info@candostum.com</p>
                <p><i class="fa-solid fa-phone"></i> +90 850 000 00 00</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> Can Dostum - Tüm hakları saklıdır.</p>
        </div>
    </footer>

    <script src="<?= e(url('assets/js/main.js')) ?>?v=<?= filemtime(__DIR__ . '/../assets/js/main.js') ?>"></script>
</body>
</html>
