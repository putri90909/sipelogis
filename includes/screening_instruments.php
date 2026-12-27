<?php

function screening_instruments(): array
{
    return [
        'sdq' => [
            'title' => 'SDQ Self-Report',
            'age_label' => '11–17 tahun',
            'period' => '6 bulan terakhir',
            'choice_labels' => [
                0 => 'Tidak Benar',
                1 => 'Agak Benar',
                2 => 'Benar',
            ],
            'domains' => [
                'Gejala Emosional' => [3, 8, 13, 16, 24],
                'Masalah Perilaku' => [5, 7, 12, 18, 22],
                'Hiperaktivitas' => [2, 10, 15, 21, 25],
                'Masalah Teman Sebaya' => [6, 11, 14, 19, 23],
                'Prososial' => [1, 4, 9, 17, 20],
            ],
            'questions' => [
                'Saya berusaha bersikap baik kepada orang lain.',
                'Saya sering gelisah atau tidak bisa diam.',
                'Saya sering mengeluh sakit kepala, sakit perut, atau mual.',
                'Saya berbagi dengan orang lain (makanan, permainan, dll).',
                'Saya sering marah dan kehilangan kendali.',
                'Saya lebih suka menyendiri daripada bersama teman sebaya.',
                'Saya biasanya melakukan apa yang diperintahkan.',
                'Saya sering khawatir atau cemas.',
                'Saya membantu jika ada yang terluka atau sedih.',
                'Saya sulit untuk duduk diam dalam waktu lama.',
                'Saya memiliki setidaknya satu teman baik.',
                'Saya sering berkelahi dengan anak lain.',
                'Saya sering merasa tidak bahagia atau sedih.',
                'Orang lain seusia saya umumnya menyukai saya.',
                'Saya mudah terdistraksi dan sulit berkonsentrasi.',
                'Saya merasa gugup dalam situasi baru.',
                'Saya bersikap baik kepada anak yang lebih muda.',
                'Saya sering dituduh berbohong atau curang.',
                'Saya sering diganggu atau dirundung.',
                'Saya sering membantu orang tua, guru, atau teman.',
                'Saya berpikir sebelum bertindak.',
                'Saya mengambil barang yang bukan milik saya.',
                'Saya lebih mudah berteman dengan orang dewasa daripada teman sebaya.',
                'Saya takut terhadap banyak hal.',
                'Saya menyelesaikan tugas yang saya mulai.',
            ],
        ],
        'dass21' => [
            'title' => 'DASS-21',
            'age_label' => '18 tahun ke atas',
            'period' => '1 minggu terakhir',
            'choice_labels' => [
                0 => 'Tidak sesuai sama sekali / tidak pernah',
                1 => 'Sesuai sampai tingkat tertentu / kadang-kadang',
                2 => 'Sesuai sampai batas yang cukup besar / cukup sering',
                3 => 'Sangat sesuai / sering sekali',
            ],
            'domains' => [
                'Depresi' => [3, 5, 10, 13, 16, 17, 21],
                'Kecemasan' => [2, 4, 7, 9, 15, 19, 20],
                'Stres' => [1, 6, 8, 11, 12, 14, 18],
            ],
            'questions' => [
                'Saya merasa sulit untuk menenangkan diri',
                'Saya menyadari mulut saya terasa kering',
                'Saya sama sekali tidak dapat merasakan perasaan positif',
                'Saya mengalami kesulitan bernapas (misalnya napas terlalu cepat, terengah-engah walaupun tidak melakukan aktivitas fisik)',
                'Saya merasa sulit untuk berinisiatif melakukan sesuatu',
                'Saya cenderung bereaksi berlebihan terhadap suatu situasi',
                'Saya mengalami gemetar (misalnya pada tangan)',
                'Saya merasa banyak menghabiskan energi karena cemas',
                'Saya khawatir akan situasi di mana saya mungkin panik dan mempermalukan diri sendiri',
                'Saya merasa tidak ada hal yang dapat saya harapkan di masa depan',
                'Saya merasa gelisah',
                'Saya merasa sulit untuk bersantai',
                'Saya merasa sedih dan murung',
                'Saya tidak dapat menoleransi hal apa pun yang menghalangi saya menyelesaikan pekerjaan yang sedang saya lakukan',
                'Saya merasa hampir panik',
                'Saya tidak dapat merasa antusias terhadap hal apa pun',
                'Saya merasa diri saya tidak berharga sebagai seorang manusia',
                'Saya merasa mudah tersinggung',
                'Saya menyadari kerja jantung saya walaupun tidak melakukan aktivitas fisik (misalnya detak jantung terasa meningkat atau melemah)',
                'Saya merasa takut tanpa alasan yang jelas',
                'Saya merasa hidup ini tidak berarti',
            ],
        ],
    ];
}

