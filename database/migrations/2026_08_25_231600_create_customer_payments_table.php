<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCustomerPaymentsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('customer_payments')) {
            return;
        }

        Schema::create('customer_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('id_penjualan')->nullable();
            $table->unsignedInteger('id_member');
            $table->decimal('amount', 15, 2);
            $table->string('payment_method', 32)->default('Cash');
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('payment_date');
            $table->unsignedBigInteger('received_by')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->boolean('is_initial')->default(false);
            $table->timestamps();

            $table->index('id_penjualan');
            $table->index(['id_member', 'payment_date']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('customer_payments');
    }
}
