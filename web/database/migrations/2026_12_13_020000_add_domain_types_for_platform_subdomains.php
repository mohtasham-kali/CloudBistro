<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void { Schema::table('tenant_domains',function(Blueprint $table):void{$table->string('domain_type',32)->default('custom')->after('domain');}); }
 public function down():void { Schema::table('tenant_domains',function(Blueprint $table):void{$table->dropColumn('domain_type');}); }
};