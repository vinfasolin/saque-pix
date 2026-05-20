<?php

declare(strict_types=1);

use Hyperf\Database\Migrations\Migration;
use Hyperf\Database\Schema\Blueprint;
use Hyperf\Database\Schema\Schema;

class CreateAccountWithdrawTable extends Migration
{
    public function up(): void
    {
        Schema::create('account_withdraw', function (Blueprint $table): void {
            $table->char('id', 36)->primary();
            $table->char('account_id', 36);
            $table->string('method', 30);
            $table->decimal('amount', 15, 2);
            $table->boolean('scheduled')->default(false);
            $table->dateTime('scheduled_for')->nullable();
            $table->boolean('done')->default(false);
            $table->boolean('error')->default(false);
            $table->string('error_reason', 255)->nullable();
            $table->dateTime('processed_at')->nullable();
            $table->boolean('email_sent')->default(false);
            $table->string('email_error', 255)->nullable();
            $table->timestamps();

            $table->foreign('account_id', 'fk_account_withdraw_account_id')
                ->references('id')
                ->on('account')
                ->onDelete('restrict');

            $table->index(['account_id'], 'idx_account_withdraw_account_id');
            $table->index(['scheduled', 'done', 'scheduled_for'], 'idx_account_withdraw_scheduled_pending');
            $table->index(['done', 'error'], 'idx_account_withdraw_done_error');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_withdraw');
    }
}
