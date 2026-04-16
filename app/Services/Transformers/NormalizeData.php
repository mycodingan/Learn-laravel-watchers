<?php

namespace App\Services\Transformers;

use Carbon\Carbon;

class NormalizeData
{
    /**
     * Normalize the data structure.
     *
     * @param array $data
     * @return array
     */
    public function transform(array $data): array
    {
        return array_map(function ($item) {
            return [
                'id' => isset($item['id']) ? (int) $item['id'] : null,
                'amount' => isset($item['amount']) ? (float) $item['amount'] : 0.0,
                'created_at' => isset($item['created_at']) 
                    ? Carbon::parse($item['created_at'])->toDateTimeString() 
                    : now()->toDateTimeString(),
                'original_payload' => json_encode($item)
            ];
        }, $data);
    }
}
