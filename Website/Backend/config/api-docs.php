<?php

return [
    /*
    | SEC-19: the API reference (Swagger UI at /api-docs) is served by the application, not
    | from the public folder. It is on in local and testing and off everywhere else unless
    | API_DOCS_ENABLED=true. When off, /api-docs answers 404.
    */
    'enabled' => (bool) env('API_DOCS_ENABLED', in_array(env('APP_ENV', 'production'), ['local', 'testing'], true)),
];
