<?php

declare(strict_types=1);

function storage_path(string $path = ''): string
{
    $base = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'app';

    return $path === '' ? $base : $base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
}

require dirname(__DIR__) . '/app/Exports/SpreadsheetCellValue.php';
require dirname(__DIR__) . '/app/Exports/StreamingXlsxXml.php';
require dirname(__DIR__) . '/app/Exports/MultiSheetStreamingXlsxWriter.php';

$out = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'temp' . DIRECTORY_SEPARATOR . 'test_multi_standalone.xlsx';
@mkdir(dirname($out), 0755, true);

$writer = new App\Exports\MultiSheetStreamingXlsxWriter();
$writer->addSheet('Sites', ['Name EN', 'Name AR']);
$writer->addRow(['Site A', 'Test Arabic']);
$writer->addSheet('Work Orders', ['WO Number', 'Count']);
$writer->addRow(['WO-1', 42]);
$writer->addRow(['WO-2', 3.14]);
$writer->closeAndSave($out);

echo 'Written: ' . $out . PHP_EOL;
echo 'Size: ' . filesize($out) . PHP_EOL;
echo 'Magic: ' . bin2hex(file_get_contents($out, false, null, 0, 4)) . PHP_EOL;

$zip = new ZipArchive();
$zip->open($out);
for ($i = 0; $i < $zip->numFiles; $i++) {
    echo $zip->getNameIndex($i) . PHP_EOL;
}
$zip->close();

$zip = new ZipArchive();
$zip->open($out);
file_put_contents(dirname($out) . DIRECTORY_SEPARATOR . 'styles_dump.xml', $zip->getFromName('xl/styles.xml') ?: '');
file_put_contents(dirname($out) . DIRECTORY_SEPARATOR . 'sheet1_dump.xml', $zip->getFromName('xl/worksheets/sheet1.xml') ?: '');
$zip->close();
echo 'Dumped XML snippets to temp folder' . PHP_EOL;
