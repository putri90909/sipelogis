<?php
require __DIR__ . '/../includes/screening_instruments.php';

function expectSame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . ': expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

$instruments = screening_instruments();
expectSame(25, count($instruments['sdq']['questions']), 'SDQ item count');
expectSame(21, count($instruments['dass21']['questions']), 'DASS-21 item count');
expectSame('sdq', screening_instrument_for_age(11), 'age 11 routing');
expectSame('sdq', screening_instrument_for_age(17), 'age 17 routing');
expectSame('dass21', screening_instrument_for_age(18), 'age 18 routing');
expectSame(null, screening_instrument_for_age(10), 'underage routing');

$sdqScores = calculate_screening_scores('sdq', array_fill(1, 25, 1));
expectSame(5, $sdqScores['Gejala Emosional']['raw'], 'SDQ emotional raw score');
expectSame(20, $sdqScores['Total Difficulties']['raw'], 'SDQ raw total difficulties');
expectSame('Abnormal', $sdqScores['Total Difficulties']['level'], 'SDQ total difficulties category');
expectSame('Normal', sdq_total_difficulties_level(15), 'SDQ normal upper boundary');
expectSame('Borderline', sdq_total_difficulties_level(16), 'SDQ borderline lower boundary');
expectSame('Borderline', sdq_total_difficulties_level(19), 'SDQ borderline upper boundary');
expectSame('Abnormal', sdq_total_difficulties_level(20), 'SDQ abnormal lower boundary');
expectSame('Abnormal', sdq_total_difficulties_level(40), 'SDQ maximum category');
$maxSdqScores = calculate_screening_scores('sdq', array_fill(1, 25, 2));
expectSame(30, $maxSdqScores['Total Difficulties']['raw'], 'SDQ reverse-scored total difficulties');
expectSame(10, $maxSdqScores['Prososial']['raw'], 'SDQ prosocial score');

$dassScores = calculate_screening_scores('dass21', array_fill(1, 21, 1));
expectSame(14, $dassScores['Depresi']['score'], 'DASS depression doubled score');
expectSame('Sedang', $dassScores['Depresi']['level'], 'DASS depression severity');
expectSame('Normal', $dassScores['Stres']['level'], 'DASS stress upper normal boundary');
expectSame('yellow', screening_result_indicator('dass21', $dassScores, 0, 21), 'DASS indicator uses highest domain severity');
expectSame('neutral', screening_result_indicator('dass21', [], 0, 21), 'missing DASS score does not imply a green result');
expectSame('neutral', screening_result_indicator('sdq', $sdqScores, 20, 25), 'SDQ indicator remains neutral');
expectSame('green', screening_result_indicator('legacy', [], 15, 20), 'legacy indicator preserves the original low threshold');

echo "Screening instrument tests passed.\n";
