<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalaryComponent extends Model
{
    protected $fillable = ['salary_structure_id', 'name', 'type', 'calculation_type', 'value', 'is_taxable'];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'is_taxable' => 'boolean',
        ];
    }

    public function salaryStructure(): BelongsTo
    {
        return $this->belongsTo(SalaryStructure::class);
    }
}
