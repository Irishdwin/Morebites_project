// JS for signup form
function handleSignup(event) {
    event.preventDefault();
    const btn = document.getElementById('signupBtn');
    const formData = new FormData(event.target);
    if (!validateSignupForm(formData)) {
        return;
    }
    btn.classList.add('loading');
    btn.textContent = '';
    btn.disabled = true;
    const userData = {
        fullName: formData.get('fullName').trim(),
        email: formData.get('email').trim(),
        phone: formData.get('phone').trim() || null,
        address: formData.get('address').trim() || null,
        password: formData.get('password')
    };
    fetch("../../Api/login&signup/signup.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(userData)
    })
    .then(response => response.json())
    .then(result => {
        btn.classList.remove('loading');
        btn.textContent = 'Create Account';
        btn.disabled = false;
        if (result.success) {
            showSuccess(result.message);
            event.target.reset();
            setTimeout(() => {
                window.location.href = 'login.html?message=account_created';
            }, 3000);
        } else {
            showError(result.message || "Signup failed.");
        }
    })
    .catch(error => {
        btn.classList.remove('loading');
        btn.textContent = 'Create Account';
        btn.disabled = false;
        showError("Something went wrong. Please try again.");
    });
}
