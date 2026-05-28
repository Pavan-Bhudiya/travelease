<?php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ .'/../config/config.php';
requireLogin();

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM packages WHERE id = ? AND status = 'active'");
$stmt->execute([$id]);
$pkg = $stmt->fetch();
if (!$pkg) die("Package not available.");

// Fetch itinerary days
$days = $pdo->prepare("SELECT * FROM itinerary_days WHERE package_id = ? ORDER BY day_number");
$days->execute([$id]);
$itineraryDays = $days->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) die("CSRF token invalid.");

    $travel_date = $_POST['travel_date'];
    $persons     = (int)$_POST['number_of_persons'];
    $requests    = trim($_POST['special_requests']);

    // --- Dynamic Pricing Calculation (server‑side) ---
    $basePrice = $pkg['price'];
    $finalPricePerPerson = $basePrice;

    // Peak / Off‑Peak
    $travelMonth = date('n', strtotime($travel_date));
    $peakMonths = array_map('intval', explode(',', PEAK_MONTHS));
    if (in_array($travelMonth, $peakMonths)) {
        $finalPricePerPerson *= PEAK_MULTIPLIER;
    } else {
        $finalPricePerPerson *= OFF_PEAK_MULTIPLIER;
    }

    // Booking time discount/surcharge
    $today = new DateTime();
    $travelDateObj = new DateTime($travel_date);
    $daysDiff = $today->diff($travelDateObj)->days;

    if ($daysDiff >= EARLY_BIRD_DAYS) {
        $finalPricePerPerson *= (1 - EARLY_BIRD_DISCOUNT);
    } elseif ($daysDiff <= LAST_MINUTE_DAYS) {
        $finalPricePerPerson *= (1 + LAST_MINUTE_SURCHARGE);
    }

    // Group discount
    if ($persons >= GROUP_DISCOUNT_THRESHOLD) {
        $finalPricePerPerson -= GROUP_DISCOUNT_PER_PERSON;
        if ($finalPricePerPerson < 0) $finalPricePerPerson = 0;
    }

    $total = $finalPricePerPerson * $persons;

    // --- Validation ---
    if (empty($travel_date)) {
        $error = "Please select a travel date.";
    } else {
        $startDate = new DateTime($travel_date);
        $endDate   = clone $startDate;
        $endDate->modify('+' . ($pkg['duration'] - 1) . ' days');

        if (!empty($pkg['available_from']) && $startDate->format('Y-m-d') <= $pkg['available_from']) {
            $error = "Travel date must be after " . date('M d, Y', strtotime($pkg['available_from'])) . " (not on that date).";
        } elseif (!empty($pkg['available_to']) && $endDate->format('Y-m-d') > $pkg['available_to']) {
            $error = "The trip ends on " . $endDate->format('M d, Y') . ", which is after the package's available date (" . date('M d, Y', strtotime($pkg['available_to'])) . ").";
        } else {
            $overlap = $pdo->prepare("SELECT id FROM bookings WHERE package_id = ? AND travel_date = ? AND status != 'cancelled'");
            $overlap->execute([$id, $travel_date]);
            if ($overlap->fetch()) {
                $error = "This travel date is already booked by another customer. Please choose a different date.";
            }
        }
    }

    if (empty($error)) {
        $stmt = $pdo->prepare("INSERT INTO bookings (user_id, package_id, travel_date, number_of_persons, total_amount, special_requests) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$_SESSION['user_id'], $id, $travel_date, $persons, $total, $requests]);
        $booking_id = $pdo->lastInsertId();
        redirect(SITE_URL . "/customer/payment.php?booking_id=$booking_id");
    }
}
?>

<div class="book-page">
    <div class="container py-4">
        <div class="row g-5">
            <div class="col-lg-7">
                <img src="<?= SITE_URL ?>/uploads/<?= h($pkg['image']) ?>"
                     class="img-fluid rounded-4 shadow-sm mb-4"
                     alt="<?= h($pkg['name']) ?>"
                     onerror="this.onerror=null; this.src='<?= SITE_URL ?>/uploads/default.jpg';">

                <h1 class="fw-bold"><?= h($pkg['name']) ?></h1>
                <p class="text-muted">
                    <i class="bi bi-geo-alt-fill me-1"></i> <?= h($pkg['destination']) ?> · <?= $pkg['duration'] ?> days
                </p>
                <p><?= nl2br(h($pkg['description'])) ?></p>

                <?php if (!empty($itineraryDays)): ?>
                <h4 class="fw-bold mt-4"><i class="bi bi-list-ol me-2"></i>Itinerary Highlights</h4>
                <div class="itinerary-preview">
                    <?php foreach ($itineraryDays as $day): ?>
                    <div class="itinerary-day-item">
                        <h5>Day <?= $day['day_number'] ?>: <?= h($day['title']) ?></h5>
                        <p><?= h($day['description']) ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-5">
                <div class="booking-card-sticky">
                    <div class="card shadow-lg border-0">
                        <div class="card-body p-4">
                            <h5 class="fw-bold">Book This Tour</h5>

                            <!-- Original base price (shown if there is a dynamic adjustment) -->
                            <div id="priceBreakdown" style="display: none;">
                                <div class="mb-2">
                                    <span class="text-muted">Original price per person:</span>
                                    <span class="text-decoration-line-through">Ksh <span id="basePriceDisplay"><?= number_format($pkg['price'], 2) ?></span></span>
                                </div>
                                <div class="mb-2">
                                    <span class="fw-bold text-success fs-4" id="adjustedPriceDisplay">Ksh <?= number_format($pkg['price'], 2) ?></span> per person
                                </div>
                            </div>

                            <!-- Simple static display when no date selected -->
                            <div id="staticPrice" class="mb-3">
                                <span class="fw-bold text-success fs-4">Ksh <?= number_format($pkg['price'], 2) ?></span> <small class="text-muted">/ person</small>
                            </div>

                            <?php if ($error): ?>
                                <div class="alert alert-danger"><?= h($error) ?></div>
                            <?php endif; ?>

                            <form method="post" id="bookingForm">
                                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Travel Date (Start)</label>
                                    <input name="travel_date" id="travelDate" type="date" class="form-control"
                                           <?php if (!empty($pkg['available_from'])): ?>
                                               min="<?= $pkg['available_from'] ?>"
                                           <?php else: ?>
                                               min="<?= date('Y-m-d') ?>"
                                           <?php endif; ?>
                                           <?php if (!empty($pkg['available_to'])): ?>
                                               max="<?= date('Y-m-d', strtotime($pkg['available_to'] . ' - ' . ($pkg['duration'] - 1) . ' days')) ?>"
                                           <?php endif; ?>
                                           required>
                                    <small class="text-muted">
                                        Trip ends on <strong id="endDateDisplay">-</strong>
                                        (<?= $pkg['duration'] ?> days)
                                    </small>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Number of Persons</label>
                                    <input name="number_of_persons" id="numPersons" type="number" min="1" max="<?= $pkg['max_persons'] ?>" class="form-control" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Special Requests</label>
                                    <textarea name="special_requests" class="form-control" rows="2"></textarea>
                                </div>

                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span>Total</span>
                                    <span class="fw-bold fs-5 text-primary" id="totalDisplay">Ksh 0.00</span>
                                </div>

                                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                                    <i class="bi bi-cart-plus me-2"></i> Proceed to Payment
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Pass config from PHP to JavaScript
const basePrice = <?= $pkg['price'] ?>;
const packageDuration = <?= $pkg['duration'] ?>;

