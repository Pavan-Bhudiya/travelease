

// Check payment status via AJAX
function checkPayment(bookingId) {
    const statusEl = document.getElementById('payment-status');
    const buttonEl = document.querySelector('button[onclick="checkPayment"]');
    
    if (statusEl) {
        statusEl.innerHTML = '<span class="text-info"><span class="spinner"></span> Checking payment status...</span>';
    }
    
    if (buttonEl) {
        buttonEl.disabled = true;
    }
    
    fetch(`check_payment.php?booking_id=${bookingId}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (statusEl) {
                if (data.status === 'completed') {
                    statusEl.innerHTML = `
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle-fill"></i> 
                            Payment successful! Receipt: ${data.receipt || 'N/A'}
                        </div>
                    `;
                    // Reload after 2 seconds
                    setTimeout(() => {
                        location.reload();
                    }, 2000);
                } else if (data.status === 'cancelled') {
                    statusEl.innerHTML = `
                        <div class="alert alert-danger">
                            <i class="bi bi-x-circle-fill"></i> 
                            Payment cancelled or failed. Please try again.
                        </div>
                    `;
                } else if (data.status === 'pending') {
                    statusEl.innerHTML = `
                        <div class="alert alert-warning">
                            <i class="bi bi-hourglass-split"></i> 
                            Payment still pending. Please check your phone and enter PIN.
                        </div>
                    `;
                } else {
                    statusEl.innerHTML = `
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle-fill"></i> 
                            ${data.message || 'Unknown status'}
                        </div>
                    `;
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            if (statusEl) {
                statusEl.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle-fill"></i> 
                        Error checking payment. Please try again.
                    </div>
                `;
            }
        })
        .finally(() => {
            if (buttonEl) {
                buttonEl.disabled = false;
            }
        });
}

// Auto-check payment status every 5 seconds if on payment page
document.addEventListener('DOMContentLoaded', function() {
    const paymentCheckBtn = document.querySelector('[onclick^="checkPayment"]');
    if (paymentCheckBtn) {
        const bookingId = paymentCheckBtn.getAttribute('onclick').match(/\d+/)[0];
        if (bookingId) {
            // Check immediately
            checkPayment(bookingId);
            // Then check every 5 seconds
            setInterval(() => checkPayment(bookingId), 5000);
        }
    }
});

// Confirm before delete
function confirmDelete(message) {
    return confirm(message || 'Are you sure you want to delete this item?');
}

// Format currency
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-KE', {
        style: 'currency',
        currency: 'KES',
        minimumFractionDigits: 2
    }).format(amount);
}

// Date formatting
function formatDate(dateString) {
    const options = { year: 'numeric', month: 'long', day: 'numeric' };
    return new Date(dateString).toLocaleDateString('en-KE', options);
}

// Form validation helper
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return true;
    
    const inputs = form.querySelectorAll('input[required], textarea[required], select[required]');
    let isValid = true;
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.classList.add('is-invalid');
            isValid = false;
        } else {
            input.classList.remove('is-invalid');
        }
    });
    
    return isValid;
}

// Phone number formatting for M-Pesa
function formatPhoneNumber(input) {
    let value = input.value.replace(/\D/g, '');
    
    // Convert 07xx to 2547xx
    if (value.startsWith('0')) {
        value = '254' + value.substring(1);
    }
    // Remove leading +
    if (value.startsWith('+')) {
        value = value.substring(1);
    }
    
    input.value = value;
}

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});

// Print itinerary
function printItinerary() {
    window.print();
}

// Toggle password visibility
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    if (input.type === 'password') {
        input.type = 'text';
    } else {
        input.type = 'password';
    }
}