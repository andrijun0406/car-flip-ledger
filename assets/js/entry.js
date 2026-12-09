import { api, escapeHTML, formatDate, formatIDR, notify, transactionLabel } from './api.js';
import { bindTransactionActions } from './row-actions.js';
import { t } from './i18n.js';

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

const today = new Date();
const todayLocal = new Date(today.getTime() - today.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
document.querySelector('#txDate').value = todayLocal;
document.querySelector('#todayLabel').textContent = formatDate(todayLocal);

function amountValue() {
    const digits = amountInput.value.replace(/\D/g, '');
    return digits ? Number(digits) : 0;
}

function loadVehicles() {
    return api('api/vehicles.php').then((result) => {
        vehicles = result.vehicles.map((vehicle) => ({ ...vehicle, id: Number(vehicle.id) }));
        const unsold = vehicles.filter((vehicle) => vehicle.status === 'unsold');
        vehicleSelect.innerHTML = unsold.length
            ? `<option value="">${t('select_vehicle')}</option>${unsold.map((vehicle) => `<option value="${vehicle.id}">${escapeHTML(vehicle.title)} · ${formatIDR(vehicle.total_cost)}</option>`).join('')}`
            : `<option value="">${t('no_unsold_vehicles')}</option>`;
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
        stock.innerHTML = `<div class="empty-stock"><span>✓</span><strong>${t('all_caught_up')}</strong><small>${t('no_unsold_in_ledger')}</small></div>`;
        return;
    }
    stock.innerHTML = unsold.map((vehicle) => `
        <button class="stock-card" type="button" data-detail-vehicle="${vehicle.id}" aria-label="${escapeHTML(t('vehicle_details'))}: ${escapeHTML(vehicle.title)}">
            <img class="stock-card-photo" src="${escapeHTML(vehicle.photo_path || 'assets/images/placeholder-car.svg')}" alt="">
            <span class="stock-card-content">
                <strong>${escapeHTML(vehicle.title)}</strong>
                <small>${escapeHTML(vehicle.plate_or_notes || t('no_plate_notes'))}</small>
                <span class="stock-card-cost">${formatIDR(vehicle.total_cost)} <small>${t('capital_invested')}</small></span>
            </span>
            <span class="stock-card-arrow" aria-hidden="true">↗</span>
        </button>`).join('');
    stock.querySelectorAll('.stock-card-photo').forEach((image) => {
        image.addEventListener('error', () => {
            if (image.getAttribute('src') !== 'assets/images/placeholder-car.svg') {
                image.src = 'assets/images/placeholder-car.svg';
            }
        }, { once: true });
    });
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
            ? `${t('selected_split')}: Andri ${selected.andri_split}% / Ovan ${selected.ovan_split}%`
            : t('default_split');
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
            preview.innerHTML = `<span>${t('investment_split_preview')}</span><strong>${formatIDR(projectedCost)} ${t('total_cost_after_expense')}</strong><small>Andri ${vehicle.andri_split}% · Ovan ${vehicle.ovan_split}%. ${t('add_sale_price_hint')}</small>`;
            preview.hidden = false;
            return;
        }
        const projectedProfit = estimate - projectedCost;
        const projectedAndriProfit = Math.round(projectedProfit * Number(vehicle.andri_split) / 100);
        const projectedOvanProfit = projectedProfit - projectedAndriProfit;
        preview.innerHTML = `<span>${t('projected_after_expense')}</span><strong class="${projectedProfit < 0 ? 'negative' : ''}">${formatIDR(projectedProfit)} ${projectedProfit < 0 ? t('loss') : t('net_profit')}</strong><small>Andri ${vehicle.andri_split}%: ${formatIDR(projectedAndriProfit)} <i>·</i> Ovan ${vehicle.ovan_split}%: ${formatIDR(projectedOvanProfit)}</small>`;
        preview.hidden = false;
        return;
    }
    const profit = amountValue() - Number(vehicle.total_cost);
    const andriProfit = Math.round(profit * Number(vehicle.andri_split) / 100);
    const ovanProfit = profit - andriProfit;
    preview.innerHTML = `<span>${t('estimated_deal_result')}</span><strong class="${profit < 0 ? 'negative' : ''}">${formatIDR(profit)} ${profit < 0 ? t('loss') : t('net_profit')}</strong><small>Andri ${vehicle.andri_split}%: ${formatIDR(andriProfit)} <i>·</i> Ovan ${vehicle.ovan_split}%: ${formatIDR(ovanProfit)}</small>`;
    preview.hidden = false;
}

