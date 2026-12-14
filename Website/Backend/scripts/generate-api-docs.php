<?php

/**
 * Build the OpenAPI document and the markdown endpoint index from the live route table,
 * controller permissions, and FormRequest validation rules.
 *
 * Usage: php scripts/generate-api-docs.php
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$generator = new ApiDocGenerator;
$spec = $generator->build();

$json = json_encode($spec, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
if ($json === false) {
    fwrite(STDERR, "Failed to encode OpenAPI document.\n");
    exit(1);
}

$targets = [
    dirname(__DIR__).'/docs/api/openapi.json',
    dirname(__DIR__).'/public/api-docs/openapi.json',
];

foreach ($targets as $target) {
    $dir = dirname($target);
    if (! is_dir($dir) && ! mkdir($dir, 0777, true) && ! is_dir($dir)) {
        fwrite(STDERR, "Could not create {$dir}\n");
        exit(1);
    }
    file_put_contents($target, $json."\n");
}

$markdown = $generator->markdown($spec);
file_put_contents(dirname(__DIR__).'/docs/api/endpoints.md', $markdown);

$operations = 0;
foreach ($spec['paths'] as $pathItem) {
    $operations += count($pathItem);
}

echo "Wrote {$operations} operations to docs/api/openapi.json and public/api-docs/openapi.json\n";

final class ApiDocGenerator
{
    /** @var array<string, array{permissions: array<string, list<string>>, currentSite: array<string, true>|null}> */
    private array $controllerMeta = [];

    /** @var array<string, array<string, mixed>> */
    private array $requestSchemas = [];

    /** @var array<string, array<string, mixed>> */
    private array $resourceSchemas = [];

    /** @var array<string, string> */
    private array $tagDescriptions = [
        'Authentication' => 'Register, sign in, password reset, profile, sessions, and the current site.',
        'Media' => 'Temporary file uploads. Store the returned path, then attach it when creating a record.',
        'Reports' => 'Home dashboard cards and analytics for the web dashboard.',
        'Mobile' => 'Mobile home stats, the mobile reports catalog, and the short incident create payload.',
        'Companies' => 'Client companies, stats, and export.',
        'Settings' => 'Company client profile, notification preferences, and security settings.',
        'Sites' => 'Sites, onboarding, import and export, manager assignment, and deactivation.',
        'Site service SLAs' => 'Response and resolution targets for a site, service type, and priority.',
        'Zones' => 'Zones inside a site.',
        'Buildings' => 'Buildings, their floors and units, and spreadsheet import.',
        'Floors' => 'Floors inside a building, and spreadsheet import.',
        'Units' => 'Units (spaces) inside a floor or building, and spreadsheet import.',
        'Departments' => 'Departments used to scope work and users.',
        'Users' => 'User accounts, site and department assignment, status, and technician lookup.',
        'Roles and permissions' => 'Role catalogue and the permissions granted to each role.',
        'Supervisor' => 'Supervisor home, team, tasks, and analytics.',
        'Manager' => 'Site manager home and analytics.',
        'Notifications' => 'In-app notifications for the signed-in user.',
        'System logs' => 'Audit log of system actions.',
        'Asset categories' => 'Global asset category tree (category, sub-category, type).',
        'Reference data' => 'Dropdown catalogues: service types, maintenance categories, and company industries.',
        'PPM plans' => 'Preventive maintenance plans, renewal, technicians, and import/export.',
        'Open PPMs' => 'Generated PPM work orders: list, hold, progress, and completion.',
        'Incidents' => 'Incident reports, media, contributing factors, and import/export.',
        'Checklists' => 'Maintenance checklists and the assets they can be filtered against.',
        'Checklist task groups' => 'Groups of tasks inside a checklist. Filter with checklist_id.',
        'Maintenance tasks' => 'Tasks that belong to a checklist.',
        'Work permits' => 'Permits to work, including the assets covered by a permit.',
        'Work permit tasks' => 'Tasks defined on a work permit.',
        'Corrective work orders' => 'Corrective requests and their assignment, hold, completion, and close flow.',
        'Work orders' => 'Shared work-order actions: assignment, checklist tasks, and spare parts.',
        'Spare parts' => 'Spare parts recorded against a work order.',
        'Assets' => 'Asset register, QR codes, media, related PPM plans, and import/export.',
        'Imports and exports' => 'Status of queued spreadsheet imports and exports.',
    ];

    /**
     * @return array<string, mixed>
     */
    public function build(): array
    {
        $paths = [];

        foreach (app('router')->getRoutes() as $route) {
            $uri = $route->uri();
            if (! str_starts_with($uri, 'api/')) {
                continue;
            }

            $methods = array_values(array_diff($route->methods(), ['HEAD']));
            foreach ($methods as $method) {
                $operation = $this->operation($route, strtolower($method));
                $openApiPath = $this->openApiPath($uri);
                $paths[$openApiPath][$operation['method']] = $operation['operation'];
            }
        }

        ksort($paths);

        $tags = [];
        foreach (array_keys($this->tagDescriptions) as $name) {
            $tags[] = [
                'name' => $name,
                'description' => $this->tagDescriptions[$name],
            ];
        }

        return [
            'openapi' => '3.0.3',
            'info' => [
                'title' => 'Hemaiah API',
                'version' => '1.0.0',
                'description' => $this->introduction(),
            ],
            'servers' => [
                [
                    'url' => '/api',
                    'description' => 'Application API. The docs page rewrites this to the host you opened.',
                ],
            ],
            'tags' => $tags,
            'components' => [
                'securitySchemes' => [
                    'bearerAuth' => [
                        'type' => 'http',
                        'scheme' => 'bearer',
                        'bearerFormat' => 'Sanctum personal access token',
                        'description' => 'Token returned after login or successful two-factor verification. Send it as `Authorization: Bearer {token}`.',
                    ],
                ],
                'parameters' => [
                    'AcceptLanguage' => [
                        'name' => 'Accept-Language',
                        'in' => 'header',
                        'required' => false,
                        'description' => 'Response language. Send exactly `en` or `ar`. Any other value falls back to the application fallback locale (`ar`).',
                        'schema' => [
                            'type' => 'string',
                            'enum' => ['en', 'ar'],
                            'default' => 'en',
                        ],
                    ],
                ],
                'schemas' => array_merge(
                    $this->sharedSchemas(),
                    $this->requestSchemas,
                    $this->resourceSchemas
                ),
                'responses' => [
                    'Unauthorized' => $this->messageResponse('Authentication is missing or the token is invalid.', 401),
                    'Forbidden' => $this->messageResponse('The token is valid, but the user lacks the permission or site access for this action.', 403),
                    'NotFound' => $this->messageResponse('The record does not exist, or it is outside the caller\'s site scope.', 404),
                    'ValidationError' => [
                        'description' => 'The body or query failed validation, or a business rule rejected the action (for example, no current site).',
                        'content' => [
                            'application/json' => [
                                'schema' => ['$ref' => '#/components/schemas/ValidationError'],
                            ],
                        ],
                    ],
                    'TooManyRequests' => $this->messageResponse('Rate limit exceeded. Authenticated clients default to 1000 requests per minute; guests default to 60 per minute per IP.', 429),
                ],
            ],
            'paths' => $paths,
        ];
    }

    /**
     * @param  array<string, mixed>  $spec
     */
    public function markdown(array $spec): string
    {
        $grouped = [];
        foreach ($spec['paths'] as $path => $methods) {
            foreach ($methods as $method => $operation) {
                $tag = $operation['tags'][0] ?? 'Other';
                $grouped[$tag][] = [$method, $path, $operation];
            }
        }

        $lines = [];
        $lines[] = '# Hemaiah API endpoint index';
        $lines[] = '';
        $lines[] = 'Generated from the application routes. Regenerate with `php scripts/generate-api-docs.php`.';
        $lines[] = '';
        $lines[] = 'Request and response detail, including fields, lives in [openapi.json](openapi.json) and in the Swagger UI at `public/api-docs/`.';
        $lines[] = 'Conventions (authentication, pagination, errors) are in [README.md](README.md).';
        $lines[] = '';

        foreach ($this->tagDescriptions as $tag => $description) {
            if (! isset($grouped[$tag])) {
                continue;
            }
            $lines[] = '## '.$tag;
            $lines[] = '';
            $lines[] = $description;
            $lines[] = '';
            $lines[] = '| Method | Path | Auth | Permission | Summary |';
            $lines[] = '| --- | --- | --- | --- | --- |';
            foreach ($grouped[$tag] as [$method, $path, $operation]) {
                $auth = isset($operation['security']) ? 'Bearer' : 'Public';
                $permission = isset($operation['x-permissions'])
                    ? '`'.implode('`, `', $operation['x-permissions']).'`'
                    : '—';
                $summary = str_replace('|', '\\|', (string) ($operation['summary'] ?? ''));
                $lines[] = '| '.strtoupper($method).' | `'.$path.'` | '.$auth.' | '.$permission.' | '.$summary.' |';
            }
            $lines[] = '';
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * @return array{method: string, operation: array<string, mixed>}
     */
    private function operation($route, string $httpMethod): array
    {
        $uri = $route->uri();
        $middleware = $route->gatherMiddleware();
        $secured = $this->middlewareContains($middleware, 'auth:sanctum') || $this->middlewareContains($middleware, 'auth');
        $needsSite = $this->middlewareContains($middleware, 'current.site');

        [$class, $method] = $this->action($route);
        $summary = $this->summary($class, $method, $httpMethod, $uri);
        $permissions = [];
        if ($class !== null && $method !== null) {
            $meta = $this->controllerMeta($class);
            $permissions = $meta['permissions'][$method] ?? [];
            if (is_array($meta['currentSite']) && isset($meta['currentSite'][$method])) {
                $needsSite = true;
            }
        }

        $tag = $this->tagFor($uri);
        $openApiPath = $this->openApiPath($uri);

        $descriptionParts = [];
        if ($needsSite) {
            $descriptionParts[] = 'Requires a current site for site managers, supervisors, technicians, and client users. Super admin and company admin skip this check. Set the site with `PATCH /v1/me`. A missing site returns 422. An inactive site returns 403, except a site manager whose site is still pending onboarding.';
        }
        if ($permissions !== []) {
            $descriptionParts[] = 'Permission: `'.implode('`, `', $permissions).'`. Super admin bypasses permission checks.';
        }
        $operation = [
            'tags' => [$tag],
            'summary' => $summary,
            'operationId' => $this->operationId($httpMethod, $openApiPath),
            'parameters' => $this->parameters($uri, $class, $method, $httpMethod),
        ];

        if ($descriptionParts !== []) {
            $operation['description'] = implode("\n\n", $descriptionParts);
        }
        if ($permissions !== []) {
            $operation['x-permissions'] = $permissions;
        }
        if ($secured) {
            $operation['security'] = [['bearerAuth' => []]];
        }

        $body = $this->requestBody($class, $method, $httpMethod);
        if ($body !== null) {
            $operation['requestBody'] = $body;
        }

        $operation['responses'] = $this->responses($class, $method, $httpMethod, $secured);

        return ['method' => $httpMethod, 'operation' => $operation];
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function action($route): array
    {
        $uses = $route->getAction('uses');
        if (! is_string($uses)) {
            return [null, null];
        }
        if (str_contains($uses, '@')) {
            [$class, $method] = explode('@', $uses, 2);

            return [$class, $method];
        }
        if (class_exists($uses)) {
            return [$uses, '__invoke'];
        }

        return [null, null];
    }

    private function summary(?string $class, ?string $method, string $httpMethod, string $uri): string
    {
        $doc = '';
        if ($class !== null && $method !== null && method_exists($class, $method)) {
            $comment = (new ReflectionMethod($class, $method))->getDocComment();
            if (is_string($comment)) {
                $doc = trim(preg_replace('/^\s*\*\s?/m', '', trim($comment, "/* \n")) ?? '');
                $doc = trim(explode('@', $doc)[0] ?? '');
                $doc = trim(preg_replace('/\s+/', ' ', $doc) ?? '');
            }
        }

        if ($doc !== '') {
            $sentence = preg_split('/(?<=\.)\s+/', $doc)[0] ?? $doc;

            return Str::limit(rtrim($sentence), 180, '…');
        }

        if ($method === null || $method === '__invoke') {
            return strtoupper($httpMethod).' /'.Str::after($uri, 'api/');
        }

        return Str::headline($method);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function parameters(string $uri, ?string $class, ?string $method, string $httpMethod): array
    {
        $parameters = [
            ['$ref' => '#/components/parameters/AcceptLanguage'],
        ];

        if (preg_match_all('/\{([^}]+)\}/', $uri, $matches)) {
            foreach ($matches[1] as $name) {
                $optional = str_ends_with($name, '?');
                $name = rtrim($name, '?');
                $parameters[] = [
                    'name' => $name,
                    'in' => 'path',
                    'required' => ! $optional,
                    'schema' => $this->pathSchema($name),
                ];
            }
        }

        if ($httpMethod === 'get') {
            foreach ($this->queryParameters($class, $method, $uri) as $parameter) {
                $parameters[] = $parameter;
            }
        }

        if ($class !== null && $method === 'login') {
            $parameters[] = [
                'name' => 'X-FCM-Token',
                'in' => 'header',
                'required' => false,
                'description' => 'Firebase device token. When present, it is stored for push notifications.',
                'schema' => ['type' => 'string'],
            ];
            $parameters[] = [
                'name' => 'X-Platform',
                'in' => 'header',
                'required' => false,
                'description' => 'Client platform stored with the device token, for example `ios` or `android`.',
                'schema' => ['type' => 'string'],
            ];
            $parameters[] = [
                'name' => 'X-Device-Name',
                'in' => 'header',
                'required' => false,
                'schema' => ['type' => 'string'],
            ];
        }

        return $parameters;
    }

    /**
     * @return array<string, mixed>
     */
    private function pathSchema(string $name): array
    {
        if (in_array($name, ['uuid', 'card_key'], true)) {
            return ['type' => 'string'];
        }

        return ['type' => 'integer'];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function queryParameters(?string $class, ?string $method, string $uri): array
    {
        $names = [];
        $isCollection = $method === 'index' || $method === '__invoke' || str_contains($uri, '/export');

        if ($class !== null && $method !== null && method_exists($class, $method)) {
            $source = $this->relatedSource($class, $method);
            if (preg_match('/->list\s*\(/', $source) || preg_match('/::list\s*\(/', $source)) {
                $isCollection = true;
            }
            if (preg_match_all('/(?:->input|->query|->boolean|->integer|->filled|request)\(\s*[\'"]([A-Za-z0-9_]+)[\'"]/', $source, $found)) {
                foreach ($found[1] as $name) {
                    $names[$name] = true;
                }
            }
            $comment = (new ReflectionMethod($class, $method))->getDocComment() ?: '';
            if (preg_match_all('/[?&]([A-Za-z0-9_]+)=/', $comment, $found)) {
                foreach ($found[1] as $name) {
                    $names[$name] = true;
                }
            }
        }

        $model = $this->modelForController($class);
        if ($isCollection && $model !== null && property_exists($model, 'filterable')) {
            $instance = new $model;
            foreach ((array) $instance->filterable as $attribute) {
                $names[(string) $attribute] = true;
            }
        }

        if ($isCollection) {
            $names['page'] = true;
            $names['per_page'] = true;
            $names['search_key'] = true;
            $names['site_id'] = true;
        }

        $parameters = [];
        foreach (array_keys($names) as $name) {
            $parameters[] = [
                'name' => $name,
                'in' => 'query',
                'required' => false,
                'description' => $this->queryDescription($name),
                'schema' => $this->querySchema($name),
            ];
        }

        return $parameters;
    }

    private function queryDescription(string $name): string
    {
        return match ($name) {
            'page' => 'When set, the list is paginated. When omitted, list endpoints that use the shared query builder return the full collection.',
            'per_page' => 'Page size. Applied only when `page` is present. Many lists default to 15.',
            'search_key' => 'Free-text search across the resource\'s searchable columns.',
            'site_id' => 'Limit results to one site. Callers who are not super admin must have access to that site. Without it, results follow the caller\'s allowed sites.',
            default => 'Exact-match filter.',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function querySchema(string $name): array
    {
        if (in_array($name, ['page', 'per_page', 'status', 'priority', 'assigned_to'], true) || str_ends_with($name, '_id')) {
            return ['type' => 'integer'];
        }
        if (str_ends_with($name, '_date')) {
            return ['type' => 'string', 'format' => 'date'];
        }

        return ['type' => 'string'];
    }

    private function modelForController(?string $class): ?string
    {
        if ($class === null) {
            return null;
        }

        $aliases = [
            'CorrectiveWorkOrderController' => \App\Models\WorkOrder::class,
            'OpenPpmController' => \App\Models\WorkOrder::class,
            'WorkOrderController' => \App\Models\WorkOrder::class,
        ];
        $base = class_basename($class);
        if (isset($aliases[$base])) {
            return $aliases[$base];
        }

        $base = preg_replace('/Controller$/', '', $base) ?? $base;
        $candidate = 'App\\Models\\'.$base;

        return class_exists($candidate) ? $candidate : null;
    }

    private function relatedSource(string $class, string $method): string
    {
        $seen = [];
        $chunks = [];
        $pending = [$method];

        while ($pending !== [] && count($seen) < 12) {
            $current = array_pop($pending);
            if (isset($seen[$current]) || ! method_exists($class, $current)) {
                continue;
            }
            $seen[$current] = true;
            $source = $this->methodSource(new ReflectionMethod($class, $current));
            $chunks[] = $source;
            if (preg_match_all('/\$this->([A-Za-z0-9_]+)\s*\(/', $source, $calls)) {
                foreach ($calls[1] as $called) {
                    if (! isset($seen[$called])) {
                        $pending[] = $called;
                    }
                }
            }
        }

        return implode("\n", $chunks);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function requestBody(?string $class, ?string $method, string $httpMethod): ?array
    {
        if ($class === null || $method === null || ! method_exists($class, $method)) {
            return null;
        }
        if (in_array($httpMethod, ['get', 'head'], true)) {
            return null;
        }

        $rules = $this->rulesFor($class, $method);
        if ($rules === []) {
            return null;
        }

        $schemaName = class_basename($class).ucfirst($method).'Request';
        $schema = $this->schemaFromRules($rules);
        $this->requestSchemas[$schemaName] = $schema;

        $contentType = $this->hasFileRule($rules) ? 'multipart/form-data' : 'application/json';
        $body = [
            'required' => $this->schemaHasRequired($schema),
            'content' => [
                $contentType => [
                    'schema' => ['$ref' => '#/components/schemas/'.$schemaName],
                ],
            ],
        ];

        if ($contentType === 'application/json') {
            $example = $this->exampleFromSchema($schema);
            if (is_array($example) && $example !== []) {
                $body['content'][$contentType]['example'] = $example;
            }
        }

        return $body;
    }

    /**
     * @return array<string, mixed>
     */
    private function rulesFor(string $class, string $method): array
    {
        $ref = new ReflectionMethod($class, $method);
        $rules = [];

        foreach ($ref->getParameters() as $parameter) {
            $type = $parameter->getType();
            if (! $type instanceof ReflectionNamedType || $type->isBuiltin()) {
                continue;
            }
            $typeName = $type->getName();
            if (! is_subclass_of($typeName, FormRequest::class)) {
                continue;
            }
            try {
                /** @var FormRequest $request */
                $request = $typeName::create('/', 'POST');
                $request->setContainer(app());
                $request->setRedirector(app('redirect'));
                $resolved = $request->rules();
                if (is_array($resolved)) {
                    $rules = $resolved;
                }
            } catch (Throwable $e) {
                $rules = [];
            }
        }

        if ($rules === []) {
            $rules = $this->inlineRules($this->methodSource($ref));
        }

        return $rules;
    }

    /**
     * @return array<string, list<string>>
     */
    private function inlineRules(string $source): array
    {
        if (! preg_match('/->validate\(\s*\[(.*)\]\s*\)/s', $source, $match)) {
            return [];
        }

        $rules = [];
        if (preg_match_all("/'([^']+)'\s*=>\s*\[([^\]]*)\]/", $match[1], $found, PREG_SET_ORDER)) {
            foreach ($found as $row) {
                $parts = array_map(
                    static fn (string $part): string => trim($part, " \t\n\r'\""),
                    explode(',', $row[2])
                );
                $parts = array_values(array_filter($parts, static fn (string $part): bool => $part !== ''));
                if ($parts !== []) {
                    $rules[$row[1]] = $parts;
                }
            }
        }

        return $rules;
    }

    /**
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>
     */
    private function schemaFromRules(array $rules): array
    {
        $root = ['type' => 'object', 'properties' => [], 'required' => []];

        foreach ($rules as $key => $ruleList) {
            if (! is_string($key)) {
                continue;
            }
            $described = $this->describeRules($ruleList);
            [$schema, $required] = $this->schemaFromDescribed($described);
            $this->insertSchema($root, explode('.', $key), $schema, $required);
        }

        return $this->cleanupSchema($root);
    }

    /**
     * @return list<string>
     */
    private function describeRules(mixed $ruleList): array
    {
        if (is_string($ruleList)) {
            $ruleList = explode('|', $ruleList);
        }
        if (! is_array($ruleList)) {
            return ['custom'];
        }

        $described = [];
        foreach ($ruleList as $rule) {
            $text = $this->describeRule($rule);
            if ($text !== '') {
                $described[] = $text;
            }
        }

        return $described === [] ? ['custom'] : $described;
    }

    private function normalizeRuleText(string $text): string
    {
        if (! str_starts_with($text, 'in:')) {
            return $text;
        }

        $values = array_map(function (string $value): string {
            $value = trim($value);
            if (strlen($value) >= 2 && $value[0] === '"' && str_ends_with($value, '"')) {
                $value = str_replace('""', '"', substr($value, 1, -1));
            }

            return $value;
        }, explode(',', substr($text, 3)));

        return 'in:'.implode(',', array_filter($values, static fn (string $value): bool => $value !== ''));
    }

    private function describeRule(mixed $rule): string
    {
        if (is_string($rule)) {
            return $rule;
        }
        if ($rule instanceof Closure) {
            return 'custom';
        }
        if (is_object($rule)) {
            if ($rule instanceof \Illuminate\Validation\Rules\RequiredIf) {
                return 'required_for_super_admin';
            }
            if (method_exists($rule, '__toString')) {
                try {
                    return $this->normalizeRuleText(trim((string) $rule));
                } catch (Throwable) {
                    return class_basename($rule);
                }
            }

            return class_basename($rule);
        }

        return '';
    }

    /**
     * @param  list<string>  $rules
     * @return array{0: array<string, mixed>, 1: bool}
     */
    private function schemaFromDescribed(array $rules): array
    {
        $schema = ['description' => implode(', ', $rules)];
        $required = false;
        $type = null;
        $enum = null;

        foreach ($rules as $rule) {
            if ($rule === 'required') {
                $required = true;
            }
            if (in_array($rule, ['string', 'email', 'date', 'uuid', 'url', 'ip'], true) || str_starts_with($rule, 'date_format:')) {
                $type = 'string';
            }
            if ($rule === 'integer' || $rule === 'numeric' || $rule === 'digits') {
                $type = $rule === 'integer' ? 'integer' : 'number';
            }
            if ($rule === 'boolean' || $rule === 'accepted') {
                $type = 'boolean';
            }
            if ($rule === 'array') {
                $type = 'object';
            }
            if ($rule === 'file' || $rule === 'image' || str_starts_with($rule, 'mimes:') || str_starts_with($rule, 'mimetypes:')) {
                $type = 'string';
                $schema['format'] = 'binary';
            }
            if ($rule === 'email') {
                $schema['format'] = 'email';
            }
            if ($rule === 'date' || str_starts_with($rule, 'date_format:')) {
                $schema['format'] = 'date';
            }
            if (preg_match('/^in:(.+)$/', $rule, $match)) {
                $enum = array_values(array_filter(array_map(function (string $value): string {
                    $value = trim($value);
                    if (strlen($value) >= 2 && $value[0] === '"' && str_ends_with($value, '"')) {
                        $value = str_replace('""', '"', substr($value, 1, -1));
                    }

                    return $value;
                }, explode(',', $match[1])), static fn (string $value): bool => $value !== ''));
            }
            if (preg_match('/^max:(\d+)$/', $rule, $match)) {
                if (($schema['format'] ?? null) === 'binary' || $type === 'integer' || $type === 'number') {
                    $schema['maximum'] = (int) $match[1];
                } else {
                    $schema['maxLength'] = (int) $match[1];
                }
            }
            if (preg_match('/^min:(\d+)$/', $rule, $match) && ($type === 'string' || $type === null)) {
                $schema['minLength'] = (int) $match[1];
            }
        }

        if ($enum !== null) {
            $allNumeric = $enum !== [] && array_reduce($enum, static fn (bool $carry, string $value): bool => $carry && is_numeric($value), true);
            $schema['enum'] = $allNumeric
                ? array_map(static fn (string $value): int => (int) $value, $enum)
                : $enum;
            $type = $allNumeric ? 'integer' : 'string';
        }

        $schema['type'] = $type ?? 'string';

        return [$schema, $required];
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  list<string>  $parts
     * @param  array<string, mixed>  $schema
     */
    private function insertSchema(array &$node, array $parts, array $schema, bool $required): void
    {
        $part = array_shift($parts);
        if ($part === null) {
            return;
        }

        if ($part === '*') {
            $node['type'] = 'array';
            unset($node['properties']);
            $node['items'] ??= ['type' => 'object', 'properties' => [], 'required' => []];
            if ($parts === []) {
                if (($schema['type'] ?? 'object') === 'object' && isset($node['items']['properties'])) {
                    return;
                }
                $node['items'] = $schema;

                return;
            }
            if (! isset($node['items']['properties'])) {
                $node['items'] = ['type' => 'object', 'properties' => [], 'required' => []];
            }
            $this->insertSchema($node['items'], $parts, $schema, $required);

            return;
        }

        $node['type'] = 'object';
        $node['properties'] ??= [];
        $node['required'] ??= [];

        if ($parts === []) {
            $existing = $node['properties'][$part] ?? null;
            if (is_array($existing) && (isset($existing['properties']) || isset($existing['items']))) {
                $existing['description'] = $schema['description'] ?? ($existing['description'] ?? null);
                $node['properties'][$part] = $existing;
            } else {
                $node['properties'][$part] = $schema;
            }
            if ($required && ! in_array($part, $node['required'], true)) {
                $node['required'][] = $part;
            }

            return;
        }

        if (! isset($node['properties'][$part]) || ! is_array($node['properties'][$part])) {
            $node['properties'][$part] = ['type' => 'object', 'properties' => [], 'required' => []];
        }
        $this->insertSchema($node['properties'][$part], $parts, $schema, $required);
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    private function cleanupSchema(array $schema): array
    {
        if (($schema['required'] ?? null) === []) {
            unset($schema['required']);
        }
        if (isset($schema['properties']) && is_array($schema['properties'])) {
            foreach ($schema['properties'] as $name => $child) {
                if (is_array($child)) {
                    $schema['properties'][$name] = $this->cleanupSchema($child);
                }
            }
            if (isset($schema['items'])) {
                unset($schema['properties']);
            }
        }
        if (isset($schema['items']) && is_array($schema['items'])) {
            $schema['items'] = $this->cleanupSchema($schema['items']);
            $schema['type'] = 'array';
        }

        return $schema;
    }

    /**
     * @param  array<string, mixed>  $rules
     */
    private function hasFileRule(array $rules): bool
    {
        foreach ($rules as $ruleList) {
            foreach ($this->describeRules($ruleList) as $rule) {
                if (in_array($rule, ['file', 'image'], true) || str_starts_with($rule, 'mimes:') || str_starts_with($rule, 'mimetypes:')) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $schema
     */
    private function schemaHasRequired(array $schema): bool
    {
        return isset($schema['required']) && $schema['required'] !== [];
    }

    /**
     * @param  array<string, mixed>  $schema
     */
    private function exampleFromSchema(array $schema): mixed
    {
        $type = $schema['type'] ?? 'string';
        if ($type === 'object') {
            $example = [];
            foreach ($schema['properties'] ?? [] as $name => $child) {
                if (! is_array($child)) {
                    continue;
                }
                if (($child['format'] ?? null) === 'binary') {
                    continue;
                }
                $example[$name] = $this->exampleValue((string) $name, $child);
            }

            return $example;
        }

        return $this->exampleValue('value', $schema);
    }

    /**
     * @param  array<string, mixed>  $schema
     */
    private function exampleValue(string $name, array $schema): mixed
    {
        if (isset($schema['enum'][0])) {
            return $schema['enum'][0];
        }
        if (($schema['type'] ?? '') === 'object') {
            return $this->exampleFromSchema($schema);
        }
        if (($schema['type'] ?? '') === 'array') {
            $item = is_array($schema['items'] ?? null) ? $this->exampleValue(rtrim($name, 's'), $schema['items']) : 'value';

            return [$item];
        }
        if (($schema['type'] ?? '') === 'integer') {
            return 1;
        }
        if (($schema['type'] ?? '') === 'number') {
            return 1;
        }
        if (($schema['type'] ?? '') === 'boolean') {
            return true;
        }
        if (($schema['format'] ?? null) === 'email' || $name === 'email') {
            return 'user@example.com';
        }
        if (($schema['format'] ?? null) === 'date' || str_ends_with($name, '_date') || str_ends_with($name, '_at')) {
            return '2026-01-15';
        }
        if (str_contains($name, 'password')) {
            return 'ChangeMe123';
        }
        if ($name === 'phone') {
            return '+966500000000';
        }

        return 'string';
    }

    /**
     * @return array<string, mixed>
     */
    private function responses(?string $class, ?string $method, string $httpMethod, bool $secured): array
    {
        $responses = [];
        $success = '200';
        $source = '';
        if ($class !== null && $method !== null && method_exists($class, $method)) {
            $source = $this->methodSource(new ReflectionMethod($class, $method));
            if (preg_match('/,\s*201\b/', $source) || preg_match('/HTTP_CREATED/', $source)) {
                $success = '201';
            }
        }

        $fileDownload = $source !== '' && (
            str_contains($source, 'BinaryFileResponse')
            || str_contains($source, '->download(')
            || str_contains($source, '->streamDownload(')
            || in_array($method, ['downloadTemplate', 'export', 'exportFull', 'download', 'downloadQrCode'], true)
        );

        if ($class === \App\Http\Controllers\Website\Auth\AuthController::class && in_array($method, ['login', 'verifyTwoFactorCode'], true)) {
            $responses[$success] = [
                'description' => 'Sign-in response. A pending token is valid only for the two-factor challenge.',
                'content' => [
                    'application/json' => [
                        'schema' => ['$ref' => '#/components/schemas/AuthSession'],
                    ],
                ],
            ];
        } elseif ($fileDownload) {
            $responses[$success] = [
                'description' => 'File download. Import templates and exports are Excel workbooks (`.xlsx`). QR downloads are images.',
                'content' => [
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => [
                        'schema' => ['type' => 'string', 'format' => 'binary'],
                    ],
                    'image/png' => [
                        'schema' => ['type' => 'string', 'format' => 'binary'],
                    ],
                ],
            ];
        } else {
            $responses[$success] = [
                'description' => $success === '201'
                    ? 'Created. The new record is usually under `data`, sometimes beside a `message`.'
                    : 'Success. A single record or a message object. Collections are wrapped in `data`. Add `page` to also receive `links` and `meta`.',
                'content' => [
                    'application/json' => [
                        'schema' => $this->responseSchema($source, $httpMethod, $class),
                    ],
                ],
            ];
        }

        if ($secured) {
            $responses['401'] = ['$ref' => '#/components/responses/Unauthorized'];
            $responses['403'] = ['$ref' => '#/components/responses/Forbidden'];
        }
        if (in_array($httpMethod, ['get', 'put', 'patch', 'delete'], true) || str_contains((string) $method, 'show')) {
            $responses['404'] = ['$ref' => '#/components/responses/NotFound'];
        }
        if (! in_array($httpMethod, ['get', 'head'], true) || $method === 'index') {
            $responses['422'] = ['$ref' => '#/components/responses/ValidationError'];
        }
        $responses['429'] = ['$ref' => '#/components/responses/TooManyRequests'];

        return $responses;
    }

    /**
     * @return array<string, mixed>
     */
    private function responseSchema(string $source, string $httpMethod, ?string $controllerClass): array
    {
        if (preg_match('/([A-Za-z0-9_\\\\]+Resource)::collection\s*\(/', $source, $match)) {
            $ref = $this->resourceSchema($this->importedClass($controllerClass, $match[1]));

            return [
                'type' => 'object',
                'properties' => [
                    'data' => [
                        'type' => 'array',
                        'items' => ['$ref' => $ref],
                    ],
                    'links' => ['$ref' => '#/components/schemas/PaginationLinks'],
                    'meta' => ['$ref' => '#/components/schemas/PaginationMeta'],
                ],
            ];
        }

        if (preg_match('/([A-Za-z0-9_\\\\]+Resource)::make\s*\(/', $source, $match) || preg_match('/new\s+([A-Za-z0-9_\\\\]+Resource)\s*\(/', $source, $match)) {
            return [
                'type' => 'object',
                'properties' => [
                    'data' => ['$ref' => $this->resourceSchema($this->importedClass($controllerClass, $match[1]))],
                    'message' => ['type' => 'string'],
                ],
            ];
        }

        if (str_contains($source, 'showMessage(') && ! str_contains($source, 'responseData(')) {
            return ['$ref' => '#/components/schemas/Message'];
        }

        if ($httpMethod === 'delete') {
            return ['$ref' => '#/components/schemas/Message'];
        }

        return [
            'type' => 'object',
            'additionalProperties' => true,
            'properties' => [
                'data' => ['type' => 'object', 'additionalProperties' => true],
                'message' => ['type' => 'string'],
            ],
        ];
    }

    private function importedClass(?string $controllerClass, string $short): ?string
    {
        if (str_contains($short, '\\')) {
            return class_exists($short) ? $short : null;
        }
        if ($controllerClass === null) {
            return null;
        }

        $uses = $this->useMap($controllerClass);

        return isset($uses[$short]) && class_exists($uses[$short]) ? $uses[$short] : null;
    }

    /**
     * @return array<string, string>
     */
    private function useMap(string $class): array
    {
        static $cache = [];
        if (isset($cache[$class])) {
            return $cache[$class];
        }

        $file = file_get_contents((new ReflectionClass($class))->getFileName()) ?: '';
        $map = [];
        if (preg_match_all('/^use\s+([^;]+);/m', $file, $matches)) {
            foreach ($matches[1] as $use) {
                $use = trim($use);
                if (preg_match('/^(.+?)\s+as\s+(.+)$/', $use, $alias)) {
                    $map[trim($alias[2])] = trim($alias[1]);
                    continue;
                }
                $map[class_basename($use)] = $use;
            }
        }

        return $cache[$class] = $map;
    }

    private function resourceSchema(?string $class): string
    {
        if ($class === null || ! class_exists($class)) {
            return '#/components/schemas/GenericObject';
        }

        $name = str_replace('\\', '', Str::after($class, 'Resources\\'));
        if ($name === '') {
            $name = class_basename($class);
        }
        if (isset($this->resourceSchemas[$name])) {
            return '#/components/schemas/'.$name;
        }

        $properties = [];
        if (class_exists($class) && method_exists($class, 'toArray')) {
            $source = $this->methodSource(new ReflectionMethod($class, 'toArray'));
            $properties = $this->resourceProperties($source);
        }

        $this->resourceSchemas[$name] = [
            'type' => 'object',
            'description' => 'Fields returned by '.$name.'. Nested relations are included only when the endpoint eager-loads them.',
            'properties' => $properties === [] ? ['id' => ['type' => 'integer']] : $properties,
        ];

        return '#/components/schemas/'.$name;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function resourceProperties(string $source): array
    {
        if (! preg_match_all('/^[ \t]+\'([A-Za-z0-9_]+)\'\s*=>/m', $source, $matches, PREG_OFFSET_CAPTURE)) {
            return [];
        }

        $indents = [];
        foreach ($matches[0] as $index => $hit) {
            $lineStart = strrpos(substr($source, 0, $hit[1]), "\n");
            $lineStart = $lineStart === false ? 0 : $lineStart + 1;
            $indent = 0;
            while (($source[$lineStart + $indent] ?? '') === ' ') {
                $indent++;
            }
            $indents[$index] = $indent;
        }

        if ($indents === []) {
            return [];
        }
        $top = min($indents);
        $properties = [];
        foreach ($matches[1] as $index => $hit) {
            if ($indents[$index] !== $top) {
                continue;
            }
            $properties[$hit[0]] = $this->guessProperty($hit[0]);
        }

        return $properties;
    }

    /**
     * @return array<string, mixed>
     */
    private function guessProperty(string $name): array
    {
        if ($name === 'id' || str_ends_with($name, '_id') || $name === 'status') {
            return ['type' => 'integer'];
        }
        if (str_ends_with($name, '_at')) {
            return ['type' => 'string', 'format' => 'date-time', 'nullable' => true];
        }
        if (str_ends_with($name, '_date')) {
            return ['type' => 'string', 'format' => 'date', 'nullable' => true];
        }
        if (in_array($name, ['name', 'description', 'title'], true)) {
            return [
                'description' => 'Often a translatable object with `en` and `ar` keys. Some endpoints return a plain string instead.',
            ];
        }
        if (str_ends_with($name, 's') && ! str_ends_with($name, 'ss') && ! in_array($name, ['status', 'address'], true)) {
            return [
                'description' => 'Relation or list. Included when the endpoint loads it.',
            ];
        }

        return ['nullable' => true];
    }

    /**
     * @return array{permissions: array<string, list<string>>, currentSite: array<string, true>|null}
     */
    private function controllerMeta(string $class): array
    {
        if (isset($this->controllerMeta[$class])) {
            return $this->controllerMeta[$class];
        }

        $permissions = [];
        $currentSite = null;

        if (! class_exists($class)) {
            return $this->controllerMeta[$class] = ['permissions' => [], 'currentSite' => null];
        }

        $source = file_get_contents((new ReflectionClass($class))->getFileName()) ?: '';
        $constants = $this->permissionConstants();

        if (preg_match_all('/\$this->middleware\(\s*[\'"]permission:\'\s*\.\s*PermissionEnum::([A-Z0-9_]+)\s*\)(?:->only\(\s*\[([^\]]*)\]\s*\))?/s', $source, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $permission = $constants[$match[1]] ?? $match[1];
                $methods = $this->onlyMethods($match[2] ?? null, $class);
                foreach ($methods as $method) {
                    $permissions[$method][] = $permission;
                }
            }
        }

        if (preg_match_all('/\$this->middleware\(\s*[\'"]current\\.site[\'"]\s*\)(?:->only\(\s*\[([^\]]*)\]\s*\))?/s', $source, $matches, PREG_SET_ORDER)) {
            $currentSite = [];
            foreach ($matches as $match) {
                foreach ($this->onlyMethods($match[1] ?? null, $class) as $method) {
                    $currentSite[$method] = true;
                }
            }
        }

        return $this->controllerMeta[$class] = [
            'permissions' => $permissions,
            'currentSite' => $currentSite,
        ];
    }

    /**
     * @return list<string>
     */
    private function onlyMethods(?string $list, string $class): array
    {
        if ($list === null || trim($list) === '') {
            $methods = [];
            foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->class === $class && $method->name !== '__construct') {
                    $methods[] = $method->name;
                }
            }

            return $methods;
        }

        preg_match_all('/[\'"]([A-Za-z0-9_]+)[\'"]/', $list, $found);

        return $found[1];
    }

    /**
     * @return array<string, string>
     */
    private function permissionConstants(): array
    {
        static $constants = null;
        if ($constants !== null) {
            return $constants;
        }

        $constants = [];
        if (class_exists(\App\Enums\PermissionEnum::class)) {
            foreach ((new ReflectionClass(\App\Enums\PermissionEnum::class))->getConstants() as $name => $value) {
                if (is_string($value)) {
                    $constants[$name] = $value;
                }
            }
        }

        return $constants;
    }

    /**
     * @param  list<string>  $middleware
     */
    private function middlewareContains(array $middleware, string $needle): bool
    {
        foreach ($middleware as $item) {
            if ($item === $needle || str_starts_with($item, $needle.':')) {
                return true;
            }
        }

        return false;
    }

    private function tagFor(string $uri): string
    {
        $parts = explode('/', $uri);
        $segment = $parts[2] ?? 'other';

        return match ($segment) {
            'auth', 'me' => 'Authentication',
            'media' => 'Media',
            'reports' => 'Reports',
            'mobile' => 'Mobile',
            'companies' => 'Companies',
            'settings' => 'Settings',
            'sites' => 'Sites',
            'site-service-slas' => 'Site service SLAs',
            'zones' => 'Zones',
            'buildings' => 'Buildings',
            'floors' => 'Floors',
            'units' => 'Units',
            'departments' => 'Departments',
            'users' => 'Users',
            'roles', 'permissions' => 'Roles and permissions',
            'supervisor' => 'Supervisor',
            'manager' => 'Manager',
            'notifications' => 'Notifications',
            'system-logs' => 'System logs',
            'asset-categories' => 'Asset categories',
            'service-types', 'company-industries' => 'Reference data',
            'ppm-plans' => 'PPM plans',
            'open-ppms' => 'Open PPMs',
            'incidents' => 'Incidents',
            'checklists' => 'Checklists',
            'checklist-task-groups' => 'Checklist task groups',
            'maintenance-tasks' => 'Maintenance tasks',
            'work-permits' => 'Work permits',
            'work-permit-tasks' => 'Work permit tasks',
            'corrective-work-orders' => 'Corrective work orders',
            'work-orders' => 'Work orders',
            'spare-parts' => 'Spare parts',
            'assets', 'asset-media' => 'Assets',
            'import-batches', 'exports' => 'Imports and exports',
            default => Str::headline($segment),
        };
    }

    private function openApiPath(string $uri): string
    {
        $path = '/'.Str::after($uri, 'api/');

        return preg_replace('/\{([^}?]+)\?\}/', '{$1}', $path) ?? $path;
    }

    private function operationId(string $method, string $path): string
    {
        $id = $method.'_'.trim(preg_replace('/[^A-Za-z0-9]+/', '_', $path) ?? 'op', '_');

        return $id !== '' ? $id : $method.'_root';
    }

    private function methodSource(ReflectionMethod $method): string
    {
        $file = file($method->getFileName() ?: '');
        if ($file === false) {
            return '';
        }
        $start = $method->getStartLine() - 1;
        $length = $method->getEndLine() - $start;

        return implode('', array_slice($file, $start, $length));
    }

    /**
     * @return array<string, mixed>
     */
    private function messageResponse(string $description, int $status): array
    {
        return [
            'description' => $description,
            'content' => [
                'application/json' => [
                    'schema' => ['$ref' => '#/components/schemas/Message'],
                    'example' => ['message' => $description],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function sharedSchemas(): array
    {
        return [
            'AuthSession' => [
                'type' => 'object',
                'required' => ['user', 'token', 'two_factor_required', 'message'],
                'properties' => [
                    'user' => ['$ref' => '#/components/schemas/WebsiteUserResource'],
                    'token' => ['type' => 'string'],
                    'two_factor_required' => ['type' => 'boolean'],
                    'message' => ['type' => 'string'],
                ],
            ],
            'Message' => [
                'type' => 'object',
                'properties' => [
                    'message' => ['type' => 'string'],
                ],
            ],
            'ValidationError' => [
                'type' => 'object',
                'properties' => [
                    'message' => ['type' => 'string'],
                    'errors' => [
                        'type' => 'object',
                        'additionalProperties' => [
                            'type' => 'array',
                            'items' => ['type' => 'string'],
                        ],
                    ],
                ],
            ],
            'GenericObject' => [
                'type' => 'object',
                'additionalProperties' => true,
            ],
            'PaginationLinks' => [
                'type' => 'object',
                'description' => 'Present when the request includes `page`.',
                'properties' => [
                    'first' => ['type' => 'string', 'nullable' => true],
                    'last' => ['type' => 'string', 'nullable' => true],
                    'prev' => ['type' => 'string', 'nullable' => true],
                    'next' => ['type' => 'string', 'nullable' => true],
                ],
            ],
            'PaginationMeta' => [
                'type' => 'object',
                'description' => 'Present when the request includes `page`.',
                'properties' => [
                    'current_page' => ['type' => 'integer'],
                    'from' => ['type' => 'integer', 'nullable' => true],
                    'last_page' => ['type' => 'integer'],
                    'path' => ['type' => 'string'],
                    'per_page' => ['type' => 'integer'],
                    'to' => ['type' => 'integer', 'nullable' => true],
                    'total' => ['type' => 'integer'],
                ],
            ],
        ];
    }

    private function introduction(): string
    {
        return <<<'MD'
Hemaiah is the facilities operations API used by the web dashboard and the mobile app. It covers companies and sites, the location tree, assets, preventive maintenance (PPM), corrective work orders, incidents, work permits, users, and reports.

All client routes live under `/api/v1`. The `/api/v2` prefix is reserved and currently has no operations.

## Authentication

`POST /v1/auth/login` with `email` and `password` returns a Sanctum bearer token. Send it on later calls:

```
Authorization: Bearer {token}
Accept: application/json
```

Sign-in can also register a push token. Send `X-FCM-Token` and optionally `X-Platform` and `X-Device-Name` on the request that completes sign-in.

When `two_factor_required` is true, login emails a code and returns a pending token. Send the pending bearer token to `POST /v1/auth/2fa/verify` with the code. A successful response returns a replacement token and `two_factor_required: false`. Use the pending token to resend a code or sign out. Other authenticated routes return HTTP 403 until verification. Codes expire after 10 minutes, pending tokens after 15 minutes, and five failed attempts within 15 minutes trigger HTTP 429.

Password reset has three steps: `POST /v1/auth/forgot-password` (always responds the same way, so it does not reveal whether the email exists), `POST /v1/auth/verify-reset-otp`, then `POST /v1/auth/reset-password` with the `reset_token`.

Registration (`POST /v1/auth/register`) creates a `client_user` account that stays under review until an approver activates it. The server ignores `role` if an older client sends it. Load the site list for that form from `GET /v1/auth/sites`.

## Language

Send `Accept-Language: en` or `Accept-Language: ar`. The value must be exactly one of those two codes. Translatable fields such as names are objects with `en` and `ar` keys.

## Current site

Site-scoped lists and creates require the signed-in user to have `current_site_id`, except super admin and company admin. Set it with `PATCH /v1/me` and body `{ "current_site_id": 1 }`.

- No current site: `422` with `Current site not set. Please select a site.`
- Inactive site: `403`. A site manager may still call while the site is pending onboarding.

Optional `site_id` on list endpoints further restricts the result. Anyone who is not a super admin must already have access to that site.

## Roles

`super_admin`, `admin` (company admin), `site_manager`, `supervisor`, `technician`, `client_user`.

Super admin bypasses permission checks. Other roles need the permission named on each operation. Permissions use dotted names such as `assets.view_list`. An operation with no permission listed is still authenticated; it enforces the current-site rule and any role checks inside that action. Location records (buildings, floors, units, zones, departments) are in that group.

## Pagination and search

List endpoints built on the shared query builder return every matching row in `data` unless you send `page`. With `page`, the response adds `links` and `meta` (`current_page`, `per_page`, `total`, …). `per_page` applies only in that paginated mode.

`search_key` searches the resource's searchable columns. Other query keys that match a filterable column (often `status`, `site_id`, and foreign keys) are exact-match filters.

## Writes, imports, and files

Create and update bodies are JSON. Translatable text is nested: `"name": { "en": "...", "ar": "..." }`.

Spreadsheet import endpoints take `multipart/form-data` with an Excel file. Download the matching `template` endpoint first. Import and export jobs are queued; poll `GET /v1/import-batches/{uuid}` or `GET /v1/exports/{uuid}`.

Upload images and other files first through `POST /v1/media/upload` (single) or `POST /v1/media/upload-multiple`. Pass the returned storage path when you create the parent record.

## Errors

| Status | Meaning |
| --- | --- |
| 401 | Missing or invalid token |
| 403 | Authenticated, but missing permission or site access |
| 404 | Unknown id, or the record is outside the caller's scope |
| 422 | Validation failed, or a state rule rejected the action |
| 429 | Rate limit. Authenticated callers default to 1000 requests per minute. Guests default to 60 per minute per IP. |

Validation bodies look like `{ "message": "...", "errors": { "field": ["..."] } }`. Other errors are `{ "message": "..." }`.

## Corrective work order SLA

Targets are stored on the work order as `target_response_at` and `target_resolution_at`. They are calculated at creation from the site SLA (`site_id`, service type, and priority).

Putting a work order on hold freezes the SLA. The hold duration is added to `sla_frozen_minutes`, and both targets move forward by the same amount. The stored timestamps are the real due dates, including pauses.

The corrective resource returns:

- `time_tracking.total_minutes` — created to completed, closed, or now
- `time_tracking.frozen_minutes` — stored frozen minutes, plus the current hold if the order is on hold
- `time_tracking.active_sla_minutes` — total minus frozen
- `sla_performance.response` and `sla_performance.resolution` — `expected_minutes`, `actual_minutes`, `variance_minutes`, and `met` (`variance_minutes <= 0`)

## Realtime

Dashboard notifications can also arrive over Laravel Reverb. See `docs/reverb.md`.
MD;
    }
}
