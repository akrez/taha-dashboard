<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('statements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();

            // شماره صورت وضعیت
            $table->unsignedInteger('statement_number');

            // تاریخ صورت وضعیت (شمسی، Y-m-d)
            $table->string('statement_date', 10);

            $table->timestamps();
        });

        Schema::create('statement_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('statement_id')->constrained()->cascadeOnDelete();

            // نوع ردیف صورت وضعیت
            $table->string('type', 30)->index();

            // قیمت ارسالی / قیمت تاییدی (ریال) — عدد صحیح بدون اعشار
            $table->unsignedBigInteger('submitted_price');
            $table->unsignedBigInteger('approved_price');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('statement_items');
        Schema::dropIfExists('statements');
    }
};
