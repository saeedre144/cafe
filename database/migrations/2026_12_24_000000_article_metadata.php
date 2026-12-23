<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
 public function up():void{
 Schema::table('entries',function(Blueprint $t){
 $t->string('seo_title',150)->nullable();
 $t->string('author',100)->nullable();
 $t->string('topic',80)->nullable();
 $t->dateTime('published_at')->nullable();
 });
 DB::table('entries')->where('kind','blog')->where('active',true)->update(['published_at'=>DB::raw('created_at')]);
 }
 public function down():void{
 Schema::table('entries',fn(Blueprint $t)=>$t->dropColumn(['seo_title','author','topic','published_at']));
 }
};
