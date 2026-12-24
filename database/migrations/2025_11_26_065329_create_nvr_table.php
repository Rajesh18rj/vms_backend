<?php

use App\Helper\BlueprintHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nvr', function (Blueprint $table) {
            BlueprintHelper::BaseEntity($table);

            $table->string("asset_number")->nullable();
            $table->string("serial_number")->nullable();
            $table->string("model_name")->nullable();

            $table->uuid("manufacturer_id")->nullable()->index();
            $table->foreign("manufacturer_id")
                ->references("id")
                ->on("manufacturer")
                ->onDelete("restrict");

            $table->string("ip_address")->nullable();

            $table->string("username")->nullable();
            $table->string("password")->nullable();

            $table->uuid("location_id")->nullable()->index();
            $table->foreign("location_id")
                ->references("id")
                ->on("location")
                ->onDelete("restrict");

            $table->date("installed_date")->nullable();

            $table->unsignedBigInteger("display_order")->default(0);

            $table->string("username")->nullable();
            $table->string("password")->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nvr');
    }
};
