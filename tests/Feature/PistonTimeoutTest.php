<?php

use App\Models\Language;
use App\Models\Question;
use App\Models\TestCase;
use App\Services\PistonService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.piston.base_url' => 'http://piston:2000',
        'services.piston.compile_timeout_ms' => 10_000,
    ]);

    $this->question = Question::factory()->create([
        'time_limit_ms' => 1000,
        'memory_limit_mb' => 64,
    ]);
    $this->language = Language::factory()->create([
        'piston_language' => 'cpp',
        'version' => '10.2.0',
        'source_file_name' => 'main.cpp',
    ]);
    $this->testCase = TestCase::factory()->create([
        'question_id' => $this->question->id,
        'input' => '2 2',
        'expected_output' => '4',
        'is_sample' => true,
    ]);
});

it('gives compilation its own budget and covers both stages in the HTTP timeout', function () {
    $requestOptions = null;

    Http::preventStrayRequests();
    Http::fake(function (Request $request, array $options) use (&$requestOptions) {
        $requestOptions = $options;

        return Http::response(['run' => [
            'stdout' => "4\n",
            'stderr' => '',
            'code' => 0,
        ]]);
    });

    app(PistonService::class)->executeSource(
        $this->question,
        $this->language,
        "#include <iostream>\nint main() { int a, b; std::cin >> a >> b; std::cout << a + b; }",
        $this->testCase
    );

    Http::assertSent(fn (Request $request) => $request->url() === 'http://piston:2000/api/v2/execute'
        && $request['run_timeout'] === 1000
        && $request['compile_timeout'] === 10_000
        && $request['run_cpu_time'] === 1000
        && $request['compile_cpu_time'] === 10_000
    );

    expect($requestOptions['timeout'])->toBe(16);
});

it('falls back to the safe compile budget for invalid configuration', function (mixed $configuredTimeout) {
    config(['services.piston.compile_timeout_ms' => $configuredTimeout]);

    $requestOptions = null;

    Http::fake(function (Request $request, array $options) use (&$requestOptions) {
        $requestOptions = $options;

        return Http::response(['run' => [
            'stdout' => "4\n",
            'stderr' => '',
            'code' => 0,
        ]]);
    });

    app(PistonService::class)->executeSource(
        $this->question,
        $this->language,
        'int main() { return 0; }',
        $this->testCase
    );

    Http::assertSent(fn (Request $request) => $request['compile_timeout'] === 10_000
        && $request['compile_cpu_time'] === 10_000
    );

    expect($requestOptions['timeout'])->toBe(16);
})->with([
    'zero' => 0,
    'negative' => -1,
    'not an integer' => 'invalid',
]);
