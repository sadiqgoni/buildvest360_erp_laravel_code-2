<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guarantors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('full_name');
            $table->string('relationship')->nullable();
            $table->string('phone')->nullable();
            $table->string('occupation')->nullable();
            $table->string('employer')->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_next_of_kin')->default(false);
            $table->timestamps();
        });

        Schema::create('documents', function (Blueprint $table): void {
            $table->id();
            $table->morphs('documentable');
            $table->string('document_type');
            $table->string('title');
            $table->string('file_path');
            $table->string('uploaded_by')->nullable();
            $table->boolean('client_visible')->default(true);
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('questionnaire_questions', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('section');
            $table->string('label');
            $table->string('field_type')->default('text');
            $table->json('options')->nullable();
            $table->string('depends_on_code')->nullable();
            $table->string('depends_on_operator')->nullable();
            $table->string('depends_on_value')->nullable();
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->string('helper_text')->nullable();
            $table->timestamps();
        });

        Schema::create('questionnaire_responses', function (Blueprint $table): void {
            $table->id();
            $table->string('application_id')->unique();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->json('answers')->nullable();
            $table->string('current_section')->nullable();
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->string('status')->default('Draft');
            $table->timestamp('submitted_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('boqs', function (Blueprint $table): void {
            $table->id();
            $table->string('boq_number')->unique();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('prepared_by')->nullable();
            $table->decimal('material_cost', 15, 2)->default(0);
            $table->decimal('labour_cost', 15, 2)->default(0);
            $table->decimal('overhead_percent', 5, 2)->default(0);
            $table->decimal('overhead_amount', 15, 2)->default(0);
            $table->decimal('client_material_value', 15, 2)->default(0);
            $table->decimal('total_cost', 15, 2)->default(0);
            $table->decimal('contractor_investment_cost', 15, 2)->default(0);
            $table->string('status')->default('Draft');
            $table->string('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('boq_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('boq_id')->constrained()->cascadeOnDelete();
            $table->string('category');
            $table->string('description');
            $table->string('unit')->nullable();
            $table->decimal('quantity', 15, 2)->default(1);
            $table->decimal('rate', 15, 2)->default(0);
            $table->decimal('amount', 15, 2)->default(0);
            $table->enum('cost_type', ['Material', 'Labour'])->default('Material');
            $table->enum('responsibility', ['Client Supplies', 'Contractor Supplies', 'Shared Supply'])->default('Contractor Supplies');
            $table->timestamps();
        });

        Schema::create('repayment_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('investment_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('installment_number');
            $table->date('due_date');
            $table->decimal('amount_due', 15, 2);
            $table->decimal('amount_paid', 15, 2)->default(0);
            $table->string('status')->default('Pending');
            $table->date('paid_at')->nullable();
            $table->timestamps();
            $table->unique(['investment_id', 'installment_number']);
        });

        Schema::create('variation_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('variation_number')->unique();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('cost_change', 15, 2)->default(0);
            $table->string('requested_by')->nullable();
            $table->string('status')->default('Pending');
            $table->string('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('variation_orders');
        Schema::dropIfExists('repayment_schedules');
        Schema::dropIfExists('boq_items');
        Schema::dropIfExists('boqs');
        Schema::dropIfExists('questionnaire_responses');
        Schema::dropIfExists('questionnaire_questions');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('guarantors');
    }
};
