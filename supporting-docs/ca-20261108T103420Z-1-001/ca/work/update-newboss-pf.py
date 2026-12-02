from pathlib import Path

path = Path('work/newboss-guide.txt')
text = path.read_text(encoding='utf-8-sig')

def replace(old, new):
    global text
    assert text.count(old) == 1, old
    text = text.replace(old, new, 1)

replace('Use the companion NewBoss inventory as the discovery checklist.',
        'Use the companion NewBoss inventory as the discovery checklist. The payroll owner reported that NewBoss uses older Provident Fund (PF) rules. Verify the affected wage months and establishments during discovery, and use approved official rules to establish the expected PF results for the replacement.')
replace('- Keep a requirements register', 
        '- Record known PF discrepancies separately. For each, capture the wage month, establishment, eligibility facts, legacy calculation, applicable official rule, and payroll reviewer’s approved result.\n- Keep a requirements register')
replace('statutory_registrations, statutory_rule_versions, contributions, filings',
        'statutory_registrations, statutory_rule_versions, employee_statutory_status, contributions, filings')
replace('- Store approved results with input snapshots, component amounts, rule versions, and the approving user. Preserve historical results when salary structures or rules change.',
        '- Store approved results with input snapshots, component amounts, rule versions, and the approving user. Preserve historical results when salary structures or rules change. Store filing specification versions separately from contribution rule versions and retain the generated file checksum and portal acknowledgement where available.')
replace('Retain older approved results as historical records, with the original references needed to reproduce reports.',
        'Import older approved results as originally recorded, with source references and any known discrepancy flags. Handle retrospective PF corrections as separate, approved adjustments linked to the original wage month, result, and filing.')
replace('4 Statutory work | PF, pension, ECR, KYC, UAN, withdrawals, ESIC, Professional Tax and Labour Welfare Fund | Applicable rules and required file formats approved',
        '4 Statutory work | PF, pension, ECR, KYC, UAN, withdrawals, ESIC, Professional Tax and Labour Welfare Fund | PF calculations independently verified and applicable filing formats approved')
replace('**Deliverable**  A pilot company can complete a full cycle',
        '''## Provident Fund rules and ECR filing

1. Maintain a PF rule register with the official source, effective dates, establishment coverage, wage basis, rates, ceilings, eligibility conditions, exceptions, and rounding. Have the payroll or compliance owner approve each version before use.
2. Select the approved rules by wage month, establishment, and employee status. Track EPF, Employees’ Pension Scheme (EPS), and Employees’ Deposit Linked Insurance (EDLI) wages and contributions separately where applicable. Keep higher-wage or pension cases, exemptions, and changes in eligibility explicit and reviewable.
3. Block approval and export if the rules are missing, overlap for the same scope, or leave an employee’s eligibility unresolved. Save the applied rule IDs, wage bases, and contribution amounts with the approved payroll so reviewers can reproduce the result.
4. Version ECR portal validation and filing rules independently. EPFO states that the revamped ECR applies from the September 2025 wage month and also handles pending earlier returns. Select the portal workflow for the filing and the contribution rules for the underlying wage month. Track regular, supplementary, and revised returns, portal validation, challan references, and payment separately where applicable. See sources [4] and [7].
5. Before release, compare masked fixtures against an independently reviewed calculation for wage ceilings, new joiners, pension ineligibility, exemptions, unpaid days, rounding, and corrections. Include a case from a period before the applicable change and one from after it.

**Deliverable**  A pilot company can complete a full cycle''')
replace('- Run NewBoss and the replacement in parallel for at least two agreed payroll cycles. Use the same approved inputs and reconcile every difference. Keep bank release and regulatory filing under a single designated system during the pilot.',
        '- Run NewBoss and the replacement in parallel for at least two agreed payroll cycles. Use the same approved inputs. Record expected PF differences with the official rule, employee-level amounts, and effects on deductions, employer contributions, net pay, and filing totals. Require payroll and compliance sign-off for those differences and resolve unexplained differences before cutover. Keep bank release and regulatory filing under a single designated system during the pilot.')
replace('[6] Microsoft MSIX signing | https://learn.microsoft.com/en-us/windows/msix/package/sign-msix-package-guide',
        '[6] Microsoft MSIX signing | https://learn.microsoft.com/en-us/windows/msix/package/sign-msix-package-guide\n[7] EPFO FAQs on the revamped ECR | https://www.epfindia.gov.in/site_docs/PDFs/Circulars/Y2025-2026/ComplianceLetter_08102025.pdf')
path.write_text(text, encoding='utf-8')

builder = Path('work/build-newboss-html.py')
s = builder.read_text(encoding='utf-8-sig')
assert s.count('== 11') == 1
builder.write_text(s.replace('== 11', '== 12'), encoding='utf-8')

