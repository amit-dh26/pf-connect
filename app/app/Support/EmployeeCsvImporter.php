<?php

namespace App\Support;

use App\Http\Requests\SaveEmployeeRequest;
use App\Models\Company;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class EmployeeCsvImporter
{
    public const HEADERS = ['code', 'name', 'designation', 'uan', 'joined_on', 'left_on', 'basic_wage', 'pf_member'];

    public function parse(string $path, Company $company): array
    {
        $file = fopen($path, 'rb');
        try {
            $headers = fgetcsv($file, 0, ',', '"', '');
            if ($headers) {
                $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
            }
            if (! $headers || array_slice($headers, 0, count(self::HEADERS)) !== self::HEADERS || count($headers) !== count(array_unique($headers)) || array_diff(array_slice($headers, count(self::HEADERS)), ['location_id', ...array_keys(MasterDetails::fields('employee'))])) {
                throw ValidationException::withMessages(['csv' => 'Use the template headings: the first eight columns must remain in order, followed only by supported optional employee fields.']);
            }
            $rows = [];
            $line = 1;
            while (($values = fgetcsv($file, 0, ',', '"', '')) !== false) {
                $line++;
                if ($values === [null]) {
                    continue;
                }
                if (count($rows) >= 500) {
                    throw ValidationException::withMessages(['csv' => 'Import up to 500 employees per file.']);
                }
                if (count($values) !== count($headers)) {
                    throw ValidationException::withMessages(['csv' => "CSV record {$line}: column count does not match the header."]);
                }
                $record = array_map(fn ($value) => trim($value) === '' ? null : trim($value), array_combine($headers, $values));
                $rows[$line] = array_intersect_key($record, array_flip([...self::HEADERS, 'location_id']));
                $profile = array_diff_key($record, array_flip([...self::HEADERS, 'location_id']));
                if ($profile) {
                    $rows[$line]['profile'] = $profile;
                }
            }
        } finally {
            fclose($file);
        }
        if (! $rows) {
            throw ValidationException::withMessages(['csv' => 'The CSV has no employee records.']);
        }

        return $this->validateRows($rows, $company);
    }

    public function validateRows(array $rows, Company $company): array
    {
        $errors = [];
        $seen = [];
        foreach ($rows as $line => $row) {
            $validator = Validator::make($row, SaveEmployeeRequest::employeeRules($company), SaveEmployeeRequest::employeeMessages());
            $validator->after(fn ($validator) => MasterDetails::checkDatesAndNominees($validator));
            foreach ($validator->errors()->all() as $message) {
                $errors["record_{$line}"][] = "CSV record {$line}: {$message}";
            }
            $code = strtolower($row['code'] ?? '');
            if (isset($seen[$code])) {
                $errors["record_{$line}"][] = "CSV record {$line}: duplicate employee code in this file.";
            }
            $seen[$code] = true;
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $rows;
    }
}
