<?php

namespace App\Services\Parsers;

class JsonParser
{
    /**
     * Parse JSON file to array.
     *
     * @param string $path
     * @return array
     */
    public function parse(string $path): array
    {
        $json = file_get_contents($path);
        return json_decode($json, true);
    }
}
