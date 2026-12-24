<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->string('business_name')->nullable();
            $table->text('business_address')->nullable();
            $table->string('business_phone', 30)->nullable();
            $table->string('logo_path')->nullable();
        });
    }
    public function down(): void {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['business_name','business_address','business_phone','logo_path']));
    }
};
