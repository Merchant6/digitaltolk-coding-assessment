<?php

namespace App\Console\Commands;

use App\Models\Translation;
use App\Models\User;
use App\Services\TranslationService;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

class BenchmarkTranslationsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'translations:benchmark
        {--ensure-count=100000 : Minimum translation records to benchmark against}
        {--chunk=1000 : Seed chunk size when more records are needed}
        {--locale=en : Locale to benchmark export and search against}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Benchmark translation API paths and report timings in milliseconds.';

    public function __construct(
        private readonly TranslationService $translations,
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(Kernel $kernel): int
    {
        $this->ensureDataset();

        $token = $this->benchmarkUser()
            ->createToken('benchmark')
            ->plainTextToken;

        $locale = (string) $this->option('locale');
        $translation = Translation::query()
            ->whereHas('locale', fn ($query) => $query->where('code', $locale))
            ->oldest('id')
            ->firstOrFail();

        $results = [
            ['Create translation', ...$this->measure(fn () => $this->request($kernel, 'POST', '/api/translations', $token, [
                'locale' => $locale,
                'key' => 'benchmark.'.now()->timestamp.'.'.random_int(1000, 9999),
                'content' => 'Benchmark translation content',
                'tags' => ['web'],
            ]))],
            ['Show translation', ...$this->measure(fn () => $this->request($kernel, 'GET', "/api/translations/{$translation->uuid}", $token))],
            ['Update translation', ...$this->measure(fn () => $this->request($kernel, 'PATCH', "/api/translations/{$translation->uuid}", $token, [
                'content' => 'Benchmark updated at '.now()->toISOString(),
            ]))],
            ['Search by locale/tag/key', ...$this->measure(fn () => $this->request($kernel, 'GET', '/api/translations?locale='.$locale.'&tag=web&key=screen&per_page=25', $token))],
            ['Export page 1', ...$this->measure(fn () => $this->request($kernel, 'GET', "/api/translations/export/{$locale}?per_page=1000&page=1", $token))],
            ['Export page 2', ...$this->measure(fn () => $this->request($kernel, 'GET', "/api/translations/export/{$locale}?per_page=1000&page=2", $token))],
        ];

        $this->table(
            ['Check', 'Status', 'Milliseconds', 'Target', 'Result'],
            collect($results)->map(function (array $result): array {
                [$name, $status, $milliseconds] = $result;
                $target = str_contains($name, 'Export') ? 500.0 : 200.0;

                return [
                    $name,
                    $status,
                    number_format($milliseconds, 2),
                    '< '.$target.' ms',
                    $milliseconds < $target ? 'PASS' : 'FAIL',
                ];
            })->all(),
        );

        return self::SUCCESS;
    }

    private function ensureDataset(): void
    {
        $required = max((int) $this->option('ensure-count'), 1);
        $current = Translation::query()->count();

        if ($current >= $required) {
            $this->components->info("Using existing {$current} translation records.");

            return;
        }

        $needed = $required - $current;
        $this->components->info("Seeding {$needed} translation records for benchmark.");

        Artisan::call('translations:seed', [
            'count' => $needed,
            '--chunk' => (int) $this->option('chunk'),
        ], $this->output);
    }

    private function benchmarkUser(): User
    {
        return User::query()->updateOrCreate(
            ['email' => 'benchmark@example.com'],
            [
                'name' => 'Benchmark User',
                'password' => Hash::make('password'),
            ],
        );
    }

    /**
     * @return array{int, float}
     */
    private function measure(callable $callback): array
    {
        $startedAt = hrtime(true);
        $status = $callback();

        return [
            $status,
            (hrtime(true) - $startedAt) / 1_000_000,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function request(Kernel $kernel, string $method, string $uri, string $token, array $payload = []): int
    {
        $request = Request::create($uri, $method, $payload);
        $request->headers->set('Accept', 'application/json');
        $request->headers->set('Authorization', "Bearer {$token}");

        $response = $kernel->handle($request);
        $kernel->terminate($request, $response);

        return $response->getStatusCode();
    }
}
