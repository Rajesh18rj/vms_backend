<?php

use App\Helper\BlueprintHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('camera', function (Blueprint $table) {
            BlueprintHelper::BaseEntity($table);

            $table->string("name");
            $table->string("serial_number")->nullable();
            $table->string("model_number")->nullable();

            $table->uuid("manufacturer_id")->nullable()->index();
            $table->foreign("manufacturer_id")
                ->references("id")
                ->on("manufacturer")
                ->onDelete("restrict");

            $table->uuid("branch_id")->nullable()->index();
            $table->foreign("branch_id")
                ->references("id")
                ->on("branch")
                ->onDelete("restrict");

            $table->uuid("nvr_id")->nullable()->index();
            $table->foreign("nvr_id")
                ->references("id")
                ->on("nvr")
                ->onDelete("restrict");

            $table->string("ip_address")->nullable();
            $table->unsignedInteger("port")->nullable();
            $table->string("camera_type")->nullable();

            $table->uuid("location_id")->nullable()->index();
            $table->foreign("location_id")
                ->references("id")
                ->on("location")
                ->onDelete("restrict");

            $table->date("installed_date")->nullable();
            $table->string("streaming_type")->nullable();
            $table->text("streaming_url")->nullable();

            $table->decimal("latitude", 10, 7)->nullable();
            $table->decimal("longitude", 10, 7)->nullable();

            $table->unsignedBigInteger("display_order")->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('camera');
    }
};
