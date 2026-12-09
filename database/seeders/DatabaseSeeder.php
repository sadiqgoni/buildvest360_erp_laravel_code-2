<?php

namespace Database\Seeders;

use App\Models\Boq;
use App\Models\Client;
use App\Models\Delivery;
use App\Models\Guarantor;
use App\Models\Investment;
use App\Models\Material;
use App\Models\Measurement;
use App\Models\Payment;
use App\Models\Project;
use App\Models\ProjectUpdate;
use App\Models\QuestionnaireResponse;
use App\Models\Quotation;
use App\Models\Rfq;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Services\AgreementGenerator;
use App\Services\ProcurementService;
use App\Services\RepaymentScheduleService;
use App\Support\Roles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ————— Roles & staff users (spec section 5) —————
        foreach (Roles::ALL as $role) {
            Role::findOrCreate($role);
        }

        $staff = [
            ['email' => 'admin@gmail.com', 'name' => 'System Admin', 'role' => Roles::SUPER_ADMIN],
            ['email' => 'md@buildvest360.ng', 'name' => 'Alhaji Nura Salisu (MD)', 'role' => Roles::MANAGING_DIRECTOR],
            ['email' => 'engineer@buildvest360.ng', 'name' => 'Engr. Abubakar Sadiq', 'role' => Roles::SITE_ENGINEER],
            ['email' => 'qs@buildvest360.ng', 'name' => 'QS Halima Mohammed', 'role' => Roles::QUANTITY_SURVEYOR],
            ['email' => 'procurement@buildvest360.ng', 'name' => 'Usman Garba', 'role' => Roles::PROCUREMENT_OFFICER],
            ['email' => 'finance@buildvest360.ng', 'name' => 'Aisha Lawal', 'role' => Roles::FINANCE_OFFICER],
            ['email' => 'legal@buildvest360.ng', 'name' => 'Barr. Yusuf Adamu', 'role' => Roles::LEGAL_OFFICER],
            ['email' => 'auditor@buildvest360.ng', 'name' => 'Auditor Sani Bello', 'role' => Roles::AUDITOR],
        ];

        foreach ($staff as $member) {
            $user = User::query()->updateOrCreate(
                ['email' => $member['email']],
                array_merge($member, ['password' => Hash::make('12345678')]),
            );
            $user->syncRoles([$member['role']]);
        }

        // ————— Smart questionnaire question bank —————
        $this->call(QuestionnaireSeeder::class);

        if (app()->environment('production')) {
            return;
        }

        // ————— Suppliers (Kano market) —————
        $suppliers = collect([
            ['supplier_name' => 'Dala Cement Depot', 'contact_person' => 'Malam Kabiru Dala', 'phone' => '08061000001', 'email' => 'dalacement@gmail.com', 'category' => 'Cement & Concrete', 'address' => 'Kofar Ruwa Market, Kano', 'status' => 'Active'],
            ['supplier_name' => 'Sabon Gari Building Materials', 'contact_person' => 'Chukwuma Obi', 'phone' => '08061000002', 'email' => 'sabongarimaterials@gmail.com', 'category' => 'General Building Materials', 'address' => 'Sabon Gari Market, Kano', 'status' => 'Active'],
            ['supplier_name' => 'Kofar Ruwa Steel & Roofing', 'contact_person' => 'Alhaji Tanko Yakubu', 'phone' => '08061000003', 'email' => 'kofarruwasteel@gmail.com', 'category' => 'Steel & Roofing', 'address' => 'Kofar Ruwa, Kano', 'status' => 'Active'],
        ])->map(fn (array $data): Supplier => Supplier::query()->updateOrCreate(
            ['supplier_name' => $data['supplier_name']],
            $data,
        ))->values();

        foreach ($suppliers as $supplier) {
            $user = User::query()->updateOrCreate(
                ['email' => $supplier->email],
                [
                    'name' => $supplier->supplier_name,
                    'role' => Roles::SUPPLIER,
                    'supplier_id' => $supplier->id,
                    'password' => Hash::make('12345678'),
                ],
            );
            $user->syncRoles([Roles::SUPPLIER]);
        }

        // ————— Client 1: Alhaji Musa Abdullahi (Kano) — full lifecycle —————
        $musa = Client::query()->updateOrCreate(['email' => 'musa.abdullahi@gmail.com'], [
            'full_name' => 'Alhaji Musa Abdullahi',
            'gender' => 'Male',
            'phone' => '08031000001',
            'occupation' => 'Civil Servant',
            'employer' => 'Kano State Ministry of Works',
            'job_title' => 'Deputy Director',
            'monthly_income' => '850000',
            'residential_address' => 'No. 14 Zoo Road, Kano',
            'state' => 'Kano',
            'lga' => 'Kano Municipal',
            'ward' => 'Zoo Road',
            'landmark' => 'Near Kano Zoo main gate',
            'house_ownership' => 'Owned',
            'id_type' => 'NIN',
            'id_number' => '12345678901',
            'title_document_type' => 'C of O',
            'kyc_status' => 'Verified',
            'status' => 'Active',
        ]);

        Guarantor::query()->updateOrCreate(
            ['client_id' => $musa->id, 'full_name' => 'Kabiru Abdullahi'],
            ['relationship' => 'Brother', 'phone' => '08032000001', 'occupation' => 'Businessman', 'employer' => 'Self-employed', 'address' => 'Kawo, Kaduna', 'is_next_of_kin' => true],
        );

        $musaUser = User::query()->updateOrCreate(['email' => $musa->email], [
            'name' => $musa->full_name,
            'role' => Roles::CLIENT,
            'client_id' => $musa->id,
            'password' => Hash::make('12345678'),
        ]);
        $musaUser->syncRoles([Roles::CLIENT]);

        $musaProject = Project::query()->updateOrCreate(
            ['client_id' => $musa->id, 'project_address' => 'Plot 27, Kwankwasiyya Estate, Kano'],
            [
                'service_type' => 'Completion of Existing Building',
                'project_origin' => 'Client Application',
                'state' => 'Kano',
                'lga' => 'Kano Municipal',
                'site_latitude' => 11.9432,
                'site_longitude' => 8.5320,
                'building_type' => 'Duplex',
                'construction_stage' => 'Roofing',
                'current_progress_percent' => 45,
                'number_of_floors' => 2,
                'number_of_bedrooms' => 5,
                'finishing_works' => 'Roofing, plastering, electrical & plumbing first fix, full finishing.',
                'client_objectives' => 'Finish my duplex from carcass stage and repay monthly over 24 months.',
                'approved_area_sqm' => 238,
                'project_status' => 'Active',
            ],
        );

        QuestionnaireResponse::query()->updateOrCreate(
            ['client_id' => $musa->id, 'status' => 'Converted to Project'],
            [
                'project_id' => $musaProject->id,
                'progress_percent' => 100,
                'submitted_at' => now()->subMonths(4),
                'answers' => [
                    'service_type' => 'Completion of Existing Building',
                    'project_state' => 'Kano',
                    'project_lga' => 'Kano Municipal',
                    'project_address' => 'Plot 27, Kwankwasiyya Estate, Kano',
                    'building_type' => 'Duplex',
                    'number_of_floors' => 2,
                    'number_of_rooms' => 5,
                    'current_stage' => 'Carcass Completed',
                    'finishing_needs' => 'Roofing, plastering, electrical first fix, plumbing first fix, finishing',
                    'ground_floor_sqm' => 130,
                    'first_floor_sqm' => 120,
                    'client_supplies_materials' => 'Yes',
                    'client_material_list' => 'Cement, Blocks',
                    'needs_investment' => 'Yes',
                    'investment_amount' => 12000000,
                    'client_contribution' => 2000000,
                    'proposed_profit_percent' => 15,
                    'profit_reason' => 'Steady salary and rental income; low risk.',
                    'repayment_duration_months' => 24,
                    'has_title_document' => 'Yes',
                    'title_document_type' => 'C of O',
                ],
            ],
        );

        Measurement::query()->updateOrCreate(['project_id' => $musaProject->id], [
            'client_ground_floor_sqm' => 130,
            'client_first_floor_sqm' => 120,
            'engineer_ground_floor_sqm' => 124,
            'engineer_first_floor_sqm' => 114,
            'approved_area_sqm' => 238,
            'measurement_status' => 'Approved',
            'engineer_remarks' => 'GPS-tagged site visit completed; client overstated by ~12 m².',
            'admin_remarks' => 'Engineer measurement approved for costing.',
        ]);

        foreach ([
            ['material_name' => 'Cement', 'supplier_responsibility' => 'Client Supplies', 'estimated_cost' => 900000, 'delivery_status' => 'Delivered'],
            ['material_name' => 'Blocks', 'supplier_responsibility' => 'Client Supplies', 'estimated_cost' => 600000, 'delivery_status' => 'Delivered'],
            ['material_name' => 'Roofing Sheets (long-span aluminium)', 'supplier_responsibility' => 'Contractor Supplies', 'estimated_cost' => 2800000, 'delivery_status' => 'Scheduled'],
            ['material_name' => 'Tiles & Sanitary Wares', 'supplier_responsibility' => 'Contractor Supplies', 'estimated_cost' => 2200000, 'delivery_status' => 'Pending'],
        ] as $material) {
            Material::query()->updateOrCreate(
                ['project_id' => $musaProject->id, 'material_name' => $material['material_name']],
                $material,
            );
        }

        // BOQ prepared by the QS and approved (client materials excluded from investment)
        if (! Boq::query()->where('project_id', $musaProject->id)->exists()) {
            $boq = Boq::query()->create([
                'project_id' => $musaProject->id,
                'prepared_by' => 'QS Halima Mohammed',
                'overhead_percent' => 10,
                'status' => 'Approved',
                'approved_by' => 'Alhaji Nura Salisu (MD)',
                'approved_at' => now()->subMonths(3),
                'remarks' => 'Completion works from carcass to handover.',
            ]);

            foreach ([
                ['category' => 'Roofing', 'description' => 'Long-span aluminium roofing complete', 'unit' => 'm²', 'quantity' => 260, 'rate' => 11000, 'cost_type' => 'Material', 'responsibility' => 'Contractor Supplies'],
                ['category' => 'Roofing', 'description' => 'Roof carpentry labour', 'unit' => 'job', 'quantity' => 1, 'rate' => 850000, 'cost_type' => 'Labour', 'responsibility' => 'Contractor Supplies'],
                ['category' => 'Plastering & Finishes', 'description' => 'Internal & external plastering', 'unit' => 'm²', 'quantity' => 950, 'rate' => 2500, 'cost_type' => 'Labour', 'responsibility' => 'Contractor Supplies'],
                ['category' => 'Blockwork', 'description' => 'Cement (client supplied)', 'unit' => 'bags', 'quantity' => 90, 'rate' => 10000, 'cost_type' => 'Material', 'responsibility' => 'Client Supplies'],
                ['category' => 'Electrical', 'description' => 'Electrical first & second fix', 'unit' => 'job', 'quantity' => 1, 'rate' => 1400000, 'cost_type' => 'Material', 'responsibility' => 'Contractor Supplies'],
                ['category' => 'Plumbing', 'description' => 'Plumbing first & second fix', 'unit' => 'job', 'quantity' => 1, 'rate' => 1200000, 'cost_type' => 'Material', 'responsibility' => 'Contractor Supplies'],
                ['category' => 'Tiling', 'description' => 'Floor & wall tiling complete', 'unit' => 'm²', 'quantity' => 420, 'rate' => 6500, 'cost_type' => 'Material', 'responsibility' => 'Contractor Supplies'],
                ['category' => 'Painting', 'description' => 'Painting complete (emulsion + gloss)', 'unit' => 'm²', 'quantity' => 950, 'rate' => 1200, 'cost_type' => 'Labour', 'responsibility' => 'Contractor Supplies'],
            ] as $item) {
                $boq->items()->create($item);
            }
        }

        // Investment: Musa proposed 15%, MD countered 20%, Musa accepted
        $musaInvestment = Investment::query()->updateOrCreate(['project_id' => $musaProject->id], [
            'estimated_cost' => 12000000,
            'client_initial_contribution' => 2000000,
            'contractor_investment' => 10000000,
            'financing_mode' => 'Contractor Finance',
            'client_proposed_profit_margin' => 15,
            'client_profit_reason' => 'Steady salary and rental income; low risk.',
            'admin_approved_profit_margin' => 20,
            'admin_profit_note' => 'Countered to 20% in line with current material price volatility. Client accepted.',
            'profit_margin_status' => 'approved',
            'repayment_duration_months' => 24,
            'payment_day' => '25',
            'payment_method' => 'Bank Transfer',
            'payment_plan_status' => 'approved',
            'approved_by' => 'Alhaji Nura Salisu (MD)',
            'approved_at' => now()->subMonths(3),
            'client_accepted_at' => now()->subMonths(3),
        ]);

        if ($musaInvestment->repaymentSchedules()->count() === 0) {
            app(RepaymentScheduleService::class)->generate(
                $musaInvestment,
                now()->subMonths(3)->startOfMonth()->addDays(24),
            );
        }

        // Payments so far (allocated to the schedule automatically)
        foreach ([
            ['reference_number' => 'KN-TRF-0091', 'amount_paid' => 500000, 'payment_date' => now()->subMonths(2)->toDateString()],
            ['reference_number' => 'KN-TRF-0135', 'amount_paid' => 500000, 'payment_date' => now()->subMonth()->toDateString()],
            ['reference_number' => 'KN-POS-0188', 'amount_paid' => 500000, 'payment_date' => now()->subDays(6)->toDateString()],
        ] as $payment) {
            if (! Payment::query()->where('reference_number', $payment['reference_number'])->exists()) {
                Payment::query()->create(array_merge($payment, [
                    'project_id' => $musaProject->id,
                    'payment_method' => 'Bank Transfer',
                    'payment_type' => 'Monthly Contribution',
                    'recorded_by' => 'Aisha Lawal',
                    'status' => 'Confirmed',
                ]));
            }
        }

        // Agreement: generated, reviewed, approved, signed by both parties and active
        if ($musaProject->legalDocuments()->count() === 0) {
            $agreement = app(AgreementGenerator::class)->generateForProject($musaProject);
            $agreement->update([
                'legal_status' => 'Active',
                'legal_officer' => 'Barr. Yusuf Adamu',
                'legal_reviewed_at' => now()->subMonths(3),
                'admin_approved' => true,
                'client_signed' => true,
                'client_signature_name' => 'Alhaji Musa Abdullahi',
                'client_signature_ip' => '105.112.24.18',
                'client_signed_at' => now()->subMonths(3)->addDays(2),
                'company_signatory' => 'Alhaji Nura Salisu (MD)',
                'company_signed_at' => now()->subMonths(3)->addDays(2),
                'activated_at' => now()->subMonths(3)->addDays(3),
            ]);
        }

        // Procurement: RFQ → 3 Kano suppliers quoted → best awarded → PO → delivery verified → stock in
        if (! Rfq::query()->where('title', 'Roofing materials — Kwankwasiyya duplex')->exists()) {
            $rfq = Rfq::query()->create([
                'project_id' => $musaProject->id,
                'title' => 'Roofing materials — Kwankwasiyya duplex',
                'description' => 'Long-span aluminium sheets and accessories for 260 m² duplex roof.',
                'quotation_deadline' => now()->subMonths(2)->addDays(7),
                'status' => 'Open',
                'created_by' => 'Usman Garba',
            ]);

            $sheetItem = $rfq->items()->create(['item_name' => 'Long-span aluminium sheets 0.55mm', 'quantity' => 280, 'unit' => 'm²']);
            $ridgeItem = $rfq->items()->create(['item_name' => 'Ridge caps & flashing', 'quantity' => 40, 'unit' => 'pcs']);

            $rfq->suppliers()->sync($suppliers->pluck('id')->all());

            $quotes = [
                [$suppliers[0], 12500, 950, 14],
                [$suppliers[1], 11800, 900, 10],
                [$suppliers[2], 11200, 850, 7],
            ];

            $winning = null;

            foreach ($quotes as [$supplier, $sheetPrice, $ridgePrice, $days]) {
                $quotation = Quotation::query()->create([
                    'rfq_id' => $rfq->id,
                    'supplier_id' => $supplier->id,
                    'delivery_days' => $days,
                    'valid_until' => now()->addMonth(),
                    'status' => 'Submitted',
                ]);

                $quotation->items()->create(['rfq_item_id' => $sheetItem->id, 'item_name' => $sheetItem->item_name, 'quantity' => 280, 'unit' => 'm²', 'unit_price' => $sheetPrice]);
                $quotation->items()->create(['rfq_item_id' => $ridgeItem->id, 'item_name' => $ridgeItem->item_name, 'quantity' => 40, 'unit' => 'pcs', 'unit_price' => $ridgePrice]);

                $winning = $quotation; // last one (Kofar Ruwa Steel) is cheapest & fastest
            }

            $po = app(ProcurementService::class)->awardQuotation($winning->fresh(), 'Usman Garba');

            $delivery = Delivery::query()->create([
                'purchase_order_id' => $po->id,
                'delivered_at' => now()->subMonth(),
                'status' => 'Pending',
                'notes' => 'Delivered to site store, Kwankwasiyya.',
            ]);

            app(ProcurementService::class)->verifyDelivery($delivery, 'Engr. Abubakar Sadiq');

            SupplierInvoice::query()->create([
                'invoice_number' => 'KRS-INV-2101',
                'supplier_id' => $winning->supplier_id,
                'purchase_order_id' => $po->id,
                'amount' => $po->total_amount,
                'invoice_date' => now()->subMonth()->addDays(2),
                'status' => 'Paid',
                'paid_at' => now()->subDays(14),
                'payment_reference' => 'BV-SUPPAY-0042',
            ]);
        }

        foreach ([
            ['title' => 'Roof trusses and sheeting completed', 'update_type' => 'Progress Report', 'stage' => 'Roofing', 'progress_percent' => 45, 'update_date' => now()->subDays(9)->toDateString(), 'summary' => 'Roofing completed with long-span aluminium from Kofar Ruwa Steel. Building now weather-proof.', 'next_steps' => 'Commence internal plastering and electrical first fix.'],
            ['title' => 'Site inspection with client', 'update_type' => 'Site Diary', 'stage' => 'Roofing', 'progress_percent' => 45, 'update_date' => now()->subDays(3)->toDateString(), 'summary' => 'Alhaji Musa visited site; satisfied with roofing quality. Confirmed tile selection for living areas.', 'next_steps' => 'Procure plastering materials.'],
        ] as $update) {
            ProjectUpdate::query()->updateOrCreate(
                ['project_id' => $musaProject->id, 'title' => $update['title']],
                array_merge($update, ['client_visible' => true]),
            );
        }

        // ————— Client 2: Hajiya Fatima Sani (Kaduna) — counter-offer pending —————
        $fatima = Client::query()->updateOrCreate(['email' => 'fatima.sani@gmail.com'], [
            'full_name' => 'Hajiya Fatima Sani',
            'gender' => 'Female',
            'phone' => '08031000002',
            'occupation' => 'Pharmacist',
            'employer' => 'Barau Dikko Teaching Hospital',
            'monthly_income' => '620000',
            'residential_address' => 'Ungwan Rimi GRA, Kaduna',
            'state' => 'Kaduna',
            'lga' => 'Kaduna North',
            'house_ownership' => 'Rented',
            'id_type' => 'NIN',
            'id_number' => '23456789012',
            'title_document_type' => 'R of O',
            'kyc_status' => 'Verified',
            'status' => 'Active',
        ]);

        $fatimaUser = User::query()->updateOrCreate(['email' => $fatima->email], [
            'name' => $fatima->full_name,
            'role' => Roles::CLIENT,
            'client_id' => $fatima->id,
            'password' => Hash::make('12345678'),
        ]);
        $fatimaUser->syncRoles([Roles::CLIENT]);

        $fatimaProject = Project::query()->updateOrCreate(
            ['client_id' => $fatima->id, 'project_address' => 'Millennium City, Kaduna'],
            [
                'service_type' => 'New Build',
                'project_origin' => 'Client Application',
                'state' => 'Kaduna',
                'lga' => 'Chikun',
                'building_type' => 'Bungalow',
                'construction_stage' => 'Not Started',
                'current_progress_percent' => 0,
                'number_of_floors' => 1,
                'number_of_bedrooms' => 4,
                'client_objectives' => '4-bedroom bungalow, repay over 30 months.',
                'project_status' => 'Registered',
            ],
        );

        Measurement::query()->updateOrCreate(['project_id' => $fatimaProject->id], [
            'client_ground_floor_sqm' => 210,
            'measurement_status' => 'Client Submitted',
        ]);

        Investment::query()->updateOrCreate(['project_id' => $fatimaProject->id], [
            'estimated_cost' => 38000000,
            'client_initial_contribution' => 8000000,
            'contractor_investment' => 30000000,
            'financing_mode' => 'Contractor Finance',
            'client_proposed_profit_margin' => 12,
            'client_profit_reason' => 'Long repayment period justifies lower margin.',
            'admin_approved_profit_margin' => 18,
            'admin_profit_note' => 'Countered: 30-month tenor carries higher exposure.',
            'profit_margin_status' => 'countered',
            'repayment_duration_months' => 30,
            'payment_day' => '28',
            'payment_method' => 'Bank Transfer',
            'payment_plan_status' => 'countered',
        ]);

        // ————— Client 3: Malam Ibrahim Danladi (Katsina) — application just submitted —————
        $ibrahim = Client::query()->updateOrCreate(['email' => 'ibrahim.danladi@gmail.com'], [
            'full_name' => 'Malam Ibrahim Danladi',
            'gender' => 'Male',
            'phone' => '08031000003',
            'occupation' => 'Grain Merchant',
            'employer' => 'Self-employed (Dandume Grains)',
            'monthly_income' => '1500000',
            'residential_address' => 'Kofar Kaura, Katsina',
            'state' => 'Katsina',
            'lga' => 'Katsina',
            'house_ownership' => 'Family House',
            'kyc_status' => 'Pending',
            'status' => 'Prospect',
        ]);

        $ibrahimUser = User::query()->updateOrCreate(['email' => $ibrahim->email], [
            'name' => $ibrahim->full_name,
            'role' => Roles::CLIENT,
            'client_id' => $ibrahim->id,
            'password' => Hash::make('12345678'),
        ]);
        $ibrahimUser->syncRoles([Roles::CLIENT]);

        QuestionnaireResponse::query()->updateOrCreate(
            ['client_id' => $ibrahim->id, 'status' => 'Submitted'],
            [
                'progress_percent' => 95,
                'submitted_at' => now()->subDays(2),
                'answers' => [
                    'service_type' => 'New Build',
                    'project_state' => 'Katsina',
                    'project_lga' => 'Katsina',
                    'project_address' => 'GRA Extension, Katsina',
                    'building_type' => 'Storey Building',
                    'number_of_floors' => 2,
                    'number_of_rooms' => 6,
                    'current_stage' => 'Not Started',
                    'ground_floor_sqm' => 180,
                    'first_floor_sqm' => 160,
                    'client_supplies_materials' => 'No',
                    'needs_investment' => 'Yes',
                    'investment_amount' => 55000000,
                    'client_contribution' => 15000000,
                    'proposed_profit_percent' => 14,
                    'profit_reason' => 'Strong seasonal cash flow from grain trading.',
                    'repayment_duration_months' => 18,
                    'has_title_document' => 'Yes',
                    'title_document_type' => 'Allocation Letter',
                ],
            ],
        );
    }
}
