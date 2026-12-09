import { api, escapeHTML, formatDate, formatIDR, notify, transactionLabel } from './api.js';

const isAdmin = document.body.dataset.role === 'admin';
const form = document.querySelector('#transactionForm');
const typeSelect = document.querySelector('#txType');
const vehicleSelect = document.querySelector('#vehicleId');
const amountInput = document.querySelector('#amount');
const estimatedSaleInput = document.querySelector('#estimatedSale');
const preview = document.querySelector('#profitPreview');
const entryMessage = document.querySelector('#entryMessage');
const partnerSplitContext = document.querySelector('#partnerSplitContext');
const paidBy = document.querySelector('#paidBy');
const paidByNote = document.querySelector('#paidByNote');
let vehicles = [];
let previousNonCapitalPayer = paidBy.value;

function transactionDate(item) {
    return item.tx_date || item.date || item.created_at;
}

function transactionDateValue(item) {
    return String(transactionDate(item) || '').slice(0, 10);
}

function positivePatchAmount(value) {
    if (typeof value !== 'string') return null;
    const digits = value.trim().replace(/\./g, '');
    if (!/^\d+$/.test(digits)) return null;
    const amount = Number(digits);
    return Number.isSafeInteger(amount) && amount > 0 ? String(amount) : null;
}

