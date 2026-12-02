<?php

namespace QuerySpy\Support;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class RequestId
{
    public static function current(): ?string
    {
        if (!Route::current()) {
            return null;
        }

        $attributes = request()->attributes;
        if (!$attributes->has('_queryspy_request_id')) {
            $attributes->set('_queryspy_request_id', (string) Str::uuid());
        }

        return $attributes->get('_queryspy_request_id');
    }
}
