import { api, escapeHTML, formatDate, formatIDR, notify, transactionLabel } from './api.js';
import { bindTransactionActions } from './row-actions.js';
import { t, translationKeyForText } from './i18n.js';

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
let entryMessageKey = '';
let activeTransactionEdit = null;

function transactionDate(item) {
    return item.tx_date || item.date || item.created_at;
}

function transactionDateValue(item) {
    return String(transactionDate(item) || '').slice(0, 10);
}

function transactionActions(item) {
    const vehicleTransaction = ['car_purchase', 'car_expense', 'car_sale'].includes(item.tx_type);
    if (!isAdmin && !vehicleTransaction) return '';
    return `<div class="row-actions">
        <button class="text-action" type="button" data-edit-transaction="${item.id}" data-vehicle-id="${item.vehicle_id || ''}" data-tx-type="${item.tx_type}" data-cost-category="${escapeHTML(item.cost_category || 'other')}" data-amount="${item.amount}" data-paid-by="${item.paid_by}" data-date="${escapeHTML(transactionDateValue(item))}" data-description="${escapeHTML(item.description || '')}">${t('edit')}</button>
        <button class="text-action danger-action" type="button" data-delete-transaction="${item.id}">${t('delete')}</button>
    </div>`;
}

function transactionTypeLabel(item) {
    const label = transactionLabel(item.tx_type);
    return item.tx_type === 'car_expense'
        ? `${label} · ${t(item.cost_category || 'other')}`
        : label;
}

function vehicleLabel(vehicle) {
    const details = [vehicle.model, vehicle.vehicle_year].filter(Boolean).join(' ');
    return details ? `${vehicle.title} · ${details}` : vehicle.title;
}

function transactionEditFormMarkup(transaction, formId, isCapital) {
    const types = isCapital
        ? ['capital_in', 'capital_out']
        : ['car_purchase', 'car_expense', 'car_sale'];
    const selectedCategory = ['repair', 'pajak', 'denda', 'mediator_fee', 'other'].includes(transaction.cost_category)
        ? transaction.cost_category
        : 'repair';
    const typeOptions = types.map((type) => `<option value="${type}" ${transaction.tx_type === type ? 'selected' : ''}>${t(type)}</option>`).join('');
    return `
        <form id="${formId}" class="vehicle-transaction-form transaction-edit-form">
            <label>${t('transaction_type')}<select name="tx_type">${typeOptions}</select></label>
            <label class="vehicle-expense-category" ${transaction.tx_type === 'car_expense' ? '' : 'hidden'}>${t('expense_category')}<select name="cost_category">
                <option value="repair" ${selectedCategory === 'repair' ? 'selected' : ''}>${t('repair')}</option>
                <option value="pajak" ${selectedCategory === 'pajak' ? 'selected' : ''}>${t('pajak')}</option>
                <option value="denda" ${selectedCategory === 'denda' ? 'selected' : ''}>${t('denda')}</option>
                <option value="mediator_fee" ${selectedCategory === 'mediator_fee' ? 'selected' : ''}>${t('mediator_fee')}</option>
                <option value="other" ${selectedCategory === 'other' ? 'selected' : ''}>${t('other')}</option>
            </select></label>
            <label>${t('amount')} (IDR)<input name="amount" inputmode="numeric" autocomplete="off" value="${escapeHTML(transaction.amount)}" required></label>
            <label>${t('paid_by')}<select name="paid_by">
                <option value="andri" ${transaction.paid_by === 'andri' ? 'selected' : ''}>Andri</option>
                <option value="ovan" ${transaction.paid_by === 'ovan' ? 'selected' : ''} ${isCapital ? 'disabled' : ''}>Ovan</option>
                <option value="pool" ${transaction.paid_by === 'pool' ? 'selected' : ''} ${isCapital ? 'disabled' : ''}>${t('business_pool_label')}</option>
            </select></label>
            <label>${t('transaction_date')}<input name="date" type="date" value="${escapeHTML(transaction.date || '')}" required></label>
            <label>${t('description')}<input name="description" maxlength="255" value="${escapeHTML(transaction.description || '')}"></label>
            <div class="transaction-edit-actions">
                <button class="button button-primary" type="submit">${t('save_changes')}</button>
                <button class="button button-secondary" type="button" data-cancel-transaction-edit>${t('cancel')}</button>
            </div>
        </form>`;
}

