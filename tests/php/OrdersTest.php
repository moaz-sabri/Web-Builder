<?php
declare(strict_types=1);

use App\Core\Request;
use App\Repositories\InquiryRepository;
use App\Repositories\ItemRepository;
use App\Services\InquiryService;
use App\Services\QrService;

// A new address each time: the hourly limit is kept in the cache, which outlives a test run.
$order = fn (?string $ip = null) => new Request('POST', '/inquire', post: ['name' => 'Sam', 'phone' => '0555'], server: ['REMOTE_ADDR' => $ip ?? bin2hex(random_bytes(8))]);

return [
    'an order gets a code, a message does not; the code shows no personal data' => function () use ($fresh, $order): void {
        $fresh();
        $service = new InquiryService();
        $code = $service->submit($order(), 'order', null, 'Chair');
        assert_true(preg_match('/^[a-f0-9]{20}$/', (string) $code) === 1);
        $view = $service->track((string) $code);
        assert_same('Chair', $view['subject']);
        assert_true(!in_array('Sam', $view, true) && !in_array('0555', $view, true));
        assert_same(null, $service->submit($order(), 'message', null));
        assert_same(null, $service->track("x' OR 1=1"));
    },
    'status and note reach the customer, unknown status falls back' => function () use ($fresh, $order): void {
        $fresh();
        $service = new InquiryService();
        $code = (string) $service->submit($order(), 'order', null, 'Chair');
        $id = (int) (new InquiryRepository())->findByCode($code)['id'];
        $service->update($id, 'processing', 'soon');
        assert_same(['processing', 'soon'], [$service->track($code)['status'], $service->track($code)['note']]);
        $service->update($id, 'hacked', '');
        assert_same('new', $service->track($code)['status']);
    },
    'ten requests an hour per address' => function () use ($fresh, $order): void {
        $fresh();
        $service = new InquiryService();
        $ip = bin2hex(random_bytes(8));
        for ($i = 0; $i < 10; $i++) {
            $service->submit($order($ip), 'order', null, 'x');
        }
        assert_throws(fn () => $service->submit($order($ip), 'order', null, 'x'), RuntimeException::class);
    },
    'items are orderable unless switched off' => function () use ($fresh): void {
        $fresh();
        $items = new ItemRepository();
        assert_same(1, (int) $items->find($items->save(null, ['title' => 'a', 'active' => 1]))['orderable']);
    },
    'the QR code is square, sized to the text, and refuses what does not fit' => function (): void {
        $qr = new QrService();
        assert_same(25, count($qr->matrix(str_repeat('a', 20))));
        assert_same(41, count($qr->matrix(str_repeat('a', 106))));
        assert_same(null, $qr->svg(str_repeat('a', 107)));
        // Frozen output of an encoder checked with a real QR reader (all lengths 1–106).
        assert_same('18d8a2e2e6976451f6888d11357759c9eeb63b2b086df542c7338d84d706e887', hash('sha256', (string) json_encode($qr->matrix('https://example.test/track/0123456789abcdef0123'))));
    },
];
