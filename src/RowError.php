<?php

declare(strict_types=1);

namespace PbootImpex;

/**
 * **行错误** ✓（K05 ✓）。
 */
final class RowError
{
    /** @var int 行号 ✓ —— **从 2 开始** ✓。 */
    public int $row;
    /** @var string 列名 ✓。 */
    public string $column;
    /** @var string 错误码 ✓。 */
    public string $code;

    /** 造错误 ✓。 */
    public function __construct(int $row, string $column, string $code)
    {
        $this->row = $row;
        $this->column = $column;
        $this->code = $code;
    }
}
