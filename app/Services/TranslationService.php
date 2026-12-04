<?php

namespace App\Services;

use Illuminate\Support\Facades\File;

class TranslationService
{
    /**
     * Load all PHP translation arrays for the given locale.
     *
     * @return array<string, mixed>
     */
    public function forLocale(string $locale): array
    {
        $sanitized = in_array($locale, ['id', 'en'], true) ? $locale : 'id';
        $dir = lang_path($sanitized);

        if (! File::isDirectory($dir)) {
            return [];
        }

        $translations = [];

        foreach (File::files($dir) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $group = $file->getFilenameWithoutExtension();
            $data = require $file->getPathname();

            if (is_array($data)) {
                $translations[$group] = $data;
            }
        }

        return $translations;
    }
}
