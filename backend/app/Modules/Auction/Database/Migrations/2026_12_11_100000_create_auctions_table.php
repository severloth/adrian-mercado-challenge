<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auctions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 150);
            $table->text('description');

            $table->decimal('base_price', 12, 2);
            $table->decimal('min_increment', 12, 2);

            $table->decimal('current_price', 12, 2);
            $table->unsignedInteger('bids_count')->default(0);
            $table->foreignId('highest_bidder_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('status', 20);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->foreignId('winner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('closed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'starts_at']);
            $table->index(['status', 'ends_at']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE auctions ADD CONSTRAINT auctions_base_price_check CHECK (base_price >= 0)');
            DB::statement('ALTER TABLE auctions ADD CONSTRAINT auctions_min_increment_check CHECK (min_increment > 0)');
            DB::statement('ALTER TABLE auctions ADD CONSTRAINT auctions_current_price_check CHECK (current_price >= base_price)');
            DB::statement('ALTER TABLE auctions ADD CONSTRAINT auctions_dates_check CHECK (ends_at > starts_at)');
            DB::statement("ALTER TABLE auctions ADD CONSTRAINT auctions_status_check CHECK (status IN ('scheduled', 'active', 'finished'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('auctions');
    }
};
