/**
 * MoreBites Signup Module
 * ES6 Module for user registration functionality
 */

// Configuration
const CONFIG = {
    API_BASE_URL: '../../Api/login_signup',
    PASSWORD_MIN_LENGTH: 8,
    PASSWORD_REGEX: {
        UPPERCASE: /[A-Z]/,
        LOWERCASE: /[a-z]/,
        NUMBER: /\d/
    },
    EMAIL_REGEX: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
    PHONE_REGEX: /^09\d{9}$/
};

/**
 * Password validation utility
 */
class PasswordValidator {
    static validate(password) {
        const requirements = {
            length: password.length >= CONFIG.PASSWORD_MIN_LENGTH,
            uppercase: CONFIG.PASSWORD_REGEX.UPPERCASE.test(password),
            lowercase: CONFIG.PASSWORD_REGEX.LOWERCASE.test(password),
            number: CONFIG.PASSWORD_REGEX.NUMBER.test(password)
        };

        return {
            isValid: Object.values(requirements).every(req => req),
            requirements
        };
    }

    static updateVisualIndicators(requirements) {
        Object.entries(requirements).forEach(([key, isValid]) => {
            const element = document.getElementById(key);
            if (element) {
                element.classList.toggle('valid', isValid);
                element.style.color = isValid ? '#28a745' : '#6c757d';
            }
        });
    }
}

/**
 * Form validation utility
 */
