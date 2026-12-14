<?php

use App\Enums\EmploymentType;
use App\Enums\JobPostingStatus;
use App\Enums\WorkMode;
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
        Schema::create('job_postings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('job_role_id')->constrained('job_roles')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->longText('description');
            $table->string('employment_type', 30)->default(EmploymentType::FullTime->value)->index();
            $table->string('work_mode', 20)->default(WorkMode::Onsite->value)->index();
            $table->string('location')->nullable();
            $table->unsignedInteger('salary_min')->nullable();
            $table->unsignedInteger('salary_max')->nullable();
            $table->unsignedSmallInteger('positions')->default(1);
            $table->string('status', 20)->default(JobPostingStatus::Draft->value)->index();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable()->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['job_role_id', 'status', 'approved_at'], 'jp_role_status_approved_idx');
        });

        Schema::create('job_posting_skill', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_posting_id')->constrained('job_postings')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills')->restrictOnDelete();
            $table->unsignedTinyInteger('required_level');
            $table->boolean('is_required')->default(true);
            $table->timestamps();

            $table->unique(['job_posting_id', 'skill_id']);
            $table->index(['skill_id', 'required_level']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_posting_skill');
        Schema::dropIfExists('job_postings');
    }
};
