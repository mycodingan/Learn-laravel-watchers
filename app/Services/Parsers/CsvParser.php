<?php

namespace App\Services\Parsers;

class CsvParser
{
    /**
     * Parse CSV file to array.
     *
     * @param string $path
     * @return array
     */
    public function parse(string $path): array
    {
        $data = [];
        if (($handle = fopen($path, "r")) !== FALSE) {
            $header = fgetcsv($handle, 1000, ",");
            while (($row = fgetcsv($handle, 1000, ",")) !== FALSE) {
                $data[] = array_combine($header, $row);
            }
            fclose($handle);
        }
        return $data;
    }
}
