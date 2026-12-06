<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** The three fixed lists filled by seed.sql: categories, paper sizes, paper types. */
final class Catalog extends Model
{
    public function categories(): array
    {
        return $this->all('SELECT * FROM service_categories ORDER BY category_id');
    }

    public function sizes(): array
    {
        return $this->all('SELECT * FROM paper_sizes ORDER BY paper_size_id');
    }

    public function types(): array
    {
        return $this->all('SELECT * FROM paper_types ORDER BY paper_type_id');
    }

    public function categoryExists(int $categoryId): bool
    {
        return $this->value('SELECT 1 FROM service_categories WHERE category_id = ?', [$categoryId]) !== null;
    }

    public function paperExists(int $sizeId, int $typeId): bool
    {
        return $this->value(
            'SELECT 1 FROM paper_sizes ps, paper_types pt WHERE ps.paper_size_id = ? AND pt.paper_type_id = ?',
            [$sizeId, $typeId]
        ) !== null;
    }
}
