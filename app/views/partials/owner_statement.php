<?php
// FILE: /app/views/partials/owner_statement.php
// Standalone printable HTML document saved to /storage/statements (inline CSS on purpose).
$f = $figures;
$m = function ($amount) use ($currency) {
    return View::escape(MoneyHelper::format($amount, $currency));
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Owner statement - <?= View::escape($f['owner']['name']) ?></title>
<style>
body { font-family: Arial, Helvetica, sans-serif; color: #1f2933; max-width: 800px; margin: 2rem auto; padding: 0 1rem; }
h1 { margin-bottom: 0; } .muted { color: #616e7c; }
table { width: 100%; border-collapse: collapse; margin: 1.5rem 0; }
th, td { padding: .5rem; border-bottom: 1px solid #dde3ea; text-align: left; }
td.num, th.num { text-align: right; } tfoot td { font-weight: bold; }
.summary td { border: 0; padding: .25rem .5rem; } .net td { font-size: 1.2rem; font-weight: bold; border-top: 2px solid #1f2933; }
</style>
</head>
<body>
<h1>Owner statement</h1>
<p class="muted"><?= View::escape($company['company_name']) ?></p>
<p><strong><?= View::escape($f['owner']['name']) ?></strong><br><?= nl2br(View::escape($f['owner']['address'])) ?></p>
<p>Period: <?= View::escape(DateTimeHelper::formatDate($f['from'])) ?> - <?= View::escape(DateTimeHelper::formatDate($f['to'])) ?></p>
<table>
    <thead><tr><th>Property</th><th class="num">Share</th><th class="num">Rent collected</th><th class="num">Your income</th><th class="num">Maintenance (your share)</th></tr></thead>
    <tbody>
    <?php foreach ($f['lines'] as $l): ?>
        <tr><td><?= View::escape($l['property_name']) ?></td><td class="num"><?= View::escape((float) $l['ownership_percentage']) ?>%</td>
            <td class="num"><?= $m($l['collected']) ?></td><td class="num"><?= $m($l['income']) ?></td><td class="num"><?= $m($l['expenses']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table>
<table class="summary">
    <tr><td>Total income</td><td class="num"><?= $m($f['total_income']) ?></td></tr>
    <tr><td>Maintenance expenses</td><td class="num">-<?= $m($f['maintenance']) ?></td></tr>
    <tr><td>Management fee (<?= View::escape((float) $f['owner']['management_fee_percent']) ?>%)</td><td class="num">-<?= $m($f['management_fee']) ?></td></tr>
    <tr class="net"><td>Net income</td><td class="num"><?= $m($f['net_income']) ?></td></tr>
</table>
<p class="muted">Generated <?= View::escape(gmdate('Y-m-d H:i')) ?> UTC. Print this page to save it as PDF.</p>
</body>
</html>
