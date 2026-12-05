<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_errors', function (Blueprint $table): void {
            $table->id();
            $table->foreignUlid('import_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('line');
            $table->string('external_id')->nullable();
            $table->text('reason');
            $table->timestamps();

            $table->index(['import_id', 'line']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_errors');
    }
};