// Dynamic pricing rules
const peakMonths = [<?= PEAK_MONTHS ?>].map(Number);
const peakMultiplier = <?= PEAK_MULTIPLIER ?>;
const offPeakMultiplier = <?= OFF_PEAK_MULTIPLIER ?>;
const earlyBirdDays = <?= EARLY_BIRD_DAYS ?>;
const earlyBirdDiscount = <?= EARLY_BIRD_DISCOUNT ?>;
const lastMinuteDays = <?= LAST_MINUTE_DAYS ?>;
const lastMinuteSurcharge = <?= LAST_MINUTE_SURCHARGE ?>;
const groupThreshold = <?= GROUP_DISCOUNT_THRESHOLD ?>;
const groupDiscountPerPerson = <?= GROUP_DISCOUNT_PER_PERSON ?>;

const travelDateInput = document.getElementById('travelDate');
const endDateDisplay  = document.getElementById('endDateDisplay');
const numPersonsInput = document.getElementById('numPersons');
const totalDisplay    = document.getElementById('totalDisplay');
const staticPriceDiv  = document.getElementById('staticPrice');
const priceBreakdown  = document.getElementById('priceBreakdown');
const basePriceDisplay = document.getElementById('basePriceDisplay');
const adjustedPriceDisplay = document.getElementById('adjustedPriceDisplay');

function updateEndDate() {
    const startDate = travelDateInput.value;
    if (startDate) {
        let start = new Date(startDate + 'T00:00:00');
        start.setDate(start.getDate() + packageDuration - 1);
        const options = { year: 'numeric', month: 'short', day: 'numeric' };
        endDateDisplay.textContent = start.toLocaleDateString('en-KE', options);
    } else {
        endDateDisplay.textContent = '-';
    }
}

function calculateDynamicPrice() {
    const travelDate = travelDateInput.value;
    const persons = parseInt(numPersonsInput.value) || 0;
    let pricePerPerson = basePrice;

    if (travelDate) {
        // Hide static display, show breakdown
        staticPriceDiv.style.display = 'none';
        priceBreakdown.style.display = 'block';

        // Month multiplier
        const travelMonth = new Date(travelDate + 'T00:00:00').getMonth() + 1; // 1-12
        if (peakMonths.includes(travelMonth)) {
            pricePerPerson *= peakMultiplier;
        } else {
            pricePerPerson *= offPeakMultiplier;
        }

        // Booking time
        const today = new Date();
        today.setHours(0,0,0,0);
        const travel = new Date(travelDate + 'T00:00:00');
        travel.setHours(0,0,0,0);
        const daysDiff = Math.round((travel - today) / (1000 * 60 * 60 * 24));

        if (daysDiff >= earlyBirdDays) {
            pricePerPerson *= (1 - earlyBirdDiscount);
        } else if (daysDiff <= lastMinuteDays && daysDiff >= 0) {
            pricePerPerson *= (1 + lastMinuteSurcharge);
        }

        // Group discount
        if (persons >= groupThreshold) {
            pricePerPerson -= groupDiscountPerPerson;
            if (pricePerPerson < 0) pricePerPerson = 0;
        }

        basePriceDisplay.textContent = basePrice.toFixed(2);
        adjustedPriceDisplay.textContent = 'Ksh ' + pricePerPerson.toFixed(2);
    } else {
        // Reset to static view
        staticPriceDiv.style.display = 'block';
        priceBreakdown.style.display = 'none';
    }

    // Update total
    const total = pricePerPerson * persons;
    totalDisplay.textContent = 'Ksh ' + total.toFixed(2);
}

function updateTotal() {
    calculateDynamicPrice();
}

travelDateInput.addEventListener('change', function() {
    updateEndDate();
    calculateDynamicPrice();
});
numPersonsInput.addEventListener('input', calculateDynamicPrice);

// Initialize
updateEndDate();
calculateDynamicPrice();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>