<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $t) {
            $t->string('start_time', 5)->nullable();
            $t->string('end_time', 5)->nullable();
            $t->string('attachment_path')->nullable();
            $t->string('attachment_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $t) {
            $t->dropColumn(['start_time', 'end_time', 'attachment_path', 'attachment_name']);
        });
    }
};
