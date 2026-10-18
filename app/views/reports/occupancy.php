<?php
// FILE: /app/views/reports/occupancy.php
$tot = array('total_units' => 0, 'occupied' => 0, 'vacant' => 0, 'reserved' => 0);
?>
<div class="page-header"><h1>Occupancy</h1><div class="actions"><?php View::partial('csv_link'); ?></div></div>
<div class="card table-wrap">
<table>
    <thead><tr><th>Property</th><th class="num">Units</th><th class="num">Occupied</th><th class="num">Vacant</th><th class="num">Reserved</th><th class="num">Occupancy</th><th class="num">Vacancy</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): foreach ($tot as $k => $_) { $tot[$k] += $r[$k]; } ?>
        <tr>
            <td><a href="<?= View::url('/properties/' . (int) $r['id']) ?>"><?= View::escape($r['property_name']) ?></a></td>
            <td class="num"><?= (int) $r['total_units'] ?></td><td class="num"><?= (int) $r['occupied'] ?></td><td class="num"><?= (int) $r['vacant'] ?></td>
            <td class="num"><?= (int) $r['reserved'] ?></td><td class="num"><?= View::escape($r['occupancy_rate']) ?>%</td><td class="num"><?= View::escape($r['vacancy_rate']) ?>%</td>
        </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><td>Portfolio</td><td class="num"><?= $tot['total_units'] ?></td><td class="num"><?= $tot['occupied'] ?></td><td class="num"><?= $tot['vacant'] ?></td><td class="num"><?= $tot['reserved'] ?></td>
        <td class="num"><?= $tot['total_units'] ? round($tot['occupied'] / $tot['total_units'] * 100, 1) : 0 ?>%</td>
        <td class="num"><?= $tot['total_units'] ? round(100 - $tot['occupied'] / $tot['total_units'] * 100, 1) : 0 ?>%</td></tr></tfoot>
</table>
</div>