function renderTransactionEditForm(container, transaction, formId) {
    const isCapital = ['capital_in', 'capital_out'].includes(transaction.tx_type);
    container.innerHTML = transactionEditFormMarkup(transaction, formId, isCapital);
    const formElement = container.querySelector(`#${formId}`);
    const typeSelectElement = formElement.elements.namedItem('tx_type');
    const categoryField = formElement.querySelector('.vehicle-expense-category');
    typeSelectElement.addEventListener('change', () => {
        categoryField.hidden = typeSelectElement.value !== 'car_expense';
    });
    formElement.addEventListener('submit', async (event) => {
        event.preventDefault();
        const submit = formElement.querySelector('button[type="submit"]');
        const data = new FormData(formElement);
        const amount = String(data.get('amount') || '').replace(/\D/g, '');
        if (!amount || !Number.isSafeInteger(Number(amount)) || Number(amount) <= 0) {
            notify(t('positive_amount_error'), true);
            return;
        }
        submit.disabled = true;
        try {
            await api('api/transactions.php', {
                method: 'PUT',
                body: JSON.stringify({
                    id: transaction.id,
                    tx_type: data.get('tx_type'),
                    cost_category: data.get('cost_category'),
                    amount,
                    date: data.get('date'),
                    paid_by: data.get('paid_by'),
                    description: String(data.get('description') || '').trim(),
                }),
            });
            activeTransactionEdit = null;
            document.querySelector('#transactionEditModal').close();
            notify(t('transaction_updated'));
            await refresh();
        } catch (error) {
            notify(error.message, true);
        } finally {
            submit.disabled = false;
        }
    });
    formElement.querySelector('[data-cancel-transaction-edit]').addEventListener('click', () => {
        activeTransactionEdit = null;
        if (formId === 'transactionEditForm') {
            document.querySelector('#transactionEditModal').close();
        } else {
            const editor = document.querySelector('#vehicleTransactionEditor');
            if (editor) editor.hidden = true;
        }
    });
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
            ? `<option value="">${t('select_vehicle')}</option>${unsold.map((vehicle) => `<option value="${vehicle.id}">${escapeHTML(vehicleLabel(vehicle))} · ${formatIDR(vehicle.total_cost)}</option>`).join('')}`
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
                <strong>${escapeHTML(vehicleLabel(vehicle))}</strong>
                <small>${escapeHTML(vehicle.plate_no || vehicle.plate_or_notes || t('no_plate_notes'))}</small>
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
    document.querySelector('#expenseCategoryField').hidden = type !== 'car_expense';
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
    const columns = 6;
    if (!transactions.length) {
        body.innerHTML = `<tr><td class="empty-cell" colspan="${columns}">${t('no_transactions_filter')}</td></tr>`;
        return;
    }
    body.innerHTML = transactions.map((item) => `
        <tr>
            <td><span class="type-badge type-${item.tx_type}">${escapeHTML(transactionTypeLabel(item))}</span></td>
            <td class="vehicle-cell">${escapeHTML(item.vehicle_title || item.description || '—')}${item.plate_no || item.plate_or_notes ? `<small>${escapeHTML(item.plate_no || item.plate_or_notes)}</small>` : ''}</td>
            <td><span class="payer-label payer-${item.paid_by}">${escapeHTML(item.paid_by === 'pool' ? t('business_pool_label') : item.paid_by)}</span></td>
            <td class="date-cell">${formatDate(transactionDate(item))}</td>
            <td class="align-right amount-cell">${formatIDR(item.amount)}</td>
            <td>${transactionActions(item)}</td>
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

function captureTransactionEditDraft() {
    if (!activeTransactionEdit) return;
    const formId = activeTransactionEdit.vehicle_id ? '#vehicleTransactionEditForm' : '#transactionEditForm';
    const currentForm = document.querySelector(formId);
    if (!currentForm) return;
    const data = new FormData(currentForm);
    activeTransactionEdit = {
        ...activeTransactionEdit,
        tx_type: String(data.get('tx_type') || ''),
        cost_category: String(data.get('cost_category') || 'other'),
        amount: String(data.get('amount') || ''),
        paid_by: String(data.get('paid_by') || ''),
        date: String(data.get('date') || ''),
        description: String(data.get('description') || ''),
    };
}

async function refresh() {
    captureTransactionEditDraft();
    try {
        await Promise.all([loadVehicles(), loadTransactions()]);
        document.dispatchEvent(new CustomEvent('ledger:refresh'));
        const modal = document.querySelector('#vehicleModal');
        if (modal.open) {
            const vehicleId = Number(modal.dataset.vehicleId);
            const updatedVehicle = vehicles.find((vehicle) => vehicle.id === vehicleId);
            if (updatedVehicle) renderVehicleModal(updatedVehicle);
            else modal.close();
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
    let runningTotal = 0;
    const costTransactions = transactions.filter((item) => ['car_purchase', 'car_expense'].includes(item.tx_type));
    const breakdown = costTransactions.length
        ? costTransactions.map((item) => {
            runningTotal += Number(item.amount);
            const category = item.tx_type === 'car_purchase' ? 'purchase' : item.cost_category || 'other';
            return `
            <div class="detail-transaction">
                <span><strong>${escapeHTML(transactionLabel(item.tx_type))} · ${escapeHTML(t(category))}</strong><small>${escapeHTML(item.description || '—')} · ${escapeHTML(item.paid_by === 'pool' ? t('business_pool_label') : item.paid_by)} · ${formatDate(item.tx_date)} · ${t('running_total')}: ${formatIDR(runningTotal)}</small></span>
                <span class="detail-transaction-end"><b>${formatIDR(item.amount)}</b>${transactionActions(item)}</span>
            </div>`;
        }).join('')
        : `<p class="modal-empty">${t('no_vehicle_transactions')}</p>`;
    const saleTransaction = transactions.find((item) => item.tx_type === 'car_sale');
    const saleAmount = Number(vehicle.sale_amount || 0);
    const totalCost = Number(vehicle.total_cost || 0);
    const netProfit = Number(vehicle.net_profit ?? saleAmount - totalCost);
    const andriProfit = Number(vehicle.andri_profit ?? 0);
    const ovanProfit = Number(vehicle.ovan_profit ?? netProfit - andriProfit);
    const saleSummary = saleAmount > 0 ? `
        <section class="detail-section">
            <h3>${t('sale_profit_summary')}</h3>
            ${saleTransaction ? `<div class="detail-transaction"><span><strong>${t('car_sale')}</strong><small>${escapeHTML(saleTransaction.description || '—')} · ${escapeHTML(saleTransaction.paid_by === 'pool' ? t('business_pool_label') : saleTransaction.paid_by)} · ${formatDate(saleTransaction.tx_date)}</small></span><span class="detail-transaction-end"><b>${formatIDR(saleAmount)}</b>${transactionActions(saleTransaction)}</span></div>` : ''}
            <div class="detail-totals">
                <span>${t('sale_revenue')} <b>${formatIDR(saleAmount)}</b></span>
                <span>${t('total_invested')} <b>${formatIDR(totalCost)}</b></span>
                <span>${t('net_profit_header')} <b class="${netProfit < 0 ? 'negative' : 'positive'}">${formatIDR(netProfit)}</b></span>
                <span>${t('andri_profit_share')} <b>${formatIDR(andriProfit)}</b></span>
                <span>${t('ovan_profit_share')} <b>${formatIDR(ovanProfit)}</b></span>
            </div>
        </section>` : '';
    const photo = vehicle.photo_path || 'assets/images/placeholder-car.svg';
    const vehicleSpecs = [
        ['vehicle_year', vehicle.vehicle_year, 5],
        ['model', vehicle.model, 120],
        ['plate_number', vehicle.plate_no, 40],
        ['color', vehicle.color, 60],
        ['no_rangka', vehicle.no_rangka, 100],
        ['no_mesin', vehicle.no_mesin, 100],
        ['pajak_status', vehicle.pajak_status, 60],
        ['stnk_status', vehicle.stnk_status, 60],
        ['bpkb_status', vehicle.bpkb_status, 60],
    ];
    const vehicleTransactionOptions = `
        <option value="car_purchase">${t('car_purchase')}</option>
        <option value="car_expense">${t('car_expense')}</option>
        <option value="car_sale" ${vehicle.status === 'sold' ? 'disabled' : ''}>${t('car_sale')}</option>`;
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
                    <h3>${t('vehicle_specs')}</h3>
                    <form id="vehicleSpecsForm" class="vehicle-spec-form">
                        <label>${t('vehicle_name')}<input name="title" maxlength="180" value="${escapeHTML(vehicle.title || '')}" required></label>
                        ${vehicleSpecs.map(([key, value, maxLength]) => `<label>${t(key)}<input name="${key}" ${key === 'vehicle_year' ? 'type="number" min="1" max="65535" step="1"' : `maxlength="${maxLength}"`} value="${escapeHTML(value ?? '')}"></label>`).join('')}
                        <label>${t('plate_notes')}<input name="plate_or_notes" maxlength="180" value="${escapeHTML(vehicle.plate_or_notes || '')}"></label>
                        <button class="button button-secondary" type="submit">${t('save_vehicle_details')}</button>
                    </form>
                </section>
                <section class="detail-section">
                    <h3>${t('purchase_expense_breakdown')}</h3>
                    ${breakdown}
                    <div class="detail-totals">
                        <span>${t('purchase_cost')} <b>${formatIDR(vehicle.purchase_cost)}</b></span>
                        <span>${t('expense_cost')} <b>${formatIDR(vehicle.expense_cost)}</b></span>
                        <span>${t('total_invested')} <b>${formatIDR(vehicle.total_cost)}</b></span>
                    </div>
                </section>
                <section class="detail-section transaction-edit-section" id="vehicleTransactionEditor" hidden>
                    <h3>${t('edit_transaction')}</h3>
                    <div id="vehicleTransactionEditContent"></div>
                </section>
                <section class="detail-section">
                    <h3>${t('add_vehicle_transaction')}</h3>
                    <form id="vehicleTransactionForm" class="vehicle-transaction-form">
                        <label>${t('transaction_type')}<select name="tx_type">${vehicleTransactionOptions}</select></label>
                        <label class="vehicle-expense-category" hidden>${t('expense_category')}<select name="cost_category">
                            <option value="repair">${t('repair')}</option><option value="pajak">${t('pajak')}</option><option value="denda">${t('denda')}</option><option value="mediator_fee">${t('mediator_fee')}</option><option value="other">${t('other')}</option>
                        </select></label>
                        <label>${t('amount')} (IDR)<input name="amount" inputmode="numeric" autocomplete="off" placeholder="0" required></label>
                        <label>${t('paid_by')}<select name="paid_by"><option value="andri">Andri</option><option value="ovan">Ovan</option><option value="pool">${t('business_pool_label')}</option></select></label>
                        <label>${t('transaction_date')}<input name="date" type="date" value="${todayLocal}" required></label>
                        <label>${t('description')}<input name="description" maxlength="255"></label>
                        <button class="button button-primary" type="submit">${t('save_transaction')}</button>
                    </form>
                </section>
                ${saleSummary}
                <div class="detail-split"><span>${t('profit_split')}</span><strong>Andri ${Number(vehicle.andri_split)}% <i>·</i> Ovan ${Number(vehicle.ovan_split)}%</strong></div>
                <form id="vehiclePhotoForm" class="vehicle-photo-form">
                    <h3>${t('photo_upload')}</h3>
                    <input id="vehiclePhotoInput" type="file" name="photo" accept="image/jpeg,image/png,image/webp" required>
                    <img id="vehiclePhotoPreview" class="photo-preview modal-photo-preview" alt="" hidden>
                    <small class="field-note">${t('photo_limit')}</small>
                    <button class="button button-primary" type="submit">${t('save_photo')}</button>
                </form>
                <button class="text-action danger-action vehicle-delete-button" type="button" data-delete-vehicle="${vehicle.id}">${t('delete_vehicle')}</button>
            </div>
        </div>`;
    const detailPhoto = content.querySelector('.vehicle-detail-photo');
    detailPhoto.addEventListener('error', () => { detailPhoto.src = 'assets/images/placeholder-car.svg'; }, { once: true });

    content.querySelector('#vehicleSpecsForm').addEventListener('submit', async (event) => {
        event.preventDefault();
        const submit = event.currentTarget.querySelector('button[type="submit"]');
        submit.disabled = true;
        try {
            const payload = Object.fromEntries(new FormData(event.currentTarget).entries());
            payload.id = vehicle.id;
            if (payload.vehicle_year === '') payload.vehicle_year = null;
            await api('api/vehicles.php', { method: 'PATCH', body: JSON.stringify(payload) });
            notify(t('vehicle_updated'));
            await refresh();
        } catch (error) {
            notify(error.message, true);
        } finally {
            submit.disabled = false;
        }
    });

    const transactionForm = content.querySelector('#vehicleTransactionForm');
    const transactionType = transactionForm.elements.namedItem('tx_type');
    const categoryField = transactionForm.querySelector('.vehicle-expense-category');
    transactionType.addEventListener('change', () => {
        categoryField.hidden = transactionType.value !== 'car_expense';
    });
    transactionForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const submit = event.currentTarget.querySelector('button[type="submit"]');
        const data = new FormData(event.currentTarget);
        const amount = String(data.get('amount') || '').replace(/\D/g, '');
        if (!amount || !Number.isSafeInteger(Number(amount)) || Number(amount) <= 0) {
            notify(t('positive_amount_error'), true);
            return;
        }
        submit.disabled = true;
        try {
            await api('api/transactions.php', {
                method: 'POST',
                body: JSON.stringify({
                    vehicle_id: vehicle.id,
                    tx_type: data.get('tx_type'),
                    cost_category: data.get('cost_category'),
                    amount,
                    paid_by: data.get('paid_by'),
                    date: data.get('date'),
                    description: String(data.get('description') || '').trim(),
                }),
            });
            notify(t('transaction_saved'));
            await refresh();
        } catch (error) {
            notify(error.message, true);
        } finally {
            submit.disabled = false;
        }
    });

    {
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

    if (activeTransactionEdit && Number(activeTransactionEdit.vehicle_id) === vehicle.id) {
        const editor = content.querySelector('#vehicleTransactionEditor');
        editor.hidden = false;
        renderTransactionEditForm(
            content.querySelector('#vehicleTransactionEditContent'),
            activeTransactionEdit,
            'vehicleTransactionEditForm',
        );
    }
}

