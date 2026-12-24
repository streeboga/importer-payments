<?php

declare(strict_types=1);

use App\Enums\DealStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('importer_id')->constrained();
            $table->foreignId('exporter_id')->constrained();
            $table->unsignedBigInteger('amount_cny_fen');
            $table->unsignedBigInteger('amount_rub_kopeks');
            $table->string('status')->default(DealStatus::Pending->value)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deals');
    }
};
