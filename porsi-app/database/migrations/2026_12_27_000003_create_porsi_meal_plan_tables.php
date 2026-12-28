<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meal_plan_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agent_run_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('parent_draft_id')->nullable()->constrained('meal_plan_drafts')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->string('status')->default('requested'); // requested, planning, awaiting_approval, revision_requested, rejected, failed, approved, committed
            $table->json('request_json')->nullable();
            $table->json('summary_json')->nullable();
            $table->json('grocery_breakdown_json')->nullable();
            $table->unsignedBigInteger('estimated_total')->default(0);
            $table->unsignedBigInteger('budget_amount')->default(0);
            $table->string('price_data_status')->default('simulation');
            $table->json('warnings_json')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('meal_plan_draft_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('draft_id')->constrained('meal_plan_drafts')->cascadeOnDelete();
            $table->unsignedSmallInteger('day_number');
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('servings')->default(1);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('meal_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_draft_id')->unique()->constrained('meal_plan_drafts')->cascadeOnDelete();
            $table->string('title');
            $table->unsignedSmallInteger('period_days')->default(5);
            $table->unsignedSmallInteger('servings')->default(1);
            $table->unsignedBigInteger('budget_amount')->default(0);
            $table->unsignedBigInteger('estimated_total')->default(0);
            $table->string('price_data_status')->default('simulation');
            $table->timestamp('approved_at');
            $table->timestamps();
        });

        Schema::create('meal_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meal_plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('day_number');
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('servings')->default(1);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('grocery_list_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meal_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            $table->decimal('quantity', 10, 2);
            $table->string('unit');
            $table->unsignedBigInteger('estimated_price')->nullable();
            $table->string('price_status')->default('simulation'); // curated, open_data, simulation, missing
            $table->string('source_name')->nullable();
            $table->date('observed_at')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grocery_list_items');
        Schema::dropIfExists('meal_plan_items');
        Schema::dropIfExists('meal_plans');
        Schema::dropIfExists('meal_plan_draft_items');
        Schema::dropIfExists('meal_plan_drafts');
    }
};
