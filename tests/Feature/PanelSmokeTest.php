<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_every_staff_role_can_open_the_admin_dashboard(): void
    {
        foreach (['admin@gmail.com', 'md@buildvest360.ng', 'engineer@buildvest360.ng', 'qs@buildvest360.ng', 'procurement@buildvest360.ng', 'finance@buildvest360.ng', 'legal@buildvest360.ng', 'auditor@buildvest360.ng'] as $email) {
            $user = User::query()->where('email', $email)->firstOrFail();

            $this->flushSession();

            $this->actingAs($user)
                ->get('/admin')
                ->assertOk();
        }
    }

    public function test_admin_modules_render(): void
    {
        $admin = User::query()->where('email', 'admin@gmail.com')->firstOrFail();

        $this->flushSession();

        foreach ([
            '/admin/boqs',
            '/admin/applications/questionnaire-responses',
            '/admin/questionnaire-questions',
            '/admin/rfqs',
            '/admin/quotations',
            '/admin/purchase-orders',
            '/admin/deliveries',
            '/admin/inventory-items',
            '/admin/supplier-invoices',
            '/admin/repayment-schedules',
            '/admin/variation-orders',
            '/admin/legal-notices',
            '/admin/documents',
            '/admin/investments',
            '/admin/legal-documents',
            '/admin/clients',
        ] as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
        }
    }

    public function test_client_portal_renders_for_client(): void
    {
        $client = User::query()->where('email', 'musa.abdullahi@gmail.com')->firstOrFail();

        foreach ([
            '/client',
            '/client/smart-questionnaire',
            '/client/legal-documents',
            '/client/repayment-schedules',
            '/client/payments',
            '/client/investments',
        ] as $path) {
            $this->actingAs($client)->get($path)->assertOk();
        }
    }

    public function test_supplier_portal_renders_for_supplier(): void
    {
        $supplier = User::query()->where('email', 'kofarruwasteel@gmail.com')->firstOrFail();

        foreach ([
            '/supplier',
            '/supplier/rfqs',
            '/supplier/purchase-orders',
            '/supplier/supplier-invoices',
        ] as $path) {
            $this->actingAs($supplier)->get($path)->assertOk();
        }
    }

    public function test_client_cannot_open_admin_panel(): void
    {
        $client = User::query()->where('email', 'musa.abdullahi@gmail.com')->firstOrFail();

        $this->flushSession();

        $this->actingAs($client)->get('/admin')->assertForbidden();
    }

    public function test_auditor_cannot_create_in_managed_modules(): void
    {
        $auditor = User::query()->where('email', 'auditor@buildvest360.ng')->firstOrFail();

        $this->actingAs($auditor)->get('/admin/boqs')->assertOk();
        $this->assertFalse(\App\Filament\Resources\Boqs\BoqResource::canCreate());
    }
}
