<?php

namespace App\Services;

use App\Models\Investment;
use App\Models\Material;
use App\Models\Measurement;
use App\Models\Project;
use App\Models\QuestionnaireResponse;
use Illuminate\Support\Facades\DB;

class ApplicationConverter
{
    /**
     * Convert a submitted smart-questionnaire application into a registered
     * project with client measurements, material responsibilities and an
     * investment proposal — the "Client Journey" workflow from the spec.
     */
    public function convert(QuestionnaireResponse $response): Project
    {
        return DB::transaction(function () use ($response): Project {
            $a = fn (string $code, mixed $default = null) => $response->answer($code) ?? $default;

            $project = Project::query()->create([
                'client_id' => $response->client_id,
                'service_type' => $a('service_type', 'New Build'),
                'project_origin' => 'Client Application',
                'project_address' => $a('project_address', 'To be confirmed'),
                'state' => $a('project_state'),
                'lga' => $a('project_lga'),
                'building_type' => $a('building_type', 'Bungalow'),
                'construction_stage' => $a('current_stage', 'Not Started'),
                'number_of_floors' => (int) $a('number_of_floors', 1),
                'number_of_bedrooms' => (int) $a('number_of_rooms', 0),
                'finishing_works' => $a('finishing_needs'),
                'client_objectives' => $a('client_objectives'),
                'project_status' => 'Registered',
            ]);

            Measurement::query()->create([
                'project_id' => $project->id,
                'client_ground_floor_sqm' => (float) $a('ground_floor_sqm', 0),
                'client_first_floor_sqm' => (float) $a('first_floor_sqm', 0),
                'client_other_floor_sqm' => (float) $a('other_floor_sqm', 0),
                'measurement_status' => 'Client Submitted',
            ]);

            if ($a('client_supplies_materials') === 'Yes') {
                foreach (array_filter(array_map('trim', explode(',', (string) $a('client_material_list')))) as $materialName) {
                    Material::query()->create([
                        'project_id' => $project->id,
                        'material_name' => $materialName,
                        'supplier_responsibility' => 'Client Supplies',
                    ]);
                }
            }

            if ($a('needs_investment') === 'Yes') {
                Investment::query()->create([
                    'project_id' => $project->id,
                    'estimated_cost' => (float) $a('investment_amount', 0),
                    'client_initial_contribution' => (float) $a('client_contribution', 0),
                    'contractor_investment' => max((float) $a('investment_amount', 0) - (float) $a('client_contribution', 0), 0),
                    'client_proposed_profit_margin' => (float) $a('proposed_profit_percent', 0),
                    'client_profit_reason' => $a('profit_reason'),
                    'repayment_duration_months' => (int) $a('repayment_duration_months', 12),
                    'profit_margin_status' => 'pending',
                ]);
            }

            $response->forceFill([
                'project_id' => $project->id,
                'status' => 'Converted to Project',
            ])->saveQuietly();

            return $project;
        });
    }
}
