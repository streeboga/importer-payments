<?php

declare(strict_types=1);

use App\Enums\PaymentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('deal_id')->unique()->constrained();
            $table->foreignId('importer_id')->constrained();
            $table->unsignedBigInteger('amount_rub_kopeks');
            $table->unsignedBigInteger('amount_cny_fen');
            $table->string('idempotency_key')->unique();
            $table->string('status')->default(PaymentStatus::Pending->value)->index();
            $table->string('bank_transfer_id')->nullable()->unique();
            $table->string('error_code')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
