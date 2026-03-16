<?php
$pdo = DB::conn();
$company = get_company();
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

// Fetch stocks for the date range, ordered by stock type then date
$stmt = $pdo->prepare('SELECT s.date, yt.name as yarn_type_name, s.stock_type, s.total_bags, s.bag_weight, s.sold_bags, s.sold_weight, s.notes
                     FROM stocks s
                     LEFT JOIN yarn_types yt ON s.yarn_type_id = yt.id
                     WHERE DATE(s.date) BETWEEN ? AND ?
                     ORDER BY s.stock_type ASC, s.date DESC');
$stmt->execute([$from, $to]);
$stocks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Separate stocks by type
$bag_stocks = [];
$chippam_stocks = [];

foreach ($stocks as $stock) {
    if ($stock['stock_type'] === 'bag') {
        $bag_stocks[] = $stock;
    } else {
        $chippam_stocks[] = $stock;
    }
}

header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="stocks_statement_'.$from.'_to_'.$to.'.xls');

echo '<table border="1">';
echo '<tr><th colspan="9">Companies Dashboard - Yarn Types - Stocks - Workers - Work Logs</th></tr>';
echo '<tr><td colspan="9">Company: ' . htmlspecialchars($company['name']) . '</td></tr>';
echo '<tr><td colspan="9">Period: ' . htmlspecialchars($from . ' to ' . $to) . '</td></tr>';

// Chippam Stocks Section
if (!empty($chippam_stocks)) {
    echo '<tr><th colspan="9" style="background-color:#E6F3FF;">CHIPPAM STOCKS</th></tr>';
    echo '<tr><th>Date</th><th>Yarn Type</th><th>Weight per Bag (kg)</th><th>Total Chippam</th><th>Total Weight (kg)</th><th>Available Chippam</th><th>Available Weight (kg)</th><th>Notes</th></tr>';
    
    $chippam_total_weight = 0;
    $chippam_total_number = 0;
    $chippam_available_weight = 0;
    $chippam_available_number = 0;
    
    foreach ($chippam_stocks as $stock) {
        $total_weight = $stock['bag_weight']; // For chippam, bag_weight stores total weight
        $sold_weight = $stock['sold_weight'] ?? 0;
        $available_weight = $total_weight - $sold_weight;
        
        $total_number = $stock['total_bags']; // For chippam, this represents quantity/number
        $sold_number = $stock['sold_bags'] ?? 0;
        $available_number = $total_number - $sold_number;
        
        // Apply wastage calculation for chippam
        $total_wastage = $total_number * 0.400;
        $total_weight_after_wastage = $total_weight - $total_wastage;
        $available_weight_after_wastage = $available_weight - ($sold_number * 0.400);
        
        $chippam_total_weight += $total_weight_after_wastage;
        $chippam_total_number += $total_number;
        $chippam_available_weight += $available_weight_after_wastage;
        $chippam_available_number += $available_number;
        
        echo '<tr>';
        echo '<td>' . htmlspecialchars($stock['date']) . '</td>';
        echo '<td>' . htmlspecialchars($stock['yarn_type_name']) . '</td>';
        echo '<td>' . number_format($stock['bag_weight'], 3) . '</td>';
        echo '<td>' . (int)$total_number . '</td>';
        echo '<td>' . number_format($total_weight_after_wastage, 3) . '</td>';
        
        if ($available_number == 0) {
            echo '<td>0 chippam</td>';
        } else {
            echo '<td>' . (int)$available_number . ' chippam</td>';
        }
        echo '<td>' . number_format($available_weight_after_wastage, 3) . ' kg</td>';
        echo '<td>' . htmlspecialchars($stock['notes'] ?? '') . '</td>';
        echo '</tr>';
    }
    
    // Chippam Total
    echo '<tr style="background-color:#F0F8FF; font-weight:bold;">';
    echo '<td colspan="3">TOTAL</td>';
    echo '<td>' . (int)$chippam_total_number . '</td>';
    echo '<td>' . number_format($chippam_total_weight, 3) . '</td>';
    echo '<td>' . (int)$chippam_available_number . '</td>';
    echo '<td>' . number_format($chippam_available_weight, 3) . '</td>';
    echo '<td></td>';
    echo '</tr>';
}

// Empty row separator
if (!empty($chippam_stocks) && !empty($bag_stocks)) {
    echo '<tr><td colspan="9">&nbsp;</td></tr>';
}

// Cone Stocks (Bags) Section
if (!empty($bag_stocks)) {
    echo '<tr><th colspan="9" style="background-color:#FFE6E6;">CONE STOCKS (BAGS)</th></tr>';
    echo '<tr><th>Date</th><th>Yarn Type</th><th>Weight per Bag (kg)</th><th>Total Bags</th><th>Total Weight (kg)</th><th>Available Bags</th><th>Available Weight (kg)</th><th>Notes</th></tr>';
    
    $bag_total_weight = 0;
    $bag_total_bags = 0;
    $bag_available_weight = 0;
    $bag_available_bags = 0;
    
    foreach ($bag_stocks as $stock) {
        $total_weight = $stock['bag_weight'] * $stock['total_bags'];
        $sold_weight = $stock['sold_weight'] ?? 0;
        $available_weight = $total_weight - $sold_weight;
        
        $total_bags = $stock['total_bags'];
        $sold_bags = $stock['sold_bags'] ?? 0;
        $available_bags = $total_bags - $sold_bags;
        
        // No wastage for cone stocks
        $bag_total_weight += $total_weight;
        $bag_total_bags += $total_bags;
        $bag_available_weight += $available_weight;
        $bag_available_bags += $available_bags;
        
        echo '<tr>';
        echo '<td>' . htmlspecialchars($stock['date']) . '</td>';
        echo '<td>' . htmlspecialchars($stock['yarn_type_name']) . '</td>';
        echo '<td>' . number_format($stock['bag_weight'], 3) . '</td>';
        echo '<td>' . (int)$total_bags . '</td>';
        echo '<td>' . number_format($total_weight, 3) . '</td>';
        
        if ($available_bags == 0) {
            echo '<td>0 bags</td>';
        } else {
            echo '<td>' . (int)$available_bags . ' bags</td>';
        }
        echo '<td>' . number_format($available_weight, 3) . ' kg</td>';
        echo '<td>' . htmlspecialchars($stock['notes'] ?? '') . '</td>';
        echo '</tr>';
    }
    
    // Bag Total
    echo '<tr style="background-color:#FFF0F0; font-weight:bold;">';
    echo '<td colspan="3">TOTAL</td>';
    echo '<td>' . (int)$bag_total_bags . '</td>';
    echo '<td>' . number_format($bag_total_weight, 3) . '</td>';
    echo '<td>' . (int)$bag_available_bags . '</td>';
    echo '<td>' . number_format($bag_available_weight, 3) . '</td>';
    echo '<td></td>';
    echo '</tr>';
}

echo '</table>';
exit;
?>
