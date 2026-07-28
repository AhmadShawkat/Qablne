<?php

namespace App\Http\Requests;

class ListTagsRequest extends ListOptionsRequest
{
    protected function modelTranslationKey(): string
    {
        return 'tag';
    }
}
