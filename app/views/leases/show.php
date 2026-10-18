<?php
// FILE: /app/views/leases/show.php
$l = $lease;
$id = (int) $l['id'];
$canFinance = Auth::hasRole(array('tenant_admin', 'accountant'));
?>
<div class="page-header">
    <div>
        <h1>Lease <?= View::escape($l['lease_number']) ?> <?= View::badge($l['status']) ?></h1>
        <p class="muted"><a href="<?= View::url('/renters/' . (int) $l['tenant_renter_id']) ?>"><?= View::escape($l['renter_name']) ?></a>
            &middot; <a href="<?= View::url('/units/' . (int) $l['unit_id']) ?>"><?= View::escape($l['property_name'] . ' ' . $l['unit_number']) ?></a></p>
    </div>
    <div class="actions">
        <?php if ($canManage && $l['status'] === 'draft'): ?>
            <?php View::partial('post_button', array('url' => "/leases/$id/activate", 'label' => 'Activate lease', 'class' => 'btn-success', 'confirm' => 'Activate this lease? The unit becomes occupied and rent billing starts.')); ?>
            <a class="btn btn-secondary" href="<?= View::url("/leases/$id/edit") ?>">Edit</a>
            <?php View::partial('post_button', array('url' => "/leases/$id/delete", 'label' => 'Delete draft', 'class' => 'btn-danger', 'confirm' => 'Delete this draft lease?')); ?>
        <?php endif; ?>
        <?php if ($canFinance && $l['status'] !== 'draft'): ?>
            <a class="btn btn-secondary" href="<?= View::url('/invoices/create?lease_id=' . $id) ?>">New invoice</a>
        <?php endif; ?>
    </div>
</div>

<div class="stats">
    <div class="stat"><div class="value"><?= View::money($balance['total_invoiced'], $l['rent_currency']) ?></div><div class="label">Invoiced</div></div>
    <div class="stat"><div class="value"><?= View::money($balance['total_paid'], $l['rent_currency']) ?></div><div class="label">Paid</div></div>
    <div class="stat"><div class="value"><?= View::money($balance['balance'], $l['rent_currency']) ?></div><div class="label">Balance</div></div>
    <div class="stat<?= $balance['overdue'] > 0 ? ' warn' : '' ?>"><div class="value"><?= View::money($balance['overdue'], $l['rent_currency']) ?></div><div class="label">Overdue</div></div>
</div>

