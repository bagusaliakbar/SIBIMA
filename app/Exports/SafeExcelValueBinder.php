<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

/**
 * Neutralizes spreadsheet formula injection (CSV/Excel DDE & formula payloads)
 * across all Excel exports in SIBIMA.
 */
class SafeExcelValueBinder extends DefaultValueBinder
{
    public static function sanitizeFormula(string $value): string
    {
        if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'" . $value;
        }

        return $value;
    }

    public function bindValue(Cell $cell, $value)
    {
        if (is_string($value)) {
            $sanitized = self::sanitizeFormula($value);
            if ($sanitized !== $value) {
                $cell->setValueExplicit($sanitized, DataType::TYPE_STRING);

                return true;
            }
        }

        return parent::bindValue($cell, $value);
    }
}
