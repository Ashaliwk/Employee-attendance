<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('department')->default('Administration');
            $t->boolean('admin')->default(false);
            $t->boolean('active')->default(true);
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('deadline', 5);
        });
        DB::table('settings')->insert(['id'=>1, 'deadline'=>'17:00']);
        foreach (['attendance','changes','tasks','reports','messages'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($table) {
                $t->id();
                $t->foreignId('user_id')->constrained();
                $t->date('day')->index();
                $t->timestamps();
                if ($table !== 'reports') $t->string('status', 24);
                if (in_array($table, ['attendance','changes'])) {
                    $t->foreignId('actor')->constrained('users');
                    $t->string('arrival', 5)->nullable();
                    $t->string('departure', 5)->nullable();
                    if ($table==='attendance') $t->unique(['user_id','day']);
                }
                if ($table==='tasks') $t->text('title');
                if ($table==='reports') {
                    $t->string('path');
                    $t->string('filename');
                }
                if ($table==='messages') {
                    $t->string('category');
                    $t->text('body');
                    $t->text('reply')->nullable();
                    $t->foreignId('reviewer')->nullable()->constrained('users');
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['attendance','changes','tasks','reports','messages','settings'] as $table)
            Schema::dropIfExists($table);
        Schema::table('users', fn(Blueprint $t) => $t->dropColumn(['department','admin','active']));
    }
};
