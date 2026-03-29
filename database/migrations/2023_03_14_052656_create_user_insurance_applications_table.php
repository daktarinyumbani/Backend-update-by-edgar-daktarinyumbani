<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUserInsuranceApplicationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('user_insurance_applications', function (Blueprint $table) {
            
            $table->id();
            $table->integer('user_id');
            $table->integer('business_id');
            $table->string('membership_no')->nullable();
            $table->string('first_name')->nullable();
            $table->string('middle_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('nida')->nullable();
            $table->string('img_url')->nullable();
            $table->enum('application_type',['New','Verification','Renew'])->nullable();
            $table->enum('status',['Applied','Verified','Cancelled','Rejected'])->nullable();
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
        Schema::dropIfExists('user_insurance_applications');
    }
}
