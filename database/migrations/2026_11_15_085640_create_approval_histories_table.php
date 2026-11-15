<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_histories', function (Blueprint $table) {
            $table->id();

            $table->foreignId('payment_request_id')
                ->constrained('payment_requests')
                ->restrictOnDelete();

            $table->foreignId('approver_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('stage', 50);
            $table->string('action', 50);

            $table->text('notes')->nullable();

            $table->string('signature_path')->nullable();

            $table->unsignedInteger('cycle_number')->default(1);

            $table->timestamp('acted_at');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_histories');
    }
};
