<?php
function knowledge(): array {
    $kb = [
        'questions'=>rows('SELECT code,statement,category FROM symptoms ORDER BY code'),
        'options'=>rows('SELECT weight,label FROM frequencies ORDER BY weight'),
        'rules'=>rows('SELECT category,c.label,tier,minimum,l.label,l.advice,g.tip FROM thresholds t JOIN guidance g USING(category,tier)
            JOIN categories c ON c.code=t.category JOIN levels l ON l.id=t.tier ORDER BY t.category,t.tier')
    ];
    $counts=array_count_values(array_column($kb['questions'],2));
    ksort($counts);
    if ($counts!==['P1'=>7,'P2'=>7,'P3'=>7] || array_column($kb['options'],0)!==[0,1,2,3] || count($kb['rules'])!==15) {
        throw new RuntimeException('Basis pengetahuan tidak lengkap.');
    }
    $last=[];
    foreach ($kb['rules'] as [$group,,$tier,$min,,,$tip]) {
        if (!isset($counts[$group]) || $tier!==count($last[$group]??[])+1 || $tier>5 ||
            ($tier===1 ? $min!==0 : $min<=$last[$group][$tier-1]) || $min>42 || trim($tip)==='') {
            throw new RuntimeException('Aturan tingkatan tidak valid.');
        }
        $last[$group][$tier]=$min;
    }
    return $kb;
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
    foreach ($kb['rules'] as $i=>[$group,$name,$tier,$minimum,$level,$advice,$tip]) {
        $weights = $facts[$group];
        $score = 2 * array_sum($weights);
        if ($score >= $minimum) {
            $matched = array_keys(array_filter($weights));
            $maximum=$tier===5 ? 42 : $kb['rules'][$i+1][3]-1;
            $results[$group] = compact('minimum','maximum','tip','group','name','weights','matched','score','level','advice');
        }
    }
    return array_values($results);
}
