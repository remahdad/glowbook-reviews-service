<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_reports', function (Blueprint $table) {
            $table->id();

            // FK حقيقي: نفس قاعدة البيانات (reviews_db)
            $table->foreignId('review_id')->constrained('reviews')->cascadeOnDelete();

            // REF فقط: المستخدم في users_db
            $table->unsignedBigInteger('reporter_id')->index();

            $table->string('reason');
            $table->enum('status', ['pending', 'reviewed', 'dismissed'])->default('pending');

            $table->timestamps();

            // نفس المستخدم ما يبلّغ عن نفس التقييم مرتين
            $table->unique(['review_id', 'reporter_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_reports');
    }
};