document.addEventListener('click', (event) => {
    const card = event.target instanceof Element ? event.target.closest('[data-detail-vehicle]') : null;
    if (!card) return;
    const vehicle = vehicles.find((item) => item.id === Number(card.dataset.detailVehicle));
    if (!vehicle) return;
    activeTransactionEdit = null;
    renderVehicleModal(vehicle);
    document.querySelector('#vehicleModal').showModal();
});
document.querySelector('#closeVehicleModal').addEventListener('click', () => document.querySelector('#vehicleModal').close());

function renderGlobalTransactionEditor(transaction) {
    const content = document.querySelector('#transactionEditContent');
    content.innerHTML = `<span class="eyebrow">${t('transaction_edit_eyebrow')}</span><h2 id="transactionEditTitle">${t('edit_transaction')}</h2>`;
    renderTransactionEditForm(content, transaction, 'transactionEditForm');
}

document.addEventListener('ledger:edit-transaction', async (event) => {
    const transaction = event.detail;
    if (transaction.vehicle_id) {
        let vehicle = vehicles.find((item) => item.id === Number(transaction.vehicle_id));
        if (!vehicle) {
            try {
                await loadVehicles();
                vehicle = vehicles.find((item) => item.id === Number(transaction.vehicle_id));
            } catch (error) {
                notify(error.message, true);
                return;
            }
        }
        if (!vehicle) {
            notify(t('vehicle_not_found'), true);
            return;
        }
        activeTransactionEdit = transaction;
        renderVehicleModal(vehicle);
        const modal = document.querySelector('#vehicleModal');
        if (!modal.open) modal.showModal();
        const editor = document.querySelector('#vehicleTransactionEditor');
        editor.scrollIntoView({ block: 'center', behavior: 'smooth' });
        editor.querySelector('input, select')?.focus({ preventScroll: true });
        return;
    }

    activeTransactionEdit = transaction;
    renderGlobalTransactionEditor(transaction);
    const editModal = document.querySelector('#transactionEditModal');
    if (!editModal.open) editModal.showModal();
});

