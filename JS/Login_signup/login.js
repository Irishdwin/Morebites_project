// JS for login form
function handleLogin(event) {
    event.preventDefault();
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;
    const remember = document.getElementById('remember').checked;
    const btn = document.querySelector('.btn-primary');
    if (!email || !password) {
        showError('Please fill in all fields.');
        return;
    }
    btn.classList.add('loading');
    btn.textContent = '';
    fetch("../../Api/login_signup/login_api.php", {
        method: "POST",
        headers: { "Content-Type": "application/json", "Accept": "application/json" },
        body: JSON.stringify({ email, password })
    })
    .then(response => response.json())
    .then(data => {
        btn.classList.remove('loading');
        btn.textContent = 'Sign In';
        if (data.success) {
            showSuccess('Login successful! Redirecting...');
            const storage = remember ? localStorage : sessionStorage;
            storage.setItem('morebites_user', JSON.stringify(data.data));
            setTimeout(() => {
                window.location.href = data.data.dashboardUrl;
            }, 1500);
        } else {
            showError(data.message || "Invalid login credentials.");
        }
    })
    .catch(error => {
        btn.classList.remove('loading');
        btn.textContent = 'Sign In';
        showError("Connection error. Please try again later.");
    });
}
