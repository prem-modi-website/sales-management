<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSalesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();

            // Order Details
            $table->string('uuid',200);
            $table->string('region',200);           // Geographical region
            $table->string('country',200);          // Country name
            $table->string('item_type',200);        // Product type sold
            $table->enum('sales_channel', ['Online', 'Offline']);
            $table->enum('order_priority', ['H', 'M', 'L', 'C']);

            $table->date('order_date');
            $table->string('order_id',200)->unique();        // Unique order identifier
            $table->date('ship_date');                   // Ship date

            $table->string('units_sold',50);              // Units sold

            // // Pricing/Cost/Profit (stored as string per earlier requirement)
            $table->string('unit_price',50);
            $table->string('unit_cost',50);
            $table->string('total_revenue',50);
            $table->string('total_cost',50);
            $table->string('total_profit',50);

            // // Status flag
            $table->boolean('is_active')->default(true);
            
            // // Timestamps with CURRENT_TIMESTAMP defaults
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
        Schema::dropIfExists('sales');
    }
}
