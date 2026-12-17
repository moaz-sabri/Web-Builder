<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Inquiry;

final class InquiryRepository
{
    public function create(array $data): int
    {
        return (int) Inquiry::query()->insertGetId($data + ['created_at' => date('Y-m-d H:i:s')]);
    }

    /** @return list<Inquiry> with `item_title` */
    public function list(string $status = '', string $kind = ''): array
    {
        $query = Inquiry::query()->from('inquiries as q')
            ->leftJoin('items as i', 'i.id', '=', 'q.item_id')
            ->select('q.*', 'i.title as item_title');
        if ($status !== '') {
            $query->where('q.status', $status);
        }
        if ($kind !== '') {
            $query->where('q.kind', $kind);
        }
        return $query->orderByDesc('q.id')->limit(300)->get()->all();
    }

    public function update(int $id, array $data): void
    {
        Inquiry::query()->whereKey($id)->update($data);
    }

    public function findByCode(string $code): ?Inquiry
    {
        return Inquiry::query()->where('code', $code)->first();
    }

    public function delete(int $id): void
    {
        Inquiry::query()->whereKey($id)->delete();
    }

    /** @return array<string,int> aggregate counts by status, not entities */
    public function countByStatus(): array
    {
        return array_map('intval', Inquiry::query()->selectRaw('status, COUNT(*) AS c')->groupBy('status')->pluck('c', 'status')->all());
    }

    /**
     * Inquiries per day for the last $days days (oldest first), for the dashboard chart.
     * @return list<array{label:string,n:int}>
     */
    public function daily(int $days = 14): array
    {
        $since = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
        $rows = Inquiry::query()->selectRaw('SUBSTR(created_at, 1, 10) AS d, COUNT(*) AS c')
            ->where('created_at', '>=', $since)->groupByRaw('SUBSTR(created_at, 1, 10)')->pluck('c', 'd')->all();
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $t = strtotime("-$i days");
            $out[] = ['label' => date('m/d', $t), 'n' => (int) ($rows[date('Y-m-d', $t)] ?? 0)];
        }
        return $out;
    }

    public function recentFromIp(string $hash, int $minutes = 60): int
    {
        return Inquiry::query()->where('ip_hash', $hash)->where('created_at', '>=', date('Y-m-d H:i:s', time() - $minutes * 60))->count();
    }

    /** Removes every inquiry (demo seeding). MySQL refuses TRUNCATE on a referenced table. */
    public function clear(): void
    {
        Inquiry::query()->delete();
    }
}
