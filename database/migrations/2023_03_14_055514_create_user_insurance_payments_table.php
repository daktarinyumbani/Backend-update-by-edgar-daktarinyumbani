<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUserInsurancePaymentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('user_insurance_payments', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id');
            $table->integer('user_insurance_application_id');
            $table->decimal('amount',19,2);
            $table->enum('status',['unpaid','incomplete','paid'])->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('user_insurance_payments');
    }
}
