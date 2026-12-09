<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('supplier_id')->nullable()->after('client_id')->constrained()->nullOnDelete();
            $table->string('phone')->nullable()->after('email');
        });

        Schema::table('clients', function (Blueprint $table): void {
            $table->date('date_of_birth')->nullable()->after('gender');
            $table->string('id_type')->nullable()->after('house_ownership');
            $table->string('id_number')->nullable()->after('id_type');
            $table->string('title_document_type')->nullable()->after('id_number');
            $table->string('kyc_status')->default('Pending')->after('title_document_type');
        });

        Schema::table('projects', function (Blueprint $table): void {
            $table->decimal('site_latitude', 10, 7)->nullable()->after('project_address');
            $table->decimal('site_longitude', 10, 7)->nullable()->after('site_latitude');
            $table->string('state')->nullable()->after('site_longitude');
            $table->string('lga')->nullable()->after('state');
            $table->date('handover_date')->nullable()->after('client_portal_visible');
            $table->date('defects_liability_end')->nullable()->after('handover_date');
        });

        Schema::table('investments', function (Blueprint $table): void {
            $table->string('approved_by')->nullable()->after('payment_plan_status');
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->timestamp('client_accepted_at')->nullable()->after('approved_at');
        });

        Schema::table('legal_documents', function (Blueprint $table): void {
            $table->string('document_number')->nullable()->after('document_type');
            $table->timestamp('legal_reviewed_at')->nullable()->after('legal_officer');
            $table->string('client_signature_name')->nullable()->after('client_signed');
            $table->string('client_signature_ip')->nullable()->after('client_signature_name');
            $table->timestamp('client_signed_at')->nullable()->after('client_signature_ip');
            $table->string('company_signatory')->nullable()->after('client_signed_at');
            $table->timestamp('company_signed_at')->nullable()->after('company_signatory');
            $table->timestamp('activated_at')->nullable()->after('company_signed_at');
        });

        Schema::table('project_updates', function (Blueprint $table): void {
            $table->string('update_type')->default('Progress Report')->after('title');
            $table->json('photos')->nullable()->after('next_steps');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->string('receipt_number')->nullable()->unique()->after('reference_number');
            $table->string('payment_type')->default('Monthly Contribution')->after('receipt_number');
            $table->string('recorded_by')->nullable()->after('payment_type');
            $table->string('status')->default('Confirmed')->after('recorded_by');
        });

        Schema::table('suppliers', function (Blueprint $table): void {
            $table->string('supplier_code')->nullable()->unique()->after('id');
            $table->string('bank_name')->nullable()->after('category');
            $table->string('bank_account_number')->nullable()->after('bank_name');
            $table->string('bank_account_name')->nullable()->after('bank_account_number');
        });
    }

    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table): void {
            $table->dropColumn(['supplier_code', 'bank_name', 'bank_account_number', 'bank_account_name']);
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropColumn(['receipt_number', 'payment_type', 'recorded_by', 'status']);
        });

        Schema::table('project_updates', function (Blueprint $table): void {
            $table->dropColumn(['update_type', 'photos']);
        });

        Schema::table('legal_documents', function (Blueprint $table): void {
            $table->dropColumn([
                'document_number', 'legal_reviewed_at', 'client_signature_name', 'client_signature_ip',
                'client_signed_at', 'company_signatory', 'company_signed_at', 'activated_at',
            ]);
        });

        Schema::table('investments', function (Blueprint $table): void {
            $table->dropColumn(['approved_by', 'approved_at', 'client_accepted_at']);
        });

        Schema::table('projects', function (Blueprint $table): void {
            $table->dropColumn(['site_latitude', 'site_longitude', 'state', 'lga', 'handover_date', 'defects_liability_end']);
        });

        Schema::table('clients', function (Blueprint $table): void {
            $table->dropColumn(['date_of_birth', 'id_type', 'id_number', 'title_document_type', 'kyc_status']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('supplier_id');
            $table->dropColumn('phone');
        });
    }
};