function renderTransactions(transactions) {
    const body = document.querySelector('#recentTransactions');
    const columns = isAdmin ? 6 : 5;
    if (!transactions.length) {
        body.innerHTML = `<tr><td class="empty-cell" colspan="${columns}">${t('no_transactions_filter')}</td></tr>`;
        return;
    }
    body.innerHTML = transactions.map((item) => `
        <tr>
            <td><span class="type-badge type-${item.tx_type}">${escapeHTML(transactionLabel(item.tx_type))}</span></td>
            <td class="vehicle-cell">${escapeHTML(item.vehicle_title || item.description || '—')}${item.plate_or_notes ? `<small>${escapeHTML(item.plate_or_notes)}</small>` : ''}</td>
            <td><span class="payer-label payer-${item.paid_by}">${escapeHTML(item.paid_by === 'pool' ? t('business_pool_label') : item.paid_by)}</span></td>
            <td class="date-cell">${formatDate(transactionDate(item))}</td>
            <td class="align-right amount-cell">${formatIDR(item.amount)}</td>
            ${isAdmin ? `<td><div class="row-actions"><button class="text-action" type="button" data-edit-transaction="${item.id}" data-tx-type="${item.tx_type}" data-amount="${item.amount}" data-paid-by="${item.paid_by}" data-date="${escapeHTML(transactionDateValue(item))}" data-description="${escapeHTML(item.description || '')}">${t('edit')}</button><button class="text-action danger-action" type="button" data-delete-transaction="${item.id}">${t('delete')}</button></div></td>` : ''}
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
        const modal = document.querySelector('#vehicleModal');
        if (modal.open) {
            const vehicleId = Number(modal.dataset.vehicleId);
            const updatedVehicle = vehicles.find((vehicle) => vehicle.id === vehicleId);
            if (updatedVehicle) renderVehicleModal(updatedVehicle);
        }
    } catch (error) {
        notify(error.message, true);
    }
}

function renderVehicleModal(vehicle) {
    const modal = document.querySelector('#vehicleModal');
    const content = document.querySelector('#vehicleModalContent');
    modal.dataset.vehicleId = String(vehicle.id);
    const transactions = vehicle.transactions || [];
    const breakdown = transactions.length
        ? transactions.map((item) => `
            <div class="detail-transaction">
                <span><strong>${escapeHTML(transactionLabel(item.tx_type))}</strong><small>${escapeHTML(item.description || '—')} · ${escapeHTML(item.paid_by === 'pool' ? t('business_pool_label') : item.paid_by)} · ${formatDate(item.tx_date)}</small></span>
                <b>${formatIDR(item.amount)}</b>
            </div>`).join('')
        : `<p class="modal-empty">${t('no_vehicle_transactions')}</p>`;
    const photo = vehicle.photo_path || 'assets/images/placeholder-car.svg';
    content.innerHTML = `
        <div class="vehicle-detail">
            <img class="vehicle-detail-photo" src="${escapeHTML(photo)}" alt="${escapeHTML(vehicle.title)}">
            <div class="vehicle-detail-body">
                <span class="eyebrow">${t('vehicle_details')}</span>
                <h2 id="vehicleModalTitle">${escapeHTML(vehicle.title)}</h2>
                <p class="vehicle-detail-notes">${escapeHTML(vehicle.plate_or_notes || t('no_plate_notes'))}</p>
                <div class="vehicle-detail-dates">
                    <span><small>${t('purchase_date')}</small><strong>${formatDate(vehicle.purchase_date)}</strong></span>
                    <span><small>${t('sale_date')}</small><strong>${formatDate(vehicle.sold_date)}</strong></span>
                </div>
                <section class="detail-section">
                    <h3>${t('purchase_expense_breakdown')}</h3>
                    ${breakdown}
                    <div class="detail-totals">
                        <span>${t('purchase_cost')} <b>${formatIDR(vehicle.purchase_cost)}</b></span>
                        <span>${t('expense_cost')} <b>${formatIDR(vehicle.expense_cost)}</b></span>
                        <span>${t('total_invested')} <b>${formatIDR(vehicle.total_cost)}</b></span>
                    </div>
                </section>
                <div class="detail-split"><span>${t('profit_split')}</span><strong>Andri ${Number(vehicle.andri_split)}% <i>·</i> Ovan ${Number(vehicle.ovan_split)}%</strong></div>
                ${isAdmin ? `
                    <form id="vehiclePhotoForm" class="vehicle-photo-form">
                        <h3>${t('photo_upload')}</h3>
                        <input id="vehiclePhotoInput" type="file" name="photo" accept="image/jpeg,image/png,image/webp" required>
                        <img id="vehiclePhotoPreview" class="photo-preview modal-photo-preview" alt="" hidden>
                        <small class="field-note">${t('photo_limit')}</small>
                        <button class="button button-primary" type="submit">${t('save_photo')}</button>
                    </form>` : ''}
            </div>
        </div>`;
    const detailPhoto = content.querySelector('.vehicle-detail-photo');
    detailPhoto.addEventListener('error', () => { detailPhoto.src = 'assets/images/placeholder-car.svg'; }, { once: true });

    if (isAdmin) {
        const photoInput = content.querySelector('#vehiclePhotoInput');
        photoInput.addEventListener('change', () => {
            const previewImage = content.querySelector('#vehiclePhotoPreview');
            const selectedFile = photoInput.files?.[0];
            if (!selectedFile) {
                previewImage.hidden = true;
                previewImage.removeAttribute('src');
                return;
            }
            previewImage.src = URL.createObjectURL(selectedFile);
            previewImage.hidden = false;
        });
        content.querySelector('#vehiclePhotoForm').addEventListener('submit', async (event) => {
            event.preventDefault();
            const selectedFile = photoInput.files?.[0];
            if (!selectedFile) return;
            const submit = event.currentTarget.querySelector('button[type="submit"]');
            submit.disabled = true;
            try {
                const formData = new FormData();
                formData.append('_method', 'PATCH');
                formData.append('id', String(vehicle.id));
                formData.append('photo', selectedFile);
                await api('api/vehicles.php', { method: 'POST', body: formData });
                notify(t('photo_saved'));
                await refresh();
            } catch (error) {
                notify(error.message, true);
            } finally {
                submit.disabled = false;
            }
        });
    }
}

document.querySelector('#stockList').addEventListener('click', (event) => {
    const card = event.target instanceof Element ? event.target.closest('[data-detail-vehicle]') : null;
    if (!card) return;
    const vehicle = vehicles.find((item) => item.id === Number(card.dataset.detailVehicle));
    if (!vehicle) return;
    renderVehicleModal(vehicle);
    document.querySelector('#vehicleModal').showModal();
});
document.querySelector('#closeVehicleModal').addEventListener('click', () => document.querySelector('#vehicleModal').close());

const purchasePhoto = document.querySelector('#purchasePhoto');
const purchasePhotoPreview = document.querySelector('#purchasePhotoPreview');
purchasePhoto.addEventListener('change', () => {
    const image = purchasePhoto.files?.[0];
    if (!image) {
        purchasePhotoPreview.hidden = true;
        purchasePhotoPreview.removeAttribute('src');
        return;
    }
    purchasePhotoPreview.src = URL.createObjectURL(image);
    purchasePhotoPreview.hidden = false;
});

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
        entryMessage.textContent = t('positive_amount_error');
        entryMessage.classList.add('message-error');
        entryMessage.hidden = false;
        return;
    }
    submit.disabled = true;
    submit.querySelector('[data-i18n]')?.replaceChildren(t('saving'));
    try {
        const photo = purchasePhoto.files?.[0];
        if (type === 'car_purchase' && photo) {
            const formData = new FormData();
            Object.entries(payload).forEach(([key, value]) => formData.append(key, String(value)));
            formData.append('photo', photo);
            await api('api/transactions.php', { method: 'POST', body: formData });
        } else {
            await api('api/transactions.php', { method: 'POST', body: JSON.stringify(payload) });
        }
        form.reset();
        purchasePhotoPreview.hidden = true;
        purchasePhotoPreview.removeAttribute('src');
        document.querySelector('#txDate').value = todayLocal;
        const splitInput = document.querySelector('#andriSplit');
        if (splitInput) splitInput.value = '50';
        updateFormFields();
        entryMessage.textContent = t('transaction_saved');
        entryMessage.classList.remove('message-error');
        entryMessage.hidden = false;
        await refresh();
    } catch (error) {
        entryMessage.textContent = error.message;
        entryMessage.classList.add('message-error');
        entryMessage.hidden = false;
    } finally {
        submit.disabled = false;
        submit.innerHTML = `<span data-i18n="save_transaction">${t('save_transaction')}</span> <span aria-hidden="true">→</span>`;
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

if (isAdmin) {
    bindTransactionActions(document.querySelector('#recentTransactions'));
    document.addEventListener('ledger:mutated', refresh);
}

document.addEventListener('cfl:languagechange', () => {
    document.querySelector('#todayLabel').textContent = formatDate(todayLocal);
    updateFormFields();
    refresh();
});

updateFormFields();
refresh();
