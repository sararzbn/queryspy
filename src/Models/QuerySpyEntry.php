<?php

namespace QuerySpy\Models;

use Illuminate\Database\Eloquent\Model;
use QuerySpy\Support\SqlFingerprint;

class QuerySpyEntry extends Model
{
    protected static function booted(): void
    {
        static::creating(function (self $entry) {
            $entry->sql_fingerprint = SqlFingerprint::make($entry->sql);
        });
    }

    protected $guarded = [];
    protected $casts = [
        'bindings' => 'array',
        'occurrences' => 'integer',
    ];

}
