<?php

declare(strict_types=1);

namespace PbootImpex;

/**
 * **导入导出**的统一抽象 ✓（K01~K20 ✓）。
 */
final class Impex
{
    /** 数据行上限 ✓。 */
    public const MAX_ROWS = 10000;
    /** 列数上限 ✓。 */
    public const MAX_COLUMNS = 256;
    /** 导出日期格式 ✓。 */
    public const DATE_FORMAT = 'yyyy-MM-dd';
    /** CSV 分隔符 ✓。 */
    public const CSV_SEPARATOR = ',';
    /** CSV 引号 ✓。 */
    public const CSV_QUOTE = '"';
    /** 行分隔符 ✓。 */
    public const LINE_SEPARATOR = "\n";

    /** 敏感列集合 ✓（K19 ✓）。 */
    public const SENSITIVE_COLUMNS = [
        'password', 'passwd', 'secret', 'token', 'idcard', 'id_card', 'bankcard', 'bank_card',
    ];

    private function __construct()
    {
    }

    /** 判 **列是否敏感** ✓（K19 ✓）。 */
    public static function isSensitiveColumn(string $name): bool
    {
        return in_array(strtolower(trim($name)), self::SENSITIVE_COLUMNS, true);
    }

    /**
     * 转换**单个值** ✓（K03/K15/K16 ✓）。
     *
     * @return array{0: string, 1: string} 值与结果码 ✓
     */
    public static function convert(string $value, string $kind): array
    {
        $trimmed = trim($value);
        switch (strtolower(trim($kind))) {
            case 'int':
                if (!preg_match('/^-?\d+$/', $trimmed)) {
                    return ['', Code::INVALID_TYPE];
                }

                return [(string) (int) $trimmed, Code::OK];
            case 'float':
                if (!is_numeric($trimmed)) {
                    return ['', Code::INVALID_TYPE];
                }
                $number = (float) $trimmed;
                if ($number === floor($number) && is_finite($number)) {
                    return [(string) (int) $number, Code::OK];
                }
                $formatted = rtrim(rtrim(sprintf('%.10F', $number), '0'), '.');

                return [$formatted, Code::OK];
            case 'bool':
                $lower = strtolower($trimmed);
                if (in_array($lower, ['true', 'yes', '1'], true)) {
                    return ['true', Code::OK];
                }
                if (in_array($lower, ['false', 'no', '0'], true)) {
                    return ['false', Code::OK];
                }

                return ['', Code::INVALID_TYPE];
            case 'date':
                $normalized = self::normalizeDate($trimmed);

                return $normalized === null ? ['', Code::INVALID_TYPE] : [$normalized, Code::OK];
            default:
                return [$trimmed, Code::OK];
        }
    }

    /** 归一**日期** ✓（K15 ✓）。 */
    private static function normalizeDate(string $raw): ?string
    {
        if (strlen($raw) !== 10) {
            return null;
        }
        $value = $raw;
        if ($value[4] === '/' && $value[7] === '/') {
            $value = substr($value, 0, 4) . '-' . substr($value, 5, 2) . '-' . substr($value, 8, 2);
        }
        if ($value[4] !== '-' || $value[7] !== '-') {
            return null;
        }
        foreach ([0, 1, 2, 3, 5, 6, 8, 9] as $index) {
            if ($value[$index] < '0' || $value[$index] > '9') {
                return null;
            }
        }
        $month = substr($value, 5, 2);
        $day = substr($value, 8, 2);
        if ($month < '01' || $month > '12' || $day < '01' || $day > '31') {
            return null;
        }

        return $value;
    }

