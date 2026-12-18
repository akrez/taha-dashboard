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
        Schema::create('news', function (Blueprint $table) {
            $table->id();
            $table->char('file_hash', 64)->nullable();
            $table->string('title');
            $table->string('short_description')->nullable();
            $table->text('description')->nullable();
            // تاریخ انتشار به‌صورت میلادی ذخیره می‌شود و در فرانت با تاریخ‌سنج شمسی نمایش داده می‌شود.
            $table->date('publish_date')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(false);
            $table->boolean('show_on_home')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->foreign('file_hash')->on('files')->references('hash');
            $table->index('sort_order');
            $table->index('publish_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('news');
    }
};
