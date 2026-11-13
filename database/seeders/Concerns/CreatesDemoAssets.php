<?php

namespace Database\Seeders\Concerns;

use Illuminate\Support\Facades\Storage;

trait CreatesDemoAssets
{
    /**
     * Generate a placeholder SVG on the public disk (once) and return its relative path.
     */
    private function asset(string $path, string $color, string $label, int $width = 1200, int $height = 630): string
    {
        if (! Storage::disk('public')->exists($path)) {
            $fontSize = (int) round(min($width, $height) * 0.13);
            $svg = sprintf(
                '<svg xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%2$d" viewBox="0 0 %1$d %2$d"><rect width="%1$d" height="%2$d" fill="%3$s"/><text x="%4$d" y="%5$d" fill="white" font-family="Arial,sans-serif" font-size="%6$d" font-weight="700" text-anchor="middle">%7$s</text></svg>',
                $width,
                $height,
                $color,
                intdiv($width, 2),
                intdiv($height, 2) + intdiv($fontSize, 3),
                $fontSize,
                htmlspecialchars($label, ENT_XML1)
            );
            Storage::disk('public')->put($path, $svg);
        }

        return $path;
    }

    /**
     * Square avatar / logo placeholder.
     */
    private function squareAsset(string $path, string $color, string $label): string
    {
        return $this->asset($path, $color, $label, 400, 400);
    }

    /**
     * Copy a GPX from public/dummy-gpx into the public disk as a fresh per-route file.
     */
    private function copyDummyGpx(string $sourceFileName, string $targetName): string
    {
        $target = 'routes/gpx/'.$targetName.'.gpx';
        Storage::disk('public')->put($target, file_get_contents(public_path('dummy-gpx/'.$sourceFileName)));

        return $target;
    }
}
