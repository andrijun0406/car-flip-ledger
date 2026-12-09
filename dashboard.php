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
    <title>Ledger · Car Flip Ledger</title>
    <link rel="stylesheet" href="assets/css/app.css">
    <script defer src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script type="module" src="assets/js/entry.js"></script>
    <?php if ($admin): ?><script type="module" src="assets/js/reports.js"></script><?php endif; ?>
</head>
<body class="app-page" data-role="<?= htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8') ?>">
    <div class="app-shell">
        <aside class="sidebar">
            <a class="brand-lockup" href="dashboard.php" aria-label="Car Flip Ledger home">
                <span class="brand-mark">CF</span><span>CAR FLIP<small>PARTNERSHIP LEDGER</small></span>
            </a>
            <div class="side-label">WORKSPACE</div>
            <nav class="side-nav" aria-label="Main navigation">
                <a class="nav-link active" href="#overview"><span>◫</span> Overview</a>
                <a class="nav-link" href="#add-entry"><span>＋</span> Add transaction</a>
                <a class="nav-link" href="#inventory"><span>▤</span> Vehicles <span class="nav-count" id="navStockCount">—</span></a>
                <?php if ($admin): ?><a class="nav-link" href="#reports"><span>↗</span> Reports</a><?php endif; ?>
            </nav>
            <div class="sidebar-bottom">
                <div class="side-label">SIGNED IN AS</div>
                <div class="profile-chip"><span class="avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($user['display_name'], 0, 1, 'UTF-8'), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span><strong><?= htmlspecialchars($user['display_name'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= $admin ? 'Administrator' : 'Partner' ?></small></span>
                </div>
            </div>
        </aside>

        <main class="main-content" id="overview">
            <header class="topbar">
                <div class="mobile-brand"><span class="brand-mark">CF</span><strong>CAR FLIP LEDGER</strong></div>
                <div class="breadcrumb">Partnership <span>/</span> <strong>Overview</strong></div>
                <div class="topbar-right"><span class="live-dot"></span> Ledger up to date <span class="topbar-date" id="todayLabel"></span>
                    <button class="button button-quiet button-logout" id="logoutButton" type="button" aria-label="Sign out">Sign out <span aria-hidden="true">↗</span></button>
                </div>
            </header>
            <div class="page-content">
                <section class="page-heading">
                    <div><span class="eyebrow">YOUR PARTNERSHIP AT A GLANCE</span>
                        <h1>Good to see you, <?= htmlspecialchars($user['display_name'], ENT_QUOTES, 'UTF-8') ?>.</h1>
                        <p class="muted">Track deals, keep the books clear, and see what’s next.</p></div>
                    <a href="#add-entry" class="button button-primary"><span aria-hidden="true">＋</span> Add transaction</a>
                </section>

                <section class="overview-grid" aria-label="Business overview">
                    <article class="metric-card">
                        <div class="metric-label">UNSOLD INVENTORY <span class="metric-icon gold">▤</span></div>
                        <div class="metric-value" id="overviewUnsoldCost">—</div>
                        <div class="metric-foot"><span id="overviewUnsoldCount">—</span> vehicles currently in stock</div>
                    </article>
                    <article class="metric-card">
                        <div class="metric-label">SOLD VEHICLES <span class="metric-icon blue">↗</span></div>
                        <div class="metric-value" id="overviewSoldCount">—</div>
                        <div class="metric-foot">completed deals in the ledger</div>
                    </article>
                    <?php if ($admin): ?>
                    <article class="metric-card">
                        <div class="metric-label">TOTAL REALIZED PROFIT <span class="metric-icon green">⌁</span></div>
                        <div class="metric-value" id="overviewProfit">—</div>
                        <div class="metric-foot">across all sold vehicles</div>
                    </article>
                    <article class="metric-card">
                        <div class="metric-label">ANDRI’S EQUITY <span class="metric-icon purple">◈</span></div>
                        <div class="metric-value" id="overviewEquity">—</div>
                        <div class="metric-foot">net capital + profit share</div>
                    </article>
                    <?php endif; ?>
                </section>

                <section class="content-grid">
                    <article class="panel entry-panel" id="add-entry">
                        <div class="panel-heading"><div><span class="eyebrow">QUICK ENTRY</span><h2>Add a transaction</h2></div><span class="panel-step">01 / ENTRY</span></div>
                        <form id="transactionForm" class="entry-form">
                            <div class="form-grid">
                                <div class="field field-span">
                                    <label for="txType">Transaction type</label>
                                    <select id="txType" name="tx_type" required>
                                        <option value="car_purchase">Car purchase</option>
                                        <option value="car_expense">Repair / expense</option>
                                        <option value="car_sale">Car sale</option>
                                        <option value="capital_in">Capital injection</option>
                                        <option value="capital_out">Capital withdrawal</option>
                                    </select>
                                </div>
                                <?php if (!$admin): ?>
                                <div class="field field-span partner-split-context" id="partnerSplitContext">
                                    <strong>Default profit split: Andri 50% / Ovan 50%</strong>
                                    <small>Andri sets any vehicle-specific changes. The selected vehicle’s agreed split appears in the preview.</small>
                                </div>
                                <?php endif; ?>
                                <div class="field field-span vehicle-field" id="vehicleSelectField" hidden>
                                    <label for="vehicleId">Unsold vehicle</label><select id="vehicleId" name="vehicle_id"></select>
                                </div>
                                <div class="field field-span expense-field" id="estimateField" hidden>
                                    <label for="estimatedSale">Potential sale price <span class="optional">OPTIONAL · PREVIEW ONLY</span></label>
                                    <div class="currency-input"><span>Rp</span><input id="estimatedSale" inputmode="numeric" autocomplete="off" placeholder="Enter to preview projected profit"><span class="currency-code">IDR</span></div>
                                </div>
                                <div class="field field-span purchase-field" id="vehicleTitleField">
                                    <label for="vehicleTitle">Vehicle name</label><input id="vehicleTitle" name="vehicle_title" maxlength="180" placeholder="e.g. Toyota Avanza 2017">
                                </div>
                                <div class="field purchase-field" id="plateField">
                                    <label for="plateNotes">Plate / notes <span class="optional">OPTIONAL</span></label><input id="plateNotes" name="plate_or_notes" maxlength="180" placeholder="Plate or identifying notes">
                                </div>
                                <?php if ($admin): ?>
                                <div class="field purchase-field" id="splitField">
                                    <label for="andriSplit">Andri profit share</label><div class="input-suffix"><input id="andriSplit" name="andri_split" type="number" min="0" max="100" step="0.01" value="50"><span>%</span></div>
                                </div>
                                <?php endif; ?>
                                <div class="field">
                                    <label for="paidBy">Paid by</label>
                                    <select id="paidBy" name="paid_by">
                                        <option value="andri">Andri</option><option value="ovan">Ovan</option><option value="pool">Business pool</option>
                                    </select>
                                    <small class="field-note" id="paidByNote" hidden>Capital movements are attributed to Andri. Your previous payer choice returns when you switch back.</small>
                                </div>
                                <div class="field">
                                    <label for="txDate">Transaction date</label><input id="txDate" name="date" type="date" required>
                                </div>
                                <div class="field field-span">
                                    <label for="amount">Amount <span class="optional">IDR</span></label>
                                    <div class="currency-input"><span>Rp</span><input id="amount" name="amount" inputmode="numeric" autocomplete="off" placeholder="0" required><span class="currency-code">IDR</span></div>
                                </div>
                                <div class="field field-span">
                                    <label for="description">Description <span class="optional">OPTIONAL</span></label><input id="description" name="description" maxlength="255" placeholder="Add a short note">
                                </div>
                            </div>
                            <div class="profit-preview" id="profitPreview" hidden></div>
                            <button class="button button-primary button-wide" id="submitTransaction" type="submit">Save transaction <span aria-hidden="true">→</span></button>
                            <p class="form-message" id="entryMessage" role="status" hidden></p>
                        </form>
                    </article>

                    <article class="panel stock-panel" id="inventory">
                        <div class="panel-heading"><div><span class="eyebrow">CAPITAL AT WORK</span><h2>Unsold vehicles</h2></div><a class="text-link" href="<?= $admin ? '#reports' : '#inventory' ?>">View all <span>→</span></a></div>
                        <p class="panel-intro">Your current stock and investment tied up in each deal.</p>
                        <div class="stock-list" id="stockList"><div class="loading-state">Loading vehicles…</div></div>
                    </article>
                </section>

                <section class="panel ledger-panel">
                    <div class="panel-heading ledger-heading"><div><span class="eyebrow">LATEST ACTIVITY</span><h2>Recent transactions</h2></div>
                        <div class="inline-filters"><select id="recentTypeFilter" aria-label="Filter transaction type"><option value="">All activity</option><option value="car_purchase">Purchases</option><option value="car_expense">Expenses</option><option value="car_sale">Sales</option><option value="capital_in">Capital in</option><option value="capital_out">Capital out</option></select></div>
                    </div>
                    <div class="table-wrap">
                        <table><thead><tr><th>TRANSACTION</th><th>VEHICLE</th><th>PAID BY</th><th>DATE</th><th class="align-right">AMOUNT</th><?php if ($admin): ?><th></th><?php endif; ?></tr></thead>
                            <tbody id="recentTransactions"><tr><td class="empty-cell" colspan="<?= $admin ? 6 : 5 ?>">Loading transactions…</td></tr></tbody>
                        </table>
                    </div>
                </section>

                <?php if ($admin): ?>
                <section class="reports-section" id="reports">
                    <div class="section-title"><div><span class="eyebrow">FINANCIAL OVERVIEW</span><h2>Reports &amp; performance</h2><p class="muted">Profitability, partner balances and your complete vehicle ledger.</p></div>
                        <div class="export-actions"><button class="button button-secondary" id="exportTransactions">↓ Export transactions</button><button class="button button-secondary" id="exportVehicles">↓ Export vehicles</button></div>
                    </div>
                    <div class="report-kpis">
                        <article class="report-kpi"><span>ANDRI · NET CAPITAL</span><strong id="reportCapital">—</strong><small>injections less withdrawals</small></article>
                        <article class="report-kpi"><span>ANDRI · PROFIT SHARE</span><strong id="reportAndriProfit">—</strong><small>from completed vehicle sales</small></article>
                        <article class="report-kpi"><span>OVAN · PROFIT SHARE</span><strong id="reportOvanProfit">—</strong><small>from completed vehicle sales</small></article>
                        <article class="report-kpi"><span>UNSOLD · ANDRI FUNDED</span><strong id="reportAndriInventory">—</strong><small>capital invested in current stock</small></article>
                    </div>
                    <article class="panel chart-panel"><div class="panel-heading"><div><span class="eyebrow">DEAL PERFORMANCE</span><h2>Profit split by vehicle</h2></div><span class="chart-legend"><i></i> Andri <i class="legend-ovan"></i> Ovan</span></div><div class="chart-wrap"><canvas id="profitChart" aria-label="Profit shares by sold vehicle"></canvas></div></article>
                    <article class="panel report-table-panel">
                        <div class="panel-heading"><div><span class="eyebrow">VEHICLE PERFORMANCE</span><h2>Vehicle profit &amp; loss</h2></div>
                            <div class="inline-filters"><input type="search" id="vehicleSearch" placeholder="Search vehicles…" aria-label="Search vehicles"><select id="vehicleStatus"><option value="all">All vehicles</option><option value="sold">Sold</option><option value="unsold">Unsold</option></select></div>
                        </div>
                        <div class="table-wrap"><table><thead><tr><th>VEHICLE</th><th>STATUS</th><th class="align-right">COST</th><th class="align-right">REVENUE</th><th class="align-right">NET PROFIT</th><th class="align-right">ROI</th><th>SPLIT</th><th></th></tr></thead><tbody id="vehicleReportRows"><tr><td colspan="8" class="empty-cell">Loading report…</td></tr></tbody></table></div>
                    </article>
                    <article class="panel report-table-panel">
                        <div class="panel-heading"><div><span class="eyebrow">FULL LEDGER</span><h2>Transaction log</h2></div>
                            <div class="inline-filters"><input type="search" id="ledgerSearch" placeholder="Search ledger…" aria-label="Search transaction ledger"><select id="ledgerType"><option value="">All types</option><option value="car_purchase">Purchases</option><option value="car_expense">Expenses</option><option value="car_sale">Sales</option><option value="capital_in">Capital in</option><option value="capital_out">Capital out</option></select></div>
                        </div>
                        <div class="table-wrap"><table><thead><tr><th>DATE</th><th>TYPE</th><th>VEHICLE / NOTE</th><th>PAID BY</th><th class="align-right">AMOUNT</th><th>ENTERED BY</th><th></th></tr></thead><tbody id="reportTransactionRows"><tr><td colspan="7" class="empty-cell">Loading transactions…</td></tr></tbody></table></div>
                    </article>
                </section>
                <?php endif; ?>
                <footer class="app-footer">CAR FLIP LEDGER <span>·</span> Partnership workspace</footer>
            </div>
        </main>
    </div>
    <div class="toast" id="toast" role="status" aria-live="polite"></div>
</body>
</html>