class FormValidator {
    static validateSignupForm(formData) {
        const errors = [];
        const data = {
            fullName: formData.get('fullName')?.trim() || '',
            email: formData.get('email')?.trim() || '',
            phone: formData.get('phone')?.trim() || '',
            address: formData.get('address')?.trim() || '',
            password: formData.get('password') || '',
            confirmPassword: formData.get('confirmPassword') || '',
            terms: formData.get('terms')
        };

        // 1. Required field validation
        if (!data.fullName || !data.email || !data.password) {
            errors.push('❌ All required fields must be filled. Full name, email, and password are mandatory.');
        }

        // 2. Full name validation - STRICT
        if (data.fullName) {
            if (data.fullName.length < 2) {
                errors.push('❌ Full name must be at least 2 characters long.');
            }
            if (data.fullName.length > 100) {
                errors.push('❌ Full name cannot exceed 100 characters.');
            }
            if (!/^[a-zA-Z\s\-\'\.]+$/.test(data.fullName)) {
                errors.push('❌ Full name can only contain letters, spaces, hyphens, apostrophes, and periods.');
            }
            if (/\s{2,}/.test(data.fullName)) {
                errors.push('❌ Full name cannot contain multiple consecutive spaces.');
            }
            if (/^[\s\-\.\']+$/.test(data.fullName)) {
                errors.push('❌ Full name cannot consist only of spaces, hyphens, periods, or apostrophes.');
            }
        }

        // 3. Email validation - STRICT
        if (data.email) {
            if (!CONFIG.EMAIL_REGEX.test(data.email)) {
                errors.push('❌ Please enter a valid email address.');
            }
            if (data.email.length > 255) {
                errors.push('❌ Email address is too long (maximum 255 characters).');
            }
            if (/[<>"']/.test(data.email)) {
                errors.push('❌ Email contains invalid characters.');
            }
            if (/\.{2,}|@{2,}/.test(data.email)) {
                errors.push('❌ Email format is invalid.');
            }
            if (/^\.|\.$/.test(data.email)) {
                errors.push('❌ Email cannot start or end with a dot.');
            }
        }

        // 4. Phone validation - STRICT (if provided)
        if (data.phone) {
            if (data.phone.length < 7 || data.phone.length > 20) {
                errors.push('❌ Phone number must be between 7 and 20 characters.');
            }
            if (!/^[\d\s\-\+\(\)]+$/.test(data.phone)) {
                errors.push('❌ Phone number contains invalid characters.');
            }
            const phoneDigits = data.phone.replace(/[^\d]/g, '');
            if (/^(.)\1+$/.test(phoneDigits)) {
                errors.push('❌ Phone number cannot consist of repeated digits.');
            }
            if (/^(000|111|222|333|444|555|666|777|888|999)/.test(phoneDigits)) {
                errors.push('❌ Please enter a valid phone number.');
            }
        }

        // 5. Address validation - STRICT (if provided)
        if (data.address) {
            if (data.address.length > 500) {
                errors.push('❌ Address is too long (maximum 500 characters).');
            }
            if (data.address.length < 5) {
                errors.push('❌ Address is too short. Please provide a complete address.');
            }
            if (/^(.)\1+$/.test(data.address)) {
                errors.push('❌ Address cannot consist of repeated characters.');
            }
            if (/^\d+$/.test(data.address)) {
                errors.push('❌ Address cannot consist only of numbers.');
            }
        }

        // 6. Password validation - STRICT
        const passwordValidation = PasswordValidator.validate(data.password);
        if (!passwordValidation.isValid) {
            errors.push('❌ Password does not meet the requirements.');
        }

        // Check for weak passwords
        const weakPasswords = [
            'password', '12345678', 'qwerty123', 'abc12345', 'password123',
            'admin123', 'user123', 'test123', 'demo123', 'sample123'
        ];
        if (weakPasswords.includes(data.password.toLowerCase())) {
            errors.push('❌ Password is too common and easily guessable.');
        }

        // Check for repeated characters
        if (/^(.)\1+$/.test(data.password)) {
            errors.push('❌ Password cannot consist of repeated characters.');
        }

        // Check for sequential patterns
        if (/123456|234567|345678|456789|567890|abcdef|bcdefg|cdefgh|defghi|efghij|fghijk|ghijkl|hijklm|ijklmn|jklmno|klmnop|lmnopq|mnopqr|nopqrs|opqrst|pqrstu|qrstuv|rstuvw|stuvwx|tuvwxy|uvwxyz/.test(data.password.toLowerCase())) {
            errors.push('❌ Password contains sequential patterns.');
        }

        // 7. Confirm password validation
        if (data.password !== data.confirmPassword) {
            errors.push('❌ Passwords do not match.');
        }

        // 8. Terms validation
        if (!data.terms) {
            errors.push('❌ You must agree to the Terms of Service and Privacy Policy.');
        }

        return {
            isValid: errors.length === 0,
            errors,
            data
        };
    }
}

/**
 * UI utility for messages and interactions
 */
class UIManager {
    static showError(message) {
        const errorDiv = document.getElementById('errorMessage');
        const successDiv = document.getElementById('successMessage');
        
        if (successDiv) successDiv.style.display = 'none';
        if (errorDiv) {
            errorDiv.textContent = message;
            errorDiv.style.display = 'block';
            errorDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            setTimeout(() => this.hideError(), 5000);
        }
    }

    static showSuccess(message) {
        const errorDiv = document.getElementById('errorMessage');
        const successDiv = document.getElementById('successMessage');
        
        if (errorDiv) errorDiv.style.display = 'none';
        if (successDiv) {
            successDiv.textContent = message;
            successDiv.style.display = 'block';
            successDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    static hideError() {
        const errorDiv = document.getElementById('errorMessage');
        if (errorDiv) errorDiv.style.display = 'none';
    }

    static hideSuccess() {
        const successDiv = document.getElementById('successMessage');
        if (successDiv) successDiv.style.display = 'none';
    }

    static setButtonLoading(button, isLoading, originalText = 'Create Account') {
        if (isLoading) {
            button.classList.add('loading');
            button.textContent = '';
            button.disabled = true;
        } else {
            button.classList.remove('loading');
            button.textContent = originalText;
            button.disabled = false;
        }
    }

    static togglePasswordVisibility(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon = document.querySelector(`#${iconId} i`);
        
        if (!input) return;

        if (input.type === 'password') {
            input.type = 'text';
            if (icon) icon.className = 'fas fa-eye-slash';
        } else {
            input.type = 'password';
            if (icon) icon.className = 'fas fa-eye';
        }
    }
}

/**
 * API service for signup operations
 * Handles user registration with proper database integration
 */
class SignupAPI {
    /**
     * Register a new user and create customer profile
     * This will save data to both 'users' and 'customer' tables
     * @param {Object} userData - User registration data
     * @param {string} userData.fullName - User's full name
     * @param {string} userData.email - User's email address
     * @param {string} userData.password - User's password
     * @param {string} [userData.phone] - User's phone number (optional)
     * @param {string} [userData.address] - User's address (optional)
     * @returns {Promise<Object>} Registration result with user and customer IDs
     */
    static async registerUser(userData) {
        try {
            // Validate required fields
            if (!userData.fullName || !userData.email || !userData.password) {
                throw new Error('Full name, email, and password are required.');
            }

            // Prepare data for API
            const apiData = {
                fullName: userData.fullName.trim(),
                email: userData.email.trim().toLowerCase(),
                password: userData.password,
                phone: userData.phone ? userData.phone.trim() : null,
                address: userData.address ? userData.address.trim() : null
            };

            console.log('Registering user with data:', { ...apiData, password: '[HIDDEN]' });

            const response = await fetch(`${CONFIG.API_BASE_URL}/signup_api.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(apiData)
            });

            if (!response.ok) {
                const errorText = await response.text();
                console.error('API Error Response:', errorText);
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const result = await response.json();
            console.log('Registration API Response:', result);
            
            // Additional safety check - ensure we don't return success if there's an error message
            if (result.success && result.message && (
                result.message.toLowerCase().includes('already exists') ||
                result.message.toLowerCase().includes('email already exists') ||
                result.message.toLowerCase().includes('full name already exists') ||
                result.message.toLowerCase().includes('please use a different email') ||
                result.message.toLowerCase().includes('already registered')
            )) {
                console.log('API returned success but has error message - overriding to false');
                result.success = false;
            }

            return result;
        } catch (error) {
            console.error('Signup API Error:', error);
            throw new Error(error.message || 'Network error. Please check your connection and try again.');
        }
    }


    /**
     * Check if email already exists
     * @param {string} email - Email to check
     * @returns {Promise<boolean>} True if email exists
     */
    static async checkEmailExists(email) {
        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}/check_email.php?email=${encodeURIComponent(email)}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json'
                }
            });

            if (!response.ok) {
                return false; // Assume email is available if check fails
            }

            const result = await response.json();
            return result.exists || false;
        } catch (error) {
            console.error('Email check error:', error);
            return false; // Assume email is available if check fails
        }
    }
}

/**
 * Main Signup class
 */
class SignupManager {
    constructor() {
        this.form = null;
        this.submitButton = null;
        this.isProcessing = false;
        this.eventListenersAttached = false;
        this.init();
    }

    init() {
        this.form = document.getElementById('signupForm');
        this.submitButton = document.getElementById('signupBtn');
        
        if (this.form) {
            this.setupEventListeners();
            this.setupPasswordValidation();
            this.setupPhoneFormatting();
            this.handleURLParams();
        }
    }

    setupEventListeners() {
        // Prevent multiple event listeners
        if (this.eventListenersAttached) {
            console.log('Event listeners already attached, skipping');
            return;
        }
        
        // Form submission
        this.form.addEventListener('submit', (e) => this.handleSignup(e));
        this.eventListenersAttached = true;
        
        // Real-time password validation
        const passwordInput = document.getElementById('password');
        if (passwordInput) {
            passwordInput.addEventListener('input', (e) => this.handlePasswordInput(e));
        }

        // Confirm password validation
        const confirmPasswordInput = document.getElementById('confirmPassword');
        if (confirmPasswordInput) {
            confirmPasswordInput.addEventListener('input', (e) => this.handleConfirmPasswordInput(e));
        }

        // Real-time email validation
        const emailInput = document.getElementById('email');
        if (emailInput) {
            emailInput.addEventListener('blur', (e) => this.handleEmailBlur(e));
            emailInput.addEventListener('input', (e) => this.handleEmailInput(e));
            emailInput.addEventListener('keyup', (e) => this.handleEmailKeyup(e));
        }

        // Password toggle buttons
        this.setupPasswordToggles();
    }

    setupPasswordToggles() {
        const passwordToggle = document.getElementById('togglePasswordIcon');
        const confirmToggle = document.getElementById('toggleConfirmIcon');
        
        if (passwordToggle) {
            passwordToggle.addEventListener('click', () => 
                UIManager.togglePasswordVisibility('password', 'togglePasswordIcon')
            );
        }
        
        if (confirmToggle) {
            confirmToggle.addEventListener('click', () => 
                UIManager.togglePasswordVisibility('confirmPassword', 'toggleConfirmIcon')
            );
        }
    }

    setupPasswordValidation() {
        const passwordInput = document.getElementById('password');
        if (passwordInput) {
            passwordInput.addEventListener('input', (e) => this.handlePasswordInput(e));
        }
    }

    setupPhoneFormatting() {
        const phoneInput = document.getElementById('phone');
        if (phoneInput) {
            phoneInput.addEventListener('input', (e) => this.formatPhoneNumber(e.target));
        }
    }

    handleURLParams() {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('message') === 'login_required') {
            UIManager.showError('Please create an account to access the dashboard.');
        }
    }

    handlePasswordInput(event) {
        const password = event.target.value;
        const validation = PasswordValidator.validate(password);
        PasswordValidator.updateVisualIndicators(validation.requirements);
    }

    handleConfirmPasswordInput(event) {
        const password = document.getElementById('password').value;
        const confirmPassword = event.target.value;
        event.target.style.borderColor = (confirmPassword && password !== confirmPassword) ? '#e74c3c' : '#e9ecef';
    }

    handleEmailInput(event) {
        // Clear any previous email validation styling
        event.target.style.borderColor = '#e9ecef';
        event.target.style.backgroundColor = '';
        this.clearEmailValidationMessage();
        this.enableSubmitButton(); // Re-enable button when user starts typing
    }

    handleEmailKeyup(event) {
        // Debounced email validation on keyup
        clearTimeout(this.emailValidationTimeout);
        this.emailValidationTimeout = setTimeout(() => {
            const email = event.target.value.trim();
            if (email && CONFIG.EMAIL_REGEX.test(email) && email.length > 5) {
                this.handleEmailBlur(event);
            }
        }, 1000); // Wait 1 second after user stops typing
    }

    async handleEmailBlur(event) {
        // Don't check email if signup is in progress
        if (this.isProcessing) {
            return;
        }
        
        const email = event.target.value.trim();
        if (!email || !CONFIG.EMAIL_REGEX.test(email)) {
            return; // Don't check if email is invalid format
        }

        try {
            const exists = await SignupAPI.checkEmailExists(email);
            if (exists) {
                this.showEmailValidationMessage('❌ This email is already registered. Please use a different email address.', 'error');
                event.target.style.borderColor = '#e74c3c';
                event.target.style.backgroundColor = '#fdf2f2';
                // Disable submit button if email exists
                this.disableSubmitButton();
            } else {
                this.showEmailValidationMessage('✅ Email is available! You can proceed with this email.', 'success');
                event.target.style.borderColor = '#27ae60';
                event.target.style.backgroundColor = '#f0fff4';
                // Re-enable submit button if email is available
                this.enableSubmitButton();
            }
        } catch (error) {
            console.error('Email validation error:', error);
            // Don't show error to user for email check failures
        }
    }

    showEmailValidationMessage(message, type) {
        this.clearEmailValidationMessage();
        
        const emailInput = document.getElementById('email');
        const messageDiv = document.createElement('div');
        messageDiv.id = 'emailValidationMessage';
        messageDiv.style.cssText = `
            font-size: 0.8rem;
            margin-top: 5px;
            color: ${type === 'error' ? '#e74c3c' : '#27ae60'};
            display: flex;
            align-items: center;
            gap: 5px;
        `;
        messageDiv.innerHTML = `
            <i class="fas fa-${type === 'error' ? 'exclamation-circle' : 'check-circle'}"></i>
            ${message}
        `;
        
        emailInput.parentNode.appendChild(messageDiv);
        
        // Auto-hide success messages after 3 seconds
        if (type === 'success') {
            setTimeout(() => this.clearEmailValidationMessage(), 3000);
        }
    }

    clearEmailValidationMessage() {
        const existingMessage = document.getElementById('emailValidationMessage');
        if (existingMessage) {
            existingMessage.remove();
        }
    }

    disableSubmitButton() {
        if (this.submitButton) {
            this.submitButton.disabled = true;
            this.submitButton.style.opacity = '0.6';
            this.submitButton.style.cursor = 'not-allowed';
            this.submitButton.title = 'Please use a different email address';
        }
    }

    enableSubmitButton() {
        if (this.submitButton) {
            this.submitButton.disabled = false;
            this.submitButton.style.opacity = '1';
            this.submitButton.style.cursor = 'pointer';
            this.submitButton.title = '';
        }
    }

    formatPhoneNumber(input) {
        // Allow any phone number format; do not alter user input.
        return;
    }

    async handleSignup(event) {
        event.preventDefault();
        
        // Prevent double submission - STRICT CHECK
        if (this.isProcessing) {
            console.log('Signup already in progress, ignoring duplicate submission');
            return;
        }
        
        // Additional check - disable form submission
        if (this.submitButton.disabled) {
            console.log('Submit button already disabled, ignoring submission');
            return;
        }
        
        UIManager.hideError();
        UIManager.hideSuccess();

        const formData = new FormData(this.form);
        const validation = FormValidator.validateSignupForm(formData);

        if (!validation.isValid) {
            UIManager.showError(validation.errors.join(' '));
            return;
        }

        await this.processSignup(validation.data);
    }

    async processSignup(userData) {
        // Double-check to prevent race conditions
        if (this.isProcessing) {
            console.log('ProcessSignup: Already processing, ignoring duplicate call');
            return;
        }
        
        this.isProcessing = true;
        UIManager.setButtonLoading(this.submitButton, true);

        try {
            console.log('Starting signup process for:', { ...userData, password: '[HIDDEN]' });
            
            // First, double-check email availability before proceeding
            const emailExists = await SignupAPI.checkEmailExists(userData.email);
            if (emailExists) {
                UIManager.showError('❌ This email is already registered. Please use a different email address.');
                this.disableSubmitButton();
                return;
            }
            
            // Register user (this will save to both 'users' and 'customer' tables)
            const result = await SignupAPI.registerUser(userData);
            
            console.log('Signup API result:', result);
            console.log('Result success:', result.success);
            console.log('Result message:', result.message);
            
            // Double-check: if there's an error message, treat it as failure
            if (result.success && result.message && (
                result.message.toLowerCase().includes('already exists') ||
                result.message.toLowerCase().includes('email already exists') ||
                result.message.toLowerCase().includes('full name already exists') ||
                result.message.toLowerCase().includes('please use a different email') ||
                result.message.toLowerCase().includes('already registered')
            )) {
                console.log('Overriding success=false due to error message');
                result.success = false;
            }
            
            if (result.success) {
                console.log('Signup successful:', result.data);
                
                // Show brief success message
                const successMessage = `🎉 Account created successfully! Redirecting to login page...`;
                UIManager.showSuccess(successMessage);
                
                // Reset form
                this.form.reset();
                this.resetPasswordRequirements();
                this.clearEmailValidationMessage();
                this.enableSubmitButton();
                
                // Automatically redirect to login page after 2 seconds
                setTimeout(() => {
                    window.location.href = '../../login.html';
                }, 2000);
            } else {
                // Check if it's an existing user error (email or name)
                const errorMessage = result.message ? result.message.toLowerCase() : '';
                console.log('Error message received:', result.message);
                console.log('Error message (lowercase):', errorMessage);
                
                if (errorMessage.includes('already exists') || 
                    errorMessage.includes('email already exists') ||
                    errorMessage.includes('full name already exists') ||
                    errorMessage.includes('please use a different email') ||
                    errorMessage.includes('already registered')) {
                    // Stay on signup page and show error
                    console.log('Existing user detected, staying on signup page');
                    UIManager.showError(`❌ ${result.message}`);
                    this.disableSubmitButton();
                    // Don't redirect - user stays on signup page
                } else {
                    // Other errors - show error message
                    console.log('Other error detected, showing error message');
                    UIManager.showError(result.message || 'Signup failed. Please try again.');
                }
            }
        } catch (error) {
            console.error('Signup Error:', error);
            UIManager.showError(error.message || 'Something went wrong. Please try again.');
        } finally {
            this.isProcessing = false;
            UIManager.setButtonLoading(this.submitButton, false);
        }
    }

    showDatabaseIntegrationInfo(data) {
        const infoDiv = document.createElement('div');
        infoDiv.style.cssText = `
            background: #e8f5e8;
            border: 1px solid #27ae60;
            border-radius: 8px;
            padding: 15px;
            margin: 15px 0;
            font-size: 0.9rem;
            color: #155724;
        `;
        infoDiv.innerHTML = `
            <h4 style="margin: 0 0 10px 0; color: #155724;">
                <i class="fas fa-database"></i> Account Created Successfully
            </h4>
            <p style="margin: 5px 0;"><strong>Users Table:</strong> Record created with ID ${data.userID}</p>
            <p style="margin: 5px 0;"><strong>Customer Table:</strong> Profile created with ID ${data.customerID}</p>
            <p style="margin: 5px 0;"><strong>Role:</strong> Customer (RoleID: 2)</p>
            <p style="margin: 5px 0;"><strong>Status:</strong> Ready for login</p>
            <p style="margin: 10px 0 0 0; font-weight: bold; color: #0d4f0d;">
                <i class="fas fa-info-circle"></i> You can now sign in with your credentials using the link above.
            </p>
        `;
        
        // Insert after the form
        this.form.parentNode.insertBefore(infoDiv, this.form.nextSibling);
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            if (infoDiv.parentNode) {
                infoDiv.parentNode.removeChild(infoDiv);
            }
        }, 5000);
    }


    resetPasswordRequirements() {
        const requirements = ['length', 'uppercase', 'lowercase', 'number'];
        requirements.forEach(req => {
            const element = document.getElementById(req);
            if (element) {
                element.classList.remove('valid');
                element.style.color = '#6c757d';
            }
        });
    }
}

/**
 * Form enhancement utilities
 */
class FormEnhancer {
    static enhanceFormExperience() {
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

    static setupKeyboardShortcuts() {
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'Enter') {
                const form = document.getElementById('signupForm');
                if (form) form.dispatchEvent(new Event('submit'));
            }
        });
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    // Prevent duplicate initialization if page also instantiates SignupManager
    if (!window.__morebitesSignupInit) {
        window.__morebitesSignupInit = true;
        new SignupManager();
        FormEnhancer.enhanceFormExperience();
        FormEnhancer.setupKeyboardShortcuts();
    }
});

// Export for use in other modules
export {
    SignupManager,
    PasswordValidator,
    FormValidator,
    UIManager,
    SignupAPI,
    FormEnhancer,
    CONFIG
};

// Also make available globally for backward compatibility
window.SignupManager = SignupManager;
window.PasswordValidator = PasswordValidator;
window.FormValidator = FormValidator;
window.UIManager = UIManager;
window.SignupAPI = SignupAPI;
window.FormEnhancer = FormEnhancer;