document.querySelector('#closeTransactionEditModal').addEventListener('click', () => {
    activeTransactionEdit = null;
    document.querySelector('#transactionEditModal').close();
});
document.querySelector('#transactionEditModal').addEventListener('close', () => {
    if (activeTransactionEdit && !activeTransactionEdit.vehicle_id) activeTransactionEdit = null;
});

function setHelpTab(topic) {
    document.querySelectorAll('[data-help-tab]').forEach((tab) => {
        const selected = tab.dataset.helpTab === topic;
        tab.classList.toggle('active', selected);
        tab.setAttribute('aria-selected', String(selected));
        tab.tabIndex = selected ? 0 : -1;
    });
    document.querySelectorAll('[data-help-panel]').forEach((panel) => {
        panel.hidden = panel.dataset.helpPanel !== topic;
    });
}

document.querySelectorAll('[data-open-help]').forEach((button) => {
    button.addEventListener('click', () => {
        setHelpTab('overview');
        const helpModal = document.querySelector('#helpModal');
        if (!helpModal.open) helpModal.showModal();
    });
});
const helpTabs = [...document.querySelectorAll('[data-help-tab]')];
helpTabs.forEach((tab, index) => {
    tab.addEventListener('click', () => setHelpTab(tab.dataset.helpTab));
    tab.addEventListener('keydown', (event) => {
        const nextIndex = event.key === 'ArrowRight'
            ? (index + 1) % helpTabs.length
            : event.key === 'ArrowLeft'
                ? (index - 1 + helpTabs.length) % helpTabs.length
                : event.key === 'Home'
                    ? 0
                    : event.key === 'End'
                        ? helpTabs.length - 1
                        : -1;
        if (nextIndex < 0) return;
        event.preventDefault();
        const nextTab = helpTabs[nextIndex];
        setHelpTab(nextTab.dataset.helpTab);
        nextTab.focus();
    });
});
document.querySelector('#closeHelpModal').addEventListener('click', () => {
    document.querySelector('#helpModal').close();
});

