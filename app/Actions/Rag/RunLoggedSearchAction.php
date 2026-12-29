<?php

declare(strict_types=1);

namespace App\Actions\Rag;

use App\Models\ApiToken;
use App\Models\ContextBase;
use App\Models\ContextQuery;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

/**
 * Runs a search and records it (who asked, through which channel, what it
 * found) so the dashboard can show real usage. Logging never breaks a search.
 */
class RunLoggedSearchAction
{
    public function __construct(private readonly SearchContextAction $search) {}

    /**
     * @return array{mode: string, results: array<int, array<string, mixed>>}
     */
    public function handle(User $user, string $query, ?ContextBase $base, ?int $limit, string $channel, ?Request $request = null): array
    {
        $started = hrtime(true);
        $found = $this->search->handle($user, $query, $base, $limit);
        $duration = (int) ((hrtime(true) - $started) / 1_000_000);

        try {
            /** @var ApiToken|null $token */
            $token = $request?->attributes->get('api_token');
            $first = $found['results'][0] ?? null;

            ContextQuery::query()->create([
                'user_id' => $user->id,
                'context_base_id' => $base?->id ?? ($first['base']['id'] ?? null),
                'api_token_id' => $token?->id,
                'channel' => $channel,
                'agent' => $token !== null ? self::agentName($token->name) : 'Web',
                'query' => Str::limit(trim($query), 500, ''),
                'mode' => $found['mode'],
                'results_count' => count($found['results']),
                'top_source' => $first['document']['name'] ?? null,
                'duration_ms' => $duration,
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }

        return $found;
    }

    /**
     * Tokens made by the OAuth flow are named "OAuth: Claude"; show "Claude".
     */
    public static function agentName(string $tokenName): string
    {
        return Str::limit(trim(preg_replace('/^OAuth:\s*/i', '', $tokenName) ?? $tokenName) ?: 'API', 120, '');
    }
}
