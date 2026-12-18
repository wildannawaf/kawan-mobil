<?php

namespace App\Services;

class ChecklistService
{
    public const GENERAL_SLUG = 'umum';

    /** @var array{categories: array<int, array<string, mixed>>, items: array<int, array<string, mixed>>}|null */
    private ?array $data = null;

    public function __construct(private readonly CatalogService $catalog)
    {
    }

    /** @return array{categories: array<int, array<string, mixed>>, items: array<int, array<string, mixed>>} */
    private function data(): array
    {
        if ($this->data === null) {
            $raw = file_get_contents(resource_path('data/checklist.json'));
            $this->data = json_decode($raw ?: '{"categories":[],"items":[]}', true) ?? ['categories' => [], 'items' => []];
        }

        return $this->data;
    }

    /** @return array{slug: string, title: string, items: array<int, array<string, mixed>>, categories: array<int, array<string, mixed>>}|null */
    public function getChecklist(string $slug): ?array
    {
        $d = $this->data();
        if ($slug === self::GENERAL_SLUG) {
            return [
                'slug' => self::GENERAL_SLUG,
                'title' => 'Checklist umum',
                'items' => $d['items'],
                'categories' => $d['categories'],
            ];
        }

        $car = $this->catalog->getCar($slug);
        if ($car === null) {
            return null;
        }

        $items = [];
        foreach ($d['categories'] as $cat) {
            foreach ($car['checklistFocus'] ?? [] as $item) {
                if ($item['category'] === $cat['id']) {
                    $items[] = $item;
                }
            }
            foreach ($d['items'] as $item) {
                if ($item['category'] === $cat['id']) {
                    $items[] = $item;
                }
            }
        }

        return [
            'slug' => $slug,
            'title' => $this->catalog->carName($car),
            'items' => $items,
            'categories' => $d['categories'],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public function getCategories(): array
    {
        return $this->data()['categories'];
    }

    /** @return array<int, array<string, mixed>> */
    public function getGeneralItems(): array
    {
        return $this->data()['items'];
    }
}
