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

// Form validation
function validateSignupForm(formData) {
    const fullName = formData.get('fullName').trim();
    const email = formData.get('email').trim();
    const password = formData.get('password');
    const confirmPassword = formData.get('confirmPassword');
    const terms = formData.get('terms');

    hideError();
    hideSuccess();

    if (fullName.length < 2) {
        showError('Full name must be at least 2 characters long.');
        return false;
    }

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        showError('Please enter a valid email address.');
        return false;
    }

    if (!validatePassword(password)) {
        showError('Password does not meet the requirements.');
        return false;
    }

    if (password !== confirmPassword) {
        showError('Passwords do not match.');
        return false;
    }

    if (!terms) {
        showError('You must agree to the Terms of Service and Privacy Policy.');
        return false;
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
function handleSignup(event) {
    event.preventDefault();
    
    const btn = document.getElementById('signupBtn');
    const form = event.target;
    const formData = new FormData(form);
    
    if (!validateSignupForm(formData)) {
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
        showSuccess(result.message);
        form.reset();

        // Reset password requirements visual state
        updatePasswordRequirement('length', false);
        updatePasswordRequirement('uppercase', false);
        updatePasswordRequirement('lowercase', false);
        updatePasswordRequirement('number', false);

        // Auto-login immediately after signup
        autoLoginAfterSignup(userData);
    } else {
        showError(result.message || "Signup failed. Please try again.");
    }
})

    .catch(error => {
        console.error('Signup Error:', error);
        btn.classList.remove('loading');
        btn.textContent = 'Create Account';
        btn.disabled = false;
        showError("Something went wrong. Please check your connection and try again.");
    });
}

// Auto-login after signup
function autoLoginAfterSignup(userData) {
    const loginData = {
        email: userData.email,
        password: userData.password
    };

    fetch("../../Api/login_signup/login_api.php", {
        method: "POST",
        headers: { 
            "Content-Type": "application/json",
            "Accept": "application/json"
        },
        body: JSON.stringify(loginData)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success && result.data.roleID === 2) {
            sessionStorage.setItem('morebites_user', JSON.stringify(result.data));
            window.location.href = result.data.dashboardUrl;
        } else {
            window.location.href = 'login.html?message=account_created';
        }
    })
    .catch(error => {
        console.error('Auto-login failed:', error);
        window.location.href = 'login.html?message=account_created';
    });
}

// Real-time password validation
document.addEventListener('DOMContentLoaded', function() {
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirmPassword');
    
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
