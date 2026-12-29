<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\ContextNodeType;
use App\Models\ApiToken;
use App\Models\ContextBase;
use App\Models\ContextChunk;
use App\Models\ContextNode;
use App\Models\ContextQuery;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Collects the real numbers behind every dashboard card for one user.
 */
class BuildDashboardAction
{
    private const DAYS = 30;

    /**
     * @return array<string, mixed>
     */
    public function handle(User $user): array
    {
        $today = now()->startOfDay();
        $from = $today->copy()->subDays(self::DAYS - 1);
        $previousFrom = $from->copy()->subDays(self::DAYS);

        $perDay = ContextQuery::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total, SUM(CASE WHEN results_count > 0 THEN 1 ELSE 0 END) as hits')
            ->groupBy('day')
            ->get()
            ->keyBy(fn ($row): string => (string) $row->day);

        $days = [];

        for ($i = 0; $i < self::DAYS; $i++) {
            $key = $from->copy()->addDays($i)->toDateString();
            $row = $perDay->get($key);
            $days[] = ['date' => $key, 'total' => (int) ($row->total ?? 0), 'hits' => (int) ($row->hits ?? 0)];
        }

        $total = array_sum(array_column($days, 'total'));
        $hits = array_sum(array_column($days, 'hits'));
        $previousTotal = ContextQuery::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', $previousFrom)
            ->where('created_at', '<', $from)
            ->count();

        $nodes = ContextNode::query()
            ->whereIn('context_base_id', ContextBase::query()->where('user_id', $user->id)->select('id'))
            ->where('type', '!=', ContextNodeType::Folder->value);

        $statusCounts = (clone $nodes)->selectRaw('index_status, COUNT(*) as total')->groupBy('index_status')->pluck('total', 'index_status');
        $documents = (int) $statusCounts->sum();
        $indexed = (int) ($statusCounts['indexed'] ?? 0);
        $failed = (int) ($statusCounts['failed'] ?? 0);

        $lastWeek = array_slice($days, -7);

        return [
            'stats' => [
                'queries' => [
                    'value' => $total,
                    'previous' => $previousTotal,
                    'bars' => array_column($lastWeek, 'total'),
                ],
                'sources' => [
                    'value' => $indexed,
                    'documents' => $documents,
                    'pending' => (clone $nodes)->whereNull('index_status')->count(),
                    'failed' => $failed,
                    'bars' => $this->documentsGrowth($user, $today),
                ],
                'answered' => [
                    'value' => $total > 0 ? (int) round($hits / $total * 100) : null,
                    'bars' => array_map(
                        fn (array $day): int => $day['total'] > 0 ? (int) round($day['hits'] / $day['total'] * 100) : 0,
                        $lastWeek,
                    ),
                ],
            ],
            'series' => $days,
            'agents' => $this->agents($user, $from),
            'sources' => $this->sources($user),
            'activity' => $this->activity($user),
            'totals' => [
                'bases' => ContextBase::query()->where('user_id', $user->id)->count(),
                'tokens' => ApiToken::query()->where('user_id', $user->id)->count(),
            ],
        ];
    }

    /**
     * Documents created per day for the last 7 days.
     *
     * @return array<int, int>
     */
    private function documentsGrowth(User $user, CarbonInterface $today): array
    {
        $bars = [];

        for ($i = 6; $i >= 0; $i--) {
            $end = $today->copy()->subDays($i)->endOfDay();
            $bars[] = ContextNode::query()
                ->whereIn('context_base_id', ContextBase::query()->where('user_id', $user->id)->select('id'))
                ->where('type', '!=', ContextNodeType::Folder->value)
                ->where('created_at', '<=', $end)
                ->count();
        }

        return $bars;
    }

    /**
     * @return array<int, array{name: string, queries: int, channel: string, last_used_at: string|null}>
     */
    private function agents(User $user, CarbonInterface $from): array
    {
        $rows = ContextQuery::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', $from)
            ->selectRaw('agent, channel, COUNT(*) as total, MAX(created_at) as last_at')
            ->groupBy('agent', 'channel')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        return $rows->map(fn ($row): array => [
            'name' => (string) $row->agent,
            'queries' => (int) $row->total,
            'channel' => (string) $row->channel,
            'last_used_at' => $row->last_at !== null ? Carbon::parse($row->last_at)->toIso8601String() : null,
        ])->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function sources(User $user): array
    {
        $bases = ContextBase::query()
            ->where('user_id', $user->id)
            ->withCount([
                'contextNodes as documents_count' => fn ($query) => $query->where('type', '!=', ContextNodeType::Folder->value),
                'contextNodes as failed_count' => fn ($query) => $query->where('index_status', 'failed'),
                'contextNodes as pending_count' => fn ($query) => $query
                    ->where('type', '!=', ContextNodeType::Folder->value)
                    ->whereNull('index_status'),
            ])
            ->orderBy('name')
            ->limit(8)
            ->get();

        $chunks = ContextChunk::query()
            ->whereIn('context_base_id', $bases->pluck('id'))
            ->selectRaw('context_base_id, COUNT(*) as total')
            ->groupBy('context_base_id')
            ->pluck('total', 'context_base_id');

        $lastIndexed = ContextNode::query()
            ->whereIn('context_base_id', $bases->pluck('id'))
            ->selectRaw('context_base_id, MAX(indexed_at) as last_at')
            ->groupBy('context_base_id')
            ->pluck('last_at', 'context_base_id');

        return $bases->map(function (ContextBase $base) use ($chunks, $lastIndexed): array {
            $last = $lastIndexed->get($base->id);

            return [
                'id' => $base->id,
                'name' => $base->name,
                'color' => $base->color,
                'documents' => (int) $base->documents_count,
                'chunks' => (int) ($chunks[$base->id] ?? 0),
                'pending' => (int) $base->pending_count,
                'failed' => (int) $base->failed_count,
                'last_indexed_at' => $last !== null ? Carbon::parse($last)->toIso8601String() : null,
            ];
        })->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function activity(User $user): array
    {
        return ContextQuery::query()
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->latest('id')
            ->limit(8)
            ->get()
            ->map(fn (ContextQuery $query): array => [
                'id' => $query->id,
                'agent' => $query->agent,
                'channel' => $query->channel,
                'query' => $query->query,
                'source' => $query->top_source,
                'results' => $query->results_count,
                'at' => $query->created_at?->toIso8601String(),
            ])
            ->all();
    }
}
