import { api, notify } from './api.js';
import { t } from './i18n.js';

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
                let txType = button.dataset.txType;
                const transactionTypes = ['car_purchase', 'car_expense', 'car_sale'];
                if (!['capital_in', 'capital_out'].includes(txType)) {
                    const input = window.prompt(
                        `${t('transaction_type_prompt')} (car_purchase, car_expense, car_sale):`,
                        txType,
                    );
                    if (input === null) return;
                    txType = input.trim().toLowerCase();
                    if (!transactionTypes.includes(txType)) {
                        notify(t('transaction_type_invalid'), true);
                        return;
                    }
                }

                const amount = window.prompt(t('amount_prompt'), button.dataset.amount);
                if (amount === null) return;
                const validAmount = positiveAmount(amount);
                if (!validAmount) {
                    notify(t('amount_invalid'), true);
                    return;
                }

                let paidBy = 'andri';
                const capitalMovement = ['capital_in', 'capital_out'].includes(button.dataset.txType);
                if (!capitalMovement) {
                    const input = window.prompt(t('paid_by_prompt'), button.dataset.paidBy);
                    if (input === null) return;
                    paidBy = input.trim().toLowerCase();
                    if (!['andri', 'ovan', 'pool'].includes(paidBy)) {
                        notify(t('paid_by_invalid'), true);
                        return;
                    }
                }

                let costCategory = button.dataset.txType === 'car_expense'
                    ? button.dataset.costCategory || 'repair'
                    : 'repair';
                if (txType === 'car_expense') {
                    const input = window.prompt(
                        `${t('expense_category_prompt')} (repair, pajak, denda, mediator_fee, other):`,
                        costCategory,
                    );
                    if (input === null) return;
                    costCategory = input.trim().toLowerCase();
                    if (!['repair', 'pajak', 'denda', 'mediator_fee', 'other'].includes(costCategory)) {
                        notify(t('expense_category_invalid'), true);
                        return;
                    }
                }

                const description = window.prompt(t('description_prompt'), button.dataset.description);
                if (description === null) return;
                const date = window.prompt(t('date_prompt'), button.dataset.date);
                if (date === null) return;
                await api('api/transactions.php', {
                    method: 'PATCH',
                    body: JSON.stringify({
                        id: Number(button.dataset.editTransaction),
                        tx_type: txType,
                        amount: validAmount,
                        paid_by: paidBy,
                        description,
                        date,
                        cost_category: costCategory,
                    }),
                });
                notify(t('transaction_updated'));
            } else {
                if (!window.confirm(t('delete_confirm'))) return;
                const url = new URL('api/transactions.php', window.location.href);
                url.searchParams.set('id', button.dataset.deleteTransaction);
                await api(url, { method: 'DELETE' });
                notify(t('transaction_deleted'));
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
            const title = window.prompt(t('edit_vehicle_prompt'), vehicle.title);
            if (title === null) return;
            const input = window.prompt(t('andri_share_prompt'), vehicle.andri_split);
            if (input === null) return;
            const normalizedSplit = input.trim();
            if (!/^(?:\d+(?:\.\d{1,2})?|\.\d{1,2})$/.test(normalizedSplit)) {
                notify(t('share_invalid'), true);
                return;
            }
            const andriShare = Number(normalizedSplit);
            if (!Number.isFinite(andriShare) || andriShare < 0 || andriShare > 100) {
                notify(t('share_invalid'), true);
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
            notify(t('vehicle_updated'));
            notifyLedgerChanged();
        } catch (error) {
            notify(error.message, true);
        }
    });
}