const today = new Date();
const todayLocal = new Date(today.getTime() - today.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
document.querySelector('#txDate').value = todayLocal;
document.querySelector('#todayLabel').textContent = new Intl.DateTimeFormat('en-GB', {
    day: '2-digit', month: 'short', year: 'numeric',
}).format(today);

function amountValue() {
    const digits = amountInput.value.replace(/\D/g, '');
    return digits ? Number(digits) : 0;
}

function loadVehicles() {
    return api('api/vehicles.php').then((result) => {
        vehicles = result.vehicles.map((vehicle) => ({ ...vehicle, id: Number(vehicle.id) }));
        const unsold = vehicles.filter((vehicle) => vehicle.status === 'unsold');
        vehicleSelect.innerHTML = unsold.length
            ? `<option value="">Select a vehicle</option>${unsold.map((vehicle) => `<option value="${vehicle.id}">${escapeHTML(vehicle.title)} · ${formatIDR(vehicle.total_cost)}</option>`).join('')}`
            : '<option value="">No unsold vehicles available</option>';
        vehicleSelect.disabled = unsold.length === 0;
        document.querySelector('#navStockCount').textContent = String(unsold.length);
        document.querySelector('#overviewUnsoldCount').textContent = String(unsold.length);
        document.querySelector('#overviewUnsoldCost').textContent = formatIDR(unsold.reduce((sum, vehicle) => sum + Number(vehicle.total_cost), 0));
        document.querySelector('#overviewSoldCount').textContent = String(vehicles.filter((vehicle) => vehicle.status === 'sold').length);
        renderStock(unsold);
        updatePreview();
    });
}

function renderStock(unsold) {
    const stock = document.querySelector('#stockList');
    if (!unsold.length) {
        stock.innerHTML = '<div class="empty-stock"><span>✓</span><strong>All caught up</strong><small>No unsold vehicles in the ledger.</small></div>';
        return;
    }
    stock.innerHTML = unsold.map((vehicle) => `
        <div class="stock-item">
            <div class="stock-car-icon">▰</div>
            <div class="stock-info"><strong>${escapeHTML(vehicle.title)}</strong><small>${escapeHTML(vehicle.plate_or_notes || 'No plate / notes')}</small></div>
            <div class="stock-value"><strong>${formatIDR(vehicle.total_cost)}</strong><small>capital invested</small></div>
            ${isAdmin ? `<button class="icon-button" type="button" aria-label="Edit vehicle" data-edit-vehicle="${vehicle.id}">···</button>` : ''}
        </div>`).join('');
}

function updateFormFields() {
    const type = typeSelect.value;
    const isVehicle = type === 'car_expense' || type === 'car_sale';
    const isPurchase = type === 'car_purchase';
    document.querySelector('#vehicleSelectField').hidden = !isVehicle;
    document.querySelector('#estimateField').hidden = type !== 'car_expense';
    document.querySelectorAll('.purchase-field').forEach((field) => { field.hidden = !isPurchase; });
    document.querySelector('#vehicleTitle').required = isPurchase;
    vehicleSelect.required = isVehicle;
    const capital = type === 'capital_in' || type === 'capital_out';
    const wasCapital = paidBy.disabled;
    if (capital) {
        if (!wasCapital) previousNonCapitalPayer = paidBy.value;
        paidBy.value = 'andri';
        paidBy.disabled = true;
    } else {
        paidBy.disabled = false;
        if (wasCapital) paidBy.value = previousNonCapitalPayer;
        previousNonCapitalPayer = paidBy.value;
    }
    paidByNote.hidden = !capital;
    if (partnerSplitContext) {
        const selected = vehicles.find((vehicle) => vehicle.id === Number(vehicleSelect.value));
        partnerSplitContext.querySelector('strong').textContent = selected
            ? `Agreed split: Andri ${selected.andri_split}% / Ovan ${selected.ovan_split}%`
            : 'Default profit split: Andri 50% / Ovan 50%';
    }
    updatePreview();
}

paidBy.addEventListener('change', () => {
    if (!paidBy.disabled) previousNonCapitalPayer = paidBy.value;
});

function updatePreview() {
    const type = typeSelect.value;
    if (type !== 'car_sale' && type !== 'car_expense') {
        preview.hidden = true;
        return;
    }
    const vehicle = vehicles.find((item) => item.id === Number(vehicleSelect.value));
    if (!vehicle) {
        preview.hidden = true;
        return;
    }
    if (type === 'car_expense') {
        const projectedCost = Number(vehicle.total_cost) + amountValue();
        const estimate = Number(estimatedSaleInput.value.replace(/\D/g, ''));
        if (!estimate) {
            preview.innerHTML = `<span>INVESTMENT &amp; SPLIT PREVIEW</span><strong>${formatIDR(projectedCost)} total cost after expense</strong><small>Andri ${vehicle.andri_split}% · Ovan ${vehicle.ovan_split}%. Add a potential sale price to preview profit shares.</small>`;
            preview.hidden = false;
            return;
        }
        const projectedProfit = estimate - projectedCost;
        const projectedAndriProfit = Math.round(projectedProfit * Number(vehicle.andri_split) / 100);
        const projectedOvanProfit = projectedProfit - projectedAndriProfit;
        preview.innerHTML = `<span>PROJECTED AFTER THIS EXPENSE</span><strong class="${projectedProfit < 0 ? 'negative' : ''}">${formatIDR(projectedProfit)} ${projectedProfit < 0 ? 'loss' : 'net profit'}</strong><small>Andri ${vehicle.andri_split}%: ${formatIDR(projectedAndriProfit)} <i>·</i> Ovan ${vehicle.ovan_split}%: ${formatIDR(projectedOvanProfit)}</small>`;
        preview.hidden = false;
        return;
    }
    const profit = amountValue() - Number(vehicle.total_cost);
    const andriProfit = Math.round(profit * Number(vehicle.andri_split) / 100);
    const ovanProfit = profit - andriProfit;
    preview.innerHTML = `<span>ESTIMATED DEAL RESULT</span><strong class="${profit < 0 ? 'negative' : ''}">${formatIDR(profit)} ${profit < 0 ? 'loss' : 'net profit'}</strong><small>Andri ${vehicle.andri_split}%: ${formatIDR(andriProfit)} <i>·</i> Ovan ${vehicle.ovan_split}%: ${formatIDR(ovanProfit)}</small>`;
    preview.hidden = false;
}

function renderTransactions(transactions) {
    const body = document.querySelector('#recentTransactions');
    const columns = isAdmin ? 6 : 5;
    if (!transactions.length) {
        body.innerHTML = `<tr><td class="empty-cell" colspan="${columns}">No transactions match this filter.</td></tr>`;
        return;
    }
    body.innerHTML = transactions.map((item) => `
        <tr>
            <td><span class="type-badge type-${item.tx_type}">${escapeHTML(transactionLabel(item.tx_type))}</span></td>
            <td class="vehicle-cell">${escapeHTML(item.vehicle_title || item.description || '—')}${item.plate_or_notes ? `<small>${escapeHTML(item.plate_or_notes)}</small>` : ''}</td>
            <td><span class="payer-label payer-${item.paid_by}">${escapeHTML(item.paid_by === 'pool' ? 'Business pool' : item.paid_by)}</span></td>
            <td class="date-cell">${formatDate(transactionDate(item))}</td>
            <td class="align-right amount-cell">${formatIDR(item.amount)}</td>
            ${isAdmin ? `<td><div class="row-actions"><button class="text-action" type="button" data-edit-transaction="${item.id}" data-tx-type="${item.tx_type}" data-amount="${item.amount}" data-paid-by="${item.paid_by}" data-date="${escapeHTML(transactionDateValue(item))}" data-description="${escapeHTML(item.description || '')}">Edit</button><button class="text-action danger-action" type="button" data-delete-transaction="${item.id}">Delete</button></div></td>` : ''}
        </tr>`).join('');
}

async function loadTransactions() {
    const type = document.querySelector('#recentTypeFilter').value;
    const url = new URL('api/transactions.php', window.location.href);
    url.searchParams.set('limit', '12');
    if (type) url.searchParams.set('type', type);
    const result = await api(url);
    renderTransactions(result.transactions);
}

async function refresh() {
    try {
        await Promise.all([loadVehicles(), loadTransactions()]);
        document.dispatchEvent(new CustomEvent('ledger:refresh'));
    } catch (error) {
        notify(error.message, true);
    }
}

typeSelect.addEventListener('change', updateFormFields);
vehicleSelect.addEventListener('change', updateFormFields);
amountInput.addEventListener('input', () => {
    const digits = amountInput.value.replace(/\D/g, '');
    amountInput.value = digits ? new Intl.NumberFormat('id-ID').format(Number(digits)) : '';
    updatePreview();
});
estimatedSaleInput.addEventListener('input', () => {
    const digits = estimatedSaleInput.value.replace(/\D/g, '');
    estimatedSaleInput.value = digits ? new Intl.NumberFormat('id-ID').format(Number(digits)) : '';
    updatePreview();
});
document.querySelector('#recentTypeFilter').addEventListener('change', () => loadTransactions().catch((error) => notify(error.message, true)));

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    entryMessage.hidden = true;
    entryMessage.classList.remove('message-error');
    entryMessage.textContent = '';
    const submit = document.querySelector('#submitTransaction');
    const type = typeSelect.value;
    const payload = {
        tx_type: type,
        paid_by: document.querySelector('#paidBy').value,
        amount: amountValue(),
        date: document.querySelector('#txDate').value,
        description: document.querySelector('#description').value.trim(),
    };
    if (type === 'car_purchase') {
        payload.vehicle_title = document.querySelector('#vehicleTitle').value.trim();
        payload.plate_or_notes = document.querySelector('#plateNotes').value.trim();
        if (isAdmin) payload.andri_split = Number(document.querySelector('#andriSplit').value);
    }
    if (type === 'car_expense' || type === 'car_sale') payload.vehicle_id = Number(vehicleSelect.value);
    if (!Number.isSafeInteger(payload.amount) || payload.amount <= 0) {
        entryMessage.textContent = 'Enter a positive whole-number amount in Rupiah.';
        entryMessage.classList.add('message-error');
        entryMessage.hidden = false;
        return;
    }
    submit.disabled = true;
    submit.textContent = 'Saving…';
    try {
        await api('api/transactions.php', { method: 'POST', body: JSON.stringify(payload) });
        form.reset();
        document.querySelector('#txDate').value = todayLocal;
        const splitInput = document.querySelector('#andriSplit');
        if (splitInput) splitInput.value = '50';
        updateFormFields();
        entryMessage.textContent = 'Transaction saved successfully.';
        entryMessage.classList.remove('message-error');
        entryMessage.hidden = false;
        await refresh();
    } catch (error) {
        entryMessage.textContent = error.message;
        entryMessage.classList.add('message-error');
        entryMessage.hidden = false;
    } finally {
        submit.disabled = false;
        submit.innerHTML = 'Save transaction <span aria-hidden="true">→</span>';
    }
});

