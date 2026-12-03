<?php

namespace App\Services;

use App\Models\Tag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TaggingService
{
    public function sync(Model $model, ?string $input): void
    {
        $names = collect(explode(',', (string) $input))
            ->map(fn (string $name) => trim($name))
            ->filter()
            ->map(fn (string $name) => Str::limit($name, 50, ''))
            ->unique(fn (string $name) => mb_strtolower($name))
            ->take(20)
            ->values();

        $tagIds = $names->map(fn (string $name) => Tag::query()->firstOrCreate(
            ['name' => $name],
            ['name' => $name]
        )->id);

        $model->tags()->sync($tagIds);
    }
}
