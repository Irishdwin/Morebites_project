// Complete signup functionality with validation and authentication

// Password validation functions
function validatePassword(password) {
    const requirements = {
        length: password.length >= 8,
        uppercase: /[A-Z]/.test(password),
        lowercase: /[a-z]/.test(password),
        number: /\d/.test(password)
    };

    // Update visual indicators
    updatePasswordRequirement('length', requirements.length);
    updatePasswordRequirement('uppercase', requirements.uppercase);
    updatePasswordRequirement('lowercase', requirements.lowercase);
    updatePasswordRequirement('number', requirements.number);

    return Object.values(requirements).every(req => req);
}

function updatePasswordRequirement(id, isValid) {
    const element = document.getElementById(id);
    if (element) {
        if (isValid) {
            element.classList.add('valid');
            element.style.color = '#28a745';
        } else {
            element.classList.remove('valid');
            element.style.color = '#6c757d';
        }
    }
}

// Password toggle functionality
function togglePassword(inputId, iconId) {
    const passwordInput = document.getElementById(inputId);
    const toggleIcon = document.querySelector(`#${iconId} i`);
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleIcon.className = 'fas fa-eye-slash';
    } else {
        passwordInput.type = 'password';
        toggleIcon.className = 'fas fa-eye';
    }
}

