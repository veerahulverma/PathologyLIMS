<?php
/**
 * Default test catalogue used by the installer (and to generate database/seed.sql).
 *
 * IMPORTANT: The reference intervals below are commonly published ADULT starter values only.
 * They are stored in the database and are fully editable from Tests > Parameters > Reference ranges.
 * Every laboratory MUST review and validate these intervals for its own analysers, methods and
 * population under the supervision of a qualified pathologist before reporting patient results.
 *
 * Parameter keys : code, name, type(numeric|text|textarea|select|posneg|calculated), unit, dp,
 *                  section, options[], default, formula, bold, required, ranges[]
 * Range keys     : g (any|male|female), a [from, to, unit] (to exclusive, null = open),
 *                  min, max, cmin, cmax (critical), text (expected normal text), display
 */

$posneg = ['Negative', 'Positive'];
$reactive = ['Non-Reactive', 'Reactive'];
$urineGrade = ['Nil', 'Trace', '+', '++', '+++', '++++'];
$presence = ['Absent', 'Present'];
$widal = ['< 1:20', '1:20', '1:40', '1:80', '1:160', '1:320', '1:640'];

return [
    // -----------------------------------------------------------------
    [
        'category' => 'Hematology', 'department' => 'Hematology', 'template' => 'Hematology',
        'tests' => [
            [
                'code' => 'CBC', 'name' => 'Complete Blood Count (CBC)', 'sample' => 'Whole Blood', 'container' => 'EDTA (Lavender top)',
                'req' => '2 ml whole blood in EDTA vacutainer. Mix gently 8-10 times.', 'tat' => 'Same day (4 hrs)', 'tat_hours' => 4,
                'price' => 350, 'method' => 'Automated Hematology Analyzer / Microscopy', 'new_page' => 1,
                'params' => [
                    ['code' => 'HB', 'name' => 'Hemoglobin', 'unit' => 'g/dL', 'dp' => 1, 'bold' => 1, 'required' => 1, 'ranges' => [
                        ['g' => 'any', 'a' => [0, 12, 'years'], 'min' => 11.5, 'max' => 15.5, 'cmin' => 7, 'cmax' => 20],
                        ['g' => 'male', 'a' => [12, null, 'years'], 'min' => 13.0, 'max' => 17.0, 'cmin' => 7, 'cmax' => 20],
                        ['g' => 'female', 'a' => [12, null, 'years'], 'min' => 12.0, 'max' => 15.0, 'cmin' => 7, 'cmax' => 20],
                    ]],
                    ['code' => 'WBC', 'name' => 'Total Leukocyte Count (TLC)', 'unit' => '10^3/µL', 'dp' => 2, 'required' => 1, 'ranges' => [
                        ['g' => 'any', 'min' => 4.0, 'max' => 10.0, 'cmin' => 2.0, 'cmax' => 30.0],
                    ]],
                    ['code' => 'RBC', 'name' => 'RBC Count', 'unit' => '10^6/µL', 'dp' => 2, 'ranges' => [
                        ['g' => 'male', 'min' => 4.5, 'max' => 5.5], ['g' => 'female', 'min' => 3.8, 'max' => 4.8], ['g' => 'any', 'min' => 3.8, 'max' => 5.5],
                    ]],
                    ['code' => 'PCV', 'name' => 'Hematocrit (PCV)', 'unit' => '%', 'dp' => 1, 'ranges' => [
                        ['g' => 'male', 'min' => 40, 'max' => 50], ['g' => 'female', 'min' => 36, 'max' => 46], ['g' => 'any', 'min' => 36, 'max' => 50],
                    ]],
                    ['code' => 'MCV', 'name' => 'MCV', 'unit' => 'fL', 'dp' => 1, 'section' => 'RBC Indices', 'ranges' => [['g' => 'any', 'min' => 83, 'max' => 101]]],
                    ['code' => 'MCH', 'name' => 'MCH', 'unit' => 'pg', 'dp' => 1, 'section' => 'RBC Indices', 'ranges' => [['g' => 'any', 'min' => 27, 'max' => 32]]],
                    ['code' => 'MCHC', 'name' => 'MCHC', 'unit' => 'g/dL', 'dp' => 1, 'section' => 'RBC Indices', 'ranges' => [['g' => 'any', 'min' => 31.5, 'max' => 34.5]]],
                    ['code' => 'RDW', 'name' => 'RDW-CV', 'unit' => '%', 'dp' => 1, 'section' => 'RBC Indices', 'ranges' => [['g' => 'any', 'min' => 11.6, 'max' => 14.0]]],
                    ['code' => 'PLT', 'name' => 'Platelet Count', 'unit' => '10^3/µL', 'dp' => 0, 'bold' => 1, 'required' => 1, 'ranges' => [
                        ['g' => 'any', 'min' => 150, 'max' => 410, 'cmin' => 20, 'cmax' => 1000],
                    ]],
                    ['code' => 'NEUT', 'name' => 'Neutrophils', 'unit' => '%', 'dp' => 0, 'section' => 'Differential Leukocyte Count', 'ranges' => [['g' => 'any', 'min' => 40, 'max' => 80]]],
                    ['code' => 'LYMPH', 'name' => 'Lymphocytes', 'unit' => '%', 'dp' => 0, 'section' => 'Differential Leukocyte Count', 'ranges' => [['g' => 'any', 'min' => 20, 'max' => 40]]],
                    ['code' => 'MONO', 'name' => 'Monocytes', 'unit' => '%', 'dp' => 0, 'section' => 'Differential Leukocyte Count', 'ranges' => [['g' => 'any', 'min' => 2, 'max' => 10]]],
                    ['code' => 'EOS', 'name' => 'Eosinophils', 'unit' => '%', 'dp' => 0, 'section' => 'Differential Leukocyte Count', 'ranges' => [['g' => 'any', 'min' => 1, 'max' => 6]]],
                    ['code' => 'BASO', 'name' => 'Basophils', 'unit' => '%', 'dp' => 0, 'section' => 'Differential Leukocyte Count', 'ranges' => [['g' => 'any', 'min' => 0, 'max' => 2]]],
                    ['code' => 'ANC', 'name' => 'Absolute Neutrophil Count', 'type' => 'calculated', 'formula' => '{WBC} * {NEUT} / 100', 'unit' => '10^3/µL', 'dp' => 2, 'section' => 'Absolute Counts', 'ranges' => [['g' => 'any', 'min' => 2.0, 'max' => 7.0]]],
                    ['code' => 'ALC', 'name' => 'Absolute Lymphocyte Count', 'type' => 'calculated', 'formula' => '{WBC} * {LYMPH} / 100', 'unit' => '10^3/µL', 'dp' => 2, 'section' => 'Absolute Counts', 'ranges' => [['g' => 'any', 'min' => 1.0, 'max' => 3.0]]],
                    ['code' => 'AMC', 'name' => 'Absolute Monocyte Count', 'type' => 'calculated', 'formula' => '{WBC} * {MONO} / 100', 'unit' => '10^3/µL', 'dp' => 2, 'section' => 'Absolute Counts', 'ranges' => [['g' => 'any', 'min' => 0.2, 'max' => 1.0]]],
                    ['code' => 'AEC', 'name' => 'Absolute Eosinophil Count', 'type' => 'calculated', 'formula' => '{WBC} * {EOS} / 100', 'unit' => '10^3/µL', 'dp' => 2, 'section' => 'Absolute Counts', 'ranges' => [['g' => 'any', 'min' => 0.02, 'max' => 0.5]]],
                    ['code' => 'ABC', 'name' => 'Absolute Basophil Count', 'type' => 'calculated', 'formula' => '{WBC} * {BASO} / 100', 'unit' => '10^3/µL', 'dp' => 2, 'section' => 'Absolute Counts', 'ranges' => [['g' => 'any', 'min' => 0.02, 'max' => 0.1]]],
                    ['code' => 'PS', 'name' => 'Peripheral Smear Remarks', 'type' => 'textarea', 'section' => 'Peripheral Smear'],
                ],
            ],
            ['code' => 'HB', 'name' => 'Hemoglobin (Hb)', 'sample' => 'Whole Blood', 'container' => 'EDTA (Lavender top)', 'tat' => '2 hrs', 'tat_hours' => 2, 'price' => 100, 'method' => 'Cyanmethemoglobin / Analyzer',
                'params' => [['code' => 'HB', 'name' => 'Hemoglobin', 'unit' => 'g/dL', 'dp' => 1, 'required' => 1, 'ranges' => [
                    ['g' => 'any', 'a' => [0, 12, 'years'], 'min' => 11.5, 'max' => 15.5, 'cmin' => 7, 'cmax' => 20],
                    ['g' => 'male', 'a' => [12, null, 'years'], 'min' => 13.0, 'max' => 17.0, 'cmin' => 7, 'cmax' => 20],
                    ['g' => 'female', 'a' => [12, null, 'years'], 'min' => 12.0, 'max' => 15.0, 'cmin' => 7, 'cmax' => 20],
                ]]]],
            ['code' => 'ESR', 'name' => 'Erythrocyte Sedimentation Rate (ESR)', 'sample' => 'Whole Blood', 'container' => 'EDTA / Citrate', 'tat' => '2 hrs', 'tat_hours' => 2, 'price' => 100, 'method' => 'Westergren',
                'params' => [['code' => 'ESR', 'name' => 'ESR (1st hour)', 'unit' => 'mm/hr', 'dp' => 0, 'required' => 1, 'ranges' => [
                    ['g' => 'male', 'min' => 0, 'max' => 15], ['g' => 'female', 'min' => 0, 'max' => 20], ['g' => 'any', 'min' => 0, 'max' => 20],
                ]]]],
            ['code' => 'TLC', 'name' => 'Total Leukocyte Count (TLC)', 'sample' => 'Whole Blood', 'container' => 'EDTA (Lavender top)', 'tat' => '2 hrs', 'tat_hours' => 2, 'price' => 100,
                'params' => [['code' => 'WBC', 'name' => 'Total Leukocyte Count', 'unit' => '10^3/µL', 'dp' => 2, 'required' => 1, 'ranges' => [['g' => 'any', 'min' => 4.0, 'max' => 10.0, 'cmin' => 2.0, 'cmax' => 30.0]]]]],
            ['code' => 'DLC', 'name' => 'Differential Leukocyte Count (DLC)', 'sample' => 'Whole Blood', 'container' => 'EDTA (Lavender top)', 'tat' => '2 hrs', 'tat_hours' => 2, 'price' => 100, 'method' => 'Microscopy',
                'params' => [
                    ['code' => 'NEUT', 'name' => 'Neutrophils', 'unit' => '%', 'dp' => 0, 'ranges' => [['g' => 'any', 'min' => 40, 'max' => 80]]],
                    ['code' => 'LYMPH', 'name' => 'Lymphocytes', 'unit' => '%', 'dp' => 0, 'ranges' => [['g' => 'any', 'min' => 20, 'max' => 40]]],
                    ['code' => 'MONO', 'name' => 'Monocytes', 'unit' => '%', 'dp' => 0, 'ranges' => [['g' => 'any', 'min' => 2, 'max' => 10]]],
                    ['code' => 'EOS', 'name' => 'Eosinophils', 'unit' => '%', 'dp' => 0, 'ranges' => [['g' => 'any', 'min' => 1, 'max' => 6]]],
                    ['code' => 'BASO', 'name' => 'Basophils', 'unit' => '%', 'dp' => 0, 'ranges' => [['g' => 'any', 'min' => 0, 'max' => 2]]],
                ]],
            ['code' => 'PLT', 'name' => 'Platelet Count', 'sample' => 'Whole Blood', 'container' => 'EDTA (Lavender top)', 'tat' => '2 hrs', 'tat_hours' => 2, 'price' => 150,
                'params' => [['code' => 'PLT', 'name' => 'Platelet Count', 'unit' => '10^3/µL', 'dp' => 0, 'required' => 1, 'ranges' => [['g' => 'any', 'min' => 150, 'max' => 410, 'cmin' => 20, 'cmax' => 1000]]]]],
            ['code' => 'PBS', 'name' => 'Peripheral Blood Smear', 'sample' => 'Whole Blood', 'container' => 'EDTA (Lavender top)', 'tat' => '1 day', 'tat_hours' => 24, 'price' => 250, 'method' => 'Leishman stain, Microscopy',
                'params' => [
                    ['code' => 'RBCM', 'name' => 'RBC Morphology', 'type' => 'textarea'],
                    ['code' => 'WBCM', 'name' => 'WBC Morphology', 'type' => 'textarea'],
                    ['code' => 'PLTM', 'name' => 'Platelets', 'type' => 'textarea'],
                    ['code' => 'PARA', 'name' => 'Hemoparasites', 'type' => 'select', 'options' => ['Not seen', 'Seen'], 'ranges' => [['g' => 'any', 'text' => 'Not seen']]],
                    ['code' => 'IMP', 'name' => 'Impression', 'type' => 'textarea', 'bold' => 1],
                ]],
            ['code' => 'BG', 'name' => 'Blood Group (ABO & Rh)', 'sample' => 'Whole Blood', 'container' => 'EDTA (Lavender top)', 'tat' => '1 hr', 'tat_hours' => 1, 'price' => 100, 'method' => 'Slide / Tube agglutination',
                'params' => [
                    ['code' => 'ABO', 'name' => 'ABO Group', 'type' => 'select', 'options' => ['A', 'B', 'AB', 'O'], 'bold' => 1, 'required' => 1],
                    ['code' => 'RH', 'name' => 'Rh (D) Type', 'type' => 'select', 'options' => ['Positive', 'Negative'], 'bold' => 1, 'required' => 1],
                ]],
        ],
    ],
    // -----------------------------------------------------------------
    [
        'category' => 'Biochemistry', 'department' => 'Biochemistry', 'template' => 'Standard',
        'tests' => [
            ['code' => 'LFT', 'name' => 'Liver Function Test (LFT)', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'req' => '3 ml serum; fasting preferred', 'tat' => 'Same day', 'tat_hours' => 6, 'price' => 600, 'method' => 'Automated Chemistry Analyzer', 'new_page' => 0,
                'params' => [
                    ['code' => 'TBIL', 'name' => 'Bilirubin Total', 'unit' => 'mg/dL', 'dp' => 2, 'ranges' => [['g' => 'any', 'min' => 0.3, 'max' => 1.2]]],
                    ['code' => 'DBIL', 'name' => 'Bilirubin Direct', 'unit' => 'mg/dL', 'dp' => 2, 'ranges' => [['g' => 'any', 'min' => 0.0, 'max' => 0.3]]],
                    ['code' => 'IBIL', 'name' => 'Bilirubin Indirect', 'type' => 'calculated', 'formula' => '{TBIL} - {DBIL}', 'unit' => 'mg/dL', 'dp' => 2, 'ranges' => [['g' => 'any', 'min' => 0.2, 'max' => 0.9]]],
                    ['code' => 'AST', 'name' => 'SGOT / AST', 'unit' => 'U/L', 'dp' => 0, 'ranges' => [['g' => 'male', 'min' => 0, 'max' => 40], ['g' => 'female', 'min' => 0, 'max' => 32], ['g' => 'any', 'min' => 0, 'max' => 40]]],
                    ['code' => 'ALT', 'name' => 'SGPT / ALT', 'unit' => 'U/L', 'dp' => 0, 'ranges' => [['g' => 'male', 'min' => 0, 'max' => 41], ['g' => 'female', 'min' => 0, 'max' => 33], ['g' => 'any', 'min' => 0, 'max' => 41]]],
                    ['code' => 'ALP', 'name' => 'Alkaline Phosphatase', 'unit' => 'U/L', 'dp' => 0, 'ranges' => [['g' => 'male', 'min' => 40, 'max' => 129], ['g' => 'female', 'min' => 35, 'max' => 104], ['g' => 'any', 'min' => 35, 'max' => 129]]],
                    ['code' => 'GGT', 'name' => 'Gamma GT (GGT)', 'unit' => 'U/L', 'dp' => 0, 'ranges' => [['g' => 'male', 'min' => 10, 'max' => 71], ['g' => 'female', 'min' => 6, 'max' => 42], ['g' => 'any', 'min' => 6, 'max' => 71]]],
                    ['code' => 'TP', 'name' => 'Total Protein', 'unit' => 'g/dL', 'dp' => 1, 'ranges' => [['g' => 'any', 'min' => 6.4, 'max' => 8.3]]],
                    ['code' => 'ALB', 'name' => 'Albumin', 'unit' => 'g/dL', 'dp' => 1, 'ranges' => [['g' => 'any', 'min' => 3.5, 'max' => 5.2]]],
                    ['code' => 'GLOB', 'name' => 'Globulin', 'type' => 'calculated', 'formula' => '{TP} - {ALB}', 'unit' => 'g/dL', 'dp' => 1, 'ranges' => [['g' => 'any', 'min' => 2.0, 'max' => 3.5]]],
                    ['code' => 'AGR', 'name' => 'A/G Ratio', 'type' => 'calculated', 'formula' => '{ALB} / ({TP} - {ALB})', 'unit' => '', 'dp' => 2, 'ranges' => [['g' => 'any', 'min' => 1.0, 'max' => 2.1]]],
                ]],
            ['code' => 'KFT', 'name' => 'Kidney Function Test (KFT)', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'tat' => 'Same day', 'tat_hours' => 6, 'price' => 600, 'method' => 'Automated Chemistry Analyzer',
                'params' => [
                    ['code' => 'UREA', 'name' => 'Blood Urea', 'unit' => 'mg/dL', 'dp' => 1, 'ranges' => [['g' => 'any', 'min' => 17, 'max' => 43]]],
                    ['code' => 'BUN', 'name' => 'Blood Urea Nitrogen (BUN)', 'type' => 'calculated', 'formula' => '{UREA} / 2.14', 'unit' => 'mg/dL', 'dp' => 1, 'ranges' => [['g' => 'any', 'min' => 7, 'max' => 20]]],
                    ['code' => 'CREAT', 'name' => 'Serum Creatinine', 'unit' => 'mg/dL', 'dp' => 2, 'ranges' => [['g' => 'male', 'min' => 0.7, 'max' => 1.3], ['g' => 'female', 'min' => 0.6, 'max' => 1.1], ['g' => 'any', 'min' => 0.6, 'max' => 1.3]]],
                    ['code' => 'UA', 'name' => 'Serum Uric Acid', 'unit' => 'mg/dL', 'dp' => 1, 'ranges' => [['g' => 'male', 'min' => 3.5, 'max' => 7.2], ['g' => 'female', 'min' => 2.6, 'max' => 6.0], ['g' => 'any', 'min' => 2.6, 'max' => 7.2]]],
                    ['code' => 'CA', 'name' => 'Serum Calcium', 'unit' => 'mg/dL', 'dp' => 1, 'ranges' => [['g' => 'any', 'min' => 8.6, 'max' => 10.3, 'cmin' => 6.0, 'cmax' => 13.0]]],
                    ['code' => 'NA', 'name' => 'Sodium (Na+)', 'unit' => 'mmol/L', 'dp' => 0, 'section' => 'Electrolytes', 'ranges' => [['g' => 'any', 'min' => 136, 'max' => 145, 'cmin' => 120, 'cmax' => 160]]],
                    ['code' => 'K', 'name' => 'Potassium (K+)', 'unit' => 'mmol/L', 'dp' => 1, 'section' => 'Electrolytes', 'ranges' => [['g' => 'any', 'min' => 3.5, 'max' => 5.1, 'cmin' => 2.5, 'cmax' => 6.5]]],
                    ['code' => 'CL', 'name' => 'Chloride (Cl-)', 'unit' => 'mmol/L', 'dp' => 0, 'section' => 'Electrolytes', 'ranges' => [['g' => 'any', 'min' => 98, 'max' => 107]]],
                ]],
            ['code' => 'LIPID', 'name' => 'Lipid Profile', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'req' => '10-12 hours fasting', 'tat' => 'Same day', 'tat_hours' => 6, 'price' => 500, 'method' => 'Enzymatic',
                'params' => [
                    ['code' => 'CHOL', 'name' => 'Total Cholesterol', 'unit' => 'mg/dL', 'dp' => 0, 'ranges' => [['g' => 'any', 'max' => 200, 'display' => 'Desirable < 200; Borderline 200-239; High >= 240']]],
                    ['code' => 'TG', 'name' => 'Triglycerides', 'unit' => 'mg/dL', 'dp' => 0, 'ranges' => [['g' => 'any', 'max' => 150, 'display' => 'Normal < 150; Borderline 150-199; High 200-499']]],
                    ['code' => 'HDL', 'name' => 'HDL Cholesterol', 'unit' => 'mg/dL', 'dp' => 0, 'ranges' => [['g' => 'male', 'min' => 40, 'display' => '> 40'], ['g' => 'female', 'min' => 50, 'display' => '> 50'], ['g' => 'any', 'min' => 40, 'display' => '> 40']]],
                    ['code' => 'LDL', 'name' => 'LDL Cholesterol (Calculated)', 'type' => 'calculated', 'formula' => '{CHOL} - {HDL} - ({TG} / 5)', 'unit' => 'mg/dL', 'dp' => 0, 'ranges' => [['g' => 'any', 'max' => 100, 'display' => 'Optimal < 100; Near optimal 100-129; Borderline 130-159; High >= 160']]],
                    ['code' => 'VLDL', 'name' => 'VLDL Cholesterol', 'type' => 'calculated', 'formula' => '{TG} / 5', 'unit' => 'mg/dL', 'dp' => 0, 'ranges' => [['g' => 'any', 'min' => 2, 'max' => 30]]],
                    ['code' => 'TCHDL', 'name' => 'Total Cholesterol / HDL Ratio', 'type' => 'calculated', 'formula' => '{CHOL} / {HDL}', 'unit' => '', 'dp' => 2, 'ranges' => [['g' => 'any', 'max' => 5.0, 'display' => '< 5.0']]],
                    ['code' => 'LDLHDL', 'name' => 'LDL / HDL Ratio', 'type' => 'calculated', 'formula' => '({CHOL} - {HDL} - ({TG} / 5)) / {HDL}', 'unit' => '', 'dp' => 2, 'ranges' => [['g' => 'any', 'max' => 3.5, 'display' => '< 3.5']]],
                ]],
            ['code' => 'FBS', 'name' => 'Blood Sugar Fasting (FBS)', 'sample' => 'Fluoride Plasma', 'container' => 'Sodium Fluoride (Grey top)', 'req' => '8-10 hours fasting', 'tat' => '2 hrs', 'tat_hours' => 2, 'price' => 80, 'method' => 'GOD-POD',
                'params' => [['code' => 'GLUF', 'name' => 'Glucose Fasting', 'unit' => 'mg/dL', 'dp' => 0, 'required' => 1, 'ranges' => [['g' => 'any', 'min' => 70, 'max' => 100, 'cmin' => 40, 'cmax' => 400]]]]],
            ['code' => 'PPBS', 'name' => 'Blood Sugar Post Prandial (PPBS)', 'sample' => 'Fluoride Plasma', 'container' => 'Sodium Fluoride (Grey top)', 'req' => '2 hours after meal', 'tat' => '2 hrs', 'tat_hours' => 2, 'price' => 80, 'method' => 'GOD-POD',
                'params' => [['code' => 'GLUPP', 'name' => 'Glucose Post Prandial (2 hrs)', 'unit' => 'mg/dL', 'dp' => 0, 'required' => 1, 'ranges' => [['g' => 'any', 'min' => 70, 'max' => 140, 'cmin' => 40, 'cmax' => 400]]]]],
            ['code' => 'RBS', 'name' => 'Random Blood Sugar (RBS)', 'sample' => 'Fluoride Plasma', 'container' => 'Sodium Fluoride (Grey top)', 'tat' => '2 hrs', 'tat_hours' => 2, 'price' => 80, 'method' => 'GOD-POD',
                'params' => [['code' => 'GLUR', 'name' => 'Glucose Random', 'unit' => 'mg/dL', 'dp' => 0, 'required' => 1, 'ranges' => [['g' => 'any', 'min' => 70, 'max' => 140, 'cmin' => 40, 'cmax' => 400]]]]],
            ['code' => 'HBA1C', 'name' => 'Glycated Hemoglobin (HbA1c)', 'sample' => 'Whole Blood', 'container' => 'EDTA (Lavender top)', 'tat' => '1 day', 'tat_hours' => 24, 'price' => 450, 'method' => 'HPLC',
                'params' => [
                    ['code' => 'A1C', 'name' => 'HbA1c', 'unit' => '%', 'dp' => 1, 'required' => 1, 'ranges' => [['g' => 'any', 'min' => 4.0, 'max' => 5.6, 'display' => 'Non-diabetic < 5.7; Prediabetes 5.7-6.4; Diabetes >= 6.5']]],
                    ['code' => 'EAG', 'name' => 'Estimated Average Glucose (eAG)', 'type' => 'calculated', 'formula' => '28.7 * {A1C} - 46.7', 'unit' => 'mg/dL', 'dp' => 0, 'ranges' => [['g' => 'any', 'min' => 68, 'max' => 114]]],
                ]],
            ['code' => 'URIC', 'name' => 'Serum Uric Acid', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'tat' => 'Same day', 'tat_hours' => 6, 'price' => 150, 'method' => 'Uricase',
                'params' => [['code' => 'UA', 'name' => 'Uric Acid', 'unit' => 'mg/dL', 'dp' => 1, 'required' => 1, 'ranges' => [['g' => 'male', 'min' => 3.5, 'max' => 7.2], ['g' => 'female', 'min' => 2.6, 'max' => 6.0], ['g' => 'any', 'min' => 2.6, 'max' => 7.2]]]]],
            ['code' => 'CALC', 'name' => 'Serum Calcium', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'tat' => 'Same day', 'tat_hours' => 6, 'price' => 150, 'method' => 'Arsenazo III',
                'params' => [['code' => 'CA', 'name' => 'Calcium', 'unit' => 'mg/dL', 'dp' => 1, 'required' => 1, 'ranges' => [['g' => 'any', 'min' => 8.6, 'max' => 10.3, 'cmin' => 6.0, 'cmax' => 13.0]]]]],
            ['code' => 'ELEC', 'name' => 'Serum Electrolytes', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'tat' => 'Same day', 'tat_hours' => 6, 'price' => 400, 'method' => 'ISE Direct',
                'params' => [
                    ['code' => 'NA', 'name' => 'Sodium (Na+)', 'unit' => 'mmol/L', 'dp' => 0, 'ranges' => [['g' => 'any', 'min' => 136, 'max' => 145, 'cmin' => 120, 'cmax' => 160]]],
                    ['code' => 'K', 'name' => 'Potassium (K+)', 'unit' => 'mmol/L', 'dp' => 1, 'ranges' => [['g' => 'any', 'min' => 3.5, 'max' => 5.1, 'cmin' => 2.5, 'cmax' => 6.5]]],
                    ['code' => 'CL', 'name' => 'Chloride (Cl-)', 'unit' => 'mmol/L', 'dp' => 0, 'ranges' => [['g' => 'any', 'min' => 98, 'max' => 107]]],
                ]],
            ['code' => 'AMY', 'name' => 'Serum Amylase', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'tat' => 'Same day', 'tat_hours' => 6, 'price' => 400, 'method' => 'Enzymatic',
                'params' => [['code' => 'AMY', 'name' => 'Amylase', 'unit' => 'U/L', 'dp' => 0, 'required' => 1, 'ranges' => [['g' => 'any', 'min' => 28, 'max' => 100]]]]],
            ['code' => 'LIP', 'name' => 'Serum Lipase', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'tat' => 'Same day', 'tat_hours' => 6, 'price' => 500, 'method' => 'Enzymatic',
                'params' => [['code' => 'LIP', 'name' => 'Lipase', 'unit' => 'U/L', 'dp' => 0, 'required' => 1, 'ranges' => [['g' => 'any', 'min' => 13, 'max' => 60]]]]],
        ],
    ],
    // -----------------------------------------------------------------
    [
        'category' => 'Thyroid', 'department' => 'Immunoassay', 'template' => 'Standard',
        'tests' => [
            ['code' => 'TSH', 'name' => 'TSH (Ultrasensitive)', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'tat' => '1 day', 'tat_hours' => 24, 'price' => 300, 'method' => 'CLIA',
                'params' => [['code' => 'TSH', 'name' => 'TSH', 'unit' => 'µIU/mL', 'dp' => 2, 'required' => 1, 'ranges' => [['g' => 'any', 'min' => 0.27, 'max' => 4.2]]]]],
            ['code' => 'T3', 'name' => 'Total T3', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'tat' => '1 day', 'tat_hours' => 24, 'price' => 250, 'method' => 'CLIA',
                'params' => [['code' => 'T3', 'name' => 'Total T3', 'unit' => 'ng/mL', 'dp' => 2, 'required' => 1, 'ranges' => [['g' => 'any', 'min' => 0.8, 'max' => 2.0]]]]],
            ['code' => 'T4', 'name' => 'Total T4', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'tat' => '1 day', 'tat_hours' => 24, 'price' => 250, 'method' => 'CLIA',
                'params' => [['code' => 'T4', 'name' => 'Total T4', 'unit' => 'µg/dL', 'dp' => 2, 'required' => 1, 'ranges' => [['g' => 'any', 'min' => 5.1, 'max' => 14.1]]]]],
            ['code' => 'TFT', 'name' => 'Thyroid Profile (T3, T4, TSH)', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'tat' => '1 day', 'tat_hours' => 24, 'price' => 600, 'method' => 'CLIA',
                'params' => [
                    ['code' => 'T3', 'name' => 'Total T3', 'unit' => 'ng/mL', 'dp' => 2, 'ranges' => [['g' => 'any', 'min' => 0.8, 'max' => 2.0]]],
                    ['code' => 'T4', 'name' => 'Total T4', 'unit' => 'µg/dL', 'dp' => 2, 'ranges' => [['g' => 'any', 'min' => 5.1, 'max' => 14.1]]],
                    ['code' => 'TSH', 'name' => 'TSH', 'unit' => 'µIU/mL', 'dp' => 2, 'ranges' => [['g' => 'any', 'min' => 0.27, 'max' => 4.2]]],
                ]],
        ],
    ],
    // -----------------------------------------------------------------
    [
        'category' => 'Serology', 'department' => 'Serology / Immunology', 'template' => 'Standard',
        'tests' => [
            ['code' => 'CRP', 'name' => 'C-Reactive Protein (CRP)', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'tat' => 'Same day', 'tat_hours' => 6, 'price' => 400, 'method' => 'Immunoturbidimetry',
                'params' => [['code' => 'CRP', 'name' => 'CRP (Quantitative)', 'unit' => 'mg/L', 'dp' => 1, 'required' => 1, 'ranges' => [['g' => 'any', 'min' => 0, 'max' => 6, 'display' => '< 6.0']]]]],
            ['code' => 'ASO', 'name' => 'ASO Titre', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'tat' => 'Same day', 'tat_hours' => 6, 'price' => 400, 'method' => 'Latex agglutination / Turbidimetry',
                'params' => [['code' => 'ASO', 'name' => 'Anti Streptolysin O', 'unit' => 'IU/mL', 'dp' => 0, 'required' => 1, 'ranges' => [['g' => 'any', 'min' => 0, 'max' => 200, 'display' => '< 200']]]]],
            ['code' => 'RA', 'name' => 'RA Factor', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'tat' => 'Same day', 'tat_hours' => 6, 'price' => 400, 'method' => 'Turbidimetry',
                'params' => [['code' => 'RA', 'name' => 'Rheumatoid Factor', 'unit' => 'IU/mL', 'dp' => 1, 'required' => 1, 'ranges' => [['g' => 'any', 'min' => 0, 'max' => 14, 'display' => '< 14']]]]],
            ['code' => 'WIDAL', 'name' => 'Widal Test (Slide)', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'tat' => 'Same day', 'tat_hours' => 4, 'price' => 200, 'method' => 'Slide agglutination',
                'params' => [
                    ['code' => 'STO', 'name' => 'S. Typhi "O"', 'type' => 'select', 'options' => $widal, 'ranges' => [['g' => 'any', 'display' => '< 1:80']]],
                    ['code' => 'STH', 'name' => 'S. Typhi "H"', 'type' => 'select', 'options' => $widal, 'ranges' => [['g' => 'any', 'display' => '< 1:160']]],
                    ['code' => 'SPAH', 'name' => 'S. Paratyphi "AH"', 'type' => 'select', 'options' => $widal, 'ranges' => [['g' => 'any', 'display' => '< 1:160']]],
                    ['code' => 'SPBH', 'name' => 'S. Paratyphi "BH"', 'type' => 'select', 'options' => $widal, 'ranges' => [['g' => 'any', 'display' => '< 1:160']]],
                    ['code' => 'WIMP', 'name' => 'Impression', 'type' => 'text'],
                ]],
            ['code' => 'DNS1', 'name' => 'Dengue NS1 Antigen', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'tat' => '4 hrs', 'tat_hours' => 4, 'price' => 600, 'method' => 'Immunochromatography',
                'params' => [['code' => 'NS1', 'name' => 'Dengue NS1 Antigen', 'type' => 'posneg', 'options' => $reactive, 'required' => 1, 'bold' => 1, 'ranges' => [['g' => 'any', 'text' => 'Non-Reactive']]]]],
            ['code' => 'DIGM', 'name' => 'Dengue IgG / IgM Antibody', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'tat' => '4 hrs', 'tat_hours' => 4, 'price' => 700, 'method' => 'Immunochromatography',
                'params' => [
                    ['code' => 'DIGG', 'name' => 'Dengue IgG', 'type' => 'posneg', 'options' => $reactive, 'ranges' => [['g' => 'any', 'text' => 'Non-Reactive']]],
                    ['code' => 'DIGMM', 'name' => 'Dengue IgM', 'type' => 'posneg', 'options' => $reactive, 'ranges' => [['g' => 'any', 'text' => 'Non-Reactive']]],
                ]],
            ['code' => 'HBSAG', 'name' => 'HBsAg (Hepatitis B Surface Antigen)', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'tat' => 'Same day', 'tat_hours' => 4, 'price' => 300, 'method' => 'Immunochromatography',
                'params' => [['code' => 'HBSAG', 'name' => 'HBsAg', 'type' => 'posneg', 'options' => $reactive, 'required' => 1, 'bold' => 1, 'ranges' => [['g' => 'any', 'text' => 'Non-Reactive']]]]],
            ['code' => 'HIV', 'name' => 'HIV I & II Antibody', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'req' => 'Pre-test counselling and written consent required.', 'tat' => 'Same day', 'tat_hours' => 4, 'price' => 400, 'method' => 'Immunochromatography (Tri-dot)',
                'params' => [['code' => 'HIV', 'name' => 'HIV I & II Antibodies', 'type' => 'posneg', 'options' => $reactive, 'required' => 1, 'bold' => 1, 'ranges' => [['g' => 'any', 'text' => 'Non-Reactive']]]]],
            ['code' => 'HCV', 'name' => 'HCV Antibody', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'tat' => 'Same day', 'tat_hours' => 4, 'price' => 500, 'method' => 'Immunochromatography',
                'params' => [['code' => 'HCV', 'name' => 'Anti-HCV Antibody', 'type' => 'posneg', 'options' => $reactive, 'required' => 1, 'bold' => 1, 'ranges' => [['g' => 'any', 'text' => 'Non-Reactive']]]]],
        ],
    ],
    // -----------------------------------------------------------------
    [
        'category' => 'Clinical Pathology', 'department' => 'Clinical Pathology', 'template' => 'Standard',
        'tests' => [
            ['code' => 'URM', 'name' => 'Urine Routine & Microscopy', 'sample' => 'Urine', 'container' => 'Sterile urine container', 'req' => 'Early morning mid-stream urine, 20-30 ml', 'tat' => 'Same day', 'tat_hours' => 4, 'price' => 150, 'method' => 'Dipstick / Microscopy', 'new_page' => 1,
                'params' => [
                    ['code' => 'UCOL', 'name' => 'Colour', 'type' => 'select', 'section' => 'Physical Examination', 'options' => ['Pale Yellow', 'Yellow', 'Dark Yellow', 'Amber', 'Red', 'Brown', 'Colourless'], 'default' => 'Pale Yellow', 'ranges' => [['g' => 'any', 'text' => 'Pale Yellow']]],
                    ['code' => 'UAPP', 'name' => 'Appearance', 'type' => 'select', 'section' => 'Physical Examination', 'options' => ['Clear', 'Slightly Turbid', 'Turbid'], 'default' => 'Clear', 'ranges' => [['g' => 'any', 'text' => 'Clear']]],
                    ['code' => 'USG', 'name' => 'Specific Gravity', 'section' => 'Physical Examination', 'dp' => 3, 'ranges' => [['g' => 'any', 'min' => 1.005, 'max' => 1.030]]],
                    ['code' => 'UPH', 'name' => 'Reaction (pH)', 'section' => 'Physical Examination', 'dp' => 1, 'ranges' => [['g' => 'any', 'min' => 4.5, 'max' => 8.0]]],
                    ['code' => 'UPRO', 'name' => 'Protein / Albumin', 'type' => 'select', 'section' => 'Chemical Examination', 'options' => $urineGrade, 'default' => 'Nil', 'ranges' => [['g' => 'any', 'text' => 'Nil']]],
                    ['code' => 'UGLU', 'name' => 'Glucose / Sugar', 'type' => 'select', 'section' => 'Chemical Examination', 'options' => $urineGrade, 'default' => 'Nil', 'ranges' => [['g' => 'any', 'text' => 'Nil']]],
                    ['code' => 'UKET', 'name' => 'Ketone Bodies', 'type' => 'select', 'section' => 'Chemical Examination', 'options' => $presence, 'default' => 'Absent', 'ranges' => [['g' => 'any', 'text' => 'Absent']]],
                    ['code' => 'UBIL', 'name' => 'Bile Salts / Bilirubin', 'type' => 'select', 'section' => 'Chemical Examination', 'options' => $presence, 'default' => 'Absent', 'ranges' => [['g' => 'any', 'text' => 'Absent']]],
                    ['code' => 'UURO', 'name' => 'Urobilinogen', 'type' => 'select', 'section' => 'Chemical Examination', 'options' => ['Normal', 'Increased'], 'default' => 'Normal', 'ranges' => [['g' => 'any', 'text' => 'Normal']]],
                    ['code' => 'UBLD', 'name' => 'Blood', 'type' => 'select', 'section' => 'Chemical Examination', 'options' => $presence, 'default' => 'Absent', 'ranges' => [['g' => 'any', 'text' => 'Absent']]],
                    ['code' => 'UNIT', 'name' => 'Nitrite', 'type' => 'posneg', 'section' => 'Chemical Examination', 'options' => $posneg, 'default' => 'Negative', 'ranges' => [['g' => 'any', 'text' => 'Negative']]],
                    ['code' => 'UPUS', 'name' => 'Pus Cells', 'type' => 'text', 'unit' => '/hpf', 'section' => 'Microscopic Examination', 'default' => '0-2', 'ranges' => [['g' => 'any', 'display' => '0 - 5']]],
                    ['code' => 'URBC', 'name' => 'Red Blood Cells', 'type' => 'text', 'unit' => '/hpf', 'section' => 'Microscopic Examination', 'default' => 'Nil', 'ranges' => [['g' => 'any', 'display' => '0 - 2']]],
                    ['code' => 'UEPI', 'name' => 'Epithelial Cells', 'type' => 'text', 'unit' => '/hpf', 'section' => 'Microscopic Examination', 'default' => '1-2', 'ranges' => [['g' => 'any', 'display' => 'Few']]],
                    ['code' => 'UCAST', 'name' => 'Casts', 'type' => 'select', 'section' => 'Microscopic Examination', 'options' => ['Absent', 'Hyaline', 'Granular', 'RBC casts', 'WBC casts'], 'default' => 'Absent', 'ranges' => [['g' => 'any', 'text' => 'Absent']]],
                    ['code' => 'UCRY', 'name' => 'Crystals', 'type' => 'select', 'section' => 'Microscopic Examination', 'options' => ['Absent', 'Calcium oxalate', 'Uric acid', 'Triple phosphate', 'Amorphous'], 'default' => 'Absent', 'ranges' => [['g' => 'any', 'text' => 'Absent']]],
                    ['code' => 'UBAC', 'name' => 'Bacteria', 'type' => 'select', 'section' => 'Microscopic Examination', 'options' => $presence, 'default' => 'Absent', 'ranges' => [['g' => 'any', 'text' => 'Absent']]],
                    ['code' => 'UOTH', 'name' => 'Others', 'type' => 'text', 'section' => 'Microscopic Examination'],
                ]],
            ['code' => 'SRM', 'name' => 'Stool Routine & Microscopy', 'sample' => 'Stool', 'container' => 'Sterile stool container', 'req' => 'Fresh sample, avoid urine contamination', 'tat' => 'Same day', 'tat_hours' => 6, 'price' => 150, 'method' => 'Microscopy',
                'params' => [
                    ['code' => 'SCOL', 'name' => 'Colour', 'type' => 'select', 'section' => 'Physical Examination', 'options' => ['Brown', 'Yellow', 'Green', 'Black', 'Clay', 'Red'], 'default' => 'Brown'],
                    ['code' => 'SCON', 'name' => 'Consistency', 'type' => 'select', 'section' => 'Physical Examination', 'options' => ['Formed', 'Semi-formed', 'Loose', 'Watery'], 'default' => 'Formed'],
                    ['code' => 'SMUC', 'name' => 'Mucus', 'type' => 'select', 'section' => 'Physical Examination', 'options' => $presence, 'default' => 'Absent', 'ranges' => [['g' => 'any', 'text' => 'Absent']]],
                    ['code' => 'SBLD', 'name' => 'Visible Blood', 'type' => 'select', 'section' => 'Physical Examination', 'options' => $presence, 'default' => 'Absent', 'ranges' => [['g' => 'any', 'text' => 'Absent']]],
                    ['code' => 'SOCC', 'name' => 'Occult Blood', 'type' => 'posneg', 'section' => 'Chemical Examination', 'options' => $posneg, 'default' => 'Negative', 'ranges' => [['g' => 'any', 'text' => 'Negative']]],
                    ['code' => 'SPH', 'name' => 'Reaction (pH)', 'type' => 'select', 'section' => 'Chemical Examination', 'options' => ['Acidic', 'Neutral', 'Alkaline']],
                    ['code' => 'SPUS', 'name' => 'Pus Cells', 'type' => 'text', 'unit' => '/hpf', 'section' => 'Microscopic Examination', 'default' => 'Nil', 'ranges' => [['g' => 'any', 'display' => 'Nil']]],
                    ['code' => 'SRBC', 'name' => 'Red Blood Cells', 'type' => 'text', 'unit' => '/hpf', 'section' => 'Microscopic Examination', 'default' => 'Nil', 'ranges' => [['g' => 'any', 'display' => 'Nil']]],
                    ['code' => 'SOVA', 'name' => 'Ova', 'type' => 'select', 'section' => 'Microscopic Examination', 'options' => ['Not seen', 'Seen'], 'default' => 'Not seen', 'ranges' => [['g' => 'any', 'text' => 'Not seen']]],
                    ['code' => 'SCYS', 'name' => 'Cysts', 'type' => 'select', 'section' => 'Microscopic Examination', 'options' => ['Not seen', 'Seen'], 'default' => 'Not seen', 'ranges' => [['g' => 'any', 'text' => 'Not seen']]],
                    ['code' => 'STRO', 'name' => 'Trophozoites', 'type' => 'select', 'section' => 'Microscopic Examination', 'options' => ['Not seen', 'Seen'], 'default' => 'Not seen', 'ranges' => [['g' => 'any', 'text' => 'Not seen']]],
                    ['code' => 'SFAT', 'name' => 'Fat Globules', 'type' => 'select', 'section' => 'Microscopic Examination', 'options' => $presence, 'default' => 'Absent', 'ranges' => [['g' => 'any', 'text' => 'Absent']]],
                    ['code' => 'SOTH', 'name' => 'Others', 'type' => 'text', 'section' => 'Microscopic Examination'],
                ]],
            ['code' => 'UCS', 'name' => 'Urine Culture & Sensitivity', 'sample' => 'Urine', 'container' => 'Sterile urine container', 'req' => 'Clean-catch mid-stream urine before antibiotics', 'tat' => '48-72 hrs', 'tat_hours' => 72, 'price' => 700, 'method' => 'Culture on CLED / Blood agar; Kirby-Bauer', 'new_page' => 1,
                'params' => [
                    ['code' => 'GRAM', 'name' => 'Gram Stain', 'type' => 'textarea'],
                    ['code' => 'ORG', 'name' => 'Organism Isolated', 'type' => 'text', 'bold' => 1],
                    ['code' => 'CFU', 'name' => 'Colony Count', 'type' => 'text', 'unit' => 'CFU/mL'],
                    ['code' => 'SENS', 'name' => 'Antibiotic Sensitivity', 'type' => 'textarea'],
                    ['code' => 'CIMP', 'name' => 'Impression', 'type' => 'textarea', 'bold' => 1],
                ]],
            ['code' => 'SCS', 'name' => 'Stool Culture & Sensitivity', 'sample' => 'Stool', 'container' => 'Sterile stool container', 'tat' => '48-72 hrs', 'tat_hours' => 72, 'price' => 800, 'method' => 'Culture; Kirby-Bauer', 'new_page' => 1,
                'params' => [
                    ['code' => 'ORG', 'name' => 'Organism Isolated', 'type' => 'text', 'bold' => 1],
                    ['code' => 'SENS', 'name' => 'Antibiotic Sensitivity', 'type' => 'textarea'],
                    ['code' => 'CIMP', 'name' => 'Impression', 'type' => 'textarea', 'bold' => 1],
                ]],
        ],
    ],
    // -----------------------------------------------------------------
    [
        'category' => 'Other', 'department' => 'Special Investigations', 'template' => 'Standard',
        'tests' => [
            ['code' => 'VITD', 'name' => 'Vitamin D (25-OH)', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'tat' => '1-2 days', 'tat_hours' => 48, 'price' => 1200, 'method' => 'CLIA',
                'params' => [['code' => 'VITD', 'name' => '25-OH Vitamin D', 'unit' => 'ng/mL', 'dp' => 1, 'required' => 1, 'ranges' => [['g' => 'any', 'min' => 30, 'max' => 100, 'display' => 'Deficient < 20; Insufficient 20-29; Sufficient 30-100']]]]],
            ['code' => 'B12', 'name' => 'Vitamin B12', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'tat' => '1-2 days', 'tat_hours' => 48, 'price' => 900, 'method' => 'CLIA',
                'params' => [['code' => 'B12', 'name' => 'Vitamin B12 (Cyanocobalamin)', 'unit' => 'pg/mL', 'dp' => 0, 'required' => 1, 'ranges' => [['g' => 'any', 'min' => 211, 'max' => 911]]]]],
            ['code' => 'IRON', 'name' => 'Iron Profile', 'sample' => 'Serum', 'container' => 'Plain / SST (Red/Yellow top)', 'req' => 'Morning fasting sample preferred', 'tat' => '1 day', 'tat_hours' => 24, 'price' => 900, 'method' => 'Ferrozine / CLIA',
                'params' => [
                    ['code' => 'FE', 'name' => 'Serum Iron', 'unit' => 'µg/dL', 'dp' => 0, 'ranges' => [['g' => 'male', 'min' => 65, 'max' => 175], ['g' => 'female', 'min' => 50, 'max' => 170], ['g' => 'any', 'min' => 50, 'max' => 175]]],
                    ['code' => 'TIBC', 'name' => 'Total Iron Binding Capacity (TIBC)', 'unit' => 'µg/dL', 'dp' => 0, 'ranges' => [['g' => 'any', 'min' => 250, 'max' => 450]]],
                    ['code' => 'TSAT', 'name' => 'Transferrin Saturation', 'type' => 'calculated', 'formula' => '{FE} / {TIBC} * 100', 'unit' => '%', 'dp' => 1, 'ranges' => [['g' => 'any', 'min' => 20, 'max' => 50]]],
                    ['code' => 'FERR', 'name' => 'Serum Ferritin', 'unit' => 'ng/mL', 'dp' => 1, 'ranges' => [['g' => 'male', 'min' => 30, 'max' => 400], ['g' => 'female', 'min' => 13, 'max' => 150], ['g' => 'any', 'min' => 13, 'max' => 400]]],
                ]],
            ['code' => 'PTINR', 'name' => 'Prothrombin Time (PT / INR)', 'sample' => 'Citrated Plasma', 'container' => 'Sodium Citrate 3.2% (Light blue top)', 'req' => 'Exact 9:1 blood to citrate ratio', 'tat' => '4 hrs', 'tat_hours' => 4, 'price' => 350, 'method' => 'Clotting (Coagulometer)',
                'params' => [
                    ['code' => 'PTT', 'name' => 'Prothrombin Time (Test)', 'unit' => 'seconds', 'dp' => 1, 'ranges' => [['g' => 'any', 'min' => 11.0, 'max' => 13.5]]],
                    ['code' => 'PTC', 'name' => 'Prothrombin Time (Control)', 'unit' => 'seconds', 'dp' => 1],
                    ['code' => 'INR', 'name' => 'INR', 'unit' => '', 'dp' => 2, 'bold' => 1, 'ranges' => [['g' => 'any', 'min' => 0.8, 'max' => 1.2, 'cmax' => 5.0]]],
                ]],
            ['code' => 'APTT', 'name' => 'APTT', 'sample' => 'Citrated Plasma', 'container' => 'Sodium Citrate 3.2% (Light blue top)', 'tat' => '4 hrs', 'tat_hours' => 4, 'price' => 450, 'method' => 'Clotting (Coagulometer)',
                'params' => [
                    ['code' => 'APTTT', 'name' => 'APTT (Test)', 'unit' => 'seconds', 'dp' => 1, 'ranges' => [['g' => 'any', 'min' => 25, 'max' => 35]]],
                    ['code' => 'APTTC', 'name' => 'APTT (Control)', 'unit' => 'seconds', 'dp' => 1],
                ]],
            ['code' => 'HPE', 'name' => 'Histopathology (Biopsy)', 'sample' => 'Tissue', 'container' => '10% Formalin container', 'req' => 'Tissue fixed in 10% formalin (10x volume)', 'tat' => '5-7 days', 'tat_hours' => 168, 'price' => 1500, 'method' => 'H&E stain', 'new_page' => 1,
                'params' => [
                    ['code' => 'SPEC', 'name' => 'Specimen', 'type' => 'text', 'bold' => 1],
                    ['code' => 'CLIN', 'name' => 'Clinical Details', 'type' => 'textarea'],
                    ['code' => 'GROSS', 'name' => 'Gross Examination', 'type' => 'textarea'],
                    ['code' => 'MICRO', 'name' => 'Microscopic Examination', 'type' => 'textarea'],
                    ['code' => 'DIAG', 'name' => 'Impression / Diagnosis', 'type' => 'textarea', 'bold' => 1, 'required' => 1],
                ]],
            ['code' => 'FNAC', 'name' => 'FNAC (Fine Needle Aspiration Cytology)', 'sample' => 'Aspirate', 'container' => 'Slides (air-dried & fixed)', 'tat' => '2-3 days', 'tat_hours' => 72, 'price' => 1200, 'method' => 'MGG / PAP stain', 'new_page' => 1,
                'params' => [
                    ['code' => 'SITE', 'name' => 'Site of Aspiration', 'type' => 'text', 'bold' => 1],
                    ['code' => 'CLIN', 'name' => 'Clinical Details', 'type' => 'textarea'],
                    ['code' => 'ASP', 'name' => 'Aspirate / Gross', 'type' => 'textarea'],
                    ['code' => 'MICRO', 'name' => 'Microscopy', 'type' => 'textarea'],
                    ['code' => 'DIAG', 'name' => 'Impression / Diagnosis', 'type' => 'textarea', 'bold' => 1, 'required' => 1],
                ]],
        ],
    ],
];
