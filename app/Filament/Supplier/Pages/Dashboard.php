<?php

namespace App\Filament\Supplier\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Supplier Portal';

    protected ?string $heading = 'Supplier Workspace';

    protected ?string $subheading = 'Respond to RFQs, track purchase orders, deliveries and your payment status.';
}
