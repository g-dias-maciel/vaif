<?php

namespace Tests\Feature;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Tests\TestCase;

class PaginationViewTest extends TestCase
{
    public function test_default_pagination_uses_the_crm_styles(): void
    {
        $items = Collection::make(range(1, 50))->forPage(1, 40);
        $paginator = new LengthAwarePaginator($items, 50, 40, 1, [
            'path' => '/finance/clients',
        ]);

        $html = (string) $paginator->links();

        $this->assertStringContainsString('pagination__links', $html);
        $this->assertStringContainsString('1–40 de 50', $html);
        $this->assertStringContainsString('aria-label="Próxima página"', $html);
        $this->assertStringNotContainsString('w-5 h-5', $html);
    }
}
