<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

function csvCell(mixed $value): string
{
    $value = (string)$value;
    if (preg_match('/^[\s]*[=+\-@]/u', $value)) {
        return "'" . $value;
    }
    return $value;
}

try {
    $user = requireUser();
    $isAdmin = isAdminUser($user);
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        jsonResponse(['error' => 'Method not allowed.'], 405);
    }
    $db = getDb();

    if (($_GET['format'] ?? '') === 'csv') {
        if (!$isAdmin) {
            jsonResponse(['error' => 'Administrator access required.'], 403);
        }
        $dataset = $_GET['dataset'] ?? 'transactions';
        if ($dataset === 'vehicles') {
            $stmt = $db->query("SELECT v.title, v.vehicle_year, v.model, v.plate_or_notes, v.plate_no, v.color,
                                       v.no_rangka, v.no_mesin, v.pajak_status, v.stnk_status, v.bpkb_status,
                                       v.status, v.purchase_date, v.sold_date,
                                       v.andri_split, v.ovan_split,
                                       COALESCE(SUM(CASE WHEN t.tx_type IN ('car_purchase', 'car_expense') THEN t.amount ELSE 0 END), 0) AS total_cost,
                                       COALESCE(SUM(CASE WHEN t.tx_type = 'car_sale' THEN t.amount ELSE 0 END), 0) AS revenue
                                FROM vehicles v LEFT JOIN transactions t ON t.vehicle_id = v.id
                                GROUP BY v.id ORDER BY v.id");
        } else {
            $stmt = $db->query("SELECT DATE(t.created_at) AS tx_date, t.tx_type,
                                       CASE WHEN t.tx_type = 'car_purchase' THEN 'purchase' ELSE t.cost_category END AS cost_category,
                                       v.title AS vehicle_title, v.vehicle_year, v.model, v.plate_no, v.plate_or_notes,
                                       t.description, t.paid_by, t.amount, u.display_name AS created_by
                                FROM transactions t LEFT JOIN vehicles v ON v.id = t.vehicle_id
                                LEFT JOIN users u ON u.id = t.created_by
                                ORDER BY t.created_at, t.id");
        }
        $rows = $stmt->fetchAll();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="car-flip-' . ($dataset === 'vehicles' ? 'vehicles' : 'transactions') . '.csv"');
        header('Cache-Control: no-store');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        if ($dataset === 'vehicles') {
            fputcsv($out, ['Vehicle', 'Year', 'Model', 'Plate / notes', 'Plate number', 'Color', 'Chassis number', 'Engine number', 'Pajak status', 'STNK status', 'BPKB status', 'Status', 'Purchase date', 'Sold date', 'Total cost (IDR)', 'Revenue (IDR)', 'Net profit (IDR)', 'Andri share %', 'Andri profit (IDR)', 'Ovan share %', 'Ovan profit (IDR)']);
            foreach ($rows as $row) {
                $profit = (int)$row['revenue'] - (int)$row['total_cost'];
                $andriProfit = (int)round($profit * (float)$row['andri_split'] / 100);
                fputcsv($out, [
                    csvCell($row['title']), $row['vehicle_year'], csvCell($row['model']), csvCell($row['plate_or_notes']),
                    csvCell($row['plate_no']), csvCell($row['color']), csvCell($row['no_rangka']), csvCell($row['no_mesin']),
                    csvCell($row['pajak_status']), csvCell($row['stnk_status']), csvCell($row['bpkb_status']),
                    $row['status'], $row['purchase_date'], $row['sold_date'],
                    $row['total_cost'], $row['revenue'], $profit, $row['andri_split'], $andriProfit, $row['ovan_split'], $profit - $andriProfit,
                ]);
            }
        } else {
            fputcsv($out, ['Date', 'Type', 'Category', 'Vehicle', 'Plate / notes', 'Description', 'Paid by', 'Amount (IDR)', 'Entered by']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['tx_date'], $row['tx_type'], $row['cost_category'], csvCell($row['vehicle_title'] ?? ''), csvCell($row['plate_or_notes'] ?? ''),
                    csvCell($row['description']), ['andri' => 'Andri', 'ovan' => 'Ovan', 'pool' => 'Business pool'][$row['paid_by']], $row['amount'], csvCell($row['created_by'] ?? ''),
                ]);
            }
        }
        fclose($out);
        exit;
    }

    $vehiclesQuery = $db->query("SELECT v.id, v.title, v.vehicle_year, v.model, v.plate_or_notes, v.plate_no, v.color,
                                        v.no_rangka, v.no_mesin, v.pajak_status, v.stnk_status, v.bpkb_status,
                                        v.purchase_date, v.sold_date, v.status, v.photo_path,
                                        v.andri_split, v.ovan_split,
                                        COALESCE(SUM(CASE WHEN t.tx_type IN ('car_purchase', 'car_expense') THEN t.amount ELSE 0 END), 0) AS total_cost,
                                        COALESCE(SUM(CASE WHEN t.tx_type = 'car_sale' THEN t.amount ELSE 0 END), 0) AS revenue,
                                        COALESCE(SUM(CASE WHEN t.tx_type IN ('car_purchase', 'car_expense') AND t.paid_by = 'andri' THEN t.amount ELSE 0 END), 0) AS andri_funding,
                                        COALESCE(SUM(CASE WHEN t.tx_type IN ('car_purchase', 'car_expense') AND t.paid_by = 'ovan' THEN t.amount ELSE 0 END), 0) AS ovan_funding,
                                        COALESCE(SUM(CASE WHEN t.tx_type IN ('car_purchase', 'car_expense') AND t.paid_by = 'pool' THEN t.amount ELSE 0 END), 0) AS pool_funding
                                 FROM vehicles v LEFT JOIN transactions t ON t.vehicle_id = v.id
                                 GROUP BY v.id ORDER BY CASE WHEN v.status = 'unsold' THEN 0 ELSE 1 END, v.purchase_date DESC, v.id DESC");
    $vehicles = $vehiclesQuery->fetchAll();
    foreach ($vehicles as &$vehicle) {
        $vehicle['net_profit'] = (int)$vehicle['revenue'] - (int)$vehicle['total_cost'];
        $vehicle['andri_profit'] = (int)round($vehicle['net_profit'] * (float)$vehicle['andri_split'] / 100);
        $vehicle['ovan_profit'] = $vehicle['net_profit'] - $vehicle['andri_profit'];
        $vehicle['roi_percent'] = (int)$vehicle['total_cost'] > 0
            ? round($vehicle['net_profit'] / (int)$vehicle['total_cost'] * 100, 2)
            : 0;
    }
    unset($vehicle);

    $summaryQuery = $db->query("SELECT
        COALESCE(SUM(CASE WHEN t.tx_type = 'capital_in' AND t.paid_by = 'andri' THEN t.amount
                          WHEN t.tx_type = 'capital_out' AND t.paid_by = 'andri' THEN -t.amount ELSE 0 END), 0) AS andri_net_capital,
        COALESCE(SUM(CASE WHEN t.tx_type = 'car_purchase' OR t.tx_type = 'car_expense' THEN t.amount ELSE 0 END), 0) AS total_vehicle_cost,
        COALESCE(SUM(CASE WHEN t.tx_type = 'car_sale' THEN t.amount ELSE 0 END), 0) AS total_revenue
        FROM transactions t LEFT JOIN vehicles v ON v.id = t.vehicle_id");
    $summary = $summaryQuery->fetch();
    $totalProfit = 0;
    $andriProfit = 0;
    $ovanProfit = 0;
    $unsoldCost = 0;
    $unsoldAndriCost = 0;
    $unsoldOvanCost = 0;
    $unsoldPoolCost = 0;
    $soldCount = 0;
    $unsoldCount = 0;
    foreach ($vehicles as $vehicle) {
        if ($vehicle['status'] === 'sold') {
            $soldCount++;
            $totalProfit += (int)$vehicle['net_profit'];
            $andriProfit += (int)$vehicle['andri_profit'];
            $ovanProfit += (int)$vehicle['ovan_profit'];
        } else {
            $unsoldCount++;
            $unsoldCost += (int)$vehicle['total_cost'];
            $unsoldAndriCost += (int)$vehicle['andri_funding'];
            $unsoldOvanCost += (int)$vehicle['ovan_funding'];
            $unsoldPoolCost += (int)$vehicle['pool_funding'];
        }
    }
    $summary['andri_net_capital'] = (int)$summary['andri_net_capital'];
    $summary['total_vehicle_cost'] = (int)$summary['total_vehicle_cost'];
    $summary['total_revenue'] = (int)$summary['total_revenue'];
    $summary['sold_count'] = $soldCount;
    $summary['unsold_count'] = $unsoldCount;
    $summary['total_profit'] = $totalProfit;
    $summary['andri_profit'] = $andriProfit;
    $summary['ovan_profit'] = $ovanProfit;
    $summary['andri_equity'] = $summary['andri_net_capital'] + $andriProfit;
    $summary['unsold_cost'] = $unsoldCost;
    $summary['unsold_andri_cost'] = $unsoldAndriCost;
    $summary['unsold_ovan_cost'] = $unsoldOvanCost;
    $summary['unsold_pool_cost'] = $unsoldPoolCost;

    $transactionSql = "SELECT t.id, t.vehicle_id, t.tx_type,
                               CASE WHEN t.tx_type = 'car_purchase' THEN 'purchase' ELSE t.cost_category END AS cost_category,
                               t.paid_by, t.amount, t.description, t.created_at,
                               DATE(t.created_at) AS tx_date,
                               v.title AS vehicle_title, v.vehicle_year, v.model, v.plate_no, v.plate_or_notes,
                               u.display_name AS created_by
                        FROM transactions t LEFT JOIN vehicles v ON v.id = t.vehicle_id
                        LEFT JOIN users u ON u.id = t.created_by
                        ";
    if (!$isAdmin) {
        $transactionSql .= "WHERE t.tx_type IN ('car_purchase', 'car_expense', 'car_sale') ";
    }
    $transactionSql .= 'ORDER BY t.created_at DESC, t.id DESC LIMIT 500';
    $stmt = $db->query($transactionSql);
    $transactions = $stmt->fetchAll();

    if (!$isAdmin) {
        $dealerVehicles = [];
        $dealerSummary = [
            'unsold_count' => 0,
            'unsold_cost' => 0,
            'sold_count' => 0,
            'ovan_profit' => 0,
        ];
        foreach ($vehicles as $vehicle) {
            $dealerVehicles[] = array_intersect_key($vehicle, array_flip([
                'id', 'title', 'vehicle_year', 'model', 'plate_or_notes', 'plate_no', 'color',
                'no_rangka', 'no_mesin', 'pajak_status', 'stnk_status', 'bpkb_status',
                'purchase_date', 'sold_date', 'status', 'photo_path', 'total_cost', 'revenue',
                'net_profit', 'ovan_split', 'ovan_profit', 'roi_percent',
            ]));
            if ($vehicle['status'] === 'sold') {
                $dealerSummary['sold_count']++;
                $dealerSummary['ovan_profit'] += (int)$vehicle['ovan_profit'];
            } else {
                $dealerSummary['unsold_count']++;
                $dealerSummary['unsold_cost'] += (int)$vehicle['total_cost'];
            }
        }
        jsonResponse(['dealer_summary' => $dealerSummary, 'vehicles' => $dealerVehicles, 'transactions' => $transactions]);
    }

    jsonResponse(['summary' => $summary, 'vehicles' => $vehicles, 'transactions' => $transactions]);
} catch (Throwable $error) {
    apiFailure($error);
}
