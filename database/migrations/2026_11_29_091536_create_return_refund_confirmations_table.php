
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('return_refund_confirmations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('return_request_id')
                ->unique('uq_return_refund_request')
                ->constrained('return_requests');

            $table->string('reference', 100)
                ->unique('uq_return_refund_reference');

            $table->unsignedBigInteger('amount');

            $table->foreignId('confirmed_by')
                ->constrained('users');

            $table->timestamp('confirmed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_refund_confirmations');
    }
};
