// Show error message
function showError(message) {
    const errorDiv = document.getElementById('errorMessage');
    const successDiv = document.getElementById('successMessage');
    successDiv.style.display = 'none';
    errorDiv.textContent = message;
    errorDiv.style.display = 'block';
    setTimeout(() => { errorDiv.style.display = 'none'; }, 5000);
}

// Show success message
function showSuccess(message) {
    const errorDiv = document.getElementById('errorMessage');
    const successDiv = document.getElementById('successMessage');
    errorDiv.style.display = 'none';
    successDiv.textContent = message;
    successDiv.style.display = 'block';
    setTimeout(() => { successDiv.style.display = 'none'; }, 5000);
}

// Toggle password visibility
function togglePassword(inputId, iconId) {
    const input = document.getElementById(inputId);
    let iconSpan = iconId ? document.getElementById(iconId) : null;
    if (!input) return;
    if (iconSpan) {
        if (input.type === 'password') {
            input.type = 'text';
            iconSpan.innerHTML = '<i class="fas fa-eye-slash"></i>';
        } else {
            input.type = 'password';
            iconSpan.innerHTML = '<i class="fas fa-eye"></i>';
        }
    } else {
        // Fallback for login.html
        const toggle = input.nextElementSibling.nextElementSibling;
        const icon = toggle ? toggle.querySelector('i') : null;
        if (input.type === 'password') {
            input.type = 'text';
            if (icon) {
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            }
        } else {
            input.type = 'password';
            if (icon) {
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    }
}
