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
        Schema::table('skills', function (Blueprint $table): void {
            $table->unsignedBigInteger('skill_category_id')->nullable()->change();
            $table->foreignId('canonical_id')
                ->nullable()
                ->after('skill_category_id')
                ->constrained('skills')
                ->nullOnDelete();
        });

        Schema::table('job_roles', function (Blueprint $table): void {
            $table->unsignedBigInteger('job_role_category_id')->nullable()->change();
            $table->foreignId('canonical_id')
                ->nullable()
                ->after('job_role_category_id')
                ->constrained('job_roles')
                ->nullOnDelete();
        });

        Schema::table('job_postings', function (Blueprint $table): void {
            $table->string('raw_job_role_name')->nullable()->after('job_role_id');
        });

        Schema::table('job_posting_skill', function (Blueprint $table): void {
            $table->string('raw_skill_name')->nullable()->after('skill_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('job_posting_skill', function (Blueprint $table): void {
            $table->dropColumn('raw_skill_name');
        });

        Schema::table('job_postings', function (Blueprint $table): void {
            $table->dropColumn('raw_job_role_name');
        });

        Schema::table('job_roles', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('canonical_id');
        });

        Schema::table('skills', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('canonical_id');
        });
    }
};
