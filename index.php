<?php
// index.php
// Arkstone Report Summarizer - single-file PHP app
// Usage: run "php -S localhost:8000" in this folder and open http://localhost:8000

function parse_csv_file($tmpfname) {
    $rows = [];
    if (($handle = fopen($tmpfname, "r")) !== FALSE) {
        $headers = fgetcsv($handle);
        if ($headers === false) return $rows;
        $hmap = array_map(function($h){ return strtolower(trim($h)); }, $headers);
        while (($data = fgetcsv($handle)) !== FALSE) {
            $r = [];
            foreach ($hmap as $i => $col) {
                $r[$col] = isset($data[$i]) ? trim($data[$i]) : '';
            }
            $rows[] = $r;
        }
        fclose($handle);
    }
    return $rows;
}

function summarize_results($rows) {
    $organisms = [];
    foreach ($rows as $row) {
        $org = $row['organism'] ?? ($row['organism_name'] ?? ($row['organism name'] ?? 'unknown'));
        $ab  = $row['antibiotic'] ?? ($row['agent'] ?? 'unknown');
        $res = $row['result'] ?? ($row['interpretation'] ?? ($row['susc'] ?? 'unknown'));
        $org = trim($org); $ab = trim($ab); $res = trim($res);
        if ($org === '') $org = 'Unknown organism';
        if ($ab === '') $ab = 'Unknown antibiotic';
        if ($res === '') $res = 'Unknown';
        $normRes = strtolower($res);
        if (strpos($normRes, 'resist') !== false) $normRes = 'resistant';
        elseif (strpos($normRes, 'suscep') !== false || strpos($normRes, 's') === 0) $normRes = 'susceptible';
        elseif (strpos($normRes, 'interm') !== false || strpos($normRes, 'i') === 0) $normRes = 'intermediate';
        if (!isset($organisms[$org])) $organisms[$org] = ['antibiotics'=>[], 'counts'=>['resistant'=>0,'susceptible'=>0,'intermediate'=>0,'unknown'=>0]];
        $organisms[$org]['antibiotics'][$ab] = $normRes;
        if (isset($organisms[$org]['counts'][$normRes])) $organisms[$org]['counts'][$normRes]++; else $organisms[$org]['counts']['unknown']++;
    }
    $summary = [];
    foreach ($organisms as $org => $data) {
        $resList = $susList = $intList = [];
        foreach ($data['antibiotics'] as $ab => $r) {
            if ($r === 'resistant') $resList[] = $ab;
            elseif ($r === 'susceptible') $susList[] = $ab;
            elseif ($r === 'intermediate') $intList[] = $ab;
        }
        $flags = [];
        if (count($resList) >= 2) $flags[] = "Possible multi-drug resistance (≥2 resistant antibiotics)";
        elseif (count($resList) === 1) $flags[] = "Single antibiotic resistance detected";
        elseif (count($resList) === 0 && count($susList) === 0) $flags[] = "No interpretable susceptibility data";
        $summary[$org] = ['resistant'=>$resList,'susceptible'=>$susList,'intermediate'=>$intList,'flags'=>$flags];
    }
    return $summary;
}

$summary = null; $error = null; $preview_rows = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['report']) || $_FILES['report']['error'] !== UPLOAD_ERR_OK) {
        $error = "Please choose a CSV file (Upload failed or none selected).";
    } else {
        $tmp = $_FILES['report']['tmp_name'];
        $rows = parse_csv_file($tmp);
        if (empty($rows)) $error = "No rows found or invalid CSV format.";
        else {
            $summary = summarize_results($rows);
            $preview_rows = array_slice($rows, 0, 10);
        }
    }
}
?>
<!doctype html><html><head><meta charset="utf-8"><title>Arkstone Report Summarizer</title>
<style>body{font-family:Arial;margin:18px;background:#f9fafb;color:#111}.container{max-width:900px;margin:auto;background:white;padding:18px;border-radius:8px;box-shadow:0 6px 20px rgba(0,0,0,0.06)}h1{margin-top:0}form{margin-bottom:18px}button{padding:8px 12px;border:0;background:#0366d6;color:white;border-radius:6px;cursor:pointer}.card{background:#f4f6f8;padding:12px;border-radius:8px;margin-bottom:12px}table{width:100%;border-collapse:collapse}th,td{padding:6px;border-bottom:1px solid #e6eef6;text-align:left}.flag{background:#fff1f0;color:#9c2a2b;padding:4px 8px;border-radius:6px;font-weight:600}.success{background:#effaf5;color:#0b6b3a;padding:4px 8px;border-radius:6px}</style></head><body><div class="container"><h1>Arkstone Report Summarizer</h1>
<form method="post" enctype="multipart/form-data"><input type="file" name="report" accept=".csv" required> <button type="submit">Upload & Summarize</button></form>
<?php if ($error): ?><div class="card"><strong>Error:</strong> <?=htmlspecialchars($error)?></div><?php endif; ?>
<?php if ($summary !== null): ?><div class="card"><h2>Summary</h2>
<?php foreach ($summary as $org=>$d): ?><h3><?=htmlspecialchars($org)?></h3>
<p><strong>Resistant:</strong> <?=htmlspecialchars(implode(', ',$d['resistant']))?><br><strong>Susceptible:</strong> <?=htmlspecialchars(implode(', ',$d['susceptible']))?></p>
<?php foreach ($d['flags'] as $f): ?><div class="flag"><?=htmlspecialchars($f)?></div><?php endforeach; ?><hr><?php endforeach; ?></div><?php endif; ?>
</div></body></html>
