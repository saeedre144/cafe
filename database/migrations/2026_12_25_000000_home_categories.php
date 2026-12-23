<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_settings', function (Blueprint $t) {
            $t->foreignId('home_category_id')->nullable()->constrained('entries')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sales_settings', fn (Blueprint $t) => $t->dropConstrainedForeignId('home_category_id'));
    }
};
