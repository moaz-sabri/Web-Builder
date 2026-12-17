<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Form;
use App\Models\FormEntry;

final class FormRepository
{
    public function find(int $id): ?Form
    {
        return Form::query()->where('id', $id)->first();
    }

    /** @return list<Form> */
    public function all(): array
    {
        return Form::query()->orderBy('id')->get()->all();
    }

    public function create(array $data): int
    {
        return (int) Form::query()->insertGetId($data);
    }

    public function update(int $id, array $data): void
    {
        Form::query()->where('id', $id)->update($data);
    }

    public function delete(int $id): void
    {
        FormEntry::query()->where('form_id', $id)->delete();
        Form::query()->where('id', $id)->delete();
    }

    public function addEntry(int $formId, string $data, string $ipHash): void
    {
        FormEntry::query()->insert(['form_id' => $formId, 'data' => $data, 'status' => 'new', 'ip_hash' => $ipHash, 'created_at' => date('Y-m-d H:i:s')]);
    }

    /** @return list<FormEntry> newest first */
    public function entries(int $formId): array
    {
        return FormEntry::query()->where('form_id', $formId)->orderByDesc('id')->limit(300)->get()->all();
    }

    public function findEntry(int $id): ?FormEntry
    {
        return FormEntry::query()->where('id', $id)->first();
    }

    public function setEntryStatus(int $id, string $status): void
    {
        FormEntry::query()->where('id', $id)->update(['status' => $status]);
    }

    public function deleteEntry(int $id): void
    {
        FormEntry::query()->where('id', $id)->delete();
    }

    /** @return array<int,int> unread entries per form id */
    public function newCounts(): array
    {
        return array_map('intval', FormEntry::query()->where('status', 'new')->selectRaw('form_id, COUNT(*) AS c')->groupBy('form_id')->pluck('c', 'form_id')->all());
    }
}
