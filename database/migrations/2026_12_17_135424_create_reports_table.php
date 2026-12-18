<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Every foreign key is ON DELETE RESTRICT: nothing is ever deleted.
     */
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->enum('type', ['lost', 'found']);
            $table->string('description', 255);
            $table->string('location', 100);
            $table->date('event_date');
            $table->string('photo_path')->nullable();
            $table->text('hidden_details')->nullable();
            $table->enum('status', ['open', 'closed', 'awaiting_dropoff', 'in_custody', 'returned', 'cancelled']);
            $table->foreignId('received_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('custody_at')->nullable();
            $table->timestamps();

            $table->index(['type', 'status', 'category_id', 'event_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
