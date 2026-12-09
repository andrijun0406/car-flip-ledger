import { api, notify } from './api.js';

function actionButton(event, selector) {
    return event.target instanceof Element ? event.target.closest(selector) : null;
}

function positiveAmount(value) {
    if (typeof value !== 'string') return null;
    const digits = value.trim().replace(/\./g, '');
    if (!/^\d+$/.test(digits)) return null;
    const amount = Number(digits);
    return Number.isSafeInteger(amount) && amount > 0 ? String(amount) : null;
}

function notifyLedgerChanged() {
    document.dispatchEvent(new CustomEvent('ledger:mutated'));
}

export function bindTransactionActions(container) {
    if (!container) return;
    container.addEventListener('click', async (event) => {
        const button = actionButton(event, '[data-edit-transaction], [data-delete-transaction]');
        if (!button) return;

        try {
            if (button.matches('[data-edit-transaction]')) {
                const amount = window.prompt('Amount in Rupiah:', button.dataset.amount);
                if (amount === null) return;
                const validAmount = positiveAmount(amount);
                if (!validAmount) {
                    notify('Enter a positive whole-number amount in Rupiah.', true);
                    return;
                }

                let paidBy = 'andri';
                const capitalMovement = ['capital_in', 'capital_out'].includes(button.dataset.txType);
                if (!capitalMovement) {
                    const input = window.prompt('Paid by: andri, ovan, or pool', button.dataset.paidBy);
                    if (input === null) return;
                    paidBy = input.trim().toLowerCase();
                    if (!['andri', 'ovan', 'pool'].includes(paidBy)) {
                        notify('Paid by must be Andri, Ovan, or pool.', true);
                        return;
                    }
                }

                const description = window.prompt('Description:', button.dataset.description);
                if (description === null) return;
                const date = window.prompt('Transaction date (YYYY-MM-DD):', button.dataset.date);
                if (date === null) return;
                await api('api/transactions.php', {
                    method: 'PATCH',
                    body: JSON.stringify({
                        id: Number(button.dataset.editTransaction),
                        amount: validAmount,
                        paid_by: paidBy,
                        description,
                        date,
                    }),
                });
                notify('Transaction updated.');
            } else {
                if (!window.confirm('Delete this transaction? This cannot be undone.')) return;
                const url = new URL('api/transactions.php', window.location.href);
                url.searchParams.set('id', button.dataset.deleteTransaction);
                await api(url, { method: 'DELETE' });
                notify('Transaction deleted.');
            }
            notifyLedgerChanged();
        } catch (error) {
            notify(error.message, true);
        }
    });
}

export function bindVehicleActions(container, getVehicle) {
    if (!container) return;
    container.addEventListener('click', async (event) => {
        const button = actionButton(event, '[data-edit-vehicle]');
        if (!button) return;

        try {
            const vehicle = getVehicle(Number(button.dataset.editVehicle));
            if (!vehicle) return;
            const title = window.prompt('Vehicle name:', vehicle.title);
            if (title === null) return;
            const input = window.prompt('Andri profit share (0–100):', vehicle.andri_split);
            if (input === null) return;
            const normalizedSplit = input.trim();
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
                    id: vehicle.id,
                    title,
                    plate_or_notes: vehicle.plate_or_notes,
                    andri_split: roundedAndriShare,
                    ovan_split: Math.round((100 - roundedAndriShare) * 100) / 100,
                }),
            });
            notify('Vehicle details updated.');
            notifyLedgerChanged();
        } catch (error) {
            notify(error.message, true);
        }
    });
}