document.querySelector('#logoutButton').addEventListener('click', async () => {
    try {
        const { csrf_token: token } = await api('api/auth.php');
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) meta.content = token;
        await api('api/auth.php', { method: 'POST', body: JSON.stringify({ action: 'logout' }) });
        window.location.assign('index.php');
    } catch (error) {
        notify(error.message, true);
    }
});

document.addEventListener('click', async (event) => {
    const editTransaction = event.target.closest('[data-edit-transaction]');
    const deleteTransaction = event.target.closest('[data-delete-transaction]');
    const editVehicle = event.target.closest('[data-edit-vehicle]');
    try {
        if (editTransaction) {
            const amount = window.prompt('Amount in Rupiah:', editTransaction.dataset.amount);
            if (amount === null) return;
            const validAmount = positivePatchAmount(amount);
            if (!validAmount) {
                notify('Enter a positive whole-number amount in Rupiah.', true);
                return;
            }
            let normalizedPaidBy = 'andri';
            const capitalMovement = ['capital_in', 'capital_out'].includes(editTransaction.dataset.txType);
            if (!capitalMovement) {
                const paidBy = window.prompt('Paid by: andri, ovan, or pool', editTransaction.dataset.paidBy);
                if (paidBy === null) return;
                normalizedPaidBy = paidBy.trim().toLowerCase();
                if (!['andri', 'ovan', 'pool'].includes(normalizedPaidBy)) {
                    notify('Paid by must be Andri, Ovan, or pool.', true);
                    return;
                }
            }
            const description = window.prompt('Description:', editTransaction.dataset.description);
            if (description === null) return;
            const date = window.prompt('Transaction date (YYYY-MM-DD):', editTransaction.dataset.date);
            if (date === null) return;
            await api('api/transactions.php', {
                method: 'PATCH',
                body: JSON.stringify({ id: Number(editTransaction.dataset.editTransaction), amount: validAmount, paid_by: normalizedPaidBy, description, date }),
            });
            notify('Transaction updated.');
            await refresh();
        } else if (deleteTransaction && window.confirm('Delete this transaction? This cannot be undone.')) {
            const url = new URL('api/transactions.php', window.location.href);
            url.searchParams.set('id', deleteTransaction.dataset.deleteTransaction);
            await api(url, { method: 'DELETE' });
            notify('Transaction deleted.');
            await refresh();
        } else if (editVehicle) {
            const vehicle = vehicles.find((item) => item.id === Number(editVehicle.dataset.editVehicle));
            if (!vehicle) return;
            const title = window.prompt('Vehicle name:', vehicle.title);
            if (title === null) return;
            const andriSplit = window.prompt('Andri profit share (0–100):', vehicle.andri_split);
            if (andriSplit === null) return;
            const normalizedSplit = andriSplit.trim();
            if (!/^(?:\d+(?:\.\d{1,2})?|\.\d{1,2})$/.test(normalizedSplit)) {
                notify('Andri’s profit share must be a number from 0 to 100.', true);
                return;
            }
            const andriShare = Number(normalizedSplit);
            if (!Number.isFinite(andriShare) || andriShare < 0 || andriShare > 100) {
                notify('Andri’s profit share must be a number from 0 to 100.', true);
                return;
            }
            const roundedAndriShare = Math.round(andriShare * 100) / 100;
            await api('api/vehicles.php', {
                method: 'PATCH',
                body: JSON.stringify({
                    id: vehicle.id, title, plate_or_notes: vehicle.plate_or_notes,
                    andri_split: roundedAndriShare, ovan_split: Math.round((100 - roundedAndriShare) * 100) / 100,
                }),
            });
            notify('Vehicle details updated.');
            await refresh();
        }
    } catch (error) {
        notify(error.message, true);
    }
});

updateFormFields();
refresh();