    /** 判**是否空行** ✓（K09 ✓）。 */
    private static function isBlankRow(array $row): bool
    {
        foreach ($row as $item) {
            if (trim((string) $item) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * 解析**表格** ✓（K01~K10/K17/K18 ✓）。
     *
     * @param array<int, string> $header 表头 ✓
     * @param array<int, array<int, string>> $rows 数据行 ✓
     */
    public static function importTable(array $header, array $rows, Options $options): ImportResult
    {
        $result = new ImportResult();
        $maxRows = $options->maxRows > 0 ? $options->maxRows : self::MAX_ROWS;
        $maxColumns = $options->maxColumns > 0 ? $options->maxColumns : self::MAX_COLUMNS;
        if (count($header) > $maxColumns) {
            $result->code = Code::COLUMN_LIMIT_EXCEEDED;

            return $result;
        }
        if (count($rows) > $maxRows) {
            $result->code = Code::ROW_LIMIT_EXCEEDED;

            return $result;
        }
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            if (self::isBlankRow($row)) {
                continue;
            }
            if (count($row) !== count($header)) {
                $result->errors[] = new RowError($rowNumber, '', Code::COLUMN_COUNT_MISMATCH);
                continue;
            }
            $values = [];
            $failed = false;
            foreach ($header as $column => $name) {
                $raw = (string) ($row[$column] ?? '');
                if (!$options->keepWhitespace) {
                    $raw = trim($raw);
                }
                if ($options->lowercase) {
                    $raw = strtolower($raw);
                }
                $kind = $options->types[$name] ?? '';
                if ($kind !== '') {
                    [$converted, $code] = self::convert($raw, $kind);
                    if ($code !== Code::OK) {
                        $result->errors[] = new RowError($rowNumber, $name, Code::INVALID_TYPE);
                        $failed = true;
                        break;
                    }
                    $raw = $converted;
                }
                if (in_array($name, $options->required, true) && trim($raw) === '') {
                    $result->errors[] = new RowError($rowNumber, $name, Code::REQUIRED_MISSING);
                    $failed = true;
                    break;
                }
                $values[] = $raw;
            }
            if (!$failed) {
                $result->rows[] = $values;
            }
        }

        return $result;
    }

    /** 转义 **CSV 值** ✓（K13 ✓）。 */
    public static function escapeCsv(string $value): string
    {
        if (!str_contains($value, ',') && !str_contains($value, '"')
            && !str_contains($value, "\n") && !str_contains($value, "\r")) {
            return $value;
        }

        return self::CSV_QUOTE . str_replace(self::CSV_QUOTE, self::CSV_QUOTE . self::CSV_QUOTE, $value) . self::CSV_QUOTE;
    }

    /**
     * 导出 **CSV 文本** ✓（K11~K19 ✓）。
     *
     * @param array<int, string> $header 表头 ✓
     * @param array<int, array<int, string>> $rows 数据行 ✓
     */
    public static function exportTable(array $header, array $rows, Options $options): string
    {
        $lines = [];
        $head = [];
        foreach ($header as $name) {
            $head[] = self::escapeCsv((string) $name);
        }
        $lines[] = implode(self::CSV_SEPARATOR, $head);
        foreach ($rows as $row) {
            $cells = [];
            foreach ($header as $column => $name) {
                $value = (string) ($row[$column] ?? '');
                if (!$options->keepWhitespace) {
                    $value = trim($value);
                }
                if (self::isSensitive((string) $name, $options)) {
                    $value = '***';
                } else {
                    $kind = $options->types[$name] ?? '';
                    if ($kind !== '') {
                        [$converted, $code] = self::convert($value, $kind);
                        if ($code === Code::OK) {
                            $value = $converted;
                        }
                    }
                }
                $cells[] = self::escapeCsv($value);
            }
            $lines[] = implode(self::CSV_SEPARATOR, $cells);
        }

        return implode(self::LINE_SEPARATOR, $lines);
    }

    /** 判**列是否敏感** ✓（K19 ✓ —— 内置 + 额外 ✓）。 */
    private static function isSensitive(string $name, Options $options): bool
    {
        if (self::isSensitiveColumn($name)) {
            return true;
        }
        foreach ($options->sensitive as $item) {
            if (strcasecmp(trim((string) $item), trim($name)) === 0) {
                return true;
            }
        }

        return false;
    }
}
