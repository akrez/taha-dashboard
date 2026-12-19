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
        // ستون «ترتیب» دیگر استفاده نمی‌شود؛ ابتدا ایندکسش را حذف می‌کنیم.
        Schema::table('news', function (Blueprint $table) {
            $table->dropIndex(['sort_order']);
        });

        // «ترتیب» و «نمایش» جای خود را به تاریخ انقضا داده‌اند.
        Schema::table('news', function (Blueprint $table) {
            $table->dropColumn(['sort_order', 'is_visible']);
        });

        // تاریخ‌ها از «تاریخ» به «تاریخ و ساعت» تغییر می‌کنند.
        Schema::table('news', function (Blueprint $table) {
            $table->dateTime('publish_date')->nullable()->change();
        });

        // بدون تاریخ انقضا یعنی خبر همیشه نمایش داده می‌شود.
        Schema::table('news', function (Blueprint $table) {
            $table->dateTime('expiry_date')->nullable();
            $table->index('expiry_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('news', function (Blueprint $table) {
            $table->dropIndex(['expiry_date']);
            $table->dropColumn('expiry_date');
        });

        Schema::table('news', function (Blueprint $table) {
            $table->date('publish_date')->nullable()->change();
        });

        Schema::table('news', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(false);
            $table->index('sort_order');
        });
    }
};
