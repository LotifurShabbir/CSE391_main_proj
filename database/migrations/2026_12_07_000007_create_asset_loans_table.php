<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets');
            $table->foreignId('store_id')->constrained('stores');
            $table->foreignId('staff_user_id')->constrained('users');
            $table->foreignId('assigned_by')->constrained('users');
            $table->dateTime('loaned_at');
            $table->date('expected_return_date')->nullable();
            $table->dateTime('returned_at')->nullable();
            $table->string('return_condition')->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['active', 'returned'])->default('active')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_loans');
    }
};
