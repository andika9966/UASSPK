<?php
declare(strict_types=1);

function saaty_ri(int $n): float { return $n === 5 ? 1.12 : ([3=>0.58,4=>0.90,6=>1.24,7=>1.32,8=>1.41,9=>1.45,10=>1.49][$n] ?? 0.0); }
function fetch_kriteria(PDO $pdo): array { return $pdo->query('SELECT * FROM kriteria ORDER BY urutan ASC, kode ASC, id ASC')->fetchAll(); }
function fetch_kandidat(PDO $pdo): array { return $pdo->query('SELECT * FROM kandidat ORDER BY kode ASC, id ASC')->fetchAll(); }
function fetch_pk(PDO $pdo): array { return $pdo->query('SELECT * FROM pengambil_keputusan ORDER BY kode ASC, id ASC')->fetchAll(); }
function format_candidate_name(string $name): string
{
    $name=trim($name);
    return preg_replace_callback('/\s*\((A\d+)\)/i',fn(array $match): string=>' ('.strtoupper($match[1]).')',$name) ?? $name;
}

function compute_aggregated_ahp(PDO $pdo): array
{
    $criteria=fetch_kriteria($pdo);$n=count($criteria);$matrix=array_fill(0,$n,array_fill(0,$n,1.));
    $index=[];foreach($criteria as $i=>$criterion)$index[(int)$criterion['id']]=$i;
    $rows=$pdo->query('SELECT kriteria_1_id,kriteria_2_id,nilai FROM perbandingan_kriteria_admin')->fetchAll();$filled=0;
    foreach($rows as $row){$a=(int)$row['kriteria_1_id'];$b=(int)$row['kriteria_2_id'];$value=(float)$row['nilai'];if(isset($index[$a],$index[$b])&&$a!==$b&&$value>0){$i=$index[$a];$j=$index[$b];$matrix[$i][$j]=$value;$matrix[$j][$i]=1/$value;$filled++;}}
    $expected=(int)($n*($n-1)/2);$complete=$expected>0&&$filled===$expected;
    $sums=array_fill(0,$n,0.);for($j=0;$j<$n;$j++)for($i=0;$i<$n;$i++)$sums[$j]+=$matrix[$i][$j];
    $norm=[];$weights=[];for($i=0;$i<$n;$i++){$rowTotal=0.;for($j=0;$j<$n;$j++){$norm[$i][$j]=$sums[$j]>0?$matrix[$i][$j]/$sums[$j]:0.;$rowTotal+=$norm[$i][$j];}$weights[$i]=$n?$rowTotal/$n:0.;}
    $weightTotal=array_sum($weights);if($weightTotal>0)foreach($weights as &$weight)$weight/=$weightTotal;unset($weight);
    $weightedSum=[];$consistencyVector=[];$lambdaTotal=0.;
    for($i=0;$i<$n;$i++){$weightedSum[$i]=0.;for($j=0;$j<$n;$j++)$weightedSum[$i]+=$matrix[$i][$j]*$weights[$j];$consistencyVector[$i]=$weights[$i]>0?$weightedSum[$i]/$weights[$i]:0.;$lambdaTotal+=$consistencyVector[$i];}
    $lambda=$n?$lambdaTotal/$n:0.;$ci=$n>1?($lambda-$n)/($n-1):0.;$ri=saaty_ri($n);$cr=$ri>0?$ci/$ri:0.;
    return ['kriteria'=>$criteria,'pks'=>fetch_pk($pdo),'pk_status'=>[],'participating_pk_count'=>0,'matrix'=>$matrix,'agg_matrix'=>$matrix,'col_sums'=>$sums,'norm_matrix'=>$norm,'weights'=>$weights,'weighted_sum'=>$weightedSum,'consistency_vec'=>$consistencyVector,'lambda_max'=>$lambda,'ci'=>$ci,'ri'=>$ri,'cr'=>$cr,'is_konsisten'=>$complete&&$ri>0&&$cr<=.10,'has_data'=>$filled>0,'is_complete'=>$complete,'filled_pairs'=>$filled,'expected_pairs'=>$expected];
}

