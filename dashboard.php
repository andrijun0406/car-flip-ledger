<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$user = currentUser();
if (!$user) {
    header('Location: index.php');
    exit;
}
$admin = $user['role'] === 'admin';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="theme-color" content="#101a22">
    <title data-i18n="dashboard_page_title">Ledger · Car Flip Ledger</title>
    <link rel="stylesheet" href="assets/css/app.css">
    <script defer src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script type="module" src="assets/js/entry.js"></script>
    <script type="module" src="assets/js/profile.js"></script>
    <script type="module" src="assets/js/reports.js"></script>
</head>
<body class="app-page" data-role="<?= htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8') ?>">
    <div class="app-shell">
        <aside class="sidebar">
            <a class="brand-lockup" href="dashboard.php" aria-label="Car Flip Ledger home">
                <span class="brand-mark brand-logo"><img class="brand-logo-image" data-brand-logo src="assets/images/logo.png" alt="Car Flip Ledger"><span class="brand-mark-fallback" hidden aria-hidden="true">CF</span></span><span>CAR FLIP<small>PARTNERSHIP LEDGER</small></span>
            </a>
            <div class="side-label" data-i18n="workspace">WORKSPACE</div>
            <nav class="side-nav" aria-label="Main navigation">
                <a class="nav-link active" href="#overview"><span>◫</span><span data-i18n="overview">Overview</span></a>
                <a class="nav-link" href="#add-entry"><span>＋</span><span data-i18n="add_transaction">Add transaction</span></a>
                <a class="nav-link" href="#inventory"><span>▤</span><span data-i18n="vehicles">Vehicles</span> <span class="nav-count" id="navStockCount">—</span></a>
                <a class="nav-link" href="#reports"><span>↗</span><span data-i18n="reports">Reports</span></a>
            </nav>
            <button class="language-toggle sidebar-language-toggle" type="button" data-language-toggle aria-label="Change language">EN | ID</button>
            <div class="sidebar-bottom">
                <div class="side-label" data-i18n="signed_in_as">SIGNED IN AS</div>
                <button class="profile-chip profile-trigger" type="button" data-open-profile aria-label="Profile" data-i18n-aria="profile"><span class="avatar" id="sidebarAvatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($user['display_name'], 0, 1, 'UTF-8'), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span><strong><?= htmlspecialchars($user['display_name'], ENT_QUOTES, 'UTF-8') ?></strong><small data-i18n="<?= $admin ? 'administrator' : 'partner' ?>"><?= $admin ? 'Administrator' : 'Partner' ?></small></span>
                </button>
            </div>
        </aside>

        <main class="main-content" id="overview">
            <header class="topbar">
                <div class="mobile-brand"><span class="brand-mark brand-logo"><img class="brand-logo-image" data-brand-logo src="assets/images/logo.png" alt="Car Flip Ledger"><span class="brand-mark-fallback" hidden aria-hidden="true">CF</span></span><strong>CAR FLIP LEDGER</strong></div>
                <div class="breadcrumb"><span data-i18n="partnership">Partnership</span> <span>/</span> <strong data-i18n="overview">Overview</strong></div>
                <div class="topbar-right"><span class="live-dot"></span> <span data-i18n="ledger_up_to_date">Ledger up to date</span> <span class="topbar-date" id="todayLabel"></span>
                    <button class="language-toggle topbar-language-toggle" type="button" data-language-toggle aria-label="Change language">EN | ID</button>
                    <button class="help-trigger" type="button" data-open-help aria-label="Help" data-i18n-aria="help"><span aria-hidden="true">?</span><span data-i18n="help">Help</span></button>
                    <button class="profile-topbar profile-trigger" type="button" data-open-profile aria-label="Profile" data-i18n-aria="profile"><span class="avatar" id="topbarAvatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($user['display_name'], 0, 1, 'UTF-8'), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></span><span data-i18n="profile">Profile</span></button>
                    <button class="button button-quiet button-logout" id="logoutButton" type="button" aria-label="Sign out" data-i18n-aria="sign_out"><span data-i18n="sign_out">Sign out</span> <span aria-hidden="true">↗</span></button>
                </div>
            </header>
            <div class="page-content">
                <section class="page-heading">
                    <div><span class="eyebrow" data-i18n="partnership_glance">YOUR PARTNERSHIP AT A GLANCE</span>
                        <h1><span data-i18n="greeting">Good to see you,</span> <?= htmlspecialchars($user['display_name'], ENT_QUOTES, 'UTF-8') ?>.</h1>
                        <p class="muted" data-i18n="dashboard_intro">Track deals, keep the books clear, and see what’s next.</p></div>
                    <a href="#add-entry" class="button button-primary"><span aria-hidden="true">＋</span> <span data-i18n="add_transaction">Add transaction</span></a>
                </section>

                <section class="overview-grid" aria-label="Business overview" data-i18n-aria="business_overview">
                    <article class="metric-card">
                        <div class="metric-label"><span data-i18n="unsold_inventory">UNSOLD INVENTORY</span> <span class="metric-icon gold">▤</span></div>
                        <div class="metric-value" id="overviewUnsoldCost">—</div>
                        <div class="metric-foot"><span id="overviewUnsoldCount">—</span> <span data-i18n="vehicles_in_stock">vehicles currently in stock</span></div>
                    </article>
                    <article class="metric-card">
                        <div class="metric-label"><span data-i18n="sold_vehicles">SOLD VEHICLES</span> <span class="metric-icon blue">↗</span></div>
                        <div class="metric-value" id="overviewSoldCount">—</div>
                        <div class="metric-foot" data-i18n="completed_deals">completed deals in the ledger</div>
                    </article>
                    <?php if ($admin): ?>
                    <article class="metric-card">
                        <div class="metric-label"><span data-i18n="total_realized_profit">TOTAL REALIZED PROFIT</span> <span class="metric-icon green">⌁</span></div>
                        <div class="metric-value" id="overviewProfit">—</div>
                        <div class="metric-foot" data-i18n="all_sold_vehicles">across all sold vehicles</div>
                    </article>
                    <article class="metric-card">
                        <div class="metric-label"><span data-i18n="andri_equity">ANDRI’S EQUITY</span> <span class="metric-icon purple">◈</span></div>
                        <div class="metric-value" id="overviewEquity">—</div>
                        <div class="metric-foot" data-i18n="net_capital_profit">net capital + profit share</div>
                    </article>
                    <?php endif; ?>
                </section>

                <section class="content-grid">
                    <article class="panel entry-panel" id="add-entry">
                        <div class="panel-heading"><div><span class="eyebrow" data-i18n="quick_entry">QUICK ENTRY</span><h2 data-i18n="add_transaction">Add a transaction</h2></div><span class="panel-step" data-i18n="entry_step">01 / ENTRY</span></div>
                        <form id="transactionForm" class="entry-form">
                            <div class="form-grid">
                                <div class="field field-span">
                                    <label for="txType" data-i18n="transaction_type">Transaction type</label>
                                    <select id="txType" name="tx_type" required>
                                        <option value="car_purchase" data-i18n="car_purchase">Car purchase</option>
                                        <option value="car_expense" data-i18n="car_expense">Repair / expense</option>
                                        <option value="car_sale" data-i18n="car_sale">Car sale</option>
                                        <?php if ($admin): ?>
                                        <option value="capital_in" data-i18n="capital_in">Capital injection</option>
                                        <option value="capital_out" data-i18n="capital_out">Capital withdrawal</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <?php if (!$admin): ?>
                                <div class="field field-span partner-split-context" id="partnerSplitContext">
                                    <strong data-i18n="default_split">Default profit split: Andri 50% / Ovan 50%</strong>
                                    <small data-i18n="split_partner_note">Andri sets any vehicle-specific changes. The selected vehicle’s agreed split appears in the preview.</small>
                                </div>
                                <?php endif; ?>
                                <div class="field field-span vehicle-field" id="vehicleSelectField" hidden>
                                    <label for="vehicleId" data-i18n="unsold_vehicle">Unsold vehicle</label><select id="vehicleId" name="vehicle_id"></select>
                                </div>
                                <div class="field field-span expense-field" id="estimateField" hidden>
                                    <label for="estimatedSale"><span data-i18n="potential_sale_price">Potential sale price</span> <span class="optional" data-i18n="preview_only">OPTIONAL · PREVIEW ONLY</span></label>
                                    <div class="currency-input"><span>Rp</span><input id="estimatedSale" inputmode="numeric" autocomplete="off" placeholder="Enter to preview projected profit" data-i18n-placeholder="estimate_placeholder"><span class="currency-code">IDR</span></div>
                                </div>
                                <div class="field field-span expense-field" id="expenseCategoryField" hidden>
                                    <label for="expenseCategory" data-i18n="expense_category">Expense category</label>
                                    <select id="expenseCategory" name="cost_category">
                                        <option value="repair" data-i18n="repair">Repair</option>
                                        <option value="pajak" data-i18n="pajak">Pajak / tax</option>
                                        <option value="denda" data-i18n="denda">Fine</option>
                                        <option value="mediator_fee" data-i18n="mediator_fee">Mediator fee</option>
                                        <option value="other" data-i18n="other">Other</option>
                                    </select>
                                </div>
                                <div class="field field-span purchase-field" id="vehicleTitleField">
                                    <label for="vehicleTitle" data-i18n="vehicle_name">Vehicle name</label><input id="vehicleTitle" name="vehicle_title" maxlength="180" placeholder="e.g. Toyota Avanza 2017" data-i18n-placeholder="vehicle_name_placeholder">
                                </div>
                                <div class="field purchase-field">
                                    <label for="vehicleYear" data-i18n="vehicle_year">Year</label><input id="vehicleYear" name="vehicle_year" type="number" min="1" max="65535" step="1">
                                </div>
                                <div class="field purchase-field">
                                    <label for="vehicleModel" data-i18n="model">Model</label><input id="vehicleModel" name="model" maxlength="120">
                                </div>
                                <div class="field purchase-field" id="plateField">
                                    <label for="plateNotes"><span data-i18n="plate_notes">Plate / notes</span> <span class="optional" data-i18n="optional">OPTIONAL</span></label><input id="plateNotes" name="plate_or_notes" maxlength="180" placeholder="Plate or identifying notes" data-i18n-placeholder="plate_notes_placeholder">
                                </div>
                                <div class="field purchase-field">
                                    <label for="plateNo" data-i18n="plate_number">Plate number</label><input id="plateNo" name="plate_no" maxlength="40">
                                </div>
                                <div class="field purchase-field">
                                    <label for="vehicleColor" data-i18n="color">Color</label><input id="vehicleColor" name="color" maxlength="60">
                                </div>
                                <div class="field purchase-field">
                                    <label for="noRangka" data-i18n="no_rangka">Chassis number</label><input id="noRangka" name="no_rangka" maxlength="100">
                                </div>
                                <div class="field purchase-field">
                                    <label for="noMesin" data-i18n="no_mesin">Engine number</label><input id="noMesin" name="no_mesin" maxlength="100">
                                </div>
                                <div class="field purchase-field">
                                    <label for="pajakStatus" data-i18n="pajak_status">Pajak status</label><input id="pajakStatus" name="pajak_status" maxlength="60">
                                </div>
                                <div class="field purchase-field">
                                    <label for="stnkStatus" data-i18n="stnk_status">STNK status</label><input id="stnkStatus" name="stnk_status" maxlength="60">
                                </div>
                                <div class="field purchase-field">
                                    <label for="bpkbStatus" data-i18n="bpkb_status">BPKB status</label><input id="bpkbStatus" name="bpkb_status" maxlength="60">
                                </div>
                                <div class="field field-span purchase-field" id="purchasePhotoField">
                                    <label for="purchasePhoto" data-i18n="vehicle_photo">Vehicle photo</label>
                                    <input id="purchasePhoto" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
                                    <small class="field-note" data-i18n="photo_limit">Optional · JPEG, PNG, or WebP · max 5 MB</small>
                                    <img id="purchasePhotoPreview" class="photo-preview" alt="Selected vehicle photo preview" data-i18n-alt="vehicle_photo_preview" hidden>
                                </div>
                                <?php if ($admin): ?>
                                <div class="field purchase-field" id="splitField">
                                    <label for="andriSplit" data-i18n="andri_profit_share">Andri profit share</label><div class="input-suffix"><input id="andriSplit" name="andri_split" type="number" min="0" max="100" step="0.01" value="50"><span>%</span></div>
                                </div>
                                <?php endif; ?>
                                <div class="field">
                                    <label for="paidBy" data-i18n="paid_by">Paid by</label>
                                    <select id="paidBy" name="paid_by">
                                        <option value="andri">Andri</option><option value="ovan">Ovan</option><option value="pool" data-i18n="business_pool">Business pool</option>
                                    </select>
                                    <small class="field-note" id="paidByNote" data-i18n="capital_note" hidden>Capital movements are attributed to Andri. Your previous payer choice returns when you switch back.</small>
                                </div>
                                <div class="field">
                                    <label for="txDate" data-i18n="transaction_date">Transaction date</label><input id="txDate" name="date" type="date" required>
                                </div>
                                <div class="field field-span">
                                    <label for="amount"><span data-i18n="amount">Amount</span> <span class="optional">IDR</span></label>
                                    <div class="currency-input"><span>Rp</span><input id="amount" name="amount" inputmode="numeric" autocomplete="off" placeholder="0" required><span class="currency-code">IDR</span></div>
                                </div>
                                <div class="field field-span">
                                    <label for="description"><span data-i18n="description">Description</span> <span class="optional" data-i18n="optional">OPTIONAL</span></label><input id="description" name="description" maxlength="255" placeholder="Add a short note" data-i18n-placeholder="description_placeholder">
                                </div>
                            </div>
                            <div class="profit-preview" id="profitPreview" hidden></div>
                            <button class="button button-primary button-wide" id="submitTransaction" type="submit"><span data-i18n="save_transaction">Save transaction</span> <span aria-hidden="true">→</span></button>
                            <p class="form-message" id="entryMessage" role="status" hidden></p>
                        </form>
                    </article>

                    <article class="panel stock-panel" id="inventory">
                        <div class="panel-heading"><div><span class="eyebrow" data-i18n="capital_at_work">CAPITAL AT WORK</span><h2 data-i18n="unsold_vehicles">Unsold vehicles</h2></div><a class="text-link" href="#reports"><span data-i18n="view_all">View all</span> <span>→</span></a></div>
                        <p class="panel-intro" data-i18n="stock_intro">Your current stock and investment tied up in each deal.</p>
                        <div class="stock-list" id="stockList"><div class="loading-state" data-i18n="loading_vehicles">Loading vehicles…</div></div>
                    </article>
                </section>

                <section class="panel ledger-panel">
                    <div class="panel-heading ledger-heading"><div><span class="eyebrow" data-i18n="latest_activity">LATEST ACTIVITY</span><h2 data-i18n="recent_transactions">Recent transactions</h2></div>
                        <div class="inline-filters"><select id="recentTypeFilter" aria-label="Filter transaction type" data-i18n-aria="filter_transaction_type"><option value="" data-i18n="all_activity">All activity</option><option value="car_purchase" data-i18n="purchases">Purchases</option><option value="car_expense" data-i18n="expenses">Expenses</option><option value="car_sale" data-i18n="sales">Sales</option><?php if ($admin): ?><option value="capital_in" data-i18n="capital_in_short">Capital in</option><option value="capital_out" data-i18n="capital_out_short">Capital out</option><?php endif; ?></select></div>
                    </div>
                    <div class="table-wrap">
                        <table><thead><tr><th data-i18n="transaction_type">TRANSACTION</th><th data-i18n="vehicle">VEHICLE</th><th data-i18n="paid_by">PAID BY</th><th data-i18n="date">DATE</th><th class="align-right" data-i18n="amount">AMOUNT</th><th></th></tr></thead>
                            <tbody id="recentTransactions"><tr><td class="empty-cell" colspan="6" data-i18n="loading_transactions">Loading transactions…</td></tr></tbody>
                        </table>
                    </div>
                </section>

                <section class="reports-section" id="reports">
                    <div class="section-title"><div><span class="eyebrow" data-i18n="financial_overview">FINANCIAL OVERVIEW</span><h2 data-i18n="reports_performance">Reports &amp; performance</h2><p class="muted" data-i18n="reports_intro">Profitability, partner balances and your complete vehicle ledger.</p></div>
                        <div class="report-toolbar">
                            <?php if ($admin): ?>
                            <div class="report-view-switcher" role="group" aria-label="Report view" data-i18n-aria="report_view">
                                <button class="button button-secondary active" type="button" data-report-view="investor" data-i18n="investor_view">Investor view</button>
                                <button class="button button-secondary" type="button" data-report-view="dealer" data-i18n="dealer_partner_view">Dealer-Partner view</button>
                            </div>
                            <div class="export-actions"><button class="button button-secondary" id="exportTransactions" data-i18n="export_transactions">↓ Export transactions</button><button class="button button-secondary" id="exportVehicles" data-i18n="export_vehicles">↓ Export vehicles</button></div>
                            <?php else: ?>
                            <span class="report-view-label" data-i18n="dealer_partner_view">Dealer-Partner view</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="report-kpis" id="investorReportKpis" data-report-panel="investor">
                        <article class="report-kpi"><span data-i18n="andri_net_capital">ANDRI · NET CAPITAL</span><strong id="reportCapital">—</strong><small data-i18n="injections_withdrawals">injections less withdrawals</small></article>
                        <article class="report-kpi"><span data-i18n="andri_profit_share">ANDRI · PROFIT SHARE</span><strong id="reportAndriProfit">—</strong><small data-i18n="sales_profit_share">from completed vehicle sales</small></article>
                        <article class="report-kpi"><span data-i18n="ovan_profit_share">OVAN · PROFIT SHARE</span><strong id="reportOvanProfit">—</strong><small data-i18n="sales_profit_share">from completed vehicle sales</small></article>
                        <article class="report-kpi"><span data-i18n="unsold_andri_funded">UNSOLD · ANDRI FUNDED</span><strong id="reportAndriInventory">—</strong><small data-i18n="capital_current_stock">capital invested in current stock</small></article>
                    </div>
                    <div class="report-kpis" id="dealerReportKpis" data-report-panel="dealer" hidden>
                        <article class="report-kpi"><span data-i18n="dealer_unsold_stock">DEALER · UNSOLD STOCK</span><strong id="dealerUnsoldCount">—</strong><small data-i18n="vehicles_in_stock">vehicles currently in stock</small></article>
                        <article class="report-kpi"><span data-i18n="dealer_invested_cost">DEALER · INVESTED COST</span><strong id="dealerUnsoldCost">—</strong><small data-i18n="capital_current_stock">capital invested in current stock</small></article>
                        <article class="report-kpi"><span data-i18n="dealer_sold_deals">DEALER · SOLD DEALS</span><strong id="dealerSoldCount">—</strong><small data-i18n="completed_deals">completed deals in the ledger</small></article>
                        <article class="report-kpi"><span data-i18n="ovan_profit_share">OVAN · PROFIT SHARE</span><strong id="dealerOvanProfit">—</strong><small data-i18n="sales_profit_share">from completed vehicle sales</small></article>
                    </div>
                    <article class="panel chart-panel"><div class="panel-heading"><div><span class="eyebrow" data-i18n="deal_performance">DEAL PERFORMANCE</span><h2 data-i18n="profit_split_by_vehicle">Profit split by vehicle</h2></div><span class="chart-legend"><span id="chartLegendAndri"><i></i> Andri</span><span id="chartLegendOvan"><i class="legend-ovan"></i> Ovan</span></span></div><div class="chart-wrap"><canvas id="profitChart" aria-label="Profit shares by sold vehicle" data-i18n-aria="profit_chart_alt"></canvas></div></article>
                    <article class="panel report-table-panel">
                        <div class="panel-heading"><div><span class="eyebrow" data-i18n="vehicle_performance">VEHICLE PERFORMANCE</span><h2 data-i18n="vehicle_profit_loss">Vehicle profit &amp; loss</h2></div>
                            <div class="inline-filters"><input type="search" id="vehicleSearch" placeholder="Search vehicles…" aria-label="Search vehicles" data-i18n-placeholder="search_vehicles" data-i18n-aria="search_vehicles"><select id="vehicleStatus"><option value="all" data-i18n="all_vehicles">All vehicles</option><option value="sold" data-i18n="sold">Sold</option><option value="unsold" data-i18n="in_stock">Unsold</option></select></div>
                        </div>
                        <div class="table-wrap"><table><thead><tr><th data-i18n="vehicle">VEHICLE</th><th data-i18n="status">STATUS</th><th class="align-right" data-i18n="cost">COST</th><th class="align-right" data-i18n="revenue">REVENUE</th><th class="align-right" data-i18n="net_profit_header">NET PROFIT</th><th class="align-right" data-i18n="roi">ROI</th><th data-i18n="split">SPLIT</th><th></th></tr></thead><tbody id="vehicleReportRows"><tr><td colspan="8" class="empty-cell" data-i18n="loading_report">Loading report…</td></tr></tbody></table></div>
                    </article>
                    <article class="panel report-table-panel">
                        <div class="panel-heading"><div><span class="eyebrow" data-i18n="full_ledger">FULL LEDGER</span><h2 data-i18n="transaction_log">Transaction log</h2></div>
                            <div class="inline-filters"><input type="search" id="ledgerSearch" placeholder="Search ledger…" aria-label="Search transaction ledger" data-i18n-placeholder="search_ledger" data-i18n-aria="search_ledger"><select id="ledgerType"><option value="" data-i18n="all_types">All types</option><option value="car_purchase" data-i18n="purchases">Purchases</option><option value="car_expense" data-i18n="expenses">Expenses</option><option value="car_sale" data-i18n="sales">Sales</option><?php if ($admin): ?><option value="capital_in" data-i18n="capital_in_short">Capital in</option><option value="capital_out" data-i18n="capital_out_short">Capital out</option><?php endif; ?></select></div>
                        </div>
                        <div class="table-wrap"><table><thead><tr><th data-i18n="date">DATE</th><th data-i18n="type">TYPE</th><th data-i18n="vehicle_note">VEHICLE / NOTE</th><th data-i18n="paid_by">PAID BY</th><th class="align-right" data-i18n="amount">AMOUNT</th><?php if ($admin): ?><th data-i18n="entered_by">ENTERED BY</th><?php endif; ?><th></th></tr></thead><tbody id="reportTransactionRows"><tr><td colspan="<?= $admin ? 7 : 6 ?>" class="empty-cell" data-i18n="loading_transactions">Loading transactions…</td></tr></tbody></table></div>
                    </article>
                </section>
                <footer class="app-footer">CAR FLIP LEDGER <span>·</span> <span data-i18n="partnership_workspace">Partnership workspace</span></footer>
            </div>
        </main>
    </div>
    <div class="toast" id="toast" role="status" aria-live="polite"></div>
    <dialog class="vehicle-modal" id="vehicleModal" aria-labelledby="vehicleModalTitle">
        <button class="modal-close" id="closeVehicleModal" type="button" aria-label="Close dialog" data-i18n-aria="close">×</button>
        <div id="vehicleModalContent"></div>
    </dialog>
    <dialog class="transaction-edit-modal" id="transactionEditModal" aria-labelledby="transactionEditTitle">
        <button class="modal-close" id="closeTransactionEditModal" type="button" aria-label="Close dialog" data-i18n-aria="close">×</button>
        <div id="transactionEditContent"></div>
    </dialog>
    <dialog class="profile-modal" id="profileModal" aria-labelledby="profileTitle">
        <button class="modal-close" id="closeProfileModal" type="button" aria-label="Close dialog" data-i18n-aria="close">×</button>
        <div class="profile-dialog-body">
            <span class="eyebrow" data-i18n="account_settings">ACCOUNT SETTINGS</span>
            <h2 id="profileTitle" data-i18n="profile">Profile</h2>
            <p class="muted profile-intro" data-i18n="profile_intro">Manage your profile photo, bank details, and password.</p>
            <form id="profileDetailsForm" class="profile-form">
                <div class="profile-photo-row">
                    <span class="avatar profile-avatar" id="profileAvatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($user['display_name'], 0, 1, 'UTF-8'), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></span>
                    <div class="field">
                        <label for="profileAvatarInput" data-i18n="profile_photo">Profile photo</label>
                        <input id="profileAvatarInput" name="avatar" type="file" accept="image/jpeg,image/png,image/webp">
                        <small class="field-note" data-i18n="photo_limit">Optional · JPEG, PNG, or WebP · max 5 MB</small>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="field"><label for="bankName" data-i18n="bank_name">Bank name</label><input id="bankName" name="bank_name" maxlength="100" autocomplete="organization"></div>
                    <div class="field"><label for="bankAccountNumber" data-i18n="bank_account_number">Bank account number</label><input id="bankAccountNumber" name="bank_account_number" maxlength="100" autocomplete="off"></div>
                    <div class="field field-span"><label for="bankAccountHolder" data-i18n="bank_account_holder">Account holder</label><input id="bankAccountHolder" name="bank_account_holder" maxlength="120" autocomplete="name"></div>
                </div>
                <p class="profile-message" id="profileDetailsMessage" role="status" hidden></p>
                <button class="button button-primary" type="submit" data-i18n="save_profile">Save profile</button>
            </form>
            <form id="passwordChangeForm" class="profile-form password-form">
                <h3 data-i18n="change_password">Change password</h3>
                <div class="field"><label for="currentPassword" data-i18n="current_password">Current password</label><input id="currentPassword" name="current_password" type="password" autocomplete="current-password" required></div>
                <div class="form-grid">
                    <div class="field"><label for="newPassword" data-i18n="new_password">New password</label><input id="newPassword" name="new_password" type="password" minlength="8" maxlength="255" autocomplete="new-password" required></div>
                    <div class="field"><label for="confirmPassword" data-i18n="confirm_password">Confirm new password</label><input id="confirmPassword" name="confirm_password" type="password" minlength="8" maxlength="255" autocomplete="new-password" required></div>
                </div>
                <p class="profile-message" id="passwordMessage" role="status" hidden></p>
                <button class="button button-secondary" type="submit" data-i18n="update_password">Update password</button>
            </form>
        </div>
    </dialog>
    <dialog class="help-modal" id="helpModal" aria-labelledby="helpTitle">
        <button class="modal-close help-modal-close" id="closeHelpModal" type="button" aria-label="Close dialog" data-i18n-aria="close">×</button>
        <div class="help-dialog-body">
            <span class="eyebrow" data-i18n="help_eyebrow">LEDGER GUIDE</span>
            <h2 id="helpTitle" data-i18n="help_title">Help &amp; guide</h2>
            <p class="muted help-intro" data-i18n="help_intro">Choose a topic for practical guidance on using the partnership ledger.</p>
            <div class="help-tabs" role="tablist" aria-label="Help topics" data-i18n-aria="help_topics">
                <button class="help-tab active" id="helpTabOverview" type="button" role="tab" aria-selected="true" aria-controls="helpPanelOverview" data-help-tab="overview" data-i18n="help_tab_overview">Overview / General</button>
                <button class="help-tab" id="helpTabDealer" type="button" role="tab" aria-selected="false" aria-controls="helpPanelDealer" data-help-tab="dealer" data-i18n="help_tab_dealer">Dealer-Partner · Ovan</button>
                <button class="help-tab" id="helpTabInvestor" type="button" role="tab" aria-selected="false" aria-controls="helpPanelInvestor" data-help-tab="investor" data-i18n="help_tab_investor">Investor · Andri</button>
                <button class="help-tab" id="helpTabProfile" type="button" role="tab" aria-selected="false" aria-controls="helpPanelProfile" data-help-tab="profile" data-i18n="help_tab_profile">Profile</button>
            </div>
            <section class="help-panel" id="helpPanelOverview" role="tabpanel" aria-labelledby="helpTabOverview" data-help-panel="overview">
                <h3 data-i18n="help_overview_heading">How the ledger works</h3>
                <ul>
                    <li data-i18n="help_overview_1">Each car's purchase, expenses, and sale are recorded as dated transactions linked to that car.</li>
                    <li data-i18n="help_overview_2">Vehicle cost is purchase plus expenses; sale proceeds minus total cost determine profit and the agreed split.</li>
                    <li data-i18n="help_overview_3">Use a valid YYYY-MM-DD date when entering or correcting a backdated transaction. Totals and sold status follow the transaction history.</li>
                    <li data-i18n="help_overview_4">Your EN / ID choice applies immediately and is saved for your next visit.</li>
                </ul>
            </section>
            <section class="help-panel" id="helpPanelDealer" role="tabpanel" aria-labelledby="helpTabDealer" data-help-panel="dealer" hidden>
                <h3 data-i18n="help_dealer_heading">Dealer-Partner · Ovan</h3>
                <ul>
                    <li data-i18n="help_dealer_1">Record a car purchase to create its vehicle card. Add a photo if available; otherwise the standard placeholder is used.</li>
                    <li data-i18n="help_dealer_2">Open a vehicle card to add or update year, model, plate_no, color, no_rangka, no_mesin, pajak_status, stnk_status, and bpkb_status.</li>
                    <li data-i18n="help_dealer_3">Vehicle specifications are optional and can be saved incrementally as paperwork or inspection details arrive.</li>
                    <li data-i18n="help_dealer_4">Add purchases, expenses, or sales from a car's detail view. Set the payer, expense category, notes, and transaction date; backdating uses YYYY-MM-DD.</li>
                    <li data-i18n="help_dealer_5">Use Edit in the car history, recent transactions, or report ledger to correct type, category, amount, payer, date, and notes together. A car-linked edit opens that car's detail view.</li>
                    <li data-i18n="help_dealer_6">Dealer-Partner reports cover operational transactions, unsold stock and invested cost, per-car expense categories, sold deals, and Ovan's profit share.</li>
                </ul>
            </section>
            <section class="help-panel" id="helpPanelInvestor" role="tabpanel" aria-labelledby="helpTabInvestor" data-help-panel="investor" hidden>
                <h3 data-i18n="help_investor_heading">Investor · Andri</h3>
                <ul>
                    <li data-i18n="help_investor_1">All Dealer-Partner vehicle and transaction workflows are available, plus capital-in and capital-out entries attributed to Andri.</li>
                    <li data-i18n="help_investor_2">Correct or remove vehicle transactions from their car history or the ledger. Capital entries can be edited in the transaction editor; each save recalculates affected dates, status, totals, and profit split.</li>
                    <li data-i18n="help_investor_3">Investor reporting includes net capital, realized profit, Andri's equity, profit shares, and CSV exports.</li>
                    <li data-i18n="help_investor_4">Use the report view switcher to move between Investor view and Dealer-Partner view without changing the underlying ledger.</li>
                </ul>
            </section>
            <section class="help-panel" id="helpPanelProfile" role="tabpanel" aria-labelledby="helpTabProfile" data-help-panel="profile" hidden>
                <h3 data-i18n="help_profile_heading">Profile settings</h3>
                <ul>
                    <li data-i18n="help_profile_1">Open Profile from the top bar or your signed-in account in the sidebar.</li>
                    <li data-i18n="help_profile_2">Upload or replace your avatar with a JPEG, PNG, or WebP image up to 5 MB.</li>
                    <li data-i18n="help_profile_3">Change your password by entering your current password, a new password of at least 8 characters, and its confirmation.</li>
                    <li data-i18n="help_profile_4">Save your bank name, account number, and account holder name in your profile settings.</li>
                </ul>
            </section>
        </div>
    </dialog>
</body>
</html>
