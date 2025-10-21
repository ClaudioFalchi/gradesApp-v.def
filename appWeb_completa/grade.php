<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Gestione voti</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-primary text-white d-flex flex-column align-items-center p-3">

<div class="bg-light text-dark p-3 rounded mb-4" style="max-width:600px; width:100%;">
    <h2 class="text-center">Ricerca e medie voti</h2>
    <form method="POST">
        <input class="form-control mb-2" type="text" name="nome" placeholder="Nome">
        <input class="form-control mb-2" type="text" name="cognome" placeholder="Cognome">
        <input class="form-control mb-2" type="text" name="classe" placeholder="Classe">
        <input class="form-control mb-2" type="text" name="disciplina" placeholder="Disciplina">
        <select class="form-select mb-3" name="modo">
            <option value="">Nessun raggruppamento</option>
            <option value="studente">Raggruppa per studente</option>
            <option value="disciplina">Raggruppa per disciplina</option>
            <option value="classe">Tabellone per classe</option>
        </select>
        <button type="submit" name="cerca" class="btn btn-primary w-100">Cerca</button>
    </form>
</div>

<?php
// Funzione per leggere il CSV
function leggiCSV($file) {
    if (!file_exists($file)) return [];
    $righe = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $dati = [];
    foreach ($righe as $riga) {
        $campi = array_map('trim', explode(',', $riga));
        if (count($campi) >= 7) $dati[] = $campi;
    }
    return $dati;
}

if (isset($_POST['cerca'])) {
    $file = "random-grades.csv";
    $nome = strtolower(trim($_POST['nome']));
    $cognome = strtolower(trim($_POST['cognome']));
    $classe = strtolower(trim($_POST['classe']));
    $disciplina = strtolower(trim($_POST['disciplina']));
    $modo = $_POST['modo'] ?? '';

    $dati = leggiCSV($file);
    if (empty($dati)) {
        echo "<div class='alert alert-danger'>File non trovato o vuoto.</div>";
        exit;
    }

    // FILTRO
    $filtrati = [];
    foreach ($dati as $r) {
        $rCognome = strtolower($r[0]);
        $rNome = strtolower($r[1]);
        $rClasse = strtolower($r[2]);
        $rDisc = strtolower($r[3]);

        if ($nome && strpos($rNome, $nome) === false) continue;
        if ($cognome && strpos($rCognome, $cognome) === false) continue;
        if ($classe && strpos($rClasse, $classe) === false) continue;
        if ($disciplina && strpos($rDisc, $disciplina) === false) continue;

        $filtrati[] = $r;
    }

    echo '<div class="bg-light text-dark p-3 rounded" style="max-width:900px; width:100%;">';

    //  Raggruppo per studente
    if ($modo == "studente") {
        $studenti = [];
        foreach ($filtrati as $r) {
            $stud = $r[0] . " " . $r[1];
            $materia = $r[3];
            $voto = floatval($r[5]);
            $studenti[$stud][$materia][] = $voto;
        }

        foreach ($studenti as $stud => $materie) {
            echo "<h4 class='mt-3'>$stud</h4><ul>";
            $tutti = [];
            foreach ($materie as $m => $voti) {
                if (count($voti) > 0) {
                    $media = round(array_sum($voti) / count($voti), 2);
                    echo "<li><b>$m:</b> $media</li>";
                    $tutti = array_merge($tutti, $voti);
                }
            }
            if (count($tutti) > 0) {
                $mediaTot = round(array_sum($tutti) / count($tutti), 2);
                echo "<li><b>Media generale:</b> $mediaTot</li>";
            } else {
                echo "<li><b>Media generale:</b> N/A</li>";
            }
            echo "</ul>";
        }

        // Raggruppo per disciplina
    } elseif ($modo == "disciplina") {
        $materie = [];
        foreach ($filtrati as $r) {
            $materie[$r[3]][] = floatval($r[5]);
        }

        echo "<h4>Medie per disciplina</h4><ul>";
        foreach ($materie as $m => $voti) {
            if (count($voti) > 0) {
                $media = round(array_sum($voti) / count($voti), 2);
                echo "<li><b>$m:</b> $media</li>";
            }
        }
        echo "</ul>";

        // Tabellone per classe
    } elseif ($modo == "classe") {
        $classi = [];
        $materie = [];
        foreach ($filtrati as $r) {
            $cls = $r[2];
            $stud = $r[0] . " " . $r[1];
            $mat = $r[3];
            $v = floatval($r[5]);
            $classi[$cls][$stud][$mat][] = $v;
            $materie[$mat] = true;
        }

        foreach ($classi as $cls => $studenti) {
            echo "<h4>Classe $cls</h4>";
            echo "<table class='table table-bordered table-striped'>";
            echo "<tr><th>Studente</th>";
            foreach (array_keys($materie) as $m) echo "<th>$m</th>";
            echo "<th>Media</th></tr>";

            foreach ($studenti as $stud => $matVoti) {
                echo "<tr><td>$stud</td>";
                $tutti = [];
                foreach (array_keys($materie) as $m) {
                    if (isset($matVoti[$m]) && count($matVoti[$m]) > 0) {
                        $media = round(array_sum($matVoti[$m]) / count($matVoti[$m]), 2);
                        echo "<td>$media</td>";
                        $tutti = array_merge($tutti, $matVoti[$m]);
                    } else echo "<td>-</td>";
                }
                if (count($tutti) > 0) {
                    $mediaTot = round(array_sum($tutti) / count($tutti), 2);
                    echo "<td><b>$mediaTot</b></td>";
                } else echo "<td>N/A</td>";
                echo "</tr>";
            }
            echo "</table>";
        }

        // Nessun raggruppamento
    } else {
        echo "<table class='table table-bordered table-striped'><tr>
        <th>Cognome</th><th>Nome</th><th>Classe</th><th>Disciplina</th>
        <th>Data</th><th>Voto</th><th>Tipo</th></tr>";
        foreach ($filtrati as $r) {
            echo "<tr>";
            foreach ($r as $val) echo "<td>" . htmlspecialchars($val) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }

    echo "</div>";
}
?>
</body>
</html>
