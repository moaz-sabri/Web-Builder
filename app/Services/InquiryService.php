<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Cache;
use App\Core\Request;
use App\Repositories\InquiryRepository;

final class InquiryService
{
    /** The steps of an order; messages use new, done and cancelled only. */
    public const STATUSES = ['new', 'processing', 'ready', 'done', 'cancelled'];
    private const PER_HOUR = 10;

    public function __construct(private InquiryRepository $repo = new InquiryRepository())
    {
    }

    /**
     * One request for one thing. Anything but a plain message gets a secret code to follow it with.
     *
     * @param string|null $subject what is ordered, taken from the site's own content, never from the visitor
     * @return string|null the tracking code
     * @throws \RuntimeException with a user-facing Arabic message
     */
    public function submit(Request $r, string $kind, ?int $itemId, ?string $subject = null): ?string
    {
        if ($r->str('website') !== '') {   // honeypot
            return null;
        }
        $hash = hash('sha256', $r->ip() . (string) env('APP_KEY', 'k'));
        $n = Cache::hit('inq:' . $hash, 3600);
        if (($n ?? $this->repo->recentFromIp($hash) + 1) > self::PER_HOUR) {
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
            'date_wanted' => $date, 'time_wanted' => $time, 'ip_hash' => $hash,
            'subject' => $subject !== null ? mb_substr($subject, 0, 200) : null,
            'code' => $code = $kind === 'message' ? null : bin2hex(random_bytes(10)),
        ]);
        return $code;
    }

    /** What the holder of a code may see: never the name or contact details. */
    public function track(string $code): ?array
    {
        if (!preg_match('/^[a-f0-9]{20}$/', $code) || !($order = $this->repo->findByCode($code))) {
            return null;
        }
        return [
            'ref' => strtoupper(substr($code, 0, 6)),
            'kind' => (string) $order['kind'],
            'subject' => (string) $order['subject'],
            'status' => (string) $order['status'],
            'note' => (string) $order['note'],
            'created_at' => substr((string) $order['created_at'], 0, 16),
        ];
    }

    public function update(int $id, string $status, string $note): void
    {
        $this->repo->update($id, [
            'status' => in_array($status, self::STATUSES, true) ? $status : 'new',
            'note' => mb_substr(trim($note), 0, 500) ?: null,
        ]);
    }
}
