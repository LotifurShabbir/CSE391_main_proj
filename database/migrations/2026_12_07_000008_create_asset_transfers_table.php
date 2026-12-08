<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 2-step transfer: the asset stays in from_store until the transfer is accepted.
        Schema::create('asset_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets');
            $table->foreignId('from_store_id')->constrained('stores');
            $table->foreignId('to_store_id')->constrained('stores');
            $table->foreignId('initiated_by')->constrained('users');
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->enum('status', ['pending', 'accepted', 'rejected'])->default('pending')->index();
            $table->text('remarks')->nullable();
            $table->timestamp('initiated_at')->useCurrent();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_transfers');
    }
};
