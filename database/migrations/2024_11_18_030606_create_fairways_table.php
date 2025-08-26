<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('fairways', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fairwaytype_id')->constrained('fairway_types')->onUpdate('cascade')->onDelete('restrict'); 
            $table->integer('number')->unsigned(); // 球道編號（例如：1、2、3...）
            $table->string('floor')->comment("樓層");
            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fairways');
    }
};
