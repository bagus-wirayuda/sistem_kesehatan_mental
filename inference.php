<?php
function knowledge(): array {
    return [
        'questions'=>rows('SELECT code,statement,category FROM symptoms ORDER BY code'),
        'options'=>rows('SELECT weight,label FROM frequencies ORDER BY weight'),
        'rules'=>rows('SELECT category,c.label,tier,minimum,l.label,advice FROM thresholds t
            JOIN categories c ON c.code=t.category JOIN levels l ON l.id=t.tier ORDER BY category,tier')
    ];
}

function infer(array $kb, array $answers): array {
    if (count($answers)!==21 || count($kb['questions'])!==21 || !array_is_list($answers)) {
        throw new InvalidArgumentException('Lengkapi 21 jawaban.');
    }
    $facts = [];
    foreach ($kb['questions'] as $i=>[$code,$text,$group]) {
        $weight = $answers[$i];
        if (!in_array($weight,array_column($kb['options'],0),true)) {
            throw new InvalidArgumentException('Pilihan frekuensi tidak valid.');
        }
        $facts[$group][$code] = $weight;
    }
    $results = [];
    // Ambang berurutan. Tingkat terakhir yang terpenuhi menjadi kesimpulan.
    foreach ($kb['rules'] as [$group,$name,$tier,$minimum,$level,$advice]) {
        $weights = $facts[$group];
        $score = 2 * array_sum($weights);
        if ($score >= $minimum) {
            $matched = array_keys(array_filter($weights));
            $results[$group] = compact('group','name','weights','matched','score','level','advice');
        }
    }
    return array_values($results);
}
