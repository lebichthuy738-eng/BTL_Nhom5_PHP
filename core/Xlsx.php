<?php
/** Tạo workbook XLSX bằng ZipArchive hoặc PharData sẵn có của PHP. */
class Xlsx
{
    public static function available(): bool {
        return class_exists('ZipArchive') || class_exists('PharData');
    }

    private static function col(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) $s = chr(65 + ($i - 1) % 26) . $s;
        return $s;
    }

    /** Columns map Vietnamese headings to record keys. Numeric fields are explicitly typed. */
    public static function export(string $name, string $sheet, iterable $records, array $columns, array $numbers = [], array $dates = []): void
    {
        $csv = get('format') === 'csv' || !self::available();
        $styles = [];
        foreach (array_values($columns) as $i => $key) {
            if (in_array($key, $numbers, true)) $styles[$i] = 1;
            if (in_array($key, $dates, true)) $styles[$i] = $key === 'created_at' ? 3 : 2;
        }
        $rows = (static function () use ($columns, $records, $numbers, $dates, $csv) {
            yield array_keys($columns);
            foreach ($records as $record) {
                $row = [];
                foreach ($columns as $key) {
                    $value = $record[$key] ?? '';
                    if (in_array($key, $numbers, true)) $value = (float) $value;
                    if ($value !== '' && in_array($key, $dates, true)) {
                        $value = $csv ? date_vn($value, strlen($value) > 10)
                            : 25569 + (new DateTimeImmutable($value, new DateTimeZone('UTC')))->getTimestamp() / 86400;
                    }
                    $row[] = $value;
                }
                yield $row;
            }
        })();
        if ($csv) self::csv($name, $rows);
        self::download($name, $sheet, $rows, $styles);
    }

    public static function download(string $filename, string $sheet, iterable $rows, array $styles = []): void
    {
        $xml = tmpfile();
        if (!$xml) throw new RuntimeException('Không tạo được tệp Excel tạm.');
        fwrite($xml, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>');
        $r = 0;
        foreach ($rows as $row) {
            ++$r;
            $line = '<row r="' . $r . '">';
            foreach (array_values($row) as $c => $v) {
                $ref = self::col($c) . $r;
                if (is_int($v) || is_float($v)) {
                    $style = isset($styles[$c]) ? ' s="' . $styles[$c] . '"' : '';
                    $line .= '<c r="' . $ref . '"' . $style . '><v>' . $v . '</v></c>';
                } else {
                    $line .= '<c r="' . $ref . '" t="inlineStr"><is><t xml:space="preserve">' . htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</t></is></c>';
                }
            }
            fwrite($xml, $line . '</row>');
        }
        fwrite($xml, '</sheetData></worksheet>');
        fflush($xml);
        $source = stream_get_meta_data($xml)['uri'];
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        if ($tmp === false) throw new RuntimeException('Không tạo được tệp Excel tạm.');
        $archive = $tmp . '.zip';
        try {
            if (class_exists('ZipArchive')) {
                $z = new ZipArchive();
                if ($z->open($archive, ZipArchive::CREATE) !== true) throw new RuntimeException('Không mở được tệp Excel.');
            } else {
                $z = new PharData($archive, 0, null, Phar::ZIP);
            }
            $z->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
            $z->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
            $z->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="' . htmlspecialchars(mb_substr($sheet, 0, 30), ENT_XML1 | ENT_QUOTES) . '" sheetId="1" r:id="rId1"/></sheets></workbook>');
            $z->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
            $z->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
<numFmts count="3"><numFmt numFmtId="164" formatCode="#,##0.##"/><numFmt numFmtId="165" formatCode="dd/mm/yyyy"/><numFmt numFmtId="166" formatCode="dd/mm/yyyy hh:mm"/></numFmts>
<fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts>
<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>
<borders count="1"><border/></borders>
<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
<cellXfs count="4"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>
<xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>
<xf numFmtId="166" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs>
<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');
            $z->addFile($source, 'xl/worksheets/sheet1.xml');
            if ($z instanceof ZipArchive && !$z->close()) throw new RuntimeException('Không ghi được tệp Excel.');
            unset($z);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '.xlsx"');
            header('Content-Length: ' . filesize($archive));
            readfile($archive);
        } finally {
            fclose($xml);
            if (is_file($archive)) unlink($archive);
            unlink($tmp);
        }
        exit;
    }

    /** Phương án dự phòng: CSV UTF-8 có BOM để Excel đọc đúng tiếng Việt. */
    public static function csv(string $filename, iterable $rows): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        foreach ($rows as $r) fputcsv($out, $r);
        fclose($out);
        exit;
    }
}
