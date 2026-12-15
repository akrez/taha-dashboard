<?php

namespace App\Services;

use App\Enums\CurrencyUnitEnum;
use App\Http\Requests\Api\Project\BaseAddendumRequest;
use App\Http\Requests\Api\Project\BaseProjectRequest;
use App\Models\Addendum;
use App\Models\Project;
use App\Support\Digits;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class AddendaImportService
{
    /**
     * Integer numeric fields normalized from Persian/Arabic digits and thousand separators.
     *
     * @var list<string>
     */
    private const INTEGER_FIELDS = [
        'number',
        'duration',
        'amount_rials',
        'amount_currency',
    ];

    public function __construct(private readonly AddendaExportService $exports) {}

    /**
     * Validate all spreadsheet rows first, then replace the addenda of every project
     * that appears in the file. Projects outside the file are left untouched.
     *
     * @return array{total_rows: int, created_addenda: int, deleted_addenda: int}
     */
    public function import(UploadedFile $file): array
    {
        try {
            $sheets = Excel::toArray(new class {}, $file);
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'rows' => ['خواندن فایل اکسل ناموفق بود.'],
            ]);
        }

        $sheet = $sheets[0] ?? [];

        if ($sheet === []) {
            throw ValidationException::withMessages([
                'rows' => ['فایل اکسل خالی است.'],
            ]);
        }

        $headingMap = $this->exports->headingMap();
        $headerIndexes = $this->headerIndexes((array) array_shift($sheet), $headingMap);

        $rows = [];
        $errors = [];
        $keyRows = [];
        $projectCache = [];

        foreach ($sheet as $index => $rawRow) {
            $excelRow = $index + 2;
            $rawMapped = $this->mapRow((array) $rawRow, $headerIndexes, $headingMap);

            if ($this->isEmptyRow($rawMapped)) {
                continue;
            }

            $rows[] = $this->parseAndValidateRow(
                $rawMapped,
                $excelRow,
                $headingMap,
                $keyRows,
                $projectCache,
                $errors,
            );
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['rows' => $errors]);
        }

        return DB::transaction(function () use ($rows): array {
            $created = 0;
            $deleted = 0;
            $projectIds = array_values(array_unique(array_map(
                fn (array $row): int => $row['project_id'],
                $rows,
            )));

            /** @var Collection<int, Project> $projects */
            $projects = Project::query()
                ->whereIn('id', $projectIds)
                ->get()
                ->keyBy('id');

            if ($projectIds) {
                $deleted = Addendum::query()
                    ->whereIn('project_id', $projectIds)
                    ->delete();
            }

            foreach ($rows as $row) {
                $projects[$row['project_id']]->addenda()->create($row['attributes']);
                $created++;
            }

            $projects->each(fn (Project $project) => $project->syncContractEndDateWithAddendum());

            return [
                'total_rows' => count($rows),
                'created_addenda' => $created,
                'deleted_addenda' => $deleted,
            ];
        });
    }

    /**
     * @param  array<int, mixed>  $headers
     * @param  array<string, string>  $headingMap
     * @return array<string, int>
     */
    private function headerIndexes(array $headers, array $headingMap): array
    {
        $indexes = [];

        foreach ($headers as $index => $header) {
            $name = trim((string) $header);
            $name = preg_replace('/^\x{FEFF}/u', '', $name) ?? $name;
            $indexes[$name] = $index;
        }

        $missing = array_values(array_diff(array_values($headingMap), array_keys($indexes)));

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'rows' => ['ستون‌های الزامی زیر در فایل وجود ندارند: '.implode('، ', $missing)],
            ]);
        }

        return $indexes;
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $indexes
     * @param  array<string, string>  $headingMap
     * @return array<string, mixed>
     */
    private function mapRow(array $row, array $indexes, array $headingMap): array
    {
        $mapped = [];

        foreach ($headingMap as $column => $heading) {
            $mapped[$column] = $row[$indexes[$heading]] ?? null;
        }

        return $mapped;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if ($this->nullableString($value) !== null) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @param  array<string, string>  $headingMap
     * @param  array<string, int>  $keyRows
     * @param  array<string, Project|null>  $projectCache
     * @param  list<string>  $errors
     * @return array{project_id: int, attributes: array<string, mixed>}
     */
    private function parseAndValidateRow(
        array $raw,
        int $excelRow,
        array $headingMap,
        array &$keyRows,
        array &$projectCache,
        array &$errors,
    ): array {
        $internalCode = $this->normalizeDigits($raw['internal_code']);
        $number = $this->normalizeIntegerString($raw['number']);
        $prefix = $this->rowPrefix($excelRow, $internalCode, $number);

        $attributes = [];

        foreach (self::INTEGER_FIELDS as $field) {
            $attributes[$field] = $this->normalizeIntegerString($raw[$field]);
        }

        $invalidEnumFields = [];
        $currencyLabel = $this->nullableString($raw['currency_unit']);

        if ($currencyLabel === null) {
            $attributes['currency_unit'] = null;
        } else {
            $case = CurrencyUnitEnum::fromTrans($currencyLabel);

            if ($case === null) {
                $attributes['currency_unit'] = null;
                $invalidEnumFields['currency_unit'] = true;
                $errors[] = "{$prefix}: مقدار «{$currencyLabel}» برای {$headingMap['currency_unit']} معتبر نیست.";
            } else {
                $attributes['currency_unit'] = $case->name;
            }
        }

        $project = $this->resolveProject($internalCode, $projectCache);

        if ($internalCode !== null && $project === null) {
            $errors[] = "{$prefix}: پروژه‌ای با {$headingMap['internal_code']} «{$internalCode}» یافت نشد.";
        }

        if ($internalCode !== null && $number !== null) {
            $key = $internalCode.'|'.$number;

            if (isset($keyRows[$key])) {
                $errors[] = "{$prefix}: شماره الحاقیه برای این پروژه تکراری است و قبلاً در ردیف {$keyRows[$key]} آمده است.";
            } else {
                $keyRows[$key] = $excelRow;
            }
        }

        $validator = Validator::make(
            ['internal_code' => $internalCode, ...$attributes],
            $this->rowRules(),
            [],
            $headingMap,
        );

        foreach ($validator->errors()->messages() as $field => $messages) {
            if (isset($invalidEnumFields[$field])) {
                continue;
            }

            foreach ($messages as $message) {
                $errors[] = $this->formatRowError($prefix, $headingMap[$field] ?? $field, $message);
            }
        }

        return [
            'project_id' => $project?->getKey() ?? 0,
            'attributes' => $attributes,
        ];
    }

    /**
     * Reuse addendum validation rules from the form requests for Excel import.
     *
     * @return array<string, mixed>
     */
    private function rowRules(): array
    {
        return [
            'internal_code' => BaseProjectRequest::internalCodeRules(),
            'number' => ['required', 'integer', 'min:1', 'max:65535'],
            ...BaseAddendumRequest::sharedRules(),
        ];
    }

    /**
     * @param  array<string, Project|null>  $cache
     */
    private function resolveProject(?string $internalCode, array &$cache): ?Project
    {
        if ($internalCode === null) {
            return null;
        }

        if (! array_key_exists($internalCode, $cache)) {
            $cache[$internalCode] = Project::query()
                ->where('internal_code', $internalCode)
                ->first();
        }

        return $cache[$internalCode];
    }

    private function rowPrefix(int $excelRow, ?string $internalCode, ?string $number): string
    {
        $details = [];

        if ($internalCode !== null) {
            $details[] = "کد سپهر {$internalCode}";
        }

        if ($number !== null) {
            $details[] = "الحاقیه {$number}";
        }

        if ($details === []) {
            return "ردیف {$excelRow}";
        }

        return "ردیف {$excelRow} (".implode(' - ', $details).')';
    }

    private function formatRowError(string $prefix, string $label, string $message): string
    {
        if (str_contains($message, $label)) {
            return "{$prefix}: {$message}";
        }

        return "{$prefix}: {$label}: {$message}";
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_bool($value)) {
            return strval((int) $value);
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            $value = floor($value) === $value
                ? number_format($value, 0, '', '')
                : rtrim(rtrim(sprintf('%.10F', $value), '0'), '.');
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function normalizeDigits(mixed $value): ?string
    {
        $value = $this->nullableString($value);

        return $value === null ? null : Digits::toEnglish($value);
    }

    private function normalizeIntegerString(mixed $value): ?string
    {
        $value = $this->normalizeDigits($value);

        if ($value === null) {
            return null;
        }

        return str_replace([',', '٬'], '', $value);
    }
}
