<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->boolean('admin')->default(false));
        Schema::create('branding', function (Blueprint $t) {
            $t->id();
            $t->string('fa');
            $t->string('en');
            $t->string('logo')->nullable();
            $t->string('favicon')->nullable();
        });
        DB::table('branding')->insert(['fa' => 'طاق', 'en' => 'Taaq']);
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('icon');
            $t->boolean('last')->default(false);
        });
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained()->restrictOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->unsignedInteger('price')->nullable();
            $t->unsignedTinyInteger('discount')->default(0);
            $t->json('images');
        });
        Schema::create('feedback', function (Blueprint $t) {
            $t->id();
            $t->string('phone');
            $t->string('email');
            $t->text('message');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['feedback', 'products', 'categories', 'branding'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('admin'));
    }
};
