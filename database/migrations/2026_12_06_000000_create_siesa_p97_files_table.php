<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('siesa_p97_files', function (Blueprint $table) {
            $table->id();
            $table->string('file_name', 255);
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('processed_at');
            $table->timestamps();

            $table->index('generated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('siesa_p97_files');
    }
};
