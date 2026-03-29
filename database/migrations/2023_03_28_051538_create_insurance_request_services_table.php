<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInsuranceRequestServicesTable extends Migration

{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    
    {
        Schema::create('insurance_request_services', function (Blueprint $table) {
            $table->id();
            $table->integer('insurance_service_application_id');
            $table->string('service_name');
            $table->decimal('amount',19,2);
            $table->decimal('approved_amount',19,2)->default(0); 
            $table->integer('service_provided_by');
            $table->integer('approved_by')->nullable();
            $table->dateTime('approved_date')->nullable();
            $table->dateTime('payment_date')->nullable();
            $table->enum('payment_status',['Not paid','Paid','Incomplete'])->nullable();
            $table->string('service_type');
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
        Schema::dropIfExists('insurance_request_services');
    }
}
