<?php
require __DIR__.'/../db.php';
require __DIR__.'/../inference.php';
$db=connect();
$kb=knowledge();
function verify($ok,$description) {
    if (!$ok) throw new RuntimeException($description);
}
$input=[1,1,0,0,0,1,0,1,1,1,2,2,1,2,3,0,0,2,1,0,0];
$results=infer($kb,$input);
verify(array_column($results,'score')===[22,4,12],'Skor tabel 7');
verify(array_column($results,'level')===['Berat','Normal','Normal'],'Tingkat tabel 7');
verify(array_map(fn($r)=>count($r['matched']),$results)===[7,2,4],'Gejala cocok');
$input[1]=3;
$alt=infer($kb,$input)[2];
verify($alt['score']===16 && $alt['level']==='Ringan','Variasi G002');
foreach (['P1'=>[9,13,20,27],'P2'=>[7,9,14,19],'P3'=>[14,18,25,33]] as $group=>$limits) {
    for ($sum=0;$sum<=21;$sum++) {
        $answers=[];
        $left=$sum;
        foreach ($kb['questions'] as [,, $category]) {
            $weight=$category===$group?min(3,$left):0;
            $answers[]=$weight;
            $left-=$weight;
        }
        $result=array_column(infer($kb,$answers),null,'group')[$group];
        $index=count(array_filter($limits,fn($limit)=>2*$sum>$limit));
        verify($result['tip']!=='' && $result['minimum']<=2*$sum && $result['maximum']>=2*$sum,'Saran dan interval');
        verify($result['score']===2*$sum && $result['level']===['Normal','Ringan','Sedang','Berat','Sangat Berat'][$index],"$group $sum");
    }
}
foreach ([[],array_fill(0,21,4),array_fill(0,21,-1),array_fill(0,21,'1')] as $bad) {
    try { infer($kb,$bad); throw new RuntimeException('Input tidak ditolak'); }
    catch (InvalidArgumentException $e) {}
}
echo "Contoh makalah, variasi G002, 66 skor kelompok dan validasi masukan lulus.\n";
