if (!getToken()) window.location.href = '../login.html';

(async function checkAdmin() {
    try {
        const data = await apiCall('/user/profile.php');
        if (data.user.role !== 'admin') { clearAuth(); window.location.href = '../login.html'; }
    } catch { clearAuth(); window.location.href = '../login.html'; }
})();

document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById('tab-' + btn.dataset.tab).classList.add('active');
    });
});

document.getElementById('logoutBtn').addEventListener('click', async () => {
    try { await apiCall('/auth/logout.php', { method: 'POST' }); } catch {}
    clearAuth();
    window.location.href = '../login.html';
});

// ============== DASHBOARD TAB ==============
(async function loadStats() {
    try {
        const data = await apiCall('/admin/stats.php');
        document.getElementById('statUsers').textContent = data.users_count;
        document.getElementById('statCalcs').textContent = data.calculations_count;
        document.getElementById('statRevenue').textContent = '$' + data.revenue.toFixed(2);
        document.getElementById('statStock').textContent = data.remaining_stock.toFixed(1) + ' kg';
        document.getElementById('statTopFil').textContent = data.most_used_filament;
    } catch {
        document.querySelector('.stat-grid').innerHTML = '<p>Failed to load stats.</p>';
    }
})();

// ============== FILAMENTS TAB ==============
const filForm = document.getElementById('filForm');
const filTable = document.getElementById('filamentsTable');

filForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = filForm.querySelector('button');
    btn.disabled = true; btn.textContent = 'Adding...';
    try {
        await apiCall('/admin/filaments.php', {
            method: 'POST',
            body: JSON.stringify({
                type: document.getElementById('filType').value,
                color: document.getElementById('filColor').value,
                stock_kg: document.getElementById('filStock').value,
                price_per_kg: document.getElementById('filPrice').value
            })
        });
        filForm.reset();
        loadFilaments();
        showToast('Filament added');
    } catch (err) { showToast(err.message, 'error'); }
    btn.disabled = false; btn.textContent = 'Add';
});

async function loadFilaments() {
    try {
        const data = await apiCall('/admin/filaments.php');
        filTable.innerHTML = data.filaments.map(f => `
            <tr>
                <td>${f.type}</td>
                <td><span class="color-dot" style="background:${f.color.toLowerCase()}"></span>${f.color}</td>
                <td>${parseFloat(f.stock_kg).toFixed(2)} kg</td>
                <td>$${parseFloat(f.price_per_kg).toFixed(2)}</td>
                <td>
                    <button class="btn-sm green" onclick="editFil(${f.id}, '${f.type.replace(/'/g, "\\'")}', '${f.color.replace(/'/g, "\\'")}', ${f.stock_kg}, ${f.price_per_kg})">Edit</button>
                    <button class="btn-sm red" onclick="deleteFil(${f.id})">Delete</button>
                </td>
            </tr>
        `).join('');
    } catch {
        filTable.innerHTML = '<tr><td colspan="5">Failed to load filaments.</td></tr>';
    }
}

async function deleteFil(id) {
    if (!confirm('Delete this filament?')) return;
    try {
        await apiCall('/admin/filaments.php?id=' + id, { method: 'DELETE' });
        loadFilaments();
        showToast('Filament deleted');
    } catch (err) { showToast(err.message, 'error'); }
}

function editFil(id, type, color, stock, price) {
    document.getElementById('editId').value = id;
    document.getElementById('editType').value = type;
    document.getElementById('editColor').value = color;
    document.getElementById('editStock').value = stock;
    document.getElementById('editPrice').value = price;
    document.getElementById('editModal').classList.add('show');
}

function closeModal() {
    document.getElementById('editModal').classList.remove('show');
}

document.getElementById('editForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
        await apiCall('/admin/filaments.php', {
            method: 'PUT',
            body: JSON.stringify({
                id: document.getElementById('editId').value,
                type: document.getElementById('editType').value,
                color: document.getElementById('editColor').value,
                stock_kg: document.getElementById('editStock').value,
                price_per_kg: document.getElementById('editPrice').value
            })
        });
        closeModal();
        loadFilaments();
        showToast('Filament updated');
    } catch (err) { showToast(err.message, 'error'); }
});

loadFilaments();

// ============== USERS TAB ==============
(async function loadUsers() {
    try {
        const data = await apiCall('/admin/users.php');
        document.getElementById('usersTable').innerHTML = data.users.map(u => `
            <tr>
                <td>${u.full_name}</td>
                <td>${u.email}</td>
                <td>${u.role === 'admin' ? 'Administrator' : 'Customer'}</td>
                <td>${new Date(u.created_at).toLocaleDateString()}</td>
            </tr>
        `).join('');
    } catch {
        document.getElementById('usersTable').innerHTML = '<tr><td colspan="4">Failed to load users.</td></tr>';
    }
})();
