<?php

namespace App\Services;

use App\Enums\ActivityStatusEnum;
use App\Enums\CivilStatusEnum;
use App\Enums\ContractTypeEnum;
use App\Enums\CountryEnum;
use App\Enums\CurrencyUnitEnum;
use App\Enums\ProjectGroupEnum;
use App\Enums\ProjectTypeEnum;
use App\Enums\ProvinceEnum;
use App\Http\Requests\Api\Project\BaseProjectRequest;
use App\Models\Employer;
use App\Models\Project;
use App\Support\Digits;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ProjectImportService
{
    /**
     * Mapping of enum project columns to their enum class.
     *
     * @var array<string, class-string>
     */
    private const ENUM_FIELDS = [
        'province' => ProvinceEnum::class,
        'country' => CountryEnum::class,
        'currency_unit' => CurrencyUnitEnum::class,
        'activity_status' => ActivityStatusEnum::class,
        'is_civil' => CivilStatusEnum::class,
        'contract_type' => ContractTypeEnum::class,
        'project_group' => ProjectGroupEnum::class,
    ];

    /**
     * Jalali date fields normalized before validation.
     *
     * @var list<string>
     */
    private const DATE_FIELDS = [
        'contract_date',
        'notification_date',
        'project_start_date',
        'contract_end_date',
    ];

    /**
     * Integer numeric fields normalized from Persian/Arabic digits and thousand separators.
     *
     * @var list<string>
     */
    private const INTEGER_FIELDS = [
        'initial_amount_rials',
        'initial_amount_currency',
        'initial_contract_duration',
    ];

    public function __construct(private readonly ProjectExportService $exports) {}

    /**
     * Validate all spreadsheet rows first, then upsert projects by internal_code.
     *
     * @return array{total_rows: int, created_projects: int, updated_projects: int}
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
        $internalCodeRows = [];

        foreach ($sheet as $index => $rawRow) {
            $excelRow = $index + 2;
            $rawMapped = $this->mapRow((array) $rawRow, $headerIndexes, $headingMap);

            if ($this->isEmptyRow($rawMapped)) {
                continue;
            }

            $parsed = $this->parseAndValidateRow($rawMapped, $excelRow, $headingMap, $internalCodeRows, $errors);
            $rows[] = $parsed;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['rows' => $errors]);
        }

        return DB::transaction(function () use ($rows): array {
            $created = 0;
            $updated = 0;
            $employerIds = [];

            foreach ($rows as $row) {
                $attributes = $row['attributes'];
                $attributes['employer_id'] = $this->resolveEmployerId($row['employer_name'], $employerIds);

                $project = Project::query()
                    ->where('internal_code', $attributes['internal_code'])
                    ->first();

                if ($project === null) {
                    $project = Project::query()->create($attributes);
                    $created++;
                } else {
                    $project->update($attributes);
                    $updated++;
                }

                $project->syncContractEndDateWithAddendum();
            }

            return [
                'total_rows' => count($rows),
                'created_projects' => $created,
                'updated_projects' => $updated,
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
     * @param  array<string, int>  $internalCodeRows
     * @param  list<string>  $errors
     * @return array{employer_name: ?string, attributes: array<string, mixed>}
     */
    private function parseAndValidateRow(
        array $raw,
        int $excelRow,
        array $headingMap,
        array &$internalCodeRows,
        array &$errors,
    ): array {
        $projectName = $this->nullableString($raw['project_name']);
        $internalCode = $this->normalizeDigits($raw['internal_code']);
        $employerName = $this->nullableString($raw['employer_id']);
        $prefix = $this->rowPrefix($excelRow, $projectName, $internalCode);

        $attributes = [
            'project_name' => $projectName,
            'short_name' => $this->nullableString($raw['short_name']),
            'internal_code' => $internalCode,
            'contract_number' => $this->nullableString($raw['contract_number']),
            'project_dimension' => $this->normalizeDecimalString($raw['project_dimension']),
            'unit' => $this->nullableString($raw['unit']),
            'county' => $this->nullableString($raw['county']),
            'workshop_address' => $this->nullableString($raw['workshop_address']),
            'is_active' => boolval($this->nullableString($raw['is_active'])),
        ];

        foreach (self::INTEGER_FIELDS as $field) {
            $attributes[$field] = $this->normalizeIntegerString($raw[$field]);
        }

        foreach (self::DATE_FIELDS as $field) {
            $attributes[$field] = $this->normalizeDigits($raw[$field]);
        }

        $invalidEnumFields = [];

        foreach (self::ENUM_FIELDS as $field => $enumClass) {
            $label = $this->nullableString($raw[$field]);

            if ($label === null) {
                $attributes[$field] = null;

                continue;
            }

            $case = $enumClass::fromTrans($label);

            if ($case === null) {
                $attributes[$field] = null;
                $invalidEnumFields[$field] = true;
                $errors[] = "{$prefix}: مقدار «{$label}» برای {$headingMap[$field]} معتبر نیست.";

                continue;
            }

            $attributes[$field] = $case->name;
        }

        $projectTypes = [];
        $projectTypeLabel = $this->nullableString($raw['project_type']);

        if ($projectTypeLabel !== null) {
            $tokens = preg_split('/[،,؛;]+/u', $projectTypeLabel) ?: [];

            foreach ($tokens as $token) {
                $token = trim($token);

                if ($token === '') {
                    continue;
                }

                $case = ProjectTypeEnum::fromTrans($token);

                if ($case === null) {
                    $invalidEnumFields['project_type'] = true;
                    $errors[] = "{$prefix}: مقدار «{$token}» برای {$headingMap['project_type']} معتبر نیست.";

                    continue;
                }

                $projectTypes[] = $case->name;
            }
        }

        $attributes['project_type'] = $projectTypes !== [] ? array_values(array_unique($projectTypes)) : null;

        if ($internalCode !== null && preg_match('/^\d{8}$/', $internalCode) === 1) {
            if (isset($internalCodeRows[$internalCode])) {
                $errors[] = "{$prefix}: {$headingMap['internal_code']} تکراری است و قبلاً در ردیف {$internalCodeRows[$internalCode]} آمده است.";
            } else {
                $internalCodeRows[$internalCode] = $excelRow;
            }
        }

        $validationInput = [
            ...$attributes,
            'employer_id' => $employerName,
        ];

        $validator = Validator::make($validationInput, $this->rowRules($headingMap), [], $headingMap);

        foreach ($validator->errors()->messages() as $field => $messages) {
            $baseField = explode('.', $field)[0];

            if (isset($invalidEnumFields[$baseField])) {
                continue;
            }

            foreach ($messages as $message) {
                $errors[] = $this->formatRowError($prefix, $headingMap[$baseField] ?? $field, $message);
            }
        }

        return [
            'employer_name' => $employerName,
            'attributes' => $attributes,
        ];
    }

    /**
     * Reuse project validation rules from BaseProjectRequest, adapting keys specific to Excel import.
     *
     * @param  array<string, string>  $headingMap
     * @return array<string, mixed>
     */
    private function rowRules(array $headingMap): array
    {
        $rules = array_intersect_key(BaseProjectRequest::projectRules(), $headingMap);

        return [
            ...$rules,
            'internal_code' => BaseProjectRequest::internalCodeRules(),
            'employer_id' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @param  array<string, int>  $cache
     */
    private function resolveEmployerId(?string $employerName, array &$cache): ?int
    {
        if ($employerName === null) {
            return null;
        }

        if (! isset($cache[$employerName])) {
            $employer = Employer::query()->firstOrCreate(
                ['name' => $employerName],
                ['is_active' => true],
            );

            $cache[$employerName] = $employer->getKey();
        }

        return $cache[$employerName];
    }

    private function rowPrefix(int $excelRow, ?string $projectName, ?string $internalCode): string
    {
        $details = [];

        if ($projectName !== null) {
            $details[] = "پروژه «{$projectName}»";
        }

        if ($internalCode !== null) {
            $details[] = "کد سپهر {$internalCode}";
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

    private function normalizeDecimalString(mixed $value): ?string
    {
        $value = $this->normalizeDigits($value);

        if ($value === null) {
            return null;
        }

        return str_replace('٫', '.', str_replace([',', '٬'], '', $value));
    }
}
