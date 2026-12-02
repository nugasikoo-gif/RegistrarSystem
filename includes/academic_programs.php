<?php
/**
 * Academic Programs Definition Helper
 * CTU Daanbantayan Campus Official Offerings
 */
if (!function_exists('getCtuAcademicPrograms')) {
    function getCtuAcademicPrograms() {
        return [
            'Undergraduate' => [
                'Bachelor of Elementary Education (BEEd)' => ['code'=>'BEEd','department'=>'College of Education','degree_level'=>'Undergraduate','year_levels'=>['1st Year','2nd Year','3rd Year','4th Year','Graduated / Alumni']],
                'Bachelor of Secondary Education (BSEd – Mathematics)' => ['code'=>'BSEd - Math','department'=>'College of Education','degree_level'=>'Undergraduate','year_levels'=>['1st Year','2nd Year','3rd Year','4th Year','Graduated / Alumni']],
                'Bachelor in Technology and Livelihood Education (BTLEd – Home Economics)' => ['code'=>'BTLEd - HE','department'=>'College of Education','degree_level'=>'Undergraduate','year_levels'=>['1st Year','2nd Year','3rd Year','4th Year','Graduated / Alumni']],
                'Bachelor of Science in Fisheries (BSFi)' => ['code'=>'BSFi','department'=>'College of Technology & Engineering','degree_level'=>'Undergraduate','year_levels'=>['1st Year','2nd Year','3rd Year','4th Year','Graduated / Alumni']],
                'Bachelor of Science in Hospitality Management (BSHM)' => ['code'=>'BSHM','department'=>'College of Technology & Engineering','degree_level'=>'Undergraduate','year_levels'=>['1st Year','2nd Year','3rd Year','4th Year','Graduated / Alumni']],
                'Bachelor of Industrial Technology (BIT)' => ['code'=>'BIT','department'=>'College of Technology & Engineering','degree_level'=>'Undergraduate','year_levels'=>['1st Year','2nd Year','3rd Year','4th Year','Graduated / Alumni']],
                'Bachelor of Science in Industrial Engineering (BSIE)' => ['code'=>'BSIE','department'=>'College of Technology & Engineering','degree_level'=>'Undergraduate','year_levels'=>['1st Year','2nd Year','3rd Year','4th Year','Graduated / Alumni']],
                'Bachelor of Science in Information Technology (BSIT)' => ['code'=>'BSIT','department'=>'College of Technology & Engineering','degree_level'=>'Undergraduate','year_levels'=>['1st Year','2nd Year','3rd Year','4th Year','Graduated / Alumni']]
            ],
            "Master's" => [
                'Master of Arts in Education (MAEd)' => ['code'=>'MAEd','department'=>'Graduate School','degree_level'=>"Master's",'year_levels'=>["1st Year Master's","2nd Year Master's",'Comprehensive Exam / Thesis','Graduated / Alumni']],
                'Master of Arts in Vocational Education (MAVEd)' => ['code'=>'MAVEd','department'=>'Graduate School','degree_level'=>"Master's",'year_levels'=>["1st Year Master's","2nd Year Master's",'Comprehensive Exam / Thesis','Graduated / Alumni']],
                'Master of Science in Industrial Technology (MSIT)' => ['code'=>'MSIT','department'=>'Graduate School','degree_level'=>"Master's",'year_levels'=>["1st Year Master's","2nd Year Master's",'Comprehensive Exam / Thesis','Graduated / Alumni']],
                'Master of Arts in Public Administration (MPA)' => ['code'=>'MPA','department'=>'Graduate School','degree_level'=>"Master's",'year_levels'=>["1st Year Master's","2nd Year Master's",'Comprehensive Exam / Thesis','Graduated / Alumni']]
            ],
            'Doctoral' => [
                'Doctor in Development Education (Dev.Ed.D.)' => ['code'=>'Dev.Ed.D.','department'=>'Graduate School','degree_level'=>'Doctoral','year_levels'=>['1st Year Doctoral','2nd Year Doctoral','Dissertation Candidate','Graduated / Alumni']],
                'Doctor of Philosophy in Technology Management (Ph.D. TM)' => ['code'=>'Ph.D. TM','department'=>'Graduate School','degree_level'=>'Doctoral','year_levels'=>['1st Year Doctoral','2nd Year Doctoral','Dissertation Candidate','Graduated / Alumni']]
            ]
        ];
    }
}
if (!function_exists('getDepartmentForProgram')) {
    function getDepartmentForProgram($program_name) {
        $programs = getCtuAcademicPrograms();
        foreach ($programs as $level => $list) {
            if (isset($list[$program_name])) {
                return $list[$program_name]['department'];
            }
        }
        return 'Academic Department';
    }
}
if (!function_exists('isValidAcademicCombination')) {
    function isValidAcademicCombination($degree_level, $program, $year_level) {
        $programs = getCtuAcademicPrograms();
        if (!isset($programs[$degree_level][$program])) return false;
        return in_array($year_level, $programs[$degree_level][$program]['year_levels'], true);
    }
}
if (!function_exists('getAllSystemPrograms')) {
    function getAllSystemPrograms($conn) {
        $all = [];
        foreach (getCtuAcademicPrograms() as $level => $prog_map) {
            foreach (array_keys($prog_map) as $prog_name) {
                $all[$prog_name] = $prog_name;
            }
        }
        $res = $conn->query("SELECT DISTINCT program FROM users WHERE program IS NOT NULL AND program != '' ORDER BY program ASC");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $all[$row['program']] = $row['program'];
            }
        }
        ksort($all);
        return array_values($all);
    }
}
if (!function_exists('getAllSystemDepartments')) {
    function getAllSystemDepartments($conn) {
        $all = [];
        foreach (getCtuAcademicPrograms() as $level => $prog_map) {
            foreach ($prog_map as $info) {
                if (!empty($info['department'])) {
                    $all[$info['department']] = $info['department'];
                }
            }
        }
        $res = $conn->query("SELECT DISTINCT department FROM users WHERE department IS NOT NULL AND department != '' ORDER BY department ASC");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $all[$row['department']] = $row['department'];
            }
        }
        ksort($all);
        return array_values($all);
    }
}
