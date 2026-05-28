<?php require_once 'includes/header.php'; ?>

<!-- HERO SECTION -->
<section class="hero-section text-white text-center">
    <div class="container py-5">
        <div class="row align-items-center">
            <div class="col-lg-8 mx-auto">
                <h1 class="display-4 fw-bold mb-3">Discover the World with <span style="color:#facc15">TravelEase</span></h1>
                <p class="lead mb-4">Handcrafted tours, seamless bookings, and unforgettable adventures.</p>
                <div class="d-flex gap-3 justify-content-center">
                    <a href="<?= SITE_URL ?>/auth/register.php" class="btn btn-light btn-lg px-4 fw-semibold">
                        <i class="bi bi-person-plus me-2"></i> Get Started
                    </a>
                    <a href="#packages" class="btn btn-outline-light btn-lg px-4">
                        <i class="bi bi-compass me-2"></i> Explore Packages
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FEATURES SECTION -->
<section class="py-5 bg-white">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold">Why Travel with Us</h2>
            <p class="text-muted">We make your journey stress‑free from start to finish.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100 p-4 text-center">
                    <div class="mb-3">
                        <i class="bi bi-shield-check fs-1 text-primary"></i>
                    </div>
                    <h5>Secure Bookings</h5>
                    <p class="text-muted">Your payments and data are protected with industry‑standard encryption.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100 p-4 text-center">
                    <div class="mb-3">
                        <i class="bi bi-phone fs-1 text-primary"></i>
                    </div>
                    <h5>M‑Pesa Integration</h5>
                    <p class="text-muted">Pay instantly using Kenya’s most trusted mobile money service.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100 p-4 text-center">
                    <div class="mb-3">
                        <i class="bi bi-headset fs-1 text-primary"></i>
                    </div>
                    <h5>24/7 Support</h5>
                    <p class="text-muted">Our support team is always ready to assist you with any inquiry.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FEATURED PACKAGES -->
<section id="packages" class="py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold">Our Top Tours</h2>
            <p class="text-muted">Handpicked experiences just for you</p>
        </div>
        <div class="row">
            <?php
            $stmt = $pdo->query("SELECT * FROM packages WHERE status = 'active' ORDER BY created_at DESC LIMIT 3");
            while ($pkg = $stmt->fetch()):
            ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <img src="<?= SITE_URL ?>/uploads/<?= h($pkg['image']) ?>" class="card-img-top" … onerror="this.onerror=null; this.src='<?= SITE_URL ?>/uploads/default.jpg';">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?= h($pkg['name']) ?></h5>
                            <p class="card-text flex-grow-1"><?= h(substr($pkg['description'], 0, 100)) ?>...</p>
                            <div class="mb-2">
                                <span class="badge bg-primary"><?= h($pkg['destination']) ?></span>
                                <span class="badge bg-secondary"><?= $pkg['duration'] ?> days</span>
                            </div>
                            <div class="price-tag mt-auto">Ksh <?= number_format($pkg['price'], 2) ?> <small class="text-muted">/person</small></div>
                            <a href="customer/book.php?id=<?= $pkg['id'] ?>" class="btn btn-primary mt-3">
                                <i class="bi bi-cart-plus me-1"></i> Book Now
                            </a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
        <div class="text-center mt-3">
            <a href="auth/login.php" class="btn btn-outline-primary btn-lg">
                View All Packages <i class="bi bi-arrow-right ms-2"></i>
            </a>
        </div>
    </div>
</section>

<!-- STATS & TESTIMONIALS -->
<section class="py-5 bg-white">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4 text-center">
                <div class="h1 fw-bold text-primary">
                    <?= $pdo->query("SELECT COUNT(*) FROM packages WHERE status='active'")->fetchColumn() ?>
                </div>
                <p class="text-muted">Active Packages</p>
            </div>
            <div class="col-md-4 text-center">
                <div class="h1 fw-bold text-primary">
                    <?= $pdo->query("SELECT COUNT(*) FROM bookings WHERE payment_status='paid'")->fetchColumn() ?>
                </div>
                <p class="text-muted">Happy Travelers</p>
            </div>
            <div class="col-md-4 text-center">
                <div class="h1 fw-bold text-primary">
                    <?= $pdo->query("SELECT COUNT(*) FROM enquiries")->fetchColumn() ?>
                </div>
                <p class="text-muted">Support Tickets Solved</p>
            </div>
        </div>

        <hr class="my-5">

        <div class="text-center mb-4">
            <h2 class="fw-bold">What Our Clients Say</h2>
        </div>
        <div class="row">
            <div class="col-md-4 mb-3">
                <blockquote class="border-start border-4 border-primary ps-3">
                    <p class="mb-1">“TravelEase made our safari effortless. From booking to the final game drive, everything was perfect.”</p>
                    <footer class="blockquote-footer">Jane M., Nairobi</footer>
                </blockquote>
            </div>
            <div class="col-md-4 mb-3">
                <blockquote class="border-start border-4 border-primary ps-3">
                    <p class="mb-1">“Paying with M‑Pesa was instant. I got my itinerary immediately. Highly recommended!”</p>
                    <footer class="blockquote-footer">David K., Mombasa</footer>
                </blockquote>
            </div>
            <div class="col-md-4 mb-3">
                <blockquote class="border-start border-4 border-primary ps-3">
                    <p class="mb-1">“The support team replied to my query within minutes. True 24/7 service.”</p>
                    <footer class="blockquote-footer">Amina S., Kisumu</footer>
                </blockquote>
            </div>
        </div>
    </div>
</section>

<!-- CALL TO ACTION -->
<section class="py-5 bg-primary text-white text-center">
    <div class="container">
        <h2 class="fw-bold mb-3">Ready to Start Your Adventure?</h2>
        <p class="lead mb-4">Create your free account and explore our exclusive tour packages.</p>
        <a href="<?= SITE_URL ?>/auth/register.php" class="btn btn-light btn-lg px-5 fw-semibold">
            <i class="bi bi-person-plus me-2"></i> Sign Up Now
        </a>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>