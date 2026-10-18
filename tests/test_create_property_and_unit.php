<?php
// FILE: /tests/test_create_property_and_unit.php
require __DIR__ . '/bootstrap.php';

echo "Properties, units, quotas and tenant isolation\n";
resetTestDatabase();

expectException(function () {
    Auth::actAsTenant(null);
    $p = new Property();
    $p->all();
}, 'RuntimeException', 'Tenant-scoped query without tenant context fails closed');

Auth::actAsTenant(1);
$property = new Property();
$unit = new Unit();
$tenant = new Tenant();

$pid = $property->create(array('name' => 'Harbor View', 'code' => 'HV', 'type' => 'mixed_use', 'address_line1' => '9 Harbor Rd',
    'city' => 'Boston', 'country' => 'USA', 'timezone' => 'America/New_York', 'is_active' => 1, 'bogus_column' => 'ignored'));
$row = $property->find($pid);
check($row && $row['name'] === 'Harbor View', 'Property created');
check((int) $row['tenant_id'] === 1, 'tenant_id injected from context');
check(!array_key_exists('bogus_column', $row), 'Non-fillable columns are dropped');

$uid = $unit->create(array('property_id' => $pid, 'unit_number' => '1A', 'unit_type' => 'apartment', 'bedrooms' => 2, 'bathrooms' => 1.5,
    'status' => 'vacant', 'market_rent_amount' => '1800.00', 'market_rent_currency' => 'USD', 'is_active' => 1));
check((bool) $unit->find($uid), 'Unit created');
check(count($unit->forProperty($pid)) === 1, 'Unit listed under its property');
check($unit->setStatus($uid, 'reserved') && $unit->find($uid)['status'] === 'reserved', 'Unit status updated');

$tenant->refreshUsage(1);
$usage = $tenant->usage(1);
check((int) $usage['properties_count'] === 3 && (int) $usage['units_count'] === 6, 'Usage counters refreshed');

check($tenant->quotaError(1, 'properties') === null, 'Property quota allows creation under the limit');
db()->exec('UPDATE plans SET max_properties = 3, max_units = 6 WHERE id = 2');
Tenant::clearCache();
check($tenant->quotaError(1, 'properties') !== null, 'Property quota blocks creation at the limit');
check($tenant->quotaError(1, 'units') !== null, 'Unit quota blocks creation at the limit');

db()->exec("UPDATE tenant_subscriptions SET status = 'past_due' WHERE tenant_id = 1");
Tenant::clearCache();
check($tenant->isReadOnly(1), 'past_due subscription puts tenant in read-only mode');
db()->exec("UPDATE tenant_subscriptions SET status = 'trialing', renewal_date = DATE_SUB(UTC_DATE(), INTERVAL 1 DAY) WHERE tenant_id = 1");
Tenant::clearCache();
check($tenant->isReadOnly(1), 'Expired trial is read-only');
db()->exec("UPDATE tenant_subscriptions SET status = 'active' WHERE tenant_id = 1");
Tenant::clearCache();
check(!$tenant->isReadOnly(1), 'Active subscription is writable');

$other = createOtherTenant();
check($property->find($pid) === null, 'Tenant B cannot read tenant A property by id');
check($property->update($pid, array('name' => 'Hacked')) === false, 'Tenant B cannot update tenant A property');
check($property->delete($pid) === false, 'Tenant B cannot delete tenant A property');
check(count($property->all()) === 1, 'Tenant B only lists its own property');
Auth::actAsTenant(1);
check($property->find($pid)['name'] === 'Harbor View', 'Tenant A data untouched');
check($property->find($other['property_id']) === null, 'Tenant A cannot read tenant B property');

$user = new User();
check(count($user->all()) === 6, 'User model is tenant-scoped (platform admin and other tenants excluded)');

finish('test_create_property_and_unit');
