import { api, escapeHTML, formatDate, formatIDR, notify, transactionLabel } from './api.js';
import { bindTransactionActions, bindVehicleActions } from './row-actions.js';
import { t } from './i18n.js';

let reportData = null;
let profitChart = null;
let chartLoadListenerAttached = false;

function transactionDate(item) {
    return item.tx_date || item.date || item.created_at;
}

function transactionDateValue(item) {
    return String(transactionDate(item) || '').slice(0, 10);
}

function transactionTypeLabel(item) {
    const label = transactionLabel(item.tx_type);
    return item.tx_type === 'car_expense'
        ? `${label} · ${t(item.cost_category || 'other')}`
        : label;
}

function renderVehicleRows() {
    if (!reportData) return;
    const status = document.querySelector('#vehicleStatus').value;
    const query = document.querySelector('#vehicleSearch').value.trim().toLowerCase();
    const items = reportData.vehicles.filter((vehicle) => {
        const statusMatch = status === 'all' || vehicle.status === status;
        const searchMatch = `${vehicle.title} ${vehicle.plate_or_notes || ''}`.toLowerCase().includes(query);
        return statusMatch && searchMatch;
    });
    const body = document.querySelector('#vehicleReportRows');
    if (!items.length) {
        body.innerHTML = `<tr><td class="empty-cell" colspan="8">${t('no_vehicles_search')}</td></tr>`;
        return;
    }
    body.innerHTML = items.map((vehicle) => `
        <tr>
            <td class="vehicle-cell"><button class="vehicle-detail-link" type="button" data-detail-vehicle="${vehicle.id}">${escapeHTML(vehicle.title)}</button>${vehicle.plate_or_notes ? `<small>${escapeHTML(vehicle.plate_or_notes)}</small>` : ''}</td>
            <td><span class="status-pill status-${vehicle.status}">${vehicle.status === 'sold' ? t('sold') : t('in_stock')}</span></td>
            <td class="align-right amount-cell">${formatIDR(vehicle.total_cost)}</td>
            <td class="align-right amount-cell">${vehicle.status === 'sold' ? formatIDR(vehicle.revenue) : '—'}</td>
            <td class="align-right amount-cell ${Number(vehicle.net_profit) < 0 ? 'negative' : 'positive'}">${vehicle.status === 'sold' ? formatIDR(vehicle.net_profit) : '—'}</td>
            <td class="align-right">${vehicle.status === 'sold' ? `${Number(vehicle.roi_percent).toLocaleString('id-ID')}%` : '—'}</td>
            <td class="split-cell">A ${Number(vehicle.andri_split)}% <i>·</i> O ${Number(vehicle.ovan_split)}%</td>
            <td><button class="text-action" type="button" data-edit-vehicle="${vehicle.id}">${t('edit')}</button></td>
        </tr>`).join('');
}

function renderTransactionRows() {
    if (!reportData) return;
    const type = document.querySelector('#ledgerType').value;
    const query = document.querySelector('#ledgerSearch').value.trim().toLowerCase();
    const items = reportData.transactions.filter((item) => {
        const typeMatch = !type || item.tx_type === type;
        const text = `${item.vehicle_title || ''} ${item.plate_or_notes || ''} ${item.description || ''} ${item.paid_by} ${item.created_by || ''}`.toLowerCase();
        return typeMatch && text.includes(query);
    });
    const body = document.querySelector('#reportTransactionRows');
    if (!items.length) {
        body.innerHTML = `<tr><td class="empty-cell" colspan="7">${t('no_transactions_search')}</td></tr>`;
        return;
    }
    body.innerHTML = items.map((item) => `
        <tr>
            <td class="date-cell">${formatDate(transactionDate(item))}</td>
            <td><span class="type-badge type-${item.tx_type}">${escapeHTML(transactionTypeLabel(item))}</span></td>
            <td class="vehicle-cell">${escapeHTML(item.vehicle_title || item.description || '—')}${item.vehicle_title && item.description ? `<small>${escapeHTML(item.description)}</small>` : ''}</td>
            <td><span class="payer-label payer-${item.paid_by}">${escapeHTML(item.paid_by === 'pool' ? t('business_pool_label') : item.paid_by)}</span></td>
            <td class="align-right amount-cell">${formatIDR(item.amount)}</td>
            <td>${escapeHTML(item.created_by || '—')}</td>
            <td><div class="row-actions"><button class="text-action" type="button" data-edit-transaction="${item.id}" data-tx-type="${item.tx_type}" data-cost-category="${escapeHTML(item.cost_category || 'other')}" data-amount="${item.amount}" data-paid-by="${item.paid_by}" data-date="${escapeHTML(transactionDateValue(item))}" data-description="${escapeHTML(item.description || '')}">${t('edit')}</button><button class="text-action danger-action" type="button" data-delete-transaction="${item.id}">${t('delete')}</button></div></td>
        </tr>`).join('');
}

