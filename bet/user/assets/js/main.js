// Global fetch wrapper
async function apiCall(endpoint, method = 'GET', data = null) {
    const options = {
        method,
    };

    if (data) {
        const formData = new FormData();
        for (const key in data) {
            formData.append(key, data[key]);
        }
        options.body = formData;
    }

    try {
        const res = await fetch(`../api/${endpoint}`, options);
        return await res.json();
    } catch (error) {
        console.error('API Error:', error);
        return { success: false, message: 'Network error.' };
    }
}

// Session check
async function requireAuth() {
    const res = await apiCall('auth/check.php');
    if (!res.success) {
        window.location.href = 'login.html';
    }
    return res.user;
}

async function requireGuest() {
    const res = await apiCall('auth/check.php');
    if (res.success) {
        window.location.href = 'dashboard.html';
    }
}

function showMessage(elementId, message, type = 'error') {
    const el = document.getElementById(elementId);
    if (!el) return;
    el.textContent = message;
    el.className = `alert alert-${type}`;
    el.classList.remove('hidden');
}

async function logout() {
    await apiCall('auth/logout.php');
    window.location.href = 'login.html';
}
