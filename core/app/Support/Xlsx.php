<?php

namespace App\Support;

/**
 * Minimal .xlsx writer (one sheet, bold header row) with no package and no
 * zip extension: the parts are written into an uncompressed ZIP by hand.
 * Strings stay text (a phone keeps its leading 0); ints/floats are numbers.
 */
final class Xlsx
{
    /** @param iterable<array> $rows */
    public static function build(array $head, iterable $rows, array $widths = [], string $sheet = 'Sheet1'): string
    {
        $strings = [];
        $sid = function (string $s) use (&$strings): int {
            return $strings[$s] ??= count($strings);
        };
        $cell = function ($v, int $c, int $r, bool $bold = false) use ($sid): string {
            $ref = self::col($c).$r;
            $style = $bold ? ' s="1"' : '';
            if ($v === null || $v === '') {
                return $bold ? "<c r=\"{$ref}\"{$style}/>" : '';
            }
            if (is_int($v) || is_float($v)) {
                return "<c r=\"{$ref}\"{$style}><v>".(is_float($v) ? rtrim(rtrim(sprintf('%.4F', $v), '0'), '.') : $v).'</v></c>';
            }

            return "<c r=\"{$ref}\"{$style} t=\"s\"><v>".$sid((string) $v).'</v></c>';
        };

        $xml = '';
        $r = 1;
        foreach ([$head, ...(is_array($rows) ? $rows : iterator_to_array($rows, false))] as $i => $row) {
            $xml .= "<row r=\"{$r}\">";
            foreach (array_values($row) as $c => $v) {
                $xml .= $cell($v, $c, $r, $i === 0);
            }
            $xml .= '</row>';
            $r++;
        }

        $cols = '';
        foreach (array_values($widths) as $c => $w) {
            $cols .= '<col min="'.($c + 1).'" max="'.($c + 1).'" width="'.$w.'" customWidth="1"/>';
        }
        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .($cols ? "<cols>{$cols}</cols>" : '')."<sheetData>{$xml}</sheetData></worksheet>";

        $sst = '';
        foreach (array_keys($strings) as $s) {
            $sst .= '<si><t xml:space="preserve">'.htmlspecialchars((string) $s, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></si>';
        }
        $n = count($strings);

        return self::zip([
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                .'<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/></Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                .'<sheets><sheet name="'.htmlspecialchars($sheet, ENT_XML1 | ENT_QUOTES, 'UTF-8').'" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                .'<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/></Relationships>',
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
                .'<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
                .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
                .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                .'<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
                .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
            'xl/sharedStrings.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="'.$n.'" uniqueCount="'.$n.'">'.$sst.'</sst>',
            'xl/worksheets/sheet1.xml' => $sheetXml,
        ]);
    }

    /** 0 → A, 25 → Z, 26 → AA */
    private static function col(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26).$s;
        }

        return $s;
    }

    /** Uncompressed ("stored") ZIP archive. @param array<string,string> $files */
    private static function zip(array $files): string
    {
        $data = $dir = '';
        $t = getdate();
        $time = ($t['hours'] << 11) | ($t['minutes'] << 5) | intdiv($t['seconds'], 2);
        $date = (($t['year'] - 1980) << 9) | ($t['mon'] << 5) | $t['mday'];
        foreach ($files as $name => $body) {
            $crc = crc32($body);
            $len = strlen($body);
            $offset = strlen($data);
            $data .= pack('VvvvvvVVVvv', 0x04034B50, 20, 0, 0, $time, $date, $crc, $len, $len, strlen($name), 0).$name.$body;
            $dir .= pack('VvvvvvvVVVvvvvvVV', 0x02014B50, 20, 20, 0, 0, $time, $date, $crc, $len, $len, strlen($name), 0, 0, 0, 0, 0, $offset).$name;
        }

        return $data.$dir.pack('VvvvvVVv', 0x06054B50, 0, 0, count($files), count($files), strlen($dir), strlen($data), 0);
    }
}
