<?php
declare(strict_types=1);

use App\Core\{App, Cache, Request};
use App\Services\{AuthService, BlockService, FormService, InstallService, PageService};

/** A published page with a form on it: [form id, block id]. */
$setup = function (): array {
    (new InstallService())->ensureSchema();
    (new AuthService())->createAdmin('admin', 'password123');
    Cache::flush();
    Cache::clearHits('form:' . hash('sha256', '0.0.0.0' . (string) env('APP_KEY', 'k')));
    $_SESSION = ['csrf' => 't'];
    $form = (new FormService())->create('Contact');
    $page = (new PageService())->create('P', 'p', published: true);
    $block = (new BlockService())->add($page, 'form', ['form_id' => (string) $form]);
    return [$form, $block];
};
$send = fn (int $block, array $fields, array $extra = []) => App::handle(require base_path('app/routes.php'), new Request('POST', "/forms/$block", post: $extra + ['_csrf' => 't', 'f' => $fields]));
$entries = fn (int $form) => (new FormService())->entries($form);

return [
    'a visitor answer is validated and stored under the field labels' => function () use ($setup, $send, $entries): void {
        [$form, $block] = $setup();
        $html = App::handle(require base_path('app/routes.php'), new Request('GET', '/p'))->body;
        assert_true(str_contains($html, "action=\"/forms/$block\"") && str_contains($html, 'name="f[0]"'));
        $send($block, ['Sami', '']);
        assert_same(0, count($entries($form)));
        $send($block, ['Sami', 'not a phone']);
        assert_same(0, count($entries($form)));
        $send($block, ['Sami', '0555 123', 'hi'], ['website' => 'spam']);
        assert_same(0, count($entries($form)));
        $send($block, ['Sami', '0555 123', 'hi']);
        assert_same(['الاسم' => 'Sami', 'الهاتف' => '0555 123', 'الرسالة' => 'hi'], $entries($form)[0]['data']);
    },
    'five answers an hour per address' => function () use ($setup, $send, $entries): void {
        [$form, $block] = $setup();
        for ($i = 0; $i < 7; $i++) {
            $send($block, ['a', '12345']);
        }
        assert_same(5, count($entries($form)));
    },
    'no answers through hidden blocks, drafts or a wrong token' => function () use ($setup, $send, $entries): void {
        [$form, $block] = $setup();
        $send($block, ['a', '12345'], ['_csrf' => 'wrong']);
        (new BlockService())->toggle($block);
        assert_same(404, $send($block, ['a', '12345'])->status);
        assert_same(0, count($entries($form)));
    },
    'the designer orders, drops and checks fields' => function () use ($setup): void {
        [$form] = $setup();
        $forms = new FormService();
        $forms->update($form, ['name' => 'N', 'fields' => [
            ['label' => 'B', 'type' => 'select', 'options' => 'x، y', 'order' => '2'],
            ['label' => '', 'type' => 'text'],
            ['label' => 'A', 'type' => 'nope', 'order' => '1'],
        ]]);
        $fields = $forms->find($form)['fields'];
        assert_same(['A', 'B'], array_column($fields, 'label'));
        assert_same('text', $fields[0]['type']);
        assert_same(['x', 'y'], $fields[1]['options']);
        assert_throws(fn () => $forms->update($form, ['name' => 'N', 'fields' => []]), InvalidArgumentException::class);
    },
    'deleting a form leaves its block harmless' => function () use ($setup): void {
        [$form] = $setup();
        (new FormService())->delete($form);
        $res = App::handle(require base_path('app/routes.php'), new Request('GET', '/p'));
        assert_same(200, $res->status);
        assert_true(!str_contains($res->body, '/forms/'));
    },
];
