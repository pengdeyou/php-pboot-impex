<?php

declare(strict_types=1);

namespace PbootImpex;

/**
 * **导入结果** ✓（K06 ✓）。
 */
final class ImportResult
{
    /** @var array<int, array<int, string>> 成功行 ✓。 */
    public array $rows = [];
    /** @var array<int, RowError> 错误行 ✓。 */
    public array $errors = [];
    /** @var string 整体结果码 ✓。 */
    public string $code = Code::OK;

    /** 成功行数 ✓。 */
    public function total(): int
    {
        return count($this->rows);
    }
}
