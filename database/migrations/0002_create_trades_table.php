<?php
// database/migrations/0002_create_trades_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('broker_trade_id')->nullable();
            $table->string('symbol', 30);
            $table->enum('side', ['buy', 'sell']);
            $table->enum('type', ['market', 'limit', 'stop', 'stop_limit'])->default('market');
            $table->enum('status', ['open', 'closed', 'cancelled'])->default('open');

            $table->decimal('quantity', 18, 8)->default(0);
            $table->decimal('entry_price', 18, 8)->default(0);
            $table->decimal('exit_price', 18, 8)->nullable();
            $table->decimal('current_price', 18, 8)->nullable();

            $table->decimal('pnl', 18, 2)->nullable();
            $table->decimal('pnl_percent', 10, 4)->nullable();
            $table->decimal('fee', 18, 8)->default(0);

            $table->string('broker')->default('demo');
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->text('notes')->nullable();
            $table->json('raw_data')->nullable();

            $table->timestamps();

            $table->unique(['user_id', 'broker_trade_id', 'broker']);
            $table->index(['user_id', 'status', 'closed_at']);
            $table->index(['user_id', 'symbol']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trades');
    }
};
