<?php

return [

    /*
    |--------------------------------------------------------------------------
    | SQL schema preview
    |--------------------------------------------------------------------------
    |
    | Maximum number of seeded rows returned per table in a SQL question's
    | structured schema preview (GET /api/questions/{id} -> data.schema). Keeps
    | the payload bounded regardless of how large a question's seed data grows.
    |
    */

    'schema_preview_rows' => (int) env('SQL_SCHEMA_PREVIEW_ROWS', 10),

];
