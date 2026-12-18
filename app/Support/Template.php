<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

class Template
{
    /**
     * @param  array{href?: string|null, route?: string|null}  $item
     */
    public function href(array $item): string
    {
        if (filled($item['href'] ?? null)) {
            return $item['href'];
        }

        $route = $item['route'] ?? null;

        return filled($route) && Route::has($route)
            ? route($route)
            : '#';
    }

    /**
     * @param  array{can?: string|null}  $item
     */
    public function isAllowed(array $item): bool
    {
        $ability = $item['can'] ?? null;

        if (blank($ability) || ! Gate::has($ability)) {
            return true;
        }

        return Gate::allows($ability);
    }

    /**
     * @return array{title: ?string, heading: string, description: ?string}
     */
    public function currentPage(): array
    {
        $entry = $this->findMatchingEntry(config('dashboard.sidebar', []))
            ?? $this->findMatchingEntry(config('dashboard.auth', []));

        $title = $entry['title'] ?? null;

        return [
            'title' => $title,
            'heading' => $entry['heading'] ?? $title ?? (string) config('app.name'),
            'description' => $entry['description'] ?? null,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>|null  $entries
     * @return array<int, array{type: 'nav', items: array<int, array<string, mixed>>}|array{type: 'spacer'}>
     */
    public function sidebarSections(?array $entries = null): array
    {
        $entries ??= config('dashboard.sidebar', []);

        $sections = [];
        $currentSection = [];

        foreach ($entries as $entry) {
            if (! $this->isAllowed($entry)) {
                continue;
            }

            if (($entry['type'] ?? null) === 'spacer') {
                if ($currentSection !== []) {
                    $sections[] = ['type' => 'nav', 'items' => $currentSection];
                    $currentSection = [];
                }

                $sections[] = ['type' => 'spacer'];

                continue;
            }

            $normalized = $this->normalizeSidebarEntry($entry);

            if ($normalized !== null) {
                $currentSection[] = $normalized;
            }
        }

        if ($currentSection !== []) {
            $sections[] = ['type' => 'nav', 'items' => $currentSection];
        }

        return $sections;
    }

    /**
     * @param  array<int|string, mixed>  $entries
     * @return array<string, mixed>|null
     */
    private function findMatchingEntry(array $entries): ?array
    {
        foreach ($entries as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $route = $entry['route'] ?? null;

            if (filled($route) && request()->routeIs($route)) {
                return $entry;
            }

            if (isset($entry['items']) && is_array($entry['items'])) {
                $match = $this->findMatchingEntry($entry['items']);

                if ($match !== null) {
                    return $match;
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $entry
     * @return array<string, mixed>|null
     */
    private function normalizeSidebarEntry(array $entry): ?array
    {
        $type = $entry['type'] ?? null;

        if ($type === 'drop') {
            $dropItems = collect($this->childEntries($entry))
                ->filter(fn (array $child): bool => ($child['type'] ?? 'drop-item') === 'drop-item')
                ->filter($this->isAllowed(...))
                ->values()
                ->all();

            if ($dropItems === []) {
                return null;
            }

            $entry['items'] = $dropItems;

            return $entry;
        }

        if ($type === 'group') {
            $groupItems = collect($this->childEntries($entry))
                ->filter($this->isAllowed(...))
                ->map(fn (array $child): ?array => $this->normalizeSidebarEntry($child))
                ->filter()
                ->values()
                ->all();

            if ($groupItems === []) {
                return null;
            }

            $entry['items'] = $groupItems;

            return $entry;
        }

        return $entry;
    }

    /**
     * @param  array<string, mixed>  $entry
     * @return array<int, array<string, mixed>>
     */
    private function childEntries(array $entry): array
    {
        $items = $entry['items'] ?? [];

        return is_array($items) ? array_values(array_filter($items, is_array(...))) : [];
    }
}
