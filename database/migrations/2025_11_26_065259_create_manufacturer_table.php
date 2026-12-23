<?php

use App\Helper\BlueprintHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manufacturer', function (Blueprint $table) {
            BlueprintHelper::BaseEntity($table);

            $table->string("name");
            $table->string("mainstream_url")->nullable();
            $table->string("substream_url")->nullable();
            $table->string("mobile_url")->nullable();
            $table->unsignedBigInteger("display_order")->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manufacturer');
    }
};
