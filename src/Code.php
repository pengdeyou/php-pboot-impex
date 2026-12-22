<?php

declare(strict_types=1);

namespace PbootImpex;

/**
 * **统一结果码** ✓（K20 ✓ —— 字符串值跨语言完全一致 ✓）。
 */
final class Code
{
    /** 成功 ✓。 */
    public const OK = 'OK';
    /** 行数超限 ✓。 */
    public const ROW_LIMIT_EXCEEDED = 'ROW_LIMIT_EXCEEDED';
    /** 列数超限 ✓。 */
    public const COLUMN_LIMIT_EXCEEDED = 'COLUMN_LIMIT_EXCEEDED';
    /** 类型转换失败 ✓。 */
    public const INVALID_TYPE = 'INVALID_TYPE';
    /** 必填缺失 ✓。 */
    public const REQUIRED_MISSING = 'REQUIRED_MISSING';
    /** 列数不一致 ✓。 */
    public const COLUMN_COUNT_MISMATCH = 'COLUMN_COUNT_MISMATCH';
    /** 内部错误 ✓。 */
    public const INTERNAL = 'INTERNAL';

    private function __construct()
    {
    }
}