function screening_instrument_for_age(int $age): ?string
{
    if ($age >= 11 && $age <= 17) {
        return 'sdq';
    }
    if ($age >= 18) {
        return 'dass21';
    }
    return null;
}

function calculate_screening_scores(string $instrument, array $answers): array
{
    $instruments = screening_instruments();
    if (!isset($instruments[$instrument])) {
        throw new InvalidArgumentException('Instrumen screening tidak dikenal.');
    }

    $definition = $instruments[$instrument];
    $scoredAnswers = $answers;
    if ($instrument === 'sdq') {
        foreach ([7, 11, 14, 21, 25] as $reverseScoredQuestion) {
            $scoredAnswers[$reverseScoredQuestion] = 2 - $answers[$reverseScoredQuestion];
        }
    }

    $scores = [];
    foreach ($definition['domains'] as $domain => $questionNumbers) {
        $rawScore = 0;
        foreach ($questionNumbers as $questionNumber) {
            $rawScore += $scoredAnswers[$questionNumber];
        }

        if ($instrument === 'dass21') {
            $finalScore = $rawScore * 2;
            $scores[$domain] = [
                'raw' => $rawScore,
                'score' => $finalScore,
                'level' => dass21_severity($domain, $finalScore),
            ];
        } else {
            $scores[$domain] = ['raw' => $rawScore];
        }
    }

    if ($instrument === 'sdq') {
        $scores['Total Difficulties'] = [
            'raw' => array_sum(array_map(
                static fn(string $domain): int => $scores[$domain]['raw'],
                ['Gejala Emosional', 'Masalah Perilaku', 'Hiperaktivitas', 'Masalah Teman Sebaya']
            )),
        ];
        $scores['Total Difficulties']['level'] = sdq_total_difficulties_level(
            $scores['Total Difficulties']['raw']
        );
    }

    return $scores;
}

function sdq_total_difficulties_level(int $score): string
{
    if ($score < 0 || $score > 40) {
        throw new InvalidArgumentException('Skor Total Difficulties SDQ harus berada pada rentang 0–40.');
    }
    if ($score <= 15) {
        return 'Normal';
    }
    if ($score <= 19) {
        return 'Borderline';
    }
    return 'Abnormal';
}

function dass21_severity(string $domain, int $score): string
{
    $cutoffs = [
        'Depresi' => [9, 13, 20, 27],
        'Kecemasan' => [7, 9, 14, 19],
        'Stres' => [14, 18, 25, 33],
    ];
    if (!isset($cutoffs[$domain])) {
        throw new InvalidArgumentException('Subskala DASS-21 tidak dikenal.');
    }

    [$normal, $mild, $moderate, $severe] = $cutoffs[$domain];
    if ($score <= $normal) {
        return 'Normal';
    }
    if ($score <= $mild) {
        return 'Ringan';
    }
    if ($score <= $moderate) {
        return 'Sedang';
    }
    if ($score <= $severe) {
        return 'Berat';
    }
    return 'Sangat berat';
}

function screening_result_indicator(string $instrument, array $scores, int $totalScore, int $answerCount): string
{
    if ($instrument === 'sdq') {
        return 'neutral';
    }

    if ($instrument === 'dass21') {
        $severityRanks = [
            'Normal' => 0,
            'Ringan' => 1,
            'Sedang' => 2,
            'Berat' => 3,
            'Sangat berat' => 4,
        ];
        if (!$scores) {
            return 'neutral';
        }
        $highestSeverity = 0;
        foreach ($scores as $score) {
            if (!isset($severityRanks[$score['level'] ?? ''])) {
                return 'neutral';
            }
            $highestSeverity = max($highestSeverity, $severityRanks[$score['level']]);
        }
        return $highestSeverity === 0 ? 'green' : ($highestSeverity <= 2 ? 'yellow' : 'red');
    }

    if ($instrument === 'legacy') {
        $ratio = $totalScore / max(1, $answerCount * 3);
        return $ratio <= 0.25 ? 'green' : ($ratio <= 0.5833 ? 'yellow' : 'red');
    }

    throw new InvalidArgumentException('Instrumen screening tidak dikenal.');
}