// Comprehensive form validation
async function validateSignupForm(formData) {
    const fullName = formData.get('fullName').trim();
    const email = formData.get('email').trim();
    const password = formData.get('password');
    const confirmPassword = formData.get('confirmPassword');
    const phone = formData.get('phone') ? formData.get('phone').trim() : '';
    const address = formData.get('address') ? formData.get('address').trim() : '';
    const terms = formData.get('terms');

    hideError();
    hideSuccess();

    // 1. Required field validation
    if (!fullName || !email || !password) {
        showError('Full name, email, and password are required.');
        return false;
    }

    // 2. Full name validation
    if (fullName.length < 2) {
        showError('Full name must be at least 2 characters long.');
        return false;
    }
    
    if (fullName.length > 100) {
        showError('Full name cannot exceed 100 characters.');
        return false;
    }
    
    // Check for valid name characters
    if (!/^[a-zA-Z\s\-\'\.]+$/.test(fullName)) {
        showError('Full name can only contain letters, spaces, hyphens, apostrophes, and periods.');
        return false;
    }
    
    // Check for consecutive spaces or invalid patterns
    if (/\s{2,}/.test(fullName) || /^[\s\-\.\']+$/.test(fullName)) {
        showError('Full name contains invalid characters or patterns.');
        return false;
    }

    // 3. Email validation
    if (email.length === 0) {
        showError('Email cannot be empty.');
        return false;
    }
    
    if (email.length > 255) {
        showError('Email address is too long.');
        return false;
    }

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        showError('Please enter a valid email address.');
        return false;
    }

    // Additional email format checks
    if (/[<>"']/.test(email)) {
        showError('Email contains invalid characters.');
        return false;
    }

    // Check if email already exists
    try {
        const response = await fetch(`../../Api/login_signup/check_email.php?email=${encodeURIComponent(email)}`);
        const data = await response.json();
        
        if (data.success && data.exists) {
            showError(data.message);
            return false;
        }
    } catch (error) {
        console.error('Email validation error:', error);
        showError('Error validating email. Please try again.');
        return false;
    }

    // 4. Password validation
    if (!validatePassword(password)) {
        showError('Password does not meet the requirements.');
        return false;
    }
    
    if (password.length > 128) {
        showError('Password is too long.');
        return false;
    }
    
    // Check for common weak passwords
    const weakPasswords = ['password', '12345678', 'qwerty123', 'abc12345', 'password123'];
    if (weakPasswords.includes(password.toLowerCase())) {
        showError('Password is too common. Please choose a stronger password.');
        return false;
    }

    if (password !== confirmPassword) {
        showError('Passwords do not match.');
        return false;
    }

    // 5. Phone validation (if provided)
    if (phone && phone.length > 0) {
        if (phone.length < 7 || phone.length > 20) {
            showError('Phone number must be between 7 and 20 characters.');
            return false;
        }
        
        if (!/^[\d\s\-\+\(\)]+$/.test(phone)) {
            showError('Phone number contains invalid characters.');
            return false;
        }
    }

    // 6. Address validation (if provided)
    if (address && address.length > 0) {
        if (address.length > 500) {
            showError('Address is too long.');
            return false;
        }
        
        if (/<script|javascript:|on\w+\s*=/i.test(address)) {
            showError('Address contains invalid content.');
            return false;
        }
    }

    // 7. Terms validation
    if (!terms) {
        showError('You must agree to the Terms of Service and Privacy Policy.');
        return false;
    }

    // 8. Security checks
    const suspiciousPatterns = ['union', 'select', 'insert', 'update', 'delete', 'drop', 'create', 'alter'];
    const allInput = (fullName + ' ' + email + ' ' + password).toLowerCase();
    for (const pattern of suspiciousPatterns) {
        if (allInput.includes(pattern)) {
            showError('Invalid characters detected in input.');
            return false;
        }
    }

    return true;
}

// Error / Success Messages
function showError(message) {
    const errorDiv = document.getElementById('errorMessage');
    errorDiv.textContent = message;
    errorDiv.style.display = 'block';
    errorDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    setTimeout(() => hideError(), 5000);
}

function hideError() {
    const errorDiv = document.getElementById('errorMessage');
    errorDiv.style.display = 'none';
}

function showSuccess(message) {
    const successDiv = document.getElementById('successMessage');
    successDiv.textContent = message;
    successDiv.style.display = 'block';
    successDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function hideSuccess() {
    const successDiv = document.getElementById('successMessage');
    successDiv.style.display = 'none';
}

// Main signup handler
async function handleSignup(event) {
    event.preventDefault();
    
    const btn = document.getElementById('signupBtn');
    const form = event.target;
    const formData = new FormData(form);
    
    if (!(await validateSignupForm(formData))) {
        return;
    }
    
    btn.classList.add('loading');
    btn.textContent = '';
    btn.disabled = true;
    
    const userData = {
        fullName: formData.get('fullName').trim(),
        email: formData.get('email').trim().toLowerCase(),
        phone: formData.get('phone') ? formData.get('phone').trim() : null,
        address: formData.get('address').trim() || null,
        password: formData.get('password')
    };
    
    fetch("../../Api/login_signup/signup_api.php", {
        method: "POST",
        headers: { 
            "Content-Type": "application/json",
            "Accept": "application/json"
        },
        body: JSON.stringify(userData)
    })
    .then(response => {
        if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
        return response.json();
    })
    .then(result => {
    // Debug log to check what API returned
    console.log("Signup API response:", result);

    // Reset button state
    btn.classList.remove('loading');
    btn.textContent = 'Create Account';
    btn.disabled = false;
    
    if (result.success) {
        showSuccess(result.message + ' You can now sign in with your credentials.');
        form.reset();

        // Reset password requirements visual state
        updatePasswordRequirement('length', false);
        updatePasswordRequirement('uppercase', false);
        updatePasswordRequirement('lowercase', false);
        updatePasswordRequirement('number', false);

        // Hide email validation message
        hideEmailValidation();

        // Show a link to login page instead of automatic redirect
        setTimeout(() => {
            const successDiv = document.getElementById('successMessage');
            if (successDiv) {
                successDiv.innerHTML = `
                    ${result.message} You can now sign in with your credentials.<br>
                    <a href="../../login.html" style="color: #007bff; text-decoration: underline; margin-top: 10px; display: inline-block;">
                        Click here to sign in
                    </a>
                `;
            }
        }, 1000);
    } else {
        showError(result.message || "Signup failed. Please try again.");
        
        // Clear any success states and keep user on signup page
        hideEmailValidation();
    }
})

    .catch(error => {
        console.error('Signup Error:', error);
        btn.classList.remove('loading');
        btn.textContent = 'Create Account';
        btn.disabled = false;
        showError("Something went wrong. Please check your connection and try again.");
        
        // Clear any validation states and keep user on signup page
        hideEmailValidation();
    });
}

// Auto-login after signup (currently disabled)
function autoLoginAfterSignup(userData) {
    // Auto-login is disabled; users stay on signup page with success message and login link
}

// Real-time email validation
let emailValidationTimeout;
function validateEmailRealTime(email) {
    clearTimeout(emailValidationTimeout);
    
    if (!email || email.length < 5) {
        hideEmailValidation();
        return;
    }
    
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        showEmailValidation('Invalid email format', 'error');
        return;
    }
    
    // Show loading state
    showEmailValidation('Checking email availability...', 'loading');
    
    emailValidationTimeout = setTimeout(async () => {
        try {
            const response = await fetch(`../../Api/login_signup/check_email.php?email=${encodeURIComponent(email)}`);
            const data = await response.json();
            
            if (data.success) {
                if (data.exists) {
                    showEmailValidation(data.message, 'error');
                } else {
                    showEmailValidation(data.message, 'success');
                }
            } else {
                showEmailValidation('Error checking email', 'error');
            }
        } catch (error) {
            console.error('Email validation error:', error);
            showEmailValidation('Error checking email', 'error');
        }
    }, 500); // Debounce for 500ms
}

function showEmailValidation(message, type) {
    let validationDiv = document.getElementById('emailValidation');
    if (!validationDiv) {
        const emailInput = document.getElementById('email');
        if (emailInput) {
            validationDiv = document.createElement('div');
            validationDiv.id = 'emailValidation';
            validationDiv.style.cssText = 'font-size: 0.875rem; margin-top: 0.25rem; padding: 0.25rem 0.5rem; border-radius: 0.25rem;';
            emailInput.parentNode.appendChild(validationDiv);
        }
    }
    
    if (validationDiv) {
        validationDiv.textContent = message;
        validationDiv.style.display = 'block';
        
        // Remove existing classes
        validationDiv.classList.remove('text-success', 'text-danger', 'text-warning');
        
        // Add appropriate class based on type
        switch (type) {
            case 'success':
                validationDiv.classList.add('text-success');
                validationDiv.style.color = '#28a745';
                break;
            case 'error':
                validationDiv.classList.add('text-danger');
                validationDiv.style.color = '#dc3545';
                break;
            case 'loading':
                validationDiv.classList.add('text-warning');
                validationDiv.style.color = '#ffc107';
                break;
        }
    }
}

function hideEmailValidation() {
    const validationDiv = document.getElementById('emailValidation');
    if (validationDiv) {
        validationDiv.style.display = 'none';
    }
}

// Real-time password validation
document.addEventListener('DOMContentLoaded', function() {
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirmPassword');
    const emailInput = document.getElementById('email');
    
    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            validatePassword(this.value);
        });
    }
    
    if (confirmPasswordInput) {
        confirmPasswordInput.addEventListener('input', function() {
            const password = passwordInput.value;
            const confirmPassword = this.value;
            this.style.borderColor = (confirmPassword && password !== confirmPassword) ? '#e74c3c' : '#e9ecef';
        });
    }
    
    if (emailInput) {
        emailInput.addEventListener('input', function() {
            validateEmailRealTime(this.value.trim());
        });
        
        emailInput.addEventListener('blur', function() {
            if (this.value.trim()) {
                validateEmailRealTime(this.value.trim());
            }
        });
    }

    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('message') === 'login_required') {
        showError('Please create an account to access the dashboard.');
    }
});

// Form enhancements
function enhanceFormExperience() {
    const inputs = document.querySelectorAll('input, textarea');
    inputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.classList.add('focused');
        });
        input.addEventListener('blur', function() {
            if (!this.value) this.parentElement.classList.remove('focused');
        });
        if (input.value) {
            input.parentElement.classList.add('focused');
        }
    });
}
document.addEventListener('DOMContentLoaded', enhanceFormExperience);

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.key === 'Enter') {
        const form = document.getElementById('signupForm');
        if (form) form.dispatchEvent(new Event('submit'));
    }
});

// Phone formatting
function formatPhoneNumber(input) {
    let value = input.value.replace(/\D/g, '');
    if (value.length >= 11) {
        value = value.substring(0, 11);
        value = value.replace(/(\d{4})(\d{3})(\d{4})/, '$1-$2-$3');
    }
    input.value = value;
}
document.addEventListener('DOMContentLoaded', function() {
    const phoneInput = document.getElementById('phone');
    if (phoneInput) {
        // Allow any phone format: do not auto-format
    }
});

console.log('Signup functionality loaded successfully with auto-login!');
