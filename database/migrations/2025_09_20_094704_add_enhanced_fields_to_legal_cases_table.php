<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('legal_cases', function (Blueprint $table) {
            // Check if columns don't exist before adding them
            if (!Schema::hasColumn('legal_cases', 'category_id')) {
                $table->unsignedBigInteger('category_id')->nullable()->after('user_id');
            }
            if (!Schema::hasColumn('legal_cases', 'provider_id')) {
                $table->unsignedBigInteger('provider_id')->nullable()->after('category_id');
            }
            if (!Schema::hasColumn('legal_cases', 'description')) {
                $table->text('description')->nullable()->after('title');
            }
            if (!Schema::hasColumn('legal_cases', 'priority')) {
                $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium')->after('status');
            }
            if (!Schema::hasColumn('legal_cases', 'contact_method')) {
                $table->enum('contact_method', ['email', 'phone', 'whatsapp'])->nullable()->after('progress');
            }
            if (!Schema::hasColumn('legal_cases', 'contact_info')) {
                $table->string('contact_info')->nullable()->after('contact_method');
            }
            if (!Schema::hasColumn('legal_cases', 'service_fee')) {
                $table->decimal('service_fee', 10, 2)->nullable()->after('contact_info');
            }
            if (!Schema::hasColumn('legal_cases', 'payment_status')) {
                $table->enum('payment_status', ['free', 'pending', 'paid', 'failed'])->default('free')->after('service_fee');
            }
            if (!Schema::hasColumn('legal_cases', 'attachments')) {
                $table->json('attachments')->nullable()->after('payment_status');
            }
            if (!Schema::hasColumn('legal_cases', 'admin_notes')) {
                $table->text('admin_notes')->nullable()->after('attachments');
            }
            if (!Schema::hasColumn('legal_cases', 'provider_notes')) {
                $table->text('provider_notes')->nullable()->after('admin_notes');
            }
            if (!Schema::hasColumn('legal_cases', 'assigned_at')) {
                $table->timestamp('assigned_at')->nullable()->after('provider_notes');
            }
            if (!Schema::hasColumn('legal_cases', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('assigned_at');
            }
        });
        
        // Add foreign keys separately to avoid issues
        Schema::table('legal_cases', function (Blueprint $table) {
            if (Schema::hasColumn('legal_cases', 'category_id') && !Schema::hasColumn('legal_cases', 'legal_cases_category_id_foreign')) {
                $table->foreign('category_id')->references('id')->on('case_categories')->onDelete('set null');
            }
            if (Schema::hasColumn('legal_cases', 'provider_id') && !Schema::hasColumn('legal_cases', 'legal_cases_provider_id_foreign')) {
                $table->foreign('provider_id')->references('id')->on('providers')->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('legal_cases', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropForeign(['provider_id']);
            $table->dropColumn([
                'category_id', 'provider_id', 'description', 'priority', 
                'contact_method', 'contact_info', 'service_fee', 'payment_status',
                'attachments', 'admin_notes', 'provider_notes', 'assigned_at', 'completed_at'
            ]);
        });
    }
};
