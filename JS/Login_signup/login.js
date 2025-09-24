// JS for login form

// Handle URL parameters for messages
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const message = urlParams.get('message');
    
    if (message === 'account_created') {
        showSuccess('Account created successfully! Please log in with your credentials.');
    }
});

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
    fetch("Api/login_signup/login_api.php", {
        method: "POST",
        headers: { "Content-Type": "application/json", "Accept": "application/json" },
        body: JSON.stringify({ email, password })
    })
    .then(response => {
        console.log('Response status:', response.status);
        console.log('Response headers:', response.headers);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        return response.json();
    })
    .then(data => {
        console.log('Login response:', data);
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
        console.error('Login error:', error);
        btn.classList.remove('loading');
        btn.textContent = 'Sign In';
        showError(`Connection error: ${error.message}. Please check if the server is running.`);
    });
}
