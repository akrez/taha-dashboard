<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('addenda', function (Blueprint $table) {
            // واحد ارزی الحاقیه
            $table->string('currency_unit', 10)
                ->nullable()
                ->after('amount_currency');
        });
    }

    public function down(): void
    {
        Schema::table('addenda', function (Blueprint $table) {
            $table->dropColumn('currency_unit');
        });
    }
};
