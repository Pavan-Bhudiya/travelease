<footer class="bg-dark text-white mt-auto py-4">
    <div class="container">
        <div class="row">
            <!-- Brand -->
            <div class="col-md-4 mb-3">
                <h5 class="fw-bold"><i class="bi bi-globe-americas me-2"></i>TravelEase</h5>
                <p class="text-white-50">Your trusted tour & travel management partner.</p>
            </div>

            <!-- Quick Links -->
            <div class="col-md-4 mb-3">
                <h5 class="fw-bold">Quick Links</h5>
                <ul class="list-unstyled">
                    <li><a href="<?= SITE_URL ?>" class="footer-link">Home</a></li>
                    <?php if (!isLoggedIn()): ?>
                        <li><a href="<?= SITE_URL ?>/auth/login.php" class="footer-link">Login</a></li>
                        <li><a href="<?= SITE_URL ?>/auth/register.php" class="footer-link">Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- Contact -->
            <div class="col-md-4 mb-3">
                <h5 class="fw-bold">Contact</h5>
                <ul class="list-unstyled text-white-50">
                    <li><i class="bi bi-envelope me-2"></i> info@travelease.com</li>
                    <li><i class="bi bi-telephone me-2"></i> +254 700 000 000</li>
                    <li><i class="bi bi-geo-alt me-2"></i> Nairobi, Kenya</li>
                </ul>
            </div>
        </div>

        <hr class="border-secondary opacity-25">
        <div class="text-center text-white-50 small">
            &copy; <?= date('Y') ?> TravelEase. All rights reserved.
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= SITE_URL ?>/assets/js/script.js"></script>
</body>
</html>