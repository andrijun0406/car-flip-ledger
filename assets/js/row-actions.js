import { api, notify } from './api.js';
import { t } from './i18n.js';

function actionButton(event, selector) {
    return event.target instanceof Element ? event.target.closest(selector) : null;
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
                document.dispatchEvent(new CustomEvent('ledger:edit-transaction', {
                    detail: {
                        id: Number(button.dataset.editTransaction),
                        vehicle_id: button.dataset.vehicleId ? Number(button.dataset.vehicleId) : null,
                        tx_type: button.dataset.txType,
                        cost_category: button.dataset.costCategory || 'other',
                        amount: button.dataset.amount,
                        paid_by: button.dataset.paidBy,
                        date: button.dataset.date,
                        description: button.dataset.description || '',
                    },
                }));
                return;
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
