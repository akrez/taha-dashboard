<?php

namespace App\Services;

use App\Enums\StatementItemTypeEnum;
use App\Http\Requests\Api\Project\BaseProjectRequest;
use App\Http\Requests\Api\Project\BaseStatementItemRequest;
use App\Http\Requests\Api\Project\BaseStatementRequest;
use App\Models\Project;
use App\Models\Statement;
use App\Support\Digits;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class StatementImportService
{
    /**
     * Integer numeric fields normalized from Persian/Arabic digits and thousand separators.
     *
     * @var list<string>
     */
    private const INTEGER_FIELDS = [
        'submitted_price',
        'approved_price',
    ];

    public function __construct(private readonly StatementExportService $exports) {}

    /**
     * Validate all spreadsheet rows first, then replace the statements of every
     * project that appears in the file. Projects outside the file are left untouched.
     *
     * @return array{total_rows: int, created_statements: int, created_items: int, deleted_statements: int}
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
        $statementDates = [];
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
                $statementDates,
                $projectCache,
                $errors,
            );
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['rows' => $errors]);
        }

        return DB::transaction(function () use ($rows): array {
            $projectIds = array_values(array_unique(array_map(
                fn (array $row): int => $row['project_id'],
                $rows,
            )));

            /** @var Collection<int, Project> $projects */
            $projects = Project::query()
                ->whereIn('id', $projectIds)
                ->get()
                ->keyBy('id');

            $deleted = 0;

            if ($projectIds !== []) {
                $deleted = Statement::query()
                    ->whereIn('project_id', $projectIds)
                    ->delete();
            }

            $createdStatements = 0;
            $createdItems = 0;
            $groups = [];

            foreach ($rows as $row) {
                $key = $row['project_id'].'|'.$row['statement_number'];

                if (! isset($groups[$key])) {
                    $groups[$key] = [
                        'project_id' => $row['project_id'],
                        'statement_number' => $row['statement_number'],
                        'statement_date' => $row['statement_date'],
                        'items' => [],
                    ];
                }

                if ($row['item'] !== null) {
                    $groups[$key]['items'][] = $row['item'];
                }
            }

            foreach ($groups as $group) {
                $statement = $projects[$group['project_id']]->statements()->create([
                    'statement_number' => $group['statement_number'],
                    'statement_date' => $group['statement_date'],
                ]);

                $createdStatements++;

                foreach ($group['items'] as $item) {
                    $statement->items()->create($item);
                    $createdItems++;
                }
            }

            return [
                'total_rows' => count($rows),
                'created_statements' => $createdStatements,
                'created_items' => $createdItems,
                'deleted_statements' => $deleted,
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
     * @param  array<string, string>  $statementDates
     * @param  array<string, Project|null>  $projectCache
     * @param  list<string>  $errors
     * @return array{project_id: int, statement_number: string|null, statement_date: string|null, item: array<string, mixed>|null}
     */
    private function parseAndValidateRow(
        array $raw,
        int $excelRow,
        array $headingMap,
        array &$statementDates,
        array &$projectCache,
        array &$errors,
    ): array {
        $internalCode = $this->normalizeDigits($raw['internal_code']);
        $statementNumber = $this->normalizeDigits($raw['statement_number']);
        $statementDate = $this->normalizeDigits($raw['statement_date']);
        $typeLabel = $this->nullableString($raw['type']);

        $prices = [];

        foreach (self::INTEGER_FIELDS as $field) {
            $prices[$field] = $this->normalizeIntegerString($raw[$field]);
        }

        $hasItem = $typeLabel !== null
            || $prices['submitted_price'] !== null
            || $prices['approved_price'] !== null;

        $prefix = $this->rowPrefix($excelRow, $internalCode, $statementNumber);

        $item = null;
        $invalidEnumFields = [];

        if ($hasItem) {
            $item = $prices;

            if ($typeLabel === null) {
                $item['type'] = null;
            } else {
                $case = StatementItemTypeEnum::fromTrans($typeLabel)
                    ?? StatementItemTypeEnum::fromString($typeLabel);

                if ($case === null) {
                    $item['type'] = null;
                    $invalidEnumFields['type'] = true;
                    $errors[] = "{$prefix}: مقدار «{$typeLabel}» برای {$headingMap['type']} معتبر نیست.";
                } else {
                    $item['type'] = $case->name;
                }
            }
        }

        $project = $this->resolveProject($internalCode, $projectCache);

        if ($internalCode !== null && $project === null) {
            $errors[] = "{$prefix}: پروژه‌ای با {$headingMap['internal_code']} «{$internalCode}» یافت نشد.";
        }

        if ($internalCode !== null && $statementNumber !== null) {
            $key = $internalCode.'|'.$statementNumber;

            if (isset($statementDates[$key]) && $statementDates[$key] !== $statementDate) {
                $errors[] = "{$prefix}: تاریخ صورت وضعیت برای این شماره با ردیف‌های قبلی یکسان نیست.";
            } else {
                $statementDates[$key] = $statementDate;
            }
        }

        $rules = [
            'internal_code' => BaseProjectRequest::internalCodeRules(),
            ...BaseStatementRequest::sharedRules(),
        ];

        $data = [
            'internal_code' => $internalCode,
            'statement_number' => $statementNumber,
            'statement_date' => $statementDate,
        ];

        if ($hasItem) {
            $rules = [...$rules, ...BaseStatementItemRequest::sharedRules()];
            $data = [...$data, ...$item];
        }

        $validator = Validator::make($data, $rules, [], $headingMap);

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
            'statement_number' => $statementNumber,
            'statement_date' => $statementDate,
            'item' => $item,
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

    private function rowPrefix(int $excelRow, ?string $internalCode, ?string $statementNumber): string
    {
        $details = [];

        if ($internalCode !== null) {
            $details[] = "کد سپهر {$internalCode}";
        }

        if ($statementNumber !== null) {
            $details[] = "صورت وضعیت {$statementNumber}";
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
