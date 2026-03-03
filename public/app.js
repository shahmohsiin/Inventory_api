const API_BASE = '';

const logEl = document.getElementById('log');
const clearLogBtn = document.getElementById('clearLogBtn');
const createProductForm = document.getElementById('createProductForm');
const addStockForm = document.getElementById('addStockForm');
const thresholdInput = document.getElementById('threshold');
const refreshReportBtn = document.getElementById('refreshReportBtn');
const lowStockTableBody = document.getElementById('lowStockTable');

function appendLog(entry, isError = false) {
    const ts = new Date().toISOString();
    const text = `[${ts}] ${entry}\n`;
    logEl.textContent += text;
    if (isError) {
        logEl.scrollTop = logEl.scrollHeight;
    } else {
        logEl.scrollTop = logEl.scrollHeight;
    }
}

async function apiRequest(path, options = {}) {
    try {
        const res = await fetch(API_BASE + path, {
            headers: {
                'Content-Type': 'application/json',
                ...(options.headers || {}),
            },
            ...options,
        });
        const text = await res.text();
        let json;
        try {
            json = text ? JSON.parse(text) : null;
        } catch {
            json = { raw: text };
        }
        appendLog(`${options.method || 'GET'} ${path} → ${res.status}\n${JSON.stringify(json, null, 2)}`);
        if (!res.ok) {
            const error = new Error('API error');
            error.response = json;
            error.status = res.status;
            throw error;
        }
        return json;
    } catch (err) {
        appendLog(`Error: ${err.message || err}`, true);
        throw err;
    }
}

createProductForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const form = e.currentTarget;
    const payload = {
        name: form.name.value.trim(),
        sku: form.sku.value.trim(),
        initial_stock: Number(form.initial_stock.value || 0),
    };

    try {
        await apiRequest('/product/create', {
            method: 'POST',
            body: JSON.stringify(payload),
        });
        form.reset();
        form.initial_stock.value = 0;
        await loadLowStock();
    } catch {
        // errors already logged
    }
});

addStockForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const submitter = e.submitter || document.querySelector('#addStockForm button[data-action="add"]');
    const action = submitter.dataset.action;

    const form = e.currentTarget;
    const payload = {
        sku: form.stock_sku.value.trim(),
        quantity: Number(form.stock_quantity.value || 1),
    };

    const path = action === 'deduct' ? '/stock/deduct' : '/stock/add';

    try {
        await apiRequest(path, {
            method: 'POST',
            body: JSON.stringify(payload),
        });
        await loadLowStock();
    } catch {
        // errors already logged
    }
});

clearLogBtn.addEventListener('click', () => {
    logEl.textContent = '';
});

refreshReportBtn.addEventListener('click', (e) => {
    e.preventDefault();
    loadLowStock();
});

async function loadLowStock() {
    const threshold = Number(thresholdInput.value || 10);
    try {
        const json = await apiRequest(`/report/low-stock?threshold=${encodeURIComponent(threshold)}`);
        const rows = (json && json.data && json.data.products) || [];

        if (!rows.length) {
            lowStockTableBody.innerHTML = `
                <tr>
                    <td colspan="4" class="py-4 text-center text-slate-500 text-xs">
                        No products below threshold.
                    </td>
                </tr>
            `;
            return;
        }

        lowStockTableBody.innerHTML = rows.map((p) => {
            const created = p.created_at ? new Date(p.created_at).toLocaleString() : '';
            return `
                <tr>
                    <td class="py-2 pr-4 font-mono text-[11px] text-emerald-300">${p.sku}</td>
                    <td class="py-2 pr-4">${p.name}</td>
                    <td class="py-2 pr-4 text-right">${p.current_stock}</td>
                    <td class="py-2 pr-0 text-slate-400 text-[11px]">${created}</td>
                </tr>
            `;
        }).join('');
    } catch {
        // already logged
    }
}

// Initial load
loadLowStock();

