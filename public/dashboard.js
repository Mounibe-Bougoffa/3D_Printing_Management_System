// Auth check
if (!getToken()) window.location.href = 'login.html';

// Tab switching
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById('tab-' + btn.dataset.tab).classList.add('active');
    });
});

// Logout
document.getElementById('logoutBtn').addEventListener('click', async () => {
    try { await apiCall('/auth/logout.php', { method: 'POST' }); } catch {}
    clearAuth();
    window.location.href = 'login.html';
});

// ============== ACCOUNT TAB ==============
(async function loadAccount() {
    try {
        const data = await apiCall('/user/profile.php');
        const u = data.user;
        document.getElementById('accountInfo').innerHTML = `
            <p><strong>Name:</strong> ${u.full_name}</p>
            <p><strong>Email:</strong> ${u.email}</p>
            <p><strong>Role:</strong> ${u.role === 'admin' ? 'Administrator' : 'Customer'}</p>
        `;
    } catch {
        document.getElementById('accountInfo').innerHTML = '<p>Failed to load account info.</p>';
    }
})();

// ============== FILAMENTS TAB ==============
(async function loadFilaments() {
    try {
        const data = await apiCall('/filaments/list.php');
        const grid = document.getElementById('filamentsGrid');
        if (data.filaments.length === 0) {
            grid.innerHTML = '<p>No filaments available.</p>';
            return;
        }
        grid.innerHTML = data.filaments.map(f => `
            <div class="fil-card">
                ${f.stock_kg <= 0 ? '<span class="oos">Out of Stock</span>' : ''}
                <h3>${f.type}</h3>
                <p><span class="color-badge" style="background:${f.color}"></span> ${f.color}</p>
                <p>Stock: ${f.stock_kg} kg</p>
                <p><strong>${parseFloat(f.price_per_kg).toFixed(2)} DT</strong> / kg</p>
            </div>
        `).join('');
    } catch {
        document.getElementById('filamentsGrid').innerHTML = '<p>Failed to load filaments.</p>';
    }
})();

// ============== CALCULATOR TAB ==============
let lastResult = null;

(async function loadFilamentDropdown() {
    try {
        const data = await apiCall('/filaments/list.php');
        const sel = document.getElementById('calcFilament');
        sel.innerHTML = '<option value="">Select filament</option>'
            + data.filaments.map(f =>
                `<option value="${f.id}">${f.type} - ${f.color} (${parseFloat(f.price_per_kg).toFixed(2)} DT/kg)</option>`
            ).join('');
        if (data.filaments.length === 0) sel.innerHTML = '<option value="">No filaments available</option>';
    } catch {
        document.getElementById('calcFilament').innerHTML = '<option value="">Failed to load</option>';
    }
})();