<div class="grid">
    <div class="card">
        <h2>Terms</h2>
        <dl class="details">
            <dt>Term</dt><dd><?= View::date($l['start_date']) ?> - <?= View::date($l['end_date']) ?></dd>
            <?php if ($l['termination_date']): ?><dt>Terminated</dt><dd><?= View::date($l['termination_date']) ?></dd><?php endif; ?>
            <dt>Rent</dt><dd><?= View::money($l['rent_amount'], $l['rent_currency']) ?> <?= View::escape($l['rent_frequency']) ?>, due on day <?= (int) $l['billing_day_of_month'] ?></dd>
            <dt>Deposit</dt><dd><?= View::money($l['deposit_amount'], $l['deposit_currency']) ?></dd>
            <dt>Late fee</dt><dd><?= $l['late_fee_type'] === 'none' ? 'None' : ($l['late_fee_type'] === 'fixed' ? View::money($l['late_fee_value'], $l['rent_currency']) : View::escape((float) $l['late_fee_value']) . '% of balance') ?></dd>
            <dt>Notes</dt><dd><?= nl2br(View::escape($l['notes'] ?: '-')) ?></dd>
        </dl>
        <?php if ($canManage && $l['status'] === 'active'): ?>
        <form method="post" action="<?= View::url("/leases/$id/terminate") ?>" class="filters" data-confirm="Terminate this lease? Future rent is written off and the unit becomes vacant.">
            <?= CSRF::field() ?>
            <div class="field"><label for="termination_date">Termination date</label><input type="date" id="termination_date" name="termination_date" value="<?= View::escape($today) ?>" required></div>
            <button type="submit" class="btn btn-danger">Terminate lease</button>
        </form>
        <?php endif; ?>
    </div>
    <div class="card">
        <h2>Documents</h2>
        <?php if (!$files): ?><p class="empty">No documents.</p><?php else: ?>
        <ul>
            <?php foreach ($files as $f): ?>
                <li><a href="<?= View::url("/leases/$id/files/" . (int) $f['id']) ?>"><?= View::escape($f['original_name']) ?></a>
                    <span class="muted small"><?= View::escape(FileUploadHelper::formatBytes($f['size_bytes'])) ?><?= $l['contract_file_path'] === $f['file_path'] ? ' &middot; contract' : '' ?></span>
                    <?php if ($canManage): View::partial('post_button', array('url' => "/leases/$id/files/" . (int) $f['id'] . '/delete', 'label' => 'Delete', 'class' => 'btn-sm btn-secondary', 'confirm' => 'Delete this document?')); endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <?php if ($canManage): ?>
        <form method="post" action="<?= View::url("/leases/$id/files") ?>" enctype="multipart/form-data" class="filters">
            <?= CSRF::field() ?>
            <div class="field"><input type="file" name="file" required></div>
            <button type="submit" class="btn btn-secondary">Upload</button>
        </form>
        <p class="hint small">PDF contracts, images, Word/Excel or ZIP. Tenants can download these from their portal.</p>
        <?php endif; ?>

        <h2>Security deposits</h2>
        <?php if (!$deposits): ?><p class="empty">No deposit recorded.</p><?php else: ?>
        <table>
            <thead><tr><th>Received</th><th class="num">Amount</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($deposits as $d): ?>
                <tr>
                    <td><?= View::date($d['received_date']) ?></td>
                    <td class="num"><?= View::money($d['amount'], $d['currency']) ?></td>
                    <td><?= View::badge($d['status']) ?><?= $d['refunded_date'] ? ' ' . View::date($d['refunded_date']) : '' ?></td>
                    <td class="right"><?php if ($canFinance && $d['status'] === 'held' && $l['status'] !== 'active'): View::partial('post_button', array('url' => "/leases/$id/deposits/" . (int) $d['id'] . '/refund', 'label' => 'Refund', 'class' => 'btn-sm btn-secondary', 'confirm' => 'Mark this deposit as refunded?')); endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <h2>Invoices</h2>
    <?php if (!$invoices): ?><p class="empty">No invoices yet.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Invoice</th><th>Issued</th><th>Due</th><th class="num">Total</th><th class="num">Paid</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($invoices as $i): ?>
            <tr>
                <td><a href="<?= View::url('/invoices/' . (int) $i['id']) ?>"><?= View::escape($i['invoice_number']) ?></a></td>
                <td><?= View::date($i['issue_date']) ?></td>
                <td><?= View::date($i['due_date']) ?></td>
                <td class="num"><?= View::money($i['total_amount'], $i['currency']) ?></td>
                <td class="num"><?= View::money($i['amount_paid'], $i['currency']) ?></td>
                <td><?= View::badge($i['status']) ?><?= in_array($i['status'], array('issued', 'partially_paid'), true) && $i['due_date'] < $today ? ' ' . View::badge('overdue') : '' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Rent schedule</h2>
    <?php if (!$schedules): ?><p class="empty">The schedule is created when the lease is activated.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Period</th><th>Due</th><th class="num">Amount</th><th>Status</th><th>Invoice</th></tr></thead>
        <tbody>
        <?php foreach ($schedules as $s): ?>
            <tr>
                <td><?= View::date($s['period_start_date']) ?> - <?= View::date($s['period_end_date']) ?></td>
                <td><?= View::date($s['due_date']) ?></td>
                <td class="num"><?= View::money($s['amount_due'], $s['currency']) ?></td>
                <td><?= View::badge($s['status']) ?></td>
                <td><?= $s['invoice_id'] ? '<a href="' . View::url('/invoices/' . (int) $s['invoice_id']) . '">' . View::escape($s['invoice_number']) . '</a>' : '-' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>

<div class="card">
    <h2>History</h2>
    <?php if (!$activity): ?><p class="empty">No activity recorded.</p><?php else: ?>
    <ul>
        <?php foreach ($activity as $a): ?>
            <li><span class="muted small"><?= View::datetime($a['created_at']) ?></span> <?= View::escape($a['description']) ?> <span class="muted small"><?= View::escape($a['user_name'] ?: 'system') ?></span></li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</div>
