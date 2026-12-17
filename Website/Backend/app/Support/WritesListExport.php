<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * A list screen whose export can run either in the request or on the exports queue.
 */
interface WritesListExport
{
    /**
     * Build the export file for the filters on the request.
     *
     * @return array{path: string, rows: int, filename: string}
     */
    public function writeExportFile(Request $request): array;
}
