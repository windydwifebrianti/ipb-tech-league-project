<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('budget_amount')->default(150000);
            $table->unsignedSmallInteger('period_days')->default(5);
            $table->unsignedSmallInteger('servings')->default(1);
            $table->json('preferences_json')->nullable();
            $table->json('allergens_json')->nullable();
            $table->unsignedSmallInteger('max_cooking_minutes')->default(30);
            $table->timestamps();
        });

        Schema::create('ingredients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('canonical_name')->unique();
            $table->string('category')->default('lainnya');
            $table->string('default_unit')->default('gram');
            $table->json('allergen_tags_json')->nullable();
            $table->string('emoji', 16)->nullable();
            $table->timestamps();
        });

        Schema::create('pantry_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            $table->decimal('quantity', 10, 2);
            $table->string('unit');
            $table->date('expires_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'ingredient_id']);
        });

        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->text('instructions');
            $table->unsignedSmallInteger('cooking_minutes');
            $table->unsignedSmallInteger('servings')->default(1);
            $table->string('cuisine_tag')->nullable();
            $table->string('spice_level')->default('none'); // none, mild, spicy
            $table->string('emoji', 16)->nullable();
            $table->string('source')->default('Kurasi Tim Porsi');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('recipe_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            $table->decimal('quantity', 10, 2);
            $table->string('unit');
            $table->boolean('optional')->default(false);
            $table->timestamps();
        });

        Schema::create('ingredient_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            $table->string('region')->default('Jabodetabek');
            $table->unsignedBigInteger('price_amount');
            $table->string('price_unit');
            $table->decimal('unit_quantity', 10, 2)->default(1);
            $table->string('source_name');
            $table->string('source_url')->nullable();
            $table->date('observed_at');
            $table->string('data_status')->default('simulation'); // curated, open_data, simulation
            $table->timestamps();

            $table->index(['ingredient_id', 'region']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingredient_prices');
        Schema::dropIfExists('recipe_ingredients');
        Schema::dropIfExists('recipes');
        Schema::dropIfExists('pantry_items');
        Schema::dropIfExists('ingredients');
        Schema::dropIfExists('user_preferences');
    }
};
