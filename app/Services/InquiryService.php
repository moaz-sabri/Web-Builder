<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Cache;
use App\Core\Request;
use App\Repositories\InquiryRepository;

final class InquiryService
{
    public function __construct(private InquiryRepository $repo = new InquiryRepository())
    {
    }

    /** @throws \RuntimeException with a user-facing Arabic message */
    public function submit(Request $r, string $kind, ?int $itemId): void
    {
        if ($r->str('website') !== '') {   // honeypot
            return;
        }
        $hash = hash('sha256', $r->ip() . (string) env('APP_KEY', 'k'));
        $n = Cache::hit('inq:' . $hash, 3600);
        if (($n ?? $this->repo->recentFromIp($hash)) >= ($n === null ? 5 : 6)) {
            throw new \RuntimeException('عدد الطلبات كبير، حاول لاحقًا.');
        }
        $name = $r->str('name', 150);
        $phone = preg_replace('/[^\d+\s-]/', '', $r->str('phone', 30)) ?? '';
        $email = $r->str('email', 150);
        if ($name === '') {
            throw new \RuntimeException('الاسم مطلوب.');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('البريد الإلكتروني غير صالح.');
        }
        if ($phone === '' && $email === '') {
            throw new \RuntimeException('أدخل رقم هاتف أو بريدًا إلكترونيًا للتواصل.');
        }
        $date = $time = null;
        if ($kind === 'booking') {
            $date = $r->str('date_wanted', 10);
            $d = \DateTime::createFromFormat('Y-m-d', $date);
            if (!$d || $d->format('Y-m-d') !== $date || $date < date('Y-m-d')) {
                throw new \RuntimeException('اختر تاريخًا صحيحًا من اليوم فصاعدًا.');
            }
            $time = preg_match('/^\d{2}:\d{2}$/', $r->str('time_wanted', 5)) ? $r->str('time_wanted', 5) : null;
        }
        $this->repo->create([
            'kind' => $kind, 'item_id' => $itemId ?: null, 'name' => $name, 'phone' => $phone ?: null,
            'email' => $email ?: null, 'message' => mb_substr(trim((string) $r->input('message', '')), 0, 2000),
            'date_wanted' => $date, 'time_wanted' => $time,
            'quantity' => $kind === 'order' ? max(1, min(99, (int) $r->input('quantity', 1))) : null,
            'ip_hash' => $hash,
        ]);
    }
}
