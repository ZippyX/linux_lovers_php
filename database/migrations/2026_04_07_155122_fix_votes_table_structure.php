<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class FixVotesTableStructure extends Migration
{
    public function up()
    {
        // Удаляем старые таблицы, если они существуют
        Schema::dropIfExists('Items');
        Schema::dropIfExists('Votes');
        
        // Создаем таблицу Votes заново
        Schema::create('Votes', function (Blueprint $table) {
            $table->id('ID');
            $table->timestamps();
        });
        
        // Создаем таблицу Items с правильным названием столбца
        Schema::create('Items', function (Blueprint $table) {
            $table->id('ID');
            $table->string('Title', 255);
            $table->unsignedBigInteger('Votes_ID'); // Исправлено: Votes_ID вместо Votes_ID
            $table->timestamps();
            
            // Внешний ключ
            $table->foreign('Votes_ID')->references('ID')->on('Votes')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('Items');
        Schema::dropIfExists('Votes');
    }
}