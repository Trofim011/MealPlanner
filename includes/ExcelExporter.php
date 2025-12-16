<?php
/**
 * Простой класс для экспорта данных в формат XLSX
 * Работает без внешних библиотек, используя стандартный формат Excel
 */
class ExcelExporter {
    
    /**
     * Экспорт данных в XLSX формат
     */
    public static function exportToXLSX($data, $filename, $headers = []) {
        // Проверка наличия расширения ZipArchive
        if (!class_exists('ZipArchive')) {
            // Fallback: используем XML формат Excel (Excel 2003+)
            self::exportToXML($data, $filename, $headers);
            return;
        }
        
        // Создаем временный файл
        $tempFile = tempnam(sys_get_temp_dir(), 'xlsx_');
        $zip = new ZipArchive();
        
        if ($zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
            // Если не удалось создать ZIP, используем XML формат
            self::exportToXML($data, $filename, $headers);
            return;
        }
        
        // Создаем структуру XLSX файла
        self::createXLSXStructure($zip, $data, $headers);
        
        $zip->close();
        
        // Отправляем файл пользователю
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '.xlsx"');
        header('Cache-Control: max-age=0');
        
        readfile($tempFile);
        unlink($tempFile);
        exit();
    }
    
    /**
     * Альтернативный экспорт в XML формат Excel (работает без ZipArchive)
     */
    private static function exportToXML($data, $filename, $headers = []) {
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
        header('Cache-Control: max-age=0');
        
        // BOM для правильного отображения кириллицы
        echo chr(0xEF).chr(0xBB).chr(0xBF);
        
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
        echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"' . "\n";
        echo ' xmlns:o="urn:schemas-microsoft-com:office:office"' . "\n";
        echo ' xmlns:x="urn:schemas-microsoft-com:office:excel"' . "\n";
        echo ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"' . "\n";
        echo ' xmlns:html="http://www.w3.org/TR/REC-html40">' . "\n";
        
        echo '<Styles>' . "\n";
        echo '<Style ss:ID="Header">' . "\n";
        echo '<Font ss:Bold="1"/>' . "\n";
        echo '<Interior ss:Color="#E0E0E0" ss:Pattern="Solid"/>' . "\n";
        echo '</Style>' . "\n";
        echo '</Styles>' . "\n";
        
        echo '<Worksheet ss:Name="Sheet1">' . "\n";
        echo '<Table>' . "\n";
        
        // Заголовки
        echo '<Row>' . "\n";
        foreach ($headers as $header) {
            echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . htmlspecialchars($header, ENT_XML1, 'UTF-8') . '</Data></Cell>' . "\n";
        }
        echo '</Row>' . "\n";
        
        // Данные
        foreach ($data as $row) {
            echo '<Row>' . "\n";
            foreach ($row as $cell) {
                $cellValue = htmlspecialchars((string)$cell, ENT_XML1, 'UTF-8');
                // Определяем тип данных
                if (is_numeric($cell) && !preg_match('/^0+/', (string)$cell)) {
                    echo '<Cell><Data ss:Type="Number">' . $cellValue . '</Data></Cell>' . "\n";
                } else {
                    echo '<Cell><Data ss:Type="String">' . $cellValue . '</Data></Cell>' . "\n";
                }
            }
            echo '</Row>' . "\n";
        }
        
        echo '</Table>' . "\n";
        echo '</Worksheet>' . "\n";
        echo '</Workbook>';
        
        exit();
    }
    
    /**
     * Создание структуры XLSX файла
     */
    private static function createXLSXStructure($zip, $data, $headers) {
        // [Content_Types].xml
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
    <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
    <Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>
    <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>';
        $zip->addFromString('[Content_Types].xml', $contentTypes);
        
        // _rels/.rels
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>';
        $zip->addFromString('_rels/.rels', $rels);
        
        // xl/_rels/workbook.xml.rels
        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
    <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>
    <Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>';
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        
        // xl/workbook.xml
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
    <sheets>
        <sheet name="Sheet1" sheetId="1" r:id="rId1"/>
    </sheets>
</workbook>';
        $zip->addFromString('xl/workbook.xml', $workbook);
        
        // Создаем карту строк для правильных индексов
        $stringMap = [];
        $stringIndex = 0;
        $strings = [];
        
        // Добавляем заголовки
        foreach ($headers as $header) {
            if (!isset($stringMap[$header])) {
                $strings[] = '<si><t>' . htmlspecialchars($header, ENT_XML1, 'UTF-8') . '</t></si>';
                $stringMap[$header] = $stringIndex++;
            }
        }
        
        // Добавляем данные
        foreach ($data as $row) {
            foreach ($row as $cell) {
                $cellValue = (string)$cell;
                if (!isset($stringMap[$cellValue])) {
                    $strings[] = '<si><t>' . htmlspecialchars($cellValue, ENT_XML1, 'UTF-8') . '</t></si>';
                    $stringMap[$cellValue] = $stringIndex++;
                }
            }
        }
        
        // xl/sharedStrings.xml
        $uniqueCount = count($strings);
        $totalCount = count($data) + count($headers);
        $sharedStrings = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . $totalCount . '" uniqueCount="' . $uniqueCount . '">' . 
            implode('', $strings) . 
'</sst>';
        $zip->addFromString('xl/sharedStrings.xml', $sharedStrings);
        
        // xl/styles.xml
        $styles = self::createStyles();
        $zip->addFromString('xl/styles.xml', $styles);
        
        // xl/worksheets/sheet1.xml
        $worksheet = self::createWorksheet($data, $headers, $stringMap);
        $zip->addFromString('xl/worksheets/sheet1.xml', $worksheet);
    }
    
    
    /**
     * Создание styles.xml
     */
    private static function createStyles() {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <fonts count="2">
        <font>
            <sz val="11"/>
            <color theme="1"/>
            <name val="Calibri"/>
        </font>
        <font>
            <b/>
            <sz val="11"/>
            <color theme="1"/>
            <name val="Calibri"/>
        </font>
    </fonts>
    <fills count="2">
        <fill><patternFill patternType="none"/></fill>
        <fill><patternFill patternType="gray125"/></fill>
    </fills>
    <borders count="1">
        <border><left/><right/><top/><bottom/><diagonal/></border>
    </borders>
    <cellStyleXfs count="1">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
    </cellStyleXfs>
    <cellXfs count="2">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
        <xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>
    </cellXfs>
    <cellStyles count="1">
        <cellStyle name="Normal" xfId="0" builtinId="0"/>
    </cellStyles>
    <dxfs count="0"/>
</styleSheet>';
    }
    
    /**
     * Создание worksheet.xml
     */
    private static function createWorksheet($data, $headers, $stringMap) {
        $rows = [];
        
        // Заголовки (жирный шрифт, стиль s="1")
        $headerRow = '<row r="1">';
        $colIndex = 0;
        foreach ($headers as $header) {
            $colLetter = self::numberToColumnLetter($colIndex);
            $headerRow .= '<c r="' . $colLetter . '1" t="s" s="1"><v>' . $stringMap[$header] . '</v></c>';
            $colIndex++;
        }
        $headerRow .= '</row>';
        $rows[] = $headerRow;
        
        // Данные
        $rowNum = 2;
        foreach ($data as $row) {
            $rowXml = '<row r="' . $rowNum . '">';
            $colIndex = 0;
            foreach ($row as $cell) {
                $colLetter = self::numberToColumnLetter($colIndex);
                $cellValue = (string)$cell;
                $stringIdx = $stringMap[$cellValue];
                $rowXml .= '<c r="' . $colLetter . $rowNum . '" t="s"><v>' . $stringIdx . '</v></c>';
                $colIndex++;
            }
            $rowXml .= '</row>';
            $rows[] = $rowXml;
            $rowNum++;
        }
        
        $maxCol = self::numberToColumnLetter(count($headers) - 1);
        $maxRow = count($data) + 1;
        
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
    <dimension ref="A1:' . $maxCol . $maxRow . '"/>
    <sheetViews>
        <sheetView tabSelected="1" workbookViewId="0">
            <selection activeCell="A1" sqref="A1"/>
        </sheetView>
    </sheetViews>
    <sheetFormatPr defaultRowHeight="15"/>
    <sheetData>' . implode('', $rows) . '</sheetData>
</worksheet>';
    }
    
    /**
     * Конвертация номера колонки в букву (0 -> A, 1 -> B, и т.д.)
     */
    private static function numberToColumnLetter($num) {
        $letter = '';
        $num = $num + 1; // Excel использует 1-based индексацию для колонок
        while ($num > 0) {
            $num--;
            $letter = chr(($num % 26) + 65) . $letter;
            $num = intval($num / 26);
        }
        return $letter;
    }
}

