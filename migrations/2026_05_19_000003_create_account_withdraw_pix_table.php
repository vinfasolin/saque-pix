<?php

declare(strict_types=1);

use Hyperf\Database\Migrations\Migration;
use Hyperf\Database\Schema\Blueprint;
use Hyperf\Database\Schema\Schema;

class CreateAccountWithdrawPixTable extends Migration
{
    public function up(): void
    {
        Schema::create('account_withdraw_pix', function (Blueprint $table): void {
            $table->char('account_withdraw_id', 36)->primary();
            $table->string('type', 30);
            $table->string('key', 255);
            $table->timestamps();

            $table->foreign('account_withdraw_id', 'fk_account_withdraw_pix_withdraw_id')
                ->references('id')
                ->on('account_withdraw')
                ->onDelete('cascade');

            $table->index(['type', 'key'], 'idx_account_withdraw_pix_type_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_withdraw_pix');
    }
}
