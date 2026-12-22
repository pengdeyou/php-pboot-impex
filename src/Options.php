<?php

declare(strict_types=1);

namespace PbootImpex;

/**
 * **选项** ✓。
 */
final class Options
{
    /** @var array<int, string> 必填列 ✓（K04 ✓）。 */
    public array $required = [];
    /** @var array<string, string> 列类型映射 ✓（K03 ✓）。 */
    public array $types = [];
    /** @var int 行数上限 ✓ —— 0 表示用默认值 ✓。 */
    public int $maxRows = 0;
    /** @var int 列数上限 ✓ —— 0 表示用默认值 ✓。 */
    public int $maxColumns = 0;
    /** @var bool 为 true 时**保留原始空白** ✓（K17 ✓）。 */
    public bool $keepWhitespace = false;
    /** @var bool 为 true 时**转小写** ✓（K18 ✓）。 */
    public bool $lowercase = false;
    /** @var array<int, string> 额外敏感列 ✓（K19 ✓）。 */
    public array $sensitive = [];
}
