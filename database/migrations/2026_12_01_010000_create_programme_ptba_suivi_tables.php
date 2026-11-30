<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programmes', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('total_budget', 15, 2)->default(0);
            $table->text('description')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('resultats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programme_id')->constrained()->cascadeOnDelete();
            $table->string('code');
            $table->string('label');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['programme_id', 'code']);
        });

        Schema::create('indicateurs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resultat_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->string('unit')->nullable();
            $table->decimal('target', 15, 2)->default(0);
            $table->decimal('actual', 15, 2)->default(0);
            $table->decimal('baseline', 15, 2)->nullable();
            $table->string('frequency')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('ptba', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programme_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->string('status')->default('draft');
            $table->timestamp('validated_at')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['programme_id', 'year']);
        });

        Schema::create('ptba_change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ptba_id')->constrained('ptba')->cascadeOnDelete();
            $table->foreignId('requester_id')->constrained('users');
            $table->text('reason');
            $table->string('status')->default('pending');
            $table->foreignId('reviewer_id')->nullable()->constrained('users');
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_comment')->nullable();
            $table->timestamps();
        });

        Schema::create('activites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ptba_id')->constrained('ptba')->cascadeOnDelete();
            $table->foreignId('resultat_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status')->default('planned');
            $table->decimal('budget', 15, 2)->default(0);
            $table->foreignId('owner_id')->constrained('users');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'end_date']);
        });

        Schema::create('avancements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activite_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users');
            $table->decimal('rate', 5, 2);
            $table->text('comment')->nullable();
            $table->string('status')->default('pending');
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->index(['activite_id', 'status', 'created_at']);
        });

        Schema::create('budget_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activite_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('resultat_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->decimal('planned_amount', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activite_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('budget_line_id')->nullable()->constrained()->nullOnDelete();
            $table->string('label');
            $table->decimal('amount', 15, 2);
            $table->date('spent_at');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('report_templates', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->string('type');
            $table->json('configuration')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('rapports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programme_id')->constrained()->cascadeOnDelete();
            $table->foreignId('report_template_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');
            $table->string('title');
            $table->date('period_start');
            $table->date('period_end');
            $table->string('file_pdf');
            $table->string('file_excel');
            $table->foreignId('generated_by')->constrained('users');
            $table->timestamp('generated_at');
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['type', 'period_start', 'period_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rapports');
        Schema::dropIfExists('report_templates');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('budget_lines');
        Schema::dropIfExists('avancements');
        Schema::dropIfExists('activites');
        Schema::dropIfExists('ptba_change_requests');
        Schema::dropIfExists('ptba');
        Schema::dropIfExists('indicateurs');
        Schema::dropIfExists('resultats');
        Schema::dropIfExists('programmes');
    }
};
