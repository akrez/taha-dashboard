<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // داده‌های قبلی نوع پروژه از ساختار تک‌مقداری به آرایه‌ای تغییر می‌کند.
        DB::table('projects')->update(['project_type' => null]);

        Schema::table('projects', function (Blueprint $table) {
            $table->json('project_type')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('projects')->update(['project_type' => null]);

        Schema::table('projects', function (Blueprint $table) {
            $table->string('project_type', 20)->nullable()->change();
        });
    }
};
