<?php
// Basis pengetahuan: gejala, bobot, ambang, dan saran. Pakar dapat mengubah isinya,
// selama semua aturan di bawah tetap terpenuhi.
function knowledge(): array {
    $kb = [
        'questions'=>rows('SELECT code,statement,category FROM symptoms ORDER BY code'),
        'options'=>array_map(fn($o)=>[(int)$o[0],$o[1]],rows('SELECT weight,label FROM frequencies ORDER BY weight')),
        'rules'=>rows('SELECT category,c.label,tier,minimum,l.label,l.advice,g.tip FROM thresholds t JOIN guidance g USING(category,tier)
            JOIN categories c ON c.code=t.category JOIN levels l ON l.id=t.tier ORDER BY t.category,t.tier')
    ];
    $counts=array_count_values(array_column($kb['questions'],2));
    foreach (['P1','P2','P3'] as $group) {
        if (empty($counts[$group])) throw new RuntimeException('Setiap kelompok harus memiliki minimal satu gejala.');
    }
    $weights=array_column($kb['options'],0);
    if (count($weights)<2 || count(array_unique($weights))!==count($weights) || !in_array(0,$weights,true)
        || min($weights)<0 || max($weights)>9 || array_filter($kb['options'],fn($o)=>trim($o[1])==='')) {
        throw new RuntimeException('Bobot harus berisi minimal dua pilihan, termasuk 0, dengan nilai unik 0–9.');
    }
    // Skor maksimum tiap kelompok = 2 × jumlah gejala × bobot tertinggi. Pada data makalah: 2 × 7 × 3 = 42.
    $max=[];
    foreach ($counts as $group=>$n) $max[$group]=2*$n*max($weights);
    $kb['max']=$max;
    if (count($kb['rules'])!==15) throw new RuntimeException('Basis pengetahuan tidak lengkap.');
    $last=[];
    foreach ($kb['rules'] as [$group,,$tier,$min,,,$tip]) {
        if (!isset($max[$group]) || $tier!==count($last[$group]??[])+1 || $tier>5 ||
            ($tier===1 ? $min!==0 : $min<=$last[$group][$tier-1]) || trim($tip)==='') {
            throw new RuntimeException('Aturan tingkatan tidak valid.');
        }
        if ($min>$max[$group]) {
            throw new RuntimeException("Ambang $group sebesar $min melampaui skor maksimum kelompok ({$max[$group]}). Tambahkan gejala atau naikkan bobot dahulu, atau turunkan ambang.");
        }
        $last[$group][$tier]=$min;
    }
    return $kb;
}

function infer(array $kb, array $answers): array {
    $total=count($kb['questions']);
    if (count($answers)!==$total || !array_is_list($answers)) {
        throw new InvalidArgumentException("Lengkapi $total jawaban.");
    }
    $valid=array_column($kb['options'],0);
    $facts = [];
    foreach ($kb['questions'] as $i=>[$code,$text,$group]) {
        $weight = $answers[$i];
        if (!is_int($weight) || !in_array($weight,$valid,true)) {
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
            $maximum=$tier===5 ? $kb['max'][$group] : $kb['rules'][$i+1][3]-1;
            $results[$group] = compact('minimum','maximum','tip','group','name','weights','matched','score','level','advice') + ['scoreMax'=>$kb['max'][$group]];
        }
    }
    return array_values($results);
}
