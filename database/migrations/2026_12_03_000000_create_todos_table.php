<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The list fu-todo ships with, top-down as it should read on the page.
     */
    private const STARTERS = [
        'Have fun together',
        'Explore what you can do together',
        'Make it about just the two of you',
        'Give the relationship more',
        'Realize the moment has arrived',
    ];

    public function up(): void
    {
        Schema::create('todos', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 200);
            $table->boolean('done')->default(false);
            $table->timestamps();
        });

        // Seeded here rather than in a seeder so it happens exactly once:
        // clearing the list must not bring these back. Reversed because the
        // list shows newest first and these should read top-down.
        $now = now();

        DB::table('todos')->insert(array_map(
            fn (string $title): array => [
                'title' => $title,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            array_reverse(self::STARTERS),
        ));
    }

    public function down(): void
    {
        Schema::dropIfExists('todos');
    }
};
