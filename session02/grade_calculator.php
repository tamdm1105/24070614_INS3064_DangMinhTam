<?php
/*
 * Name:       Dang Minh Tam
 * Student ID: 24070614
 * Assignment: Homework 2 - Programming with PHP (Student Grade Calculator)
 * Date:       2026-12-06
 *
 * Computes average / highest / lowest / letter grade for every student, sorts by average (highest first)
 * and prints a colour-coded HTML table. Edge cases in the data: all 100s, all 0s, a single 0,
 * identical scores, and an average of exactly 90 (boundary => A).
 */
declare(strict_types=1);

// ---------- Data: indexed array of students, each an associative array ----------
$students = [
    ['name' => 'Nguyễn Văn An',  'scores' => [85, 92, 78, 90]],
    ['name' => 'Trần Thị Bình',  'scores' => [100, 100, 100, 100]],   // perfect score on every test
    ['name' => 'Lê Hoàng Cường', 'scores' => [75, 75, 75, 75]],       // identical scores
    ['name' => 'Phạm Minh Đức',  'scores' => [0, 45, 60, 52]],        // one score of 0
    ['name' => 'Hoàng Thu Hà',   'scores' => [90, 88, 92, 90]],       // average exactly 90.0 -> A
    ['name' => 'Vũ Quốc Huy',    'scores' => [62, 58, 65, 59]],
    ['name' => 'Đỗ Lan Anh',     'scores' => [0, 0, 0, 0]],           // all zeros
];

// ---------- Functions ----------

/** Average of the scores, rounded to 1 decimal place (0.0 for an empty list, so we never divide by zero). */
function calculateAverage(array $scores): float
{
    if (count($scores) === 0) {
        return 0.0;
    }
    $sum = 0;
    foreach ($scores as $score) {
        $sum += $score;
    }
    return round($sum / count($scores), 1);
}

/** Highest score, found with a for loop (0 for an empty list). */
function findHighest(array $scores): int|float
{
    if (count($scores) === 0) {
        return 0;
    }
    $highest = $scores[0];
    for ($i = 1; $i < count($scores); $i++) {
        if ($scores[$i] > $highest) {
            $highest = $scores[$i];
        }
    }
    return $highest;
}

/** Lowest score, found with a for loop (0 for an empty list). */
function findLowest(array $scores): int|float
{
    if (count($scores) === 0) {
        return 0;
    }
    $lowest = $scores[0];
    for ($i = 1; $i < count($scores); $i++) {
        if ($scores[$i] < $lowest) {
            $lowest = $scores[$i];
        }
    }
    return $lowest;
}

/** Letter grade from the (rounded) average: A 90-100, B 80-89, C 70-79, D 60-69, F below 60. */
function assignGrade(float $average): string
{
    if ($average >= 90) {
        return 'A';
    } elseif ($average >= 80) {
        return 'B';
    } elseif ($average >= 70) {
        return 'C';
    } elseif ($average >= 60) {
        return 'D';
    } else {
        return 'F';
    }
}

/** CSS class that colours the grade cell. */
function gradeClass(string $grade): string
{
    return match ($grade) {
        'A' => 'grade-a',
        'B' => 'grade-b',
        'C' => 'grade-c',
        'D' => 'grade-d',
        default => 'grade-f',
    };
}

// ---------- Processing: one result row per student ----------
$results = [];
foreach ($students as $student) {
    $average = calculateAverage($student['scores']);
    $results[] = [
        'name'    => $student['name'],
        'scores'  => $student['scores'],
        'average' => $average,
        'highest' => findHighest($student['scores']),
        'lowest'  => findLowest($student['scores']),
        'grade'   => assignGrade($average),
    ];
}

// Sort by average, highest first (ties: alphabetical by name).
usort($results, static function (array $a, array $b): int {
    return [$b['average'], $a['name']] <=> [$a['average'], $b['name']];
});

// Class statistics shown under the table.
$classAverage = calculateAverage(array_column($results, 'average'));
$gradeCounts  = array_count_values(array_column($results, 'grade'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Student Grade Calculator · Homework 2</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: "Segoe UI", system-ui, Arial, sans-serif; background: #f1f5f9; color: #1e293b; }
        .container { max-width: 980px; margin: 0 auto; padding: 32px 16px; }
        h1 { margin: 0 0 4px; color: #0f766e; }
        .subtitle { margin: 0 0 20px; color: #64748b; }
        .table-wrap { overflow-x: auto; background: #fff; border-radius: 12px; box-shadow: 0 6px 18px rgba(15, 23, 42, .08); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 14px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        th { background: #0f766e; color: #fff; font-weight: 600; }
        td.num, th.num { text-align: center; }
        tbody tr:nth-child(even) { background: #f8fafc; }
        tbody tr:hover { background: #ecfdf5; }
        .scores { font-family: ui-monospace, Consolas, monospace; color: #475569; }
        .grade { display: inline-block; min-width: 34px; padding: 4px 10px; border-radius: 99px; font-weight: 700; text-align: center; }
        .grade-a { background: #dcfce7; color: #166534; }
        .grade-b { background: #dbeafe; color: #1e40af; }
        .grade-c { background: #fef9c3; color: #854d0e; }
        .grade-d { background: #ffedd5; color: #9a3412; }
        .grade-f { background: #fee2e2; color: #991b1b; }
        .summary { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 18px; }
        .summary div { background: #fff; border-radius: 10px; padding: 10px 16px; box-shadow: 0 2px 8px rgba(15, 23, 42, .06); }
        .scale { margin-top: 18px; color: #64748b; font-size: .92rem; }
    </style>
</head>
<body>
<div class="container">
    <h1>📊 Student Grade Calculator</h1>
    <p class="subtitle">Dang Minh Tam · 24070614 · INS3064 Homework 2 — sorted by average (highest first)</p>

    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th class="num">Rank</th><th>Name</th><th>Scores</th>
                <th class="num">Average</th><th class="num">Highest</th><th class="num">Lowest</th><th class="num">Grade</th>
            </tr>
            </thead>
            <tbody>
            <?php for ($rank = 1; $rank <= count($results); $rank++): ?>
                <?php $row = $results[$rank - 1]; ?>
                <tr>
                    <td class="num"><?= $rank ?></td>
                    <td><?= htmlspecialchars($row['name']) ?></td>
                    <td class="scores"><?= implode(', ', $row['scores']) ?></td>
                    <td class="num"><?= number_format($row['average'], 1) ?></td>
                    <td class="num"><?= $row['highest'] ?></td>
                    <td class="num"><?= $row['lowest'] ?></td>
                    <td class="num"><span class="grade <?= gradeClass($row['grade']) ?>"><?= $row['grade'] ?></span></td>
                </tr>
            <?php endfor; ?>
            </tbody>
        </table>
    </div>

    <div class="summary">
        <div>Students: <strong><?= count($results) ?></strong></div>
        <div>Class average: <strong><?= number_format($classAverage, 1) ?></strong></div>
        <?php foreach (['A', 'B', 'C', 'D', 'F'] as $letter): ?>
            <div><span class="grade <?= gradeClass($letter) ?>"><?= $letter ?></span> × <?= $gradeCounts[$letter] ?? 0 ?></div>
        <?php endforeach; ?>
    </div>

    <p class="scale">Scale: A 90–100 · B 80–89 · C 70–79 · D 60–69 · F below 60 (based on the average rounded to 1 decimal).</p>
</div>
</body>
</html>