function compute_candidate_aggregation(PDO $pdo,array $kriteria,array $weights,?array &$analysis=null): array
{
    $candidates=fetch_kandidat($pdo);$rows=$pdo->query('SELECT kandidat_id,kriteria_id,nilai FROM penilaian_rata_rata')->fetchAll();$scores=[];foreach($rows as $row)$scores[(int)$row['kandidat_id']][(int)$row['kriteria_id']]=(float)$row['nilai'];
    foreach($candidates as $candidate)foreach($kriteria as $criterion)if(!isset($scores[(int)$candidate['id']][(int)$criterion['id']])){$analysis=['matrices'=>[],'norm_matrices'=>[],'col_sums'=>[],'local_weights'=>[]];return [];}
    $result=[];$matrices=[];$norms=[];$sums=[];$local=[];
    foreach($kriteria as $ci=>$criterion){$id=(int)$criterion['id'];$count=count($candidates);$matrix=array_fill(0,$count,array_fill(0,$count,1.));$columnSums=array_fill(0,$count,0.);
      foreach($candidates as $i=>$candidate){$x=(float)$scores[(int)$candidate['id']][$id];if($x<=0)throw new DomainException('Nilai '.$criterion['nama'].' harus lebih besar dari nol untuk matriks rasio AHP.');foreach($candidates as $j=>$other){$y=(float)$scores[(int)$other['id']][$id];if($y<=0)throw new DomainException('Nilai '.$criterion['nama'].' harus lebih besar dari nol untuk matriks rasio AHP.');$matrix[$i][$j]=$x/$y;$columnSums[$j]+=$matrix[$i][$j];}}
      $normalized=[];foreach($candidates as $i=>$candidate){$rowTotal=0.;foreach($candidates as $j=>$other){$normalized[$i][$j]=$columnSums[$j]>0?$matrix[$i][$j]/$columnSums[$j]:0.;$rowTotal+=$normalized[$i][$j];}$local[$id][$i]=$count?$rowTotal/$count:0.;}
      $matrices[$id]=$matrix;$norms[$id]=$normalized;$sums[$id]=$columnSums;
    }
    foreach($candidates as $i=>$candidate){$total=0.;$raw=[];$localRow=[];$contributions=[];foreach($kriteria as $j=>$criterion){$id=(int)$criterion['id'];$raw[$id]=$scores[(int)$candidate['id']][$id];$localRow[$id]=$local[$id][$i];$contributions[$id]=($weights[$j]??0.)*$local[$id][$i];$total+=$contributions[$id];}$result[]=['kandidat'=>$candidate,'kandidat_id'=>(int)$candidate['id'],'avg_per_crit'=>$raw,'local_weights'=>$localRow,'weighted_per_crit'=>$contributions,'nilai_akhir'=>$total];}
    usort($result,fn($a,$b)=>($b['nilai_akhir']<=>$a['nilai_akhir'])?:strcmp($a['kandidat']['kode'],$b['kandidat']['kode']));foreach($result as $i=>&$row){$row['peringkat']=$i+1;$row['status_rekomendasi']=$i<3?'Direkomendasikan':'Cadangan';}unset($row);
    $analysis=['matrices'=>$matrices,'norm_matrices'=>$norms,'col_sums'=>$sums,'local_weights'=>$local,'candidate_order'=>array_column($result,'kandidat')];return $result;
}
function sync_ahp_results(PDO $pdo): array
{
    $ownsTransaction=!$pdo->inTransaction();
    if($ownsTransaction)$pdo->beginTransaction();else $pdo->exec('SAVEPOINT spk_sync_ahp_results');
    try {
        $ahp=compute_aggregated_ahp($pdo);$analysis=null;$candidates=[];if($ahp['is_konsisten'])$candidates=compute_candidate_aggregation($pdo,$ahp['kriteria'],$ahp['weights'],$analysis);
        if($ahp['is_complete']){
            $weightUpdate=$pdo->prepare('UPDATE kriteria SET bobot=? WHERE id=?');
            foreach($ahp['kriteria'] as $i=>$criterion)$weightUpdate->execute([$ahp['weights'][$i]??0,(int)$criterion['id']]);
        }

        // Keep existing derived rows and update them in place; never clear stored data.
        $staleStatus=!$ahp['is_complete']?'Perbandingan Belum Lengkap':(!$ahp['is_konsisten']?'Matriks Tidak Konsisten':'Tidak Memenuhi Syarat');
        $consistencyStatus=!$ahp['is_complete']?'Belum Diuji':($ahp['is_konsisten']?'Konsisten':'Tidak Konsisten');
        $stale=$pdo->prepare('UPDATE hasil_perhitungan SET peringkat=0,status_rekomendasi=?,status_konsistensi=?');
        $stale->execute([$staleStatus,$consistencyStatus]);

        if($ahp['is_konsisten']&&$candidates){
            $save=$pdo->prepare('INSERT INTO hasil_perhitungan(kandidat_id,nilai_akhir,peringkat,status_rekomendasi,lambda_max,ci,ri,cr,status_konsistensi) VALUES(?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE nilai_akhir=VALUES(nilai_akhir),peringkat=VALUES(peringkat),status_rekomendasi=VALUES(status_rekomendasi),lambda_max=VALUES(lambda_max),ci=VALUES(ci),ri=VALUES(ri),cr=VALUES(cr),status_konsistensi=VALUES(status_konsistensi)');
            foreach($candidates as $candidate)$save->execute([$candidate['kandidat_id'],$candidate['nilai_akhir'],$candidate['peringkat'],$candidate['status_rekomendasi'],$ahp['lambda_max'],$ahp['ci'],$ahp['ri'],$ahp['cr'],$ahp['is_konsisten']?'Konsisten':'Tidak Konsisten']);
        }
        if($ownsTransaction)$pdo->commit();else $pdo->exec('RELEASE SAVEPOINT spk_sync_ahp_results');
    } catch(Throwable $e) {
        if($ownsTransaction){if($pdo->inTransaction())$pdo->rollBack();}
        else{$pdo->exec('ROLLBACK TO SAVEPOINT spk_sync_ahp_results');$pdo->exec('RELEASE SAVEPOINT spk_sync_ahp_results');}
        throw $e;
    }
    return ['ahp'=>$ahp,'candidates'=>$candidates,'alternative_analysis'=>$analysis??[]];
}
function get_pk_completion_summary(PDO $pdo): array { $out=[];foreach(fetch_pk($pdo) as $i=>$pk)$out[(int)$pk['id']]=['pairs_filled'=>0,'pairs_expected'=>0,'scores_filled'=>0,'scores_expected'=>0,'pair_done'=>false,'score_done'=>false,'status_label'=>'Terlibat dalam penilaian di luar sistem','badge_variant'=>'success'];return $out; }
