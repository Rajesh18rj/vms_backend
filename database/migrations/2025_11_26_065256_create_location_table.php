<?php

use App\Helper\BlueprintHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('location', function (Blueprint $table) {
            BlueprintHelper::BaseEntity($table);

            $table->uuid("floor_id")->nullable()->index();
            $table->foreign("floor_id")
                ->references("id")
                ->on("floor")
                ->onDelete("restrict");

            $table->string("name");
            $table->string("description")->nullable();
            $table->unsignedBigInteger("display_order")->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('location');
    }
};
