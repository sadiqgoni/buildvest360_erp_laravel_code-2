<?php

namespace Database\Seeders;

use App\Models\QuestionnaireQuestion;
use Illuminate\Database\Seeder;

/**
 * Question bank for the Smart Dynamic Questionnaire, including the
 * conditional triggers defined in section 10 of the technical spec.
 */
class QuestionnaireSeeder extends Seeder
{
    public function run(): void
    {
        $questions = [
            // — Project Basics —
            ['code' => 'service_type', 'section' => 'Project Basics', 'label' => 'What service do you need?', 'field_type' => 'select', 'options' => ['New Build', 'Completion of Existing Building', 'Renovation', 'Design & Build'], 'is_required' => true],
            ['code' => 'project_state', 'section' => 'Project Basics', 'label' => 'Which state is the project located in?', 'field_type' => 'select', 'options' => ['Kano', 'Kaduna', 'Katsina', 'Jigawa', 'Bauchi', 'Gombe', 'Sokoto', 'Zamfara', 'Kebbi', 'Borno', 'Yobe', 'Adamawa', 'Taraba', 'Plateau', 'Nasarawa', 'Niger', 'Abuja FCT', 'Other'], 'is_required' => true],
            ['code' => 'project_lga', 'section' => 'Project Basics', 'label' => 'Which LGA?', 'field_type' => 'text'],
            ['code' => 'project_address', 'section' => 'Project Basics', 'label' => 'Site address / plot description', 'field_type' => 'textarea', 'is_required' => true],
            ['code' => 'client_objectives', 'section' => 'Project Basics', 'label' => 'What do you want to achieve with this project?', 'field_type' => 'textarea'],

            // — Building Details —
            ['code' => 'building_type', 'section' => 'Building Details', 'label' => 'What type of building?', 'field_type' => 'select', 'options' => ['Bungalow', 'Duplex', 'Storey Building', 'Terrace', 'Commercial'], 'is_required' => true],
            ['code' => 'number_of_floors', 'section' => 'Building Details', 'label' => 'How many floors?', 'field_type' => 'number', 'depends_on_code' => 'building_type', 'depends_on_operator' => 'in', 'depends_on_value' => 'Duplex|Storey Building|Terrace|Commercial'],
            ['code' => 'number_of_rooms', 'section' => 'Building Details', 'label' => 'How many bedrooms?', 'field_type' => 'number'],
            ['code' => 'current_stage', 'section' => 'Building Details', 'label' => 'What stage is the building currently at?', 'field_type' => 'select', 'options' => ['Not Started', 'Foundation Completed', 'Carcass Completed', 'Roofed', 'Plastered'], 'is_required' => true],
            // Spec trigger: current stage = Carcass completed → ask finishing needs
            ['code' => 'finishing_needs', 'section' => 'Building Details', 'label' => 'Which works remain? (roofing, plastering, electrical first fix, plumbing first fix, finishing)', 'field_type' => 'textarea', 'depends_on_code' => 'current_stage', 'depends_on_operator' => 'in', 'depends_on_value' => 'Foundation Completed|Carcass Completed|Roofed|Plastered'],

            // — Measurements — (spec trigger: building type = Duplex → floor-by-floor sqm)
            ['code' => 'ground_floor_sqm', 'section' => 'Measurements', 'label' => 'Ground floor area (m²)', 'field_type' => 'number', 'is_required' => true, 'helper_text' => 'Your own measurement — our engineer will verify on site.'],
            ['code' => 'first_floor_sqm', 'section' => 'Measurements', 'label' => 'First floor area (m²)', 'field_type' => 'number', 'depends_on_code' => 'building_type', 'depends_on_operator' => 'in', 'depends_on_value' => 'Duplex|Storey Building|Terrace'],
            ['code' => 'other_floor_sqm', 'section' => 'Measurements', 'label' => 'Other floors / balcony / staircase area (m²)', 'field_type' => 'number', 'depends_on_code' => 'building_type', 'depends_on_operator' => 'in', 'depends_on_value' => 'Duplex|Storey Building|Terrace|Commercial'],

            // — Materials — (spec trigger: client supplies materials = Yes → which, qty, when)
            ['code' => 'client_supplies_materials', 'section' => 'Materials', 'label' => 'Will you supply any materials yourself?', 'field_type' => 'select', 'options' => ['Yes', 'No'], 'is_required' => true],
            ['code' => 'client_material_list', 'section' => 'Materials', 'label' => 'Which materials will you supply? (separate with commas)', 'field_type' => 'textarea', 'depends_on_code' => 'client_supplies_materials', 'depends_on_operator' => 'equals', 'depends_on_value' => 'Yes'],
            ['code' => 'client_material_delivery', 'section' => 'Materials', 'label' => 'When can you deliver them to site?', 'field_type' => 'date', 'depends_on_code' => 'client_supplies_materials', 'depends_on_operator' => 'equals', 'depends_on_value' => 'Yes'],

            // — Investment & Repayment — (spec trigger: needs investment = Yes)
            ['code' => 'needs_investment', 'section' => 'Investment & Repayment', 'label' => 'Do you need contractor investment (we build, you repay monthly)?', 'field_type' => 'select', 'options' => ['Yes', 'No'], 'is_required' => true],
            ['code' => 'investment_amount', 'section' => 'Investment & Repayment', 'label' => 'Estimated amount needed (₦)', 'field_type' => 'number', 'depends_on_code' => 'needs_investment', 'depends_on_operator' => 'equals', 'depends_on_value' => 'Yes'],
            ['code' => 'client_contribution', 'section' => 'Investment & Repayment', 'label' => 'How much can you contribute upfront (₦)?', 'field_type' => 'number', 'depends_on_code' => 'needs_investment', 'depends_on_operator' => 'equals', 'depends_on_value' => 'Yes'],
            ['code' => 'proposed_profit_percent', 'section' => 'Investment & Repayment', 'label' => 'What profit margin (%) do you propose on our investment?', 'field_type' => 'number', 'depends_on_code' => 'needs_investment', 'depends_on_operator' => 'equals', 'depends_on_value' => 'Yes', 'helper_text' => 'Management will approve, counter or reject your proposal.'],
            ['code' => 'profit_reason', 'section' => 'Investment & Repayment', 'label' => 'Why is this margin fair?', 'field_type' => 'textarea', 'depends_on_code' => 'needs_investment', 'depends_on_operator' => 'equals', 'depends_on_value' => 'Yes'],
            ['code' => 'repayment_duration_months', 'section' => 'Investment & Repayment', 'label' => 'Over how many months will you repay?', 'field_type' => 'number', 'depends_on_code' => 'needs_investment', 'depends_on_operator' => 'equals', 'depends_on_value' => 'Yes'],

            // — Land & Documents — (spec trigger: has title document = Yes → which type)
            ['code' => 'has_title_document', 'section' => 'Land & Documents', 'label' => 'Do you have a title document for the land?', 'field_type' => 'select', 'options' => ['Yes', 'No'], 'is_required' => true],
            ['code' => 'title_document_type', 'section' => 'Land & Documents', 'label' => 'Which title document?', 'field_type' => 'select', 'options' => ['C of O', 'R of O', 'Deed of Assignment', 'Allocation Letter', 'Other'], 'depends_on_code' => 'has_title_document', 'depends_on_operator' => 'equals', 'depends_on_value' => 'Yes'],
        ];

        foreach ($questions as $index => $question) {
            QuestionnaireQuestion::query()->updateOrCreate(
                ['code' => $question['code']],
                array_merge($question, ['sort_order' => ($index + 1) * 10, 'is_active' => true]),
            );
        }
    }
}
