<?php

namespace Tests\Feature\Support;

use App\Support\Fmt;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class ExcerptTest extends TestCase
{
    #[TestDox('Описание обрезается по границе слова без порчи кириллицы')]
    public function test_excerpt_keeps_valid_utf8(): void
    {
        $text = 'Собираем мусор и сухой мусор и опять мусор и ещё мусор и снова сор сор сор';

        $excerpt = Fmt::excerpt($text, 30);

        $this->assertTrue(mb_check_encoding($excerpt, 'UTF-8'));
        $this->assertSame('Собираем мусор и сухой мусор…', $excerpt);
        $this->assertLessThanOrEqual(30, mb_strlen($excerpt));
    }

    #[TestDox('Meta description: без HTML-тегов и не длиннее 160 символов')]
    public function test_meta_description_rules(): void
    {
        $html = '<p>'.str_repeat('Уборка парка <b>и</b> сквера, ', 20).'</p>';

        $excerpt = Fmt::excerpt($html, 160);

        $this->assertStringNotContainsString('<', $excerpt);
        $this->assertLessThanOrEqual(160, mb_strlen($excerpt));
        $this->assertStringEndsWith('…', $excerpt);
        $this->assertTrue(mb_check_encoding($excerpt, 'UTF-8'));
    }
}
