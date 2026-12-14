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
        Schema::create('job_role_monthly_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_role_id')->constrained('job_roles')->cascadeOnDelete();
            $table->date('period');
            $table->unsignedInteger('posting_count')->default(0);
            $table->timestamps();

            $table->unique(['job_role_id', 'period'], 'jr_monthly_stats_unique');
            $table->index('period');
        });

        Schema::create('job_role_skill_monthly_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_role_id')->constrained('job_roles')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills')->cascadeOnDelete();
            $table->date('period');
            $table->unsignedInteger('posting_count')->default(0);
            $table->unsignedInteger('level_1_count')->default(0);
            $table->unsignedInteger('level_2_count')->default(0);
            $table->unsignedInteger('level_3_count')->default(0);
            $table->unsignedInteger('level_4_count')->default(0);
            $table->unsignedInteger('level_5_count')->default(0);
            $table->timestamps();

            $table->unique(['job_role_id', 'skill_id', 'period'], 'jr_skill_monthly_stats_unique');
            $table->index(['job_role_id', 'period'], 'jr_skill_monthly_role_period_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_role_skill_monthly_stats');
        Schema::dropIfExists('job_role_monthly_stats');
    }
};