document.querySelector('#vehicleModalContent').addEventListener('click', async (event) => {
    const button = event.target instanceof Element ? event.target.closest('[data-delete-vehicle]') : null;
    if (!button || !window.confirm(t('delete_vehicle_confirm'))) return;
    try {
        const url = new URL('api/vehicles.php', window.location.href);
        url.searchParams.set('id', button.dataset.deleteVehicle);
        await api(url, { method: 'DELETE' });
        document.querySelector('#vehicleModal').close();
        notify(t('vehicle_deleted'));
        await refresh();
    } catch (error) {
        notify(error.message, true);
    }
});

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
    entryMessageKey = '';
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
        [
            ['vehicle_year', '#vehicleYear'],
            ['model', '#vehicleModel'],
            ['plate_no', '#plateNo'],
            ['color', '#vehicleColor'],
            ['no_rangka', '#noRangka'],
            ['no_mesin', '#noMesin'],
            ['pajak_status', '#pajakStatus'],
            ['stnk_status', '#stnkStatus'],
            ['bpkb_status', '#bpkbStatus'],
        ].forEach(([key, selector]) => {
            const value = document.querySelector(selector).value.trim();
            if (value) payload[key] = value;
        });
        if (isAdmin) payload.andri_split = Number(document.querySelector('#andriSplit').value);
    }
    if (type === 'car_expense' || type === 'car_sale') payload.vehicle_id = Number(vehicleSelect.value);
    if (type === 'car_expense') payload.cost_category = document.querySelector('#expenseCategory').value;
    if (!Number.isSafeInteger(payload.amount) || payload.amount <= 0) {
        entryMessage.textContent = t('positive_amount_error');
        entryMessageKey = 'positive_amount_error';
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
        entryMessageKey = 'transaction_saved';
        entryMessage.classList.remove('message-error');
        entryMessage.hidden = false;
        await refresh();
    } catch (error) {
        entryMessage.textContent = error.message;
        entryMessageKey = translationKeyForText(error.message);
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

bindTransactionActions(document.querySelector('#recentTransactions'));
bindTransactionActions(document.querySelector('#vehicleModalContent'));
document.addEventListener('ledger:mutated', refresh);

document.addEventListener('cfl:languagechange', () => {
    captureTransactionEditDraft();
    document.querySelector('#todayLabel').textContent = formatDate(todayLocal);
    if (entryMessageKey) entryMessage.textContent = t(entryMessageKey);
    updateFormFields();
    const editModal = document.querySelector('#transactionEditModal');
    if (editModal.open && activeTransactionEdit && !activeTransactionEdit.vehicle_id) {
        renderGlobalTransactionEditor(activeTransactionEdit);
    }
    refresh();
});

updateFormFields();
refresh();
