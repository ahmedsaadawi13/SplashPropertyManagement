// FILE: /public/assets/js/main.js

// CSRF Token for AJAX requests
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

// Add CSRF token to all AJAX requests
if (csrfToken) {
    // For fetch API
    const originalFetch = window.fetch;
    window.fetch = function(...args) {
        if (args[1] && args[1].method && args[1].method !== 'GET') {
            args[1].headers = args[1].headers || {};
            args[1].headers['X-CSRF-Token'] = csrfToken;
        }
        return originalFetch.apply(this, args);
    };
}

// Auto-hide alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });
});

// Confirm delete actions
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('delete-btn') || e.target.closest('.delete-btn')) {
        if (!confirm('Are you sure you want to delete this item?')) {
            e.preventDefault();
            return false;
        }
    }
});

// Form validation helper
function validateForm(formId, rules) {
    const form = document.getElementById(formId);
    if (!form) return;

    form.addEventListener('submit', function(e) {
        let valid = true;
        const errors = [];

        for (const [field, rule] of Object.entries(rules)) {
            const input = form.querySelector(`[name="${field}"]`);
            if (!input) continue;

            if (rule.required && !input.value.trim()) {
                valid = false;
                errors.push(`${field} is required`);
            }

            if (rule.minLength && input.value.length < rule.minLength) {
                valid = false;
                errors.push(`${field} must be at least ${rule.minLength} characters`);
            }

            if (rule.email && !isValidEmail(input.value)) {
                valid = false;
                errors.push(`${field} must be a valid email address`);
            }
        }

        if (!valid) {
            e.preventDefault();
            alert('Please fix the following errors:\n' + errors.join('\n'));
        }
    });
}

function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

// Dynamic property/unit selectors
function setupPropertyUnitSelector() {
    const propertySelect = document.getElementById('property_id');
    const unitSelect = document.getElementById('unit_id');

    if (propertySelect && unitSelect) {
        propertySelect.addEventListener('change', function() {
            const propertyId = this.value;
            if (!propertyId) {
                unitSelect.innerHTML = '<option value="">Select a property first</option>';
                return;
            }

            // Fetch units for selected property
            fetch(`/api/properties/${propertyId}/units`, {
                headers: {
                    'X-API-KEY': 'demo_api_key_12345'
                }
            })
            .then(response => response.json())
            .then(data => {
                unitSelect.innerHTML = '<option value="">Select a unit</option>';
                if (data.data && data.data.length > 0) {
                    data.data.forEach(unit => {
                        const option = document.createElement('option');
                        option.value = unit.id;
                        option.textContent = `Unit ${unit.unit_number} - ${unit.status}`;
                        unitSelect.appendChild(option);
                    });
                }
            })
            .catch(error => console.error('Error fetching units:', error));
        });
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    setupPropertyUnitSelector();
});
