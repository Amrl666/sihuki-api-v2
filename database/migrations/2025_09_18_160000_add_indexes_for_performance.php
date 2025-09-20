<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('forum_threads', function (Blueprint $table) {
            $table->index('title');
            $table->index('likes');
            $table->index('views');
        });

        Schema::table('forum_posts', function (Blueprint $table) {
            $table->index('thread_id');
            $table->index('user_id');
        });

        Schema::table('consultations', function (Blueprint $table) {
            $table->index(['user_id', 'provider_id']);
            $table->index('status');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->index('consultation_id');
            $table->index('status');
            $table->index('gateway_ref');
        });

        Schema::table('articles', function (Blueprint $table) {
            $table->index('slug');
            $table->index('type');
            $table->index('published_at');
        });

        Schema::table('document_templates', function (Blueprint $table) {
            $table->index('slug');
        });

        Schema::table('legal_cases', function (Blueprint $table) {
            $table->index('case_number');
            $table->index('user_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        // Index drops omitted for brevity
    }
};






