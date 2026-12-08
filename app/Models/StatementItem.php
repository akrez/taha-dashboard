<?php

namespace App\Models;

use App\Enums\StatementItemTypeEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StatementItem extends Model
{
    protected $fillable = [
        'type',
        'submitted_price',
        'approved_price',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => StatementItemTypeEnum::class,
            'submitted_price' => 'integer',
            'approved_price' => 'integer',
        ];
    }

    public function statement(): BelongsTo
    {
        return $this->belongsTo(Statement::class);
    }
}
