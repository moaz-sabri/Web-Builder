<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Cache;
use App\Core\Request;
use App\Models\Form;
use App\Models\FormEntry;
use App\Repositories\FormRepository;
use InvalidArgumentException;

/** Forms the owner designs: a list of fields, and the answers visitors send. */
final class FormService
{
    public const TYPES = ['text' => 'نص قصير', 'textarea' => 'نص طويل', 'phone' => 'هاتف', 'email' => 'بريد إلكتروني', 'date' => 'تاريخ', 'select' => 'قائمة خيارات', 'checkbox' => 'خانة موافقة'];
    private const MAX_FIELDS = 20;
    private const PER_HOUR = 5;

    public function __construct(private FormRepository $repo = new FormRepository())
    {
    }

    /** @return array{id:int,name:string,submit_label:string,fields:list<array>}|null */
    public function find(int $id): ?array
    {
        $form = $this->repo->find($id);
        return $form ? $this->hydrate($form) : null;
    }

    /** @return list<array> */
    public function all(): array
    {
        return array_map($this->hydrate(...), $this->repo->all());
    }

    /** A new form starts with the three usual contact fields. */
    public function create(string $name): int
    {
        return $this->repo->create([
            'name' => $this->name($name),
            'submit_label' => 'إرسال',
            'fields' => $this->encode([
                ['label' => 'الاسم', 'type' => 'text', 'required' => true, 'options' => []],
                ['label' => 'الهاتف', 'type' => 'phone', 'required' => true, 'options' => []],
                ['label' => 'الرسالة', 'type' => 'textarea', 'required' => false, 'options' => []],
            ]),
        ]);
    }

    /** Rows of the editor: a row without a label is dropped; "order" sorts them. */
    public function update(int $id, array $input): void
    {
        $rows = array_filter(array_values((array) ($input['fields'] ?? [])), 'is_array');
        usort($rows, fn (array $a, array $b) => (int) ($a['order'] ?? 99) <=> (int) ($b['order'] ?? 99));
        $fields = [];
        foreach ($rows as $row) {
            $label = mb_substr(trim((string) ($row['label'] ?? '')), 0, 100);
            if ($label === '' || isset($fields[$label]) || count($fields) >= self::MAX_FIELDS) {
                continue;
            }
            $type = isset(self::TYPES[$row['type'] ?? '']) ? $row['type'] : 'text';
            $options = $type === 'select' ? array_values(array_filter(array_map('trim', preg_split('/[,،\n]+/u', (string) ($row['options'] ?? '')) ?: []), 'strlen')) : [];
            if ($type === 'select' && !$options) {
                throw new InvalidArgumentException('أضف خيارات للقائمة «' . $label . '»');
            }
            $fields[$label] = ['label' => $label, 'type' => $type, 'required' => !empty($row['required']), 'options' => $options];
        }
        if (!$fields) {
            throw new InvalidArgumentException('الفورم يحتاج حقلًا واحدًا على الأقل');
        }
        $this->repo->update($id, [
            'name' => $this->name((string) ($input['name'] ?? '')),
            'submit_label' => mb_substr(trim((string) ($input['submit_label'] ?? '')), 0, 60) ?: 'إرسال',
            'fields' => $this->encode(array_values($fields)),
        ]);
    }

    public function delete(int $id): void
    {
        $this->repo->delete($id);
    }

    /**
     * Stores one submission. Inputs are f[0], f[1]… in field order.
     * @throws \RuntimeException with a user-facing message
     */
    public function submit(array $form, Request $r): void
    {
        if ($r->str('website') !== '') {   // honeypot
            return;
        }
        $answers = (array) $r->input('f', []);
        $data = [];
        foreach ($form['fields'] as $i => $field) {
            $value = is_scalar($answers[$i] ?? null) ? mb_substr(trim((string) $answers[$i]), 0, 2000) : '';
            if ($value === '') {
                if ($field['required']) {
                    throw new \RuntimeException('الحقل «' . $field['label'] . '» مطلوب.');
                }
                continue;
            }
            $valid = match ($field['type']) {
                'email' => filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
                'phone' => preg_match('/^[\d+\s()-]{3,30}$/', $value) === 1,
                'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1,
                'select' => in_array($value, $field['options'], true),
                default => true,
            };
            if (!$valid) {
                throw new \RuntimeException('قيمة غير صالحة في «' . $field['label'] . '».');
            }
            $data[$field['label']] = $field['type'] === 'checkbox' ? 'نعم' : $value;
        }
        if (!$data) {
            throw new \RuntimeException('الفورم فارغ.');
        }
        $hash = hash('sha256', $r->ip() . (string) env('APP_KEY', 'k'));
        if (Cache::hit('form:' . $hash, 3600) > self::PER_HOUR) {
            throw new \RuntimeException('عدد الطلبات كبير، حاول لاحقًا.');
        }
        $this->repo->addEntry($form['id'], $this->encode($data), $hash);
    }

    /** @return list<array{id:int,status:string,created_at:string,data:array<string,string>}> */
    public function entries(int $formId): array
    {
        return array_map(fn (FormEntry $e) => [
            'id' => (int) $e['id'], 'status' => (string) $e['status'], 'created_at' => (string) $e['created_at'],
            'data' => json_decode((string) $e['data'], true) ?: [],
        ], $this->repo->entries($formId));
    }

    /** @return int|null form id of the entry */
    public function toggleEntry(int $entryId): ?int
    {
        $entry = $this->repo->findEntry($entryId);
        if (!$entry) {
            return null;
        }
        $this->repo->setEntryStatus($entryId, $entry['status'] === 'new' ? 'done' : 'new');
        return (int) $entry['form_id'];
    }

    /** @return int|null form id of the entry */
    public function deleteEntry(int $entryId): ?int
    {
        $entry = $this->repo->findEntry($entryId);
        $this->repo->deleteEntry($entryId);
        return $entry ? (int) $entry['form_id'] : null;
    }

    private function name(string $name): string
    {
        $name = mb_substr(trim($name), 0, 100);
        if ($name === '') {
            throw new InvalidArgumentException('اسم الفورم مطلوب');
        }
        return $name;
    }

    private function encode(array $value): string
    {
        return (string) json_encode($value, JSON_UNESCAPED_UNICODE);
    }

    private function hydrate(Form $f): array
    {
        return ['id' => (int) $f['id'], 'name' => (string) $f['name'], 'submit_label' => (string) $f['submit_label'], 'fields' => json_decode((string) $f['fields'], true) ?: []];
    }
}
