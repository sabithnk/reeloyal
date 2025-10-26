<?php

namespace App\Services;

use App\Models\ReportTemplate;
use App\Models\ReportExport;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReportBuilderService
{
    protected $analyticsService;

    public function __construct(AnalyticsService $analyticsService)
    {
        $this->analyticsService = $analyticsService;
    }

    public function buildReport(ReportTemplate $template, array $parameters = []): array
    {
        $query = $this->buildQuery($template, $parameters);
        $data = $query->get();

        return $this->formatReportData($data, $template);
    }

    public function exportReport(ReportExport $export): void
    {
        try {
            $template = $export->template;
            $data = $this->buildReport($template, $export->parameters);

            $filePath = $this->generateExportFile($data, $export);

            $export->update([
                'status' => 'completed',
                'file_path' => $filePath,
                'completed_at' => now(),
            ]);
        } catch (\Exception $e) {
            $export->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    protected function buildQuery(ReportTemplate $template, array $parameters): \Illuminate\Database\Eloquent\Builder
    {
        $query = DB::table($template->data_sources[0]);

        // Add joins for related tables
        foreach ($template->data_sources as $index => $source) {
            if ($index === 0) continue;

            $query->join($source, function ($join) use ($template, $index) {
                $join->on(
                    "{$template->data_sources[0]}.id",
                    '=',
                    "{$source}.{$template->data_sources[0]}_id"
                );
            });
        }

        // Add selected fields
        $query->select($template->fields);

        // Add filters
        if (!empty($template->filters)) {
            foreach ($template->filters as $filter) {
                $query->where($filter['field'], $filter['operator'], $filter['value']);
            }
        }

        // Add custom parameters
        if (!empty($parameters['filters'])) {
            foreach ($parameters['filters'] as $filter) {
                $query->where($filter['field'], $filter['operator'], $filter['value']);
            }
        }

        // Add aggregations
        if (!empty($template->aggregations)) {
            foreach ($template->aggregations as $aggregation) {
                $query->selectRaw("{$aggregation['function']}({$aggregation['field']}) as {$aggregation['alias']}");
            }
        }

        // Add grouping
        if (!empty($template->group_by)) {
            $query->groupBy($template->group_by);
        }

        // Add sorting
        if (!empty($template->sort_by)) {
            foreach ($template->sort_by as $sort) {
                $query->orderBy($sort['field'], $sort['direction']);
            }
        }

        return $query;
    }

    protected function formatReportData(Collection $data, ReportTemplate $template): array
    {
        $formattedData = [];

        foreach ($data as $row) {
            $formattedRow = [];

            foreach ($template->fields as $field) {
                $formattedRow[$field] = $this->formatFieldValue($row->$field, $field);
            }

            if (!empty($template->aggregations)) {
                foreach ($template->aggregations as $aggregation) {
                    $formattedRow[$aggregation['alias']] = $this->formatAggregatedValue(
                        $row->{$aggregation['alias']},
                        $aggregation['function']
                    );
                }
            }

            $formattedData[] = $formattedRow;
        }

        return $formattedData;
    }

    protected function formatFieldValue($value, string $field)
    {
        // Add custom formatting logic based on field type
        return $value;
    }

    protected function formatAggregatedValue($value, string $function)
    {
        // Add custom formatting logic based on aggregation function
        return $value;
    }

    protected function generateExportFile(array $data, ReportExport $export): string
    {
        $fileName = "reports/{$export->id}.{$export->file_format}";
        
        switch ($export->file_format) {
            case 'csv':
                $this->generateCsvFile($data, $fileName);
                break;
            case 'excel':
                $this->generateExcelFile($data, $fileName);
                break;
            case 'pdf':
                $this->generatePdfFile($data, $fileName);
                break;
            default:
                throw new \InvalidArgumentException("Unsupported file format: {$export->file_format}");
        }

        return $fileName;
    }

    protected function generateCsvFile(array $data, string $fileName): void
    {
        $handle = fopen(Storage::path($fileName), 'w');

        // Write headers
        if (!empty($data)) {
            fputcsv($handle, array_keys($data[0]));
        }

        // Write data
        foreach ($data as $row) {
            fputcsv($handle, $row);
        }

        fclose($handle);
    }

    protected function generateExcelFile(array $data, string $fileName): void
    {
        // Implement Excel file generation using a library like PhpSpreadsheet
    }

    protected function generatePdfFile(array $data, string $fileName): void
    {
        // Implement PDF file generation using a library like TCPDF or DomPDF
    }
} 