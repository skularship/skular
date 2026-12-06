<?php

namespace App\Support\SiteSettings;

/**
 * One setting Admin Product may change in Pengaturan Situs: which config key (or product column), how it is edited,
 * the server rules, and whether it is a money setting that needs the double approval.
 */
final readonly class SettingDefinition
{
    public const TYPE_TEXT = 'text';

    public const TYPE_TEXTAREA = 'textarea';

    public const TYPE_INTEGER = 'integer';

    /** A number with at most two decimals (e.g. the Diamond rate Rp67,5). */
    public const TYPE_DECIMAL = 'decimal';

    public const TYPE_BOOLEAN = 'boolean';

    /** A list of short lines (array<int, string>). */
    public const TYPE_LIST = 'list';

    /** Chance weights: percent => weight (array<int, int>). */
    public const TYPE_WEIGHTS = 'weights';

    /** An ISO 8601 moment or null. */
    public const TYPE_DATETIME = 'datetime';

    public const TYPE_SELECT = 'select';

    /**
     * @param  string  $key  Config key (dot notation) or product:{code}:{column}.
     * @param  string  $group  Tab key from SettingRegistry::GROUPS.
     * @param  string  $section  Section heading inside the tab.
     * @param  string  $label  Field label.
     * @param  string  $type  One of the TYPE_* constants.
     * @param  bool  $money  True when the change needs the double approval.
     * @param  string|null  $help  Short explanation under the field.
     * @param  int|null  $min  Lowest number allowed (integer, decimal, weights percent).
     * @param  int|null  $max  Highest number allowed (integer, decimal, weights percent).
     * @param  bool  $nullable  Whether an empty value is allowed (stored as null).
     * @param  string|null  $cost  Real cost to check before changing a money setting.
     * @param  array<string, string>  $options  Choices of a select.
     * @param  int  $max_length  Longest text (each line for a list).
     */
    public function __construct(
        public string $key,
        public string $group,
        public string $section,
        public string $label,
        public string $type,
        public bool $money = false,
        public ?string $help = null,
        public ?int $min = null,
        public ?int $max = null,
        public bool $nullable = false,
        public ?string $cost = null,
        public array $options = [],
        public int $max_length = 300,
    ) {}

    /**
     * Whether this setting changes a product row instead of a config value.
     */
    public function isProduct(): bool
    {
        return str_starts_with($this->key, 'product:');
    }

    /**
     * Form field name for this setting (config keys hold dots, which Livewire reads as nesting).
     */
    public function field(): string
    {
        return 's_'.substr(md5($this->key), 0, 16);
    }
}
