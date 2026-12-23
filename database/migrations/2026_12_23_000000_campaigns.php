<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entries', function (Blueprint $t) {
            $t->boolean('grindable')->default(false);
            $t->unsignedTinyInteger('arabica')->nullable();
            $t->boolean('powder')->default(false);
        });
        Schema::create('campaigns', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->unsignedTinyInteger('percent');
            $t->unsignedBigInteger('minimum');
            $t->dateTime('starts');
            $t->dateTime('ends');
            $t->boolean('active')->default(false);
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->string('campaign')->nullable();
            $t->unsignedBigInteger('saving')->default(0);
            $t->unsignedTinyInteger('percent')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaigns');
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['campaign', 'saving', 'percent']));
        Schema::table('entries', fn (Blueprint $t) => $t->dropColumn(['grindable', 'arabica', 'powder']));
    }
};
