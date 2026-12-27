<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booths', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('name');
            $table->boolean('is_open')->default(true);
            $table->timestamps();
        });

        Schema::create('booth_user', function (Blueprint $table) {
            $table->foreignId('booth_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['booth_id', 'user_id']);
        });

        Schema::create('booth_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booth_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('points');
            $table->timestamps();
        });

        Schema::table('point_transactions', function (Blueprint $table) {
            $table->foreignId('booth_id')->nullable()->constrained()->restrictOnDelete();
            // A copy of the item's name, so history survives item changes.
            $table->string('item')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('point_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('booth_id');
            $table->dropColumn('item');
        });

        Schema::dropIfExists('booth_items');
        Schema::dropIfExists('booth_user');
        Schema::dropIfExists('booths');
    }
};
