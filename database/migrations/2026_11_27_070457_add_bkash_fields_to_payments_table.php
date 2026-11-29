
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {

            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('purpose')->default('registration');

            $table->decimal('amount', 10, 2)->default(1000);

            $table->string('transaction_id')->nullable()->unique();

            $table->string('sender_number')->nullable();

            $table->string('screenshot_path')->nullable();

            $table->enum('status', [
                'pending',
                'successful',
                'failed',
            ])->default('pending');

            $table->timestamp('paid_at')->nullable();

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('verified_at')->nullable();

            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
