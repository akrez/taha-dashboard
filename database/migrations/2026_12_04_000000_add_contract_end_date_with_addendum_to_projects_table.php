<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            // تاریخ خاتمه با الحاقیه (شمسی، Y-m-d) — به صورت دستی وارد می‌شود
            $table->string('contract_end_date_with_addendum', 10)
                ->nullable()
                ->after('extended_contract_end_date');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('contract_end_date_with_addendum');
        });
    }
};
