<?php

namespace App\Support;

use App\Models\PfApproval;

class EcrFormatter
{
    public function validate(PfApproval $approval, string $mode, bool $companyIsDemo): array
    {
        $snapshot = $approval->snapshot;
        $errors = [];
        if (! in_array($mode, ['test', 'regular'], true)) {
            $errors[] = 'Unknown export mode.';
        }
        if ($mode === 'regular') {
            if ($companyIsDemo || ($snapshot['company']['is_demo'] ?? false)) {
                $errors[] = 'Demo companies can generate test files only.';
            }
            if (! array_key_exists('is_demo', $snapshot['company'] ?? [])) {
                $errors[] = 'This approval predates export metadata. Reopen and approve a new revision.';
            }
            if (empty($snapshot['company']['pf_code'])) {
                $errors[] = 'PF establishment code is missing from the approval snapshot. Correct company setup, reopen and reapprove.';
            }
        }
        $validMonth = preg_match('/^20[0-9]{2}-(?:0[1-9]|1[0-2])-01$/D', (string) ($snapshot['month'] ?? '')) === 1;
        if (! $validMonth || $snapshot['month'] < '2026-10-01') {
            $errors[] = 'This export profile supports regular wage months from October 2026 only.';
        }
        $daysInMonth = $validMonth ? (int) date('t', strtotime($snapshot['month'])) : 31;
        $rules = $snapshot['rules'] ?? [];
        $supported = ($rules['version'] ?? null) === config('ecr.calculation_version');
        foreach (config('ecr.profile') as $key => $expected) {
            if (($rules[$key] ?? null) !== $expected) {
                $supported = false;
            }
        }
        if (! $supported) {
            $errors[] = 'The frozen calculation profile is not supported by this export version.';
        }
        $rows = [];
        $excluded = 0;
        $seen = [];
        $lines = [];
        $totals = array_fill_keys(['employee_epf', 'employer_total', 'employer_eps', 'employer_epf', 'edli_estimate'], '0.00');
        foreach ($snapshot['rows'] ?? [] as $row) {
            $label = $row['code'] ?? 'Unknown employee';
            $issues = [];
            $review = $row['review'] ?? [];
            $result = $row['result'] ?? [];
            if (($review['coverage'] ?? null) === 'excluded') {
                $excluded++;
                foreach (array_keys($totals) as $key) {
                    if ($this->integer($result[$key] ?? null) !== '0') {
                        $errors[] = $label.': excluded employee has nonzero or missing contribution values.';
                        break;
                    }
                }

                continue;
            }
            if (($review['coverage'] ?? null) !== 'member') {
                $issues[] = 'PF coverage is unresolved.';
            }
            $employee = $row['source']['employee'] ?? [];
            $input = $row['source']['input'] ?? [];
            $uan = (string) ($employee['uan'] ?? '');
            if (! preg_match('/^[0-9]{12}$/D', $uan) || $uan === '000000000000') {
                $issues[] = 'UAN must contain 12 digits and cannot be all zero.';
            } elseif (isset($seen[$uan])) {
                $issues[] = 'Duplicate UAN also used by '.$seen[$uan].'.';
            } else {
                $seen[$uan] = $label;
            }
            if ($mode === 'regular' && str_starts_with($uan, '0')) {
                $issues[] = 'Leading-zero placeholder UANs are outside this filing export profile; verify the identifier.';
            }
            $name = (string) ($employee['name'] ?? '');
            if ($name === '' || trim($name) !== $name || mb_strlen($name) > 85 || preg_match('/[\p{C}]|#~#/u', $name)) {
                $issues[] = 'Name must be present, at most 85 characters, and contain no control characters or field separator.';
            }
            $gross = $this->integer($row['ecr']['ecr_gross_wages'] ?? null);
            $refund = $this->integer($row['ecr']['ecr_refund_advances'] ?? null);
            if ($gross === null) {
                $issues[] = 'Explicit whole-rupee ECR gross wages are missing or invalid. Correct monthly inputs and reapprove.';
            }
            if ($refund === null) {
                $issues[] = 'Explicit whole-rupee refund of advances is missing or invalid; record zero if none.';
            }
            $wages = [];
            foreach (['epf_wages', 'eps_wages', 'edli_wages'] as $key) {
                $wages[$key] = $this->integer($review[$key] ?? null);
                if ($wages[$key] === null) {
                    $issues[] = $key.' must be a nonnegative whole-rupee value. Review the wage base and reapprove; export never rounds it silently.';
                } elseif (bccomp($wages[$key], '25000', 0) === 1) {
                    $issues[] = $key.' exceeds this capped export profile.';
                }
            }
            $amounts = [];
            foreach (array_keys($totals) as $key) {
                $amounts[$key] = $this->integer($result[$key] ?? null);
                if ($amounts[$key] === null) {
                    $issues[] = $key.' is missing or not a whole-rupee contribution.';
                }
            }
            $ncp = $this->integer($input['ncp_days'] ?? null);
            if ($ncp === null || bccomp($ncp, (string) $daysInMonth, 0) === 1) {
                $issues[] = 'NCP days are invalid for this wage month.';
            }
            $entered = '0.00';
            $validEarnings = true;
            foreach (['earned_basic', 'earned_da', 'earned_other'] as $key) {
                $value = $input[$key] ?? null;
                if (! is_string($value) || ! preg_match('/^[0-9]{1,10}(?:\.[0-9]{1,2})?$/D', $value)) {
                    $validEarnings = false;
                    break;
                }
                $entered = bcadd($entered, $value, 2);
            }
            if (! $validEarnings) {
                $issues[] = 'Frozen earned-wage inputs are missing or invalid.';
            } elseif ($gross !== null && bccomp($gross, $entered, 2) === -1) {
                $issues[] = 'ECR gross wages are below the entered earned-wage components.';
            }
            if (($row['source']['rules']['version'] ?? null) !== ($rules['version'] ?? null)) {
                $issues[] = 'The employee calculation version differs from the approved profile.';
            }
            if ($gross !== null && ! in_array(null, $wages, true)) {
                if (bccomp($wages['epf_wages'], $gross, 0) === 1) {
                    $issues[] = 'EPF wages exceed ECR gross wages.';
                }
                if (bccomp($wages['eps_wages'], $wages['epf_wages'], 0) === 1 || bccomp($wages['edli_wages'], $wages['epf_wages'], 0) === 1) {
                    $issues[] = 'EPS or EDLI wages exceed EPF wages.';
                }
            }
            if (($review['eps_eligible'] ?? null) === 'no' && ($wages['eps_wages'] !== '0' || $amounts['employer_eps'] !== '0')) {
                $issues[] = 'EPS-ineligible member has nonzero EPS wages or contributions.';
            }
            if (! in_array($review['eps_eligible'] ?? null, ['yes', 'no'], true)) {
                $issues[] = 'EPS eligibility is unresolved.';
            }
            if ($supported && ! in_array(null, $wages, true) && ! in_array(null, $amounts, true)) {
                $expectedEmployer = $this->contribution($wages['epf_wages'], $rules['employer_rate']);
                $expectedEps = $this->contribution($wages['eps_wages'], $rules['eps_rate']);
                $expected = ['employee_epf' => $this->contribution($wages['epf_wages'], $rules['employee_rate']), 'employer_total' => $expectedEmployer, 'employer_eps' => $expectedEps, 'employer_epf' => bcsub($expectedEmployer, $expectedEps, 0), 'edli_estimate' => $this->contribution($wages['edli_wages'], $rules['edli_rate'])];
                foreach ($expected as $key => $value) {
                    if ($amounts[$key] !== $value) {
                        $issues[] = $key.' does not reconcile with the frozen wage base and rate.';
                    }
                }
            }
            if ($issues === []) {
                $lines[] = implode('#~#', [$uan, $name, $gross, $wages['epf_wages'], $wages['eps_wages'], $wages['edli_wages'], $amounts['employee_epf'], $amounts['employer_eps'], $amounts['employer_epf'], $ncp, $refund]);
                foreach (array_keys($totals) as $key) {
                    $totals[$key] = bcadd($totals[$key], $amounts[$key], 2);
                }
            }
            foreach ($issues as $issue) {
                $errors[] = $label.': '.$issue;
            }
            $rows[] = ['code' => $label, 'name' => $name, 'uan_masked' => strlen($uan) >= 4 ? '********'.substr($uan, -4) : 'Missing', 'issues' => $issues, 'gross' => $gross, 'wages' => $wages, 'amounts' => $amounts, 'ncp' => $ncp, 'refund' => $refund];
        }
        if ($rows === []) {
            $errors[] = 'There are no covered members to export. Nil returns are outside this export profile.';
        }
        if ($errors === []) {
            foreach ($totals as $key => $total) {
                $approved = $this->integer($snapshot['totals'][$key] ?? null, 20);
                if ($approved === null || bccomp($total, $approved, 2) !== 0) {
                    $errors[] = 'Export totals do not reconcile with approved '.$key.'.';
                }
            }
        }

        return ['ready' => $errors === [], 'errors' => array_values(array_unique($errors)), 'rows' => $rows, 'excluded' => $excluded, 'totals' => $totals, 'contents' => $errors === [] ? implode("\r\n", $lines)."\r\n" : null];
    }

    private function integer(mixed $value, int $digits = 10): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }
        if (! preg_match('/^[0-9]{1,'.$digits.'}(?:\.0{1,2})?$/D', (string) $value)) {
            return null;
        }

        return bcadd((string) $value, '0', 0);
    }

    private function contribution(string $wages, string $rate): string
    {
        return bcadd(bcdiv(bcmul($wages, $rate, 6), '100', 6), '0.5', 0);
    }
}
