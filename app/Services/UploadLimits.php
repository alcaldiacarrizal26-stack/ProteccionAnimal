<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\File\UploadedFile;

class UploadLimits
{
    public function forForms(): array
    {
        $postMax = $this->parseIniSize((string) ini_get('post_max_size'));
        $uploadMax = (int) UploadedFile::getMaxFilesize();
        $maxFileBytes = (int) floor(min(5 * 1024 * 1024, $uploadMax) * 0.9);
        $maxTotalBytes = $postMax === PHP_INT_MAX
            ? PHP_INT_MAX
            : (int) floor($postMax * 0.7);

        return compact('maxFileBytes', 'maxTotalBytes');
    }

    private function parseIniSize(string $size): int
    {
        if (! preg_match('/^\s*(\d+)\s*([KMG]?)\s*$/i', $size, $matches)) {
            return PHP_INT_MAX;
        }

        $bytes = (int) $matches[1];
        $factor = match (strtoupper($matches[2])) {
            'K' => 1024,
            'M' => 1024 ** 2,
            'G' => 1024 ** 3,
            default => 1,
        };

        return $bytes > intdiv(PHP_INT_MAX, $factor) ? PHP_INT_MAX : $bytes * $factor;
    }
}
