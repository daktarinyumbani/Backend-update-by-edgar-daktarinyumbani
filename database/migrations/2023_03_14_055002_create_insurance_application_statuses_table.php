<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInsuranceApplicationStatusesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('insurance_application_statuses', function (Blueprint $table) {
            $table->id();
            $table->integer('user_insurance_application_id');
            $table->string('flag')->nullable();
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
        Schema::dropIfExists('insurance_application_statuses');
    }
}
