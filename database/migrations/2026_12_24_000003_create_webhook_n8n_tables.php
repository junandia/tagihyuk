<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('webhook_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('event', 60)->index();
            $table->uuid('event_id')->unique();
            // Kunci anti-dobel untuk event yang hanya boleh terkirim sekali
            // (invoice.lunas, invoice.jatuh_tempo per tahap). Null = boleh berulang.
            $table->string('dedupe_key')->nullable()->unique();
            $table->json('payload');
            $table->string('status', 20)->default('pending')->index(); // pending|sent|failed
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->text('response')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index(['invoice_id','created_at']);
        });
        Schema::create('invoice_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            // Hanya hash SHA-256 token yang disimpan; token mentah hanya ada di link.
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->index(['invoice_id','expires_at']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('invoice_access_tokens');
        Schema::dropIfExists('webhook_deliveries');
    }
};
