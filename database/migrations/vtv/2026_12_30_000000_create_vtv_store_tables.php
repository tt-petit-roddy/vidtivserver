<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'vtv_store';

    public function up()
    {
        foreach (['store_channels', 'store_videos', 'store_users'] as $name) {
            Schema::connection($this->connection)->create($name, function (Blueprint $table) {
                $table->string('id')->primary();
                $table->text('payload');
            });
        }

        Schema::connection($this->connection)->create('channel_videos', function (Blueprint $table) {
            $table->string('channel_id')->primary();
            $table->unsignedBigInteger('count');
        });
    }

    public function down()
    {
        foreach (['channel_videos', 'store_users', 'store_videos', 'store_channels'] as $name) {
            Schema::connection($this->connection)->dropIfExists($name);
        }
    }
};
