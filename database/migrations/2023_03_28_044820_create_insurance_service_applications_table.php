<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInsuranceServiceApplicationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('insurance_service_applications', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id');
            $table->integer('business_id');
            $table->decimal('amount',19,2);
            $table->decimal('approved_amount',19,2)->default(0); // amount isurance has agreed for all the services.
            $table->decimal('paid_amount',19,2)->default(0);//by isurance company.
            $table->enum('status',['Requested','Pending','Accepted','Rejected'])->nullable(); //request status
            $table->enum('payment_status',['Not paid','Paid','Incomplete'])->nullable(); //insuarance payment status
            $table->dateTime('payment_date');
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
        Schema::dropIfExists('insurance_service_applications');
    }
}
