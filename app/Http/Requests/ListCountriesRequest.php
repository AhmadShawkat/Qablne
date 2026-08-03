<?php

namespace App\Http\Requests;

class ListCountriesRequest extends ListOptionsRequest
{
    protected function modelTranslationKey(): string
    {
        return 'country';
    }
}
