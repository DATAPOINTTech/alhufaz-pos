<?php

declare(strict_types=1);

function pos_permission_catalog(): array
{
    return [
        'pos.use' => 'Use the POS and search products',
        'sales.create' => 'Create and complete sales',
        'sales.view' => 'View sales and print receipts',
        'quotations.manage' => 'Create and convert quotations',
        'payments.collect' => 'Collect payments on account sales',
        'customers.manage' => 'Add and update customers',
    ];
}
