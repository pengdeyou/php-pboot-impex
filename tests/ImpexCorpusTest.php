<?php

declare(strict_types=1);

namespace PbootImpex\Tests;

use PHPUnit\Framework\TestCase;
use PbootImpex\Code;
use PbootImpex\Impex;
use PbootImpex\Options;

/**
 * **IMPEX 语料对照** ✓（K01~K20 ✓）。
 */
final class ImpexCorpusTest extends TestCase
{
    /** 读语料 ✓。 */
    private function corpus(): array
    {
        $raw = file_get_contents(__DIR__ . '/../testdata/impex_corpus.json');
        self::assertIsString($raw, '读不到语料');
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }

    /** 取段落 ✓。 */
    private function items(string $section): array
    {
        return $this->corpus()[$section] ?? [];
    }

    /** 按语料造**选项** ✓。 */
    private function options(array $item): Options
    {
        $options = new Options();
        $options->required = $item['required'] ?? [];
        $options->sensitive = $item['sensitive'] ?? [];
        $options->types = $item['types'] ?? [];
        $options->maxRows = (int) ($item['max_rows'] ?? 0);
        $options->maxColumns = (int) ($item['max_columns'] ?? 0);
        $options->keepWhitespace = (bool) ($item['keep_whitespace'] ?? false);
        $options->lowercase = (bool) ($item['lowercase'] ?? false);

        return $options;
    }

    /** 核对**类型转换** ✓（K03/K15/K16 ✓）。 */
    public function testConvert(): void
    {
        foreach ($this->items('convert_cases') as $item) {
            $id = (string) $item['id'];
            [$value, $code] = Impex::convert((string) $item['value'], (string) $item['kind']);
            self::assertSame((bool) $item['expect_valid'], $code === Code::OK, $id . ' 转换');
            if (isset($item['expect_value'])) {
                self::assertSame((string) $item['expect_value'], $value, $id . ' 值');
            }
        }
    }

    /** 核对**导入** ✓（K01~K10/K17/K18 ✓）。 */
    public function testImport(): void
    {
        foreach ($this->items('import_cases') as $item) {
            $id = (string) $item['id'];
            $result = Impex::importTable($item['header'] ?? [], $item['rows'] ?? [], $this->options($item));
            if (isset($item['expect_code'])) {
                self::assertSame((string) $item['expect_code'], $result->code, $id . ' 码');
                continue;
            }
            $expected = $item['expect_rows'] ?? [];
            self::assertSame(count($expected), count($result->rows), $id . ' 行数');
            foreach ($expected as $index => $row) {
                self::assertSame($row, $result->rows[$index] ?? [], $id . ' 第 ' . $index . ' 行');
            }
            self::assertSame((int) $item['expect_total'], $result->total(), $id . ' 总数');
            self::assertSame((int) $item['expect_errors'], count($result->errors), $id . ' 错误数');
            if (isset($item['expect_error_row']) && $result->errors !== []) {
                self::assertSame((int) $item['expect_error_row'], $result->errors[0]->row, $id . ' 错误行号');
            }
            if (isset($item['expect_error_column']) && $result->errors !== []) {
                self::assertSame((string) $item['expect_error_column'], $result->errors[0]->column, $id . ' 错误列');
            }
        }
    }

    /** 核对**导出** ✓（K11~K19 ✓）。 */
    public function testExport(): void
    {
        foreach ($this->items('export_cases') as $item) {
            $id = (string) $item['id'];
            $got = Impex::exportTable($item['header'] ?? [], $item['rows'] ?? [], $this->options($item));
            self::assertSame((string) $item['expect'], $got, $id . ' 导出');
        }
    }

    /** 核对**默认值与常量** ✓（K05/K07/K08/K11/K15/K19/K20 ✓）。 */
    public function testDefaults(): void
    {
        $node = $this->corpus()['defaults_case'];
        self::assertSame((int) $node['max_rows'], Impex::MAX_ROWS, '行数上限');
        self::assertSame((int) $node['max_columns'], Impex::MAX_COLUMNS, '列数上限');
        self::assertSame((string) $node['date_format'], Impex::DATE_FORMAT, '日期格式');
        self::assertSame((string) $node['csv_separator'], Impex::CSV_SEPARATOR, 'CSV 分隔符');
        self::assertSame((string) $node['csv_quote'], Impex::CSV_QUOTE, 'CSV 引号');
        self::assertSame((string) $node['csv_line_separator'], Impex::LINE_SEPARATOR, '行分隔符');
        foreach ($node['sensitive_columns'] as $key) {
            self::assertTrue(Impex::isSensitiveColumn((string) $key), '应判为敏感');
        }
        $codes = [
            Code::OK,
            Code::ROW_LIMIT_EXCEEDED,
            Code::COLUMN_LIMIT_EXCEEDED,
            Code::INVALID_TYPE,
            Code::REQUIRED_MISSING,
            Code::COLUMN_COUNT_MISMATCH,
            Code::INTERNAL,
        ];
        foreach ($node['expect_codes'] as $code) {
            self::assertContains((string) $code, $codes, '缺错误码');
        }
    }
}
