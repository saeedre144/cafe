<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->boolean('admin')->default(false));
        Schema::create('entries', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 16);
            $t->string('name', 150);
            $t->string('slug', 180);
            $t->unique(['kind', 'slug']);
            $t->foreignId('parent_id')->nullable()->constrained('entries')->restrictOnDelete();
            $t->longText('body')->nullable();
            $t->string('meta', 320)->nullable();
            $t->json('gallery');
            $t->string('unit', 10)->default('piece');
            $t->string('species', 10)->nullable();
            $t->unsignedBigInteger('price')->default(0);
            $t->unsignedInteger('stock')->default(0);
            $t->unsignedTinyInteger('discount')->default(0);
            $t->string('link', 500)->nullable();
            $t->integer('priority')->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('media', function (Blueprint $t) {
            $t->id();
            $t->string('src')->unique();
            $t->string('alt');
            $t->string('type', 8);
        });
        Schema::create('comments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('entry_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('email');
            $t->text('text');
            $t->text('reply')->nullable();
            $t->boolean('approved')->default(false);
            $t->timestamps();
        });
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->uuid('key')->unique();
            $t->string('code')->unique();
            foreach (['name', 'phone', 'email', 'province', 'city', 'postal'] as $s) {
                $t->string($s);
            }
            $t->text('address');
            $t->text('note')->nullable();
            $t->json('lines');
            $t->unsignedBigInteger('total');
            $t->string('status')->default('pending');
            $t->string('tracking')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['orders', 'comments', 'media', 'entries'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('admin'));
    }
};
