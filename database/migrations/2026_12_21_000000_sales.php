<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entries', function (Blueprint $t) {
            $t->date('produced_on')->nullable();
            $t->date('expires_on')->nullable();
            $t->decimal('intensity', 2, 1)->nullable();
            $t->boolean('available')->default(true);
            $t->boolean('inquiry')->default(false);
        });
        Schema::create('sales_settings', function (Blueprint $t) {
            $t->id();
            $t->boolean('inquiry')->default(false);
        });
        DB::table('sales_settings')->insert(['id' => 1, 'inquiry' => false]);
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_settings');
        Schema::table('entries', fn (Blueprint $t) => $t->dropColumn(['produced_on', 'expires_on', 'intensity', 'available', 'inquiry']));
    }
};
