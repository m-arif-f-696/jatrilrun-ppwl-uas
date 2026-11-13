<?php

namespace Database\Seeders\Concerns;

use Illuminate\Support\Facades\Storage;

trait CreatesDemoAssets
{
    private function asset(string $path, string $color, string $label): string
    {
        if (! Storage::disk('public')->exists($path)) {
            $svg = sprintf(
                '<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="630" viewBox="0 0 1200 630"><rect width="1200" height="630" fill="%s"/><text x="600" y="335" fill="white" font-family="Arial,sans-serif" font-size="82" font-weight="700" text-anchor="middle">%s</text></svg>',
                $color,
                htmlspecialchars($label, ENT_XML1)
            );
            Storage::disk('public')->put($path, $svg);
        }

        return $path;
    }
}
