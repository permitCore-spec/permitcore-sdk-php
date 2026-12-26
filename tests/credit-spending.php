<?php
// Run as a standalone PHP CLI test. Intercept transport in this process only.
declare(strict_types=1);
namespace PermitCore;

require_once __DIR__ . '/../src/PermitCoreClient.php';
function curl_init(string $url): object { return (object)['url' => $url]; }
function curl_setopt_array(object $request, array $options): void { $request->options = $options; }
function curl_setopt(object $request, int $option, string $value): void { $request->body = $value; }
function curl_errno(object $request): int { return 0; }
function curl_getinfo(object $request, int $key): int { return 200; }
function curl_exec(object $request): string {
    $GLOBALS['requests'][] = $request;
    return '{"allowed":true,"remaining":7,"allowanceRemaining":2,"topUpRemaining":5,"held":3,"replayed":false,"unitLabel":"page"}';
}

$client = new PermitCoreClient('https://example.invalid', false);
$cases = json_decode(file_get_contents((is_file(__DIR__ . '/../test-vectors/credit-spending.json') ? __DIR__ . '/..' : __DIR__ . '/../..') . '/test-vectors/credit-spending.json'), true, 512, JSON_THROW_ON_ERROR);
foreach ($cases as $case) {
    $requests = [];
    $method = lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $case['method']))));
    $result = $client->$method(...$case['args']);
    if (count($requests) !== 1 || $requests[0]->url !== 'https://example.invalid/' . $case['path']
        || $requests[0]->options[CURLOPT_CUSTOMREQUEST] !== 'POST'
        || !in_array('X-Api-Key: test-auth', $requests[0]->options[CURLOPT_HTTPHEADER], true)
        || json_decode($requests[0]->body, true, 512, JSON_THROW_ON_ERROR) != $case['body']
        || !$result->allowed || $result->held !== 3 || $result->unitLabel !== 'page') {
        throw new \RuntimeException('Failed spending contract for ' . $method);
    }
}
echo count($cases) . " spending requests passed\n";
