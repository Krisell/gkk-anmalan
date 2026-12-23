<?php

namespace App\Support;

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;

class PageCode
{
    private static ?array $files = null;

    /**
     * The Vue files of the components in the HTML that app.js loads on demand. When the page asks for them itself, they
     * are loaded together with app.js and not after it.
     */
    public static function in(string $html): array
    {
        if (Vite::isRunningHot()) {
            return [];
        }

        \preg_match_all('/<gkk-([a-z-]+)/', $html, $components);

        return collect($components[1])->map(fn ($name) => self::files()[Str::studly($name)] ?? null)->filter()->unique()->values()->all();
    }

    /** For example ['Events' => 'resources/js/components/Events.vue'] */
    private static function files(): array
    {
        $manifest = public_path('build/manifest.json');

        return self::$files ??= \is_file($manifest)
            ? collect(\json_decode(\file_get_contents($manifest), true))
                ->filter(fn ($file, $path) => ($file['isDynamicEntry'] ?? false) && \str_ends_with($path, '.vue'))
                ->keys()->keyBy(fn ($path) => \basename($path, '.vue'))->all()
            : [];
    }
}
