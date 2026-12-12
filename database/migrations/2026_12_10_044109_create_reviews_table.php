<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();

            // REF فقط: بدون foreign key لأن الجداول في قواعد بيانات ثانية
            $table->unsignedBigInteger('booking_id')->unique(); // تقييم واحد لكل حجز
            $table->unsignedBigInteger('customer_id')->index();

            $table->unsignedTinyInteger('rating'); // من 1 إلى 5 (يُتحقق منه في الـ validation)
            $table->text('comment')->nullable();

            // للإشراف: الأدمن يقدر يخفي التقييم المسيء
            $table->boolean('is_hidden')->default(false);

            $table->timestamps(); // created_at, updated_at
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
