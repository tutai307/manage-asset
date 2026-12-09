<?php

namespace App\Http\Controllers;

use App\Actions\Surveys\SurveyResponseRows;
use App\Models\Survey;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The survey's answers as a CSV the research team opens in Excel (UTF-8 with a BOM, so Vietnamese
 * shows correctly).
 */
class SurveyExportController extends Controller
{
    public function __invoke(Survey $survey, SurveyResponseRows $rows): StreamedResponse
    {
        Gate::authorize('viewResults', $survey);

        $filename = 'khao-sat-'.$survey->id.'-'.Str::slug($survey->title).'.csv';

        return response()->streamDownload(function () use ($survey, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($rows->handle($survey) as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