function renderChart() {
    if (!reportData?.vehicles) return;
    const sold = reportData.vehicles.filter((vehicle) => vehicle.status === 'sold');
    const chartWrap = document.querySelector('.chart-wrap');
    if (!chartWrap) return;
    if (!window.Chart) {
        if (document.readyState === 'complete') {
            chartWrap.innerHTML = `<p class="empty-cell">${t('chart_load_error')}</p>`;
            return;
        }
        if (!chartLoadListenerAttached) {
            chartLoadListenerAttached = true;
            window.addEventListener('load', () => {
                chartLoadListenerAttached = false;
                renderChart();
            }, { once: true });
        }
        return;
    }
    let canvas = chartWrap.querySelector('canvas');
    if (!canvas) {
        chartWrap.innerHTML = `<canvas id="profitChart" aria-label="${t('profit_chart_alt')}"></canvas>`;
        canvas = chartWrap.querySelector('canvas');
    }
    if (profitChart) profitChart.destroy();
    profitChart = new window.Chart(canvas, {
        type: 'bar',
        data: {
            labels: sold.map((vehicle) => vehicle.title),
            datasets: [
                { label: 'Andri', data: sold.map((vehicle) => vehicle.andri_profit), backgroundColor: '#4aa98e', borderRadius: 4, barThickness: 13 },
                { label: 'Ovan', data: sold.map((vehicle) => vehicle.ovan_profit), backgroundColor: '#c6a567', borderRadius: 4, barThickness: 13 },
            ],
        },
        options: {
            indexAxis: 'y',
            maintainAspectRatio: false,
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: (context) => `${context.dataset.label}: ${formatIDR(context.raw)}` } },
            },
            scales: {
                x: { stacked: true, grid: { color: '#edf0ed' }, ticks: { callback: (value) => `${Math.round(Number(value) / 1000000)}m` } },
                y: { stacked: true, grid: { display: false }, ticks: { color: '#59666c', autoSkip: false } },
            },
        },
    });
}

function renderSummary(summary) {
    if (!summary) return;
    document.querySelector('#overviewSoldCount').textContent = String(summary.sold_count);
    document.querySelector('#overviewProfit').textContent = formatIDR(summary.total_profit);
    document.querySelector('#overviewEquity').textContent = formatIDR(summary.andri_equity);
    document.querySelector('#reportCapital').textContent = formatIDR(summary.andri_net_capital);
    document.querySelector('#reportAndriProfit').textContent = formatIDR(summary.andri_profit);
    document.querySelector('#reportOvanProfit').textContent = formatIDR(summary.ovan_profit);
    document.querySelector('#reportAndriInventory').textContent = formatIDR(summary.unsold_andri_cost);
}

async function loadReports() {
    try {
        reportData = await api('api/reports.php');
        renderSummary(reportData?.summary);
        renderVehicleRows();
        renderTransactionRows();
        renderChart();
    } catch (error) {
        notify(error.message, true);
    }
}

document.querySelector('#vehicleStatus').addEventListener('change', renderVehicleRows);
document.querySelector('#vehicleSearch').addEventListener('input', renderVehicleRows);
document.querySelector('#ledgerType').addEventListener('change', renderTransactionRows);
document.querySelector('#ledgerSearch').addEventListener('input', renderTransactionRows);
document.querySelector('#exportTransactions').addEventListener('click', () => {
    window.location.assign('api/reports.php?format=csv&dataset=transactions');
});
document.querySelector('#exportVehicles').addEventListener('click', () => {
    window.location.assign('api/reports.php?format=csv&dataset=vehicles');
});
bindVehicleActions(document.querySelector('#vehicleReportRows'), (id) => reportData?.vehicles.find((vehicle) => Number(vehicle.id) === id));
bindTransactionActions(document.querySelector('#reportTransactionRows'));
document.addEventListener('ledger:refresh', loadReports);
document.addEventListener('cfl:languagechange', () => {
    renderVehicleRows();
    renderTransactionRows();
    renderChart();
});
loadReports();