document.getElementById('calcBtn').addEventListener('click', async () => {
    const filamentId = document.getElementById('calcFilament').value;
    const weight = parseFloat(document.getElementById('calcWeight').value);
    const time = parseFloat(document.getElementById('calcTime').value) || 0;
    const quantity = parseInt(document.getElementById('calcQuantity').value) || 1;

    if (!filamentId) return showToast('Select a filament', 'error');
    if (!weight || weight <= 0) return showToast('Enter a valid weight', 'error');
    document.getElementById('calcResult').classList.remove('show');

    const btn = document.getElementById('calcBtn');
    btn.disabled = true;
    btn.textContent = 'Calculating...';

    try {
        const data = await apiCall('/calculator/calculate.php', {
            method: 'POST',
            body: JSON.stringify({ filament_id: filamentId, weight, time, quantity, save: false })
        });
        lastResult = data;
        document.getElementById('resultPrice').textContent = `${data.final_price.toFixed(3)} DT`;
        document.getElementById('resultBreakdown').innerHTML = `
            <div class="step">
                <div class="step-title">Étape 1: Coûts de Base</div>
                <div class="step-row"><span>Coût de Matériau (${data.weight_g}g ÷ 1000 × ${data.filament_price_per_kg.toFixed(2)} DT/kg)</span><span>${data.material_cost.toFixed(3)} DT</span></div>
                <div class="step-row"><span>Coût de Machine (${data.machine_hourly_rate.toFixed(3)} DT/h × ${data.time_hrs}h)</span><span>${data.machine_cost.toFixed(3)} DT</span></div>
                <div class="step-row"><span>Coût d'Électricité</span><span>${data.electricity_cost.toFixed(3)} DT</span></div>
                <div class="step-total"><span>Base Total</span><span>${data.base_total.toFixed(3)} DT</span></div>
            </div>
            <div class="step">
                <div class="step-title">Étape 2: Frais Généraux (${data.overhead_pct}%)</div>
                <div class="step-row"><span>Base × (1 + ${data.overhead_pct}%)</span><span>${data.total_with_overhead.toFixed(3)} DT</span></div>
            </div>
            <div class="step">
                <div class="step-title">Étape 3: Prix de Vente</div>
                <div class="step-row"><span>Coût par Pièce (${data.total_with_overhead.toFixed(3)} ÷ ${data.quantity})</span><span>${data.cost_per_piece.toFixed(3)} DT</span></div>
                <div class="step-row"><span>Marge Bénéficiaire (${data.margin_pct}%)</span><span>× ${(1 + data.margin_pct / 100).toFixed(2)}</span></div>
                <div class="step-total final"><span>Prix Final / Pièce</span><span>${data.final_price.toFixed(3)} DT</span></div>
            </div>
        `;
        document.getElementById('calcResult').classList.add('show');
        document.getElementById('saveFavoriteBtn').style.display = 'inline-block';
        document.getElementById('saveFavoriteBtn').textContent = '\u2713 Save to Favorites';
        document.getElementById('saveFavoriteBtn').disabled = false;
    } catch (err) {
        showToast(err.message, 'error');
    }

    btn.disabled = false;
    btn.textContent = 'Calculate';
});

document.getElementById('saveFavoriteBtn').addEventListener('click', async () => {
    if (!lastResult) return;
    try {
        await apiCall('/calculator/calculate.php', {
            method: 'POST',
            body: JSON.stringify({
                filament_id: lastResult.filament_id || document.getElementById('calcFilament').value,
                weight: lastResult.weight_g,
                time: lastResult.time_hrs,
                quantity: lastResult.quantity || 1,
                save: true
            })
        });
        document.getElementById('saveFavoriteBtn').textContent = '&#10003; Saved!';
        document.getElementById('saveFavoriteBtn').disabled = true;
    } catch (err) {
        showToast(err.message, 'error');
    }
});

// ============== HISTORY TAB ==============
(async function loadHistory() {
    try {
        const data = await apiCall('/calculator/history.php');
        const list = document.getElementById('historyList');
        if (data.calculations.length === 0) {
            list.innerHTML = '<p style="padding:16px;color:#888;">No saved calculations yet.</p>';
            return;
        }
        list.innerHTML = data.calculations.map(c => {
            const inputs = JSON.parse(c.input_values);
            return `
                <div class="history-item">
                    <div class="info">
                        <strong>${c.filament_type} - ${c.filament_color}</strong>
                        <small>${inputs.weight_g}g, ${inputs.time_hrs}h, qty: ${inputs.quantity || 1} &middot; ${new Date(c.created_at).toLocaleDateString()}</small>
                    </div>
                    <div class="price-tag">${parseFloat(c.current_price).toFixed(2)} DT</div>
                    <button class="btn-del" data-id="${c.id}">Delete</button>
                </div>
            `;
        }).join('');

        // Bind delete buttons
        document.querySelectorAll('.btn-del').forEach(btn => {
            btn.addEventListener('click', async () => {
                if (!confirm('Delete this calculation?')) return;
                try {
                    await apiCall('/calculator/delete.php?id=' + btn.dataset.id, { method: 'DELETE' });
                    btn.closest('.history-item').remove();
                    showToast('Calculation deleted');
                } catch (err) {
                    showToast(err.message, 'error');
                }
            });
        });
    } catch {
        document.getElementById('historyList').innerHTML = '<p>Failed to load history.</p>';
    }
})();
