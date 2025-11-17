<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFailedOrDuplicateOrdersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('failed_or_duplicate_orders', function (Blueprint $table) {
            $table->id();

            // Store all fields of the order to debug later
            $table->string('uuid',200)->nullable();
            $table->string('order_id',200)->nullable();
            $table->string('region',200)->nullable();
            $table->string('country',200)->nullable();
            $table->string('item_type',200)->nullable();
            $table->enum('sales_channel', ['Online', 'Offline'])->nullable();
            $table->enum('order_priority', ['H', 'M', 'L', 'C'])->nullable();
            $table->date('order_date')->nullable();
            $table->date('ship_date')->nullable();
            $table->string('units_sold',50)->nullable();
            $table->string('unit_price',50)->nullable();
            $table->string('unit_cost',50)->nullable();
            $table->string('total_revenue',50)->nullable();
            $table->string('total_cost',50)->nullable();
            $table->string('total_profit',50)->nullable();

            // Reason for failure (duplicate, invalid data, etc.)
            $table->string('error_reason',300)->nullable();

            // Status flag
            $table->boolean('is_active')->default(true);

            // Timestamps
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('failed_or_duplicate_orders');
    }
}
