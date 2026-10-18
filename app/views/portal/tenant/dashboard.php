<?php
// FILE: /app/views/portal/tenant/dashboard.php
?>
<h1>Welcome, <?= View::escape($renter['primary_contact_name']) ?></h1>
<div class="stats">
    <div class="stat<?= $balance > 0 ? ' warn' : '' ?>"><div class="value"><?= View::money($balance) ?></div><div class="label">Current balance</div></div>
    <?php if ($nextDue): ?>
        <div class="stat"><div class="value"><?= View::money($nextDue['total_amount'] - $nextDue['amount_paid'], $nextDue['currency']) ?></div>
            <div class="label">Next due <?= View::date($nextDue['due_date']) ?> <?= View::badge($nextDue['status']) ?></div></div>
    <?php endif; ?>
</div>
<?php if ($nextDue): ?><p><a class="btn" href="<?= View::url('/portal/tenant/payments?invoice_id=' . (int) $nextDue['id']) ?>">Pay now</a></p><?php endif; ?>

<div class="card">
    <h2>Active leases</h2>
    <?php if (!$leases): ?><p class="empty">No active leases.</p><?php endif; ?>
    <?php foreach ($leases as $l): ?>
        <p><strong><?= View::escape($l['property_name']) ?> &middot; unit <?= View::escape($l['unit_number']) ?></strong><br>
            <span class="muted"><?= View::escape($l['address_line1'] . ', ' . $l['city']) ?></span><br>
            <?= View::date($l['start_date']) ?> - <?= View::date($l['end_date']) ?> &middot; <?= View::money($l['rent_amount'], $l['rent_currency']) ?> <?= View::escape($l['rent_frequency']) ?></p>
    <?php endforeach; ?>
</div>

<div class="card">
    <h2>Open invoices</h2>
    <?php if (!$openInvoices): ?><p class="empty">You are all paid up.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Invoice</th><th>Due</th><th class="num">Balance</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($openInvoices as $i): ?>
            <tr><td><?= View::escape($i['invoice_number']) ?></td><td><?= View::date($i['due_date']) ?></td>
                <td class="num"><?= View::money($i['total_amount'] - $i['amount_paid'], $i['currency']) ?></td><td><?= View::badge($i['status']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Recent maintenance requests</h2>
    <?php if (!$requests): ?><p class="empty">No requests.</p><?php endif; ?>
    <ul>
        <?php foreach ($requests as $m): ?>
            <li><a href="<?= View::url('/portal/tenant/maintenance/' . (int) $m['id']) ?>"><?= View::escape($m['title']) ?></a> <?= View::badge($m['status']) ?></li>
        <?php endforeach; ?>
    </ul>
    <p><a class="btn btn-secondary" href="<?= View::url('/portal/tenant/maintenance') ?>">Submit a request</a></p>
</div>
