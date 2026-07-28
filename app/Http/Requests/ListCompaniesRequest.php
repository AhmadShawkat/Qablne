<?php

namespace App\Http\Requests;

class ListCompaniesRequest extends ListOptionsRequest
{
    protected function modelTranslationKey(): string
    {
        return 'company';
    }
}
