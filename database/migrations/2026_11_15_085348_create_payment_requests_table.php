<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_requests', function (Blueprint $table) {
            $table->id();

            $table->string('request_number')->unique();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('region_id')
                ->constrained('regions')
                ->restrictOnDelete();

            $table->foreignId('project_id')
                ->constrained('projects')
                ->restrictOnDelete();

            $table->foreignId('request_type_id')
                ->constrained('request_types')
                ->restrictOnDelete();

            $table->decimal('amount', 15, 2);

            $table->string('recipient_name');
            $table->string('bank_name');
            $table->string('account_number');

            $table->text('activity_description');

            $table->string('status', 50)->default('submitted');

            $table->unsignedInteger('submission_cycle')->default(1);

            $table->timestamp('submitted_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_requests');
    }
};
