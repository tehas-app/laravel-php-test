<?php

namespace Tests\Unit;

use App\Models\Todo;
use Tests\TestCase;

class TodoTest extends TestCase
{
    public function test_titles_are_trimmed_and_capped(): void
    {
        $this->assertSame('milk', Todo::cleanTitle('  milk  '));

        $capped = Todo::cleanTitle(str_repeat('x', 300));
        $this->assertNotNull($capped);
        $this->assertSame(Todo::MAX_TITLE_CHARS, mb_strlen($capped));
    }

    public function test_blank_and_nul_only_titles_are_rejected(): void
    {
        $this->assertNull(Todo::cleanTitle('   '));
        $this->assertNull(Todo::cleanTitle("\0"));
        $this->assertSame('ab', Todo::cleanTitle("a\0b"));
    }
}
