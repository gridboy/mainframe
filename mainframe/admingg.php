<?php
declare(strict_types=1);

require __DIR__ . '/lib.php';

$action = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['action'] ?? '') : '';
$error = '';
$notice = '';

// Pas de mot de passe : la page n'est protégée que par son adresse, qui ne figure dans aucun lien.
header('X-Robots-Tag: noindex, nofollow');

// ---------- Actions du formateur ----------
if ($action !== '') {
    csrf_check();
}
if ($action === 'create') {
    $label = post_string('label', 80);
    if ($label === '') {
        $error = 'Donnez un nom à la session, par exemple « Squad Paiements, 14 octobre 2026 ».';
    } else {
        // Une seule session ouverte à la fois : c'est elle que rejoignent les stagiaires.
        db()->exec('UPDATE sessions SET is_open = 0');
        db()->prepare('INSERT INTO sessions (label, created_at) VALUES (?, ?)')
            ->execute([$label, gmdate('Y-m-d\TH:i:s\Z')]);
        redirect('admingg.php?session=' . db()->lastInsertId());
    }
}
if ($action === 'toggle') {
    $id = (int) ($_POST['id'] ?? 0);
    db()->prepare('UPDATE sessions SET is_open = CASE WHEN id = ? THEN 1 - is_open ELSE 0 END')->execute([$id]);
    redirect('admingg.php?session=' . $id);
}
if ($action === 'delete_response') {
    db()->prepare('DELETE FROM responses WHERE id = ? AND session_id = ?')->execute([(int) ($_POST['id'] ?? 0), (int) ($_POST['session'] ?? 0)]);
    redirect('admingg.php?session=' . (int) ($_POST['session'] ?? 0));
}
if ($action === 'delete_session') {
    if (post_string('confirm', 20) === 'SUPPRIMER') {
        db()->prepare('DELETE FROM sessions WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        redirect('admingg.php');
    }
    $error = 'Session conservée : tapez SUPPRIMER en majuscules pour confirmer.';
}

/** Réponses d'une session (ou de toutes), limitées à un jour AAAA-MM-JJ si $jour est donné. */
function load_responses(?int $sessionId, ?string $jour = null): array
{
    $sql = 'SELECT r.id, r.name, r.answers, r.score, r.duration_s, r.submitted_at, s.label
            FROM responses r JOIN sessions s ON s.id = r.session_id';
    $stmt = db()->prepare($sql . ($sessionId !== null ? ' WHERE r.session_id = ?' : '') . ' ORDER BY r.score DESC, r.name_key');
    $stmt->execute($sessionId !== null ? [$sessionId] : []);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$r) {
        $r['answers'] = json_decode($r['answers'], true);
        $r['jour'] = date_fr($r['submitted_at'], 'Y-m-d');
    }
    unset($r);
    if ($jour !== null) {
        $rows = array_values(array_filter($rows, fn (array $r): bool => $r['jour'] === $jour));
    }
    return $rows;
}

function mediane(array $values): float
{
    sort($values);
    $n = count($values);
    return $n % 2 ? (float) $values[intdiv($n, 2)] : ($values[$n / 2 - 1] + $values[$n / 2]) / 2;
}

function fr(float $x, int $dec = 1): string
{
    return number_format($x, $dec, ',', ' ');
}

function bar(float $pct, string $cls = ''): string
{
    return '<span class="bar ' . $cls . '"><span style="width:' . round($pct, 1) . '%"></span></span>';
}

$questions = questions();
$total = count($questions);
$view = $_GET['session'] ?? '';
$sessionId = ctype_digit((string) $view) ? (int) $view : null;
$jour = is_string($_GET['jour'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['jour']) ? $_GET['jour'] : null;
$jourFr = $jour !== null ? implode('/', array_reverse(explode('-', $jour))) : '';

// ---------- Export CSV ----------
if (isset($_GET['export'])) {
    $rows = load_responses($sessionId, $jour);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="evaluation-' . ($sessionId ?? 'toutes') . '-' . ($jour ?? date('Ymd')) . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $head = ['Session', 'Nom', 'Score', 'Reussite_%', 'Niveau', 'Duree_s', 'Date'];
    foreach ($questions as $i => $q) {
        $head[] = 'Q' . ($i + 1);
    }
    fputcsv($out, $head, ';', '"', '');
    foreach ($rows as $r) {
        // Une cellule qui commence par = + - @ serait lue comme une formule par un tableur.
        $safe = fn (string $s): string => preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s;
        $line = [$safe($r['label']), $safe($r['name']), $r['score'], round($r['score'] * 100 / $total), niveau((int) $r['score']), $r['duration_s'], date_fr($r['submitted_at'])];
        foreach ($questions as $i => $q) {
            $a = $r['answers'][$i] ?? null;
            $line[] = $a === null ? '' : LETTRES[$a] . ($a === $q['ok'] ? '' : '*');
        }
        fputcsv($out, $line, ';', '"', '');
    }
    exit;
}

// ---------- Export Excel : synthèse, stagiaires, questions ----------
if (isset($_GET['excel'])) {
    require __DIR__ . '/xlsx.php';
    $rows = load_responses($sessionId, $jour);
    $n = count($rows);
    $label = 'Toutes les sessions';
    if ($sessionId !== null) {
        $stmt = db()->prepare('SELECT label FROM sessions WHERE id = ?');
        $stmt->execute([$sessionId]);
        $label = (string) $stmt->fetchColumn();
    }
    $h = fn (string $s): array => ['v' => $s, 's' => XLSX_GRAS];
    $p = fn (float $x): array => ['v' => round($x, 4), 's' => XLSX_POURCENT];
    $scores = array_map(fn (array $r): int => (int) $r['score'], $rows);

    // Réponses choisies par question, et bonnes réponses par partie.
    $partGood = array_fill(0, count(parts()), 0);
    $choice = [];
    foreach ($questions as $i => $q) {
        $choice[$i] = array_fill(-1, count($q['o']) + 1, 0);
    }
    foreach ($rows as $r) {
        foreach ($questions as $i => $q) {
            $a = $r['answers'][$i] ?? null;
            $choice[$i][$a ?? -1]++;
            if ($a === $q['ok']) {
                $partGood[$q['part']]++;
            }
        }
    }

    $synth = [
        [['v' => APP_TITLE, 's' => XLSX_TITRE]],
        ['Session', $label],
        ['Jour', $jour !== null ? $jourFr : 'Tous les jours'],
        ['Extrait le', date_fr(gmdate('Y-m-d\TH:i:s\Z'))],
        [],
    ];
    if ($n) {
        $synth = array_merge($synth, [
            [$h('Indicateur'), $h('Valeur')],
            ['Stagiaires', $n],
            ['Moyenne sur ' . $total, round(array_sum($scores) / $n, 2)],
            ['Réussite moyenne', $p(array_sum($scores) / $n / $total)],
            ['Médiane sur ' . $total, mediane($scores)],
            ['Score le plus bas', min($scores)],
            ['Score le plus haut', max($scores)],
            ['Temps moyen (minutes)', round(array_sum(array_column($rows, 'duration_s')) / $n / 60, 1)],
            [],
            [$h('Niveau'), $h('Stagiaires'), $h('Part')],
        ]);
        $levels = [
            'Acquis (' . SEUIL_ACQUIS . ' et plus)' => count(array_filter($scores, fn (int $s): bool => $s >= SEUIL_ACQUIS)),
            'À consolider (' . SEUIL_CONSOLIDER . ' à ' . (SEUIL_ACQUIS - 1) . ')' => count(array_filter($scores, fn (int $s): bool => $s >= SEUIL_CONSOLIDER && $s < SEUIL_ACQUIS)),
            'À reprendre (moins de ' . SEUIL_CONSOLIDER . ')' => count(array_filter($scores, fn (int $s): bool => $s < SEUIL_CONSOLIDER)),
        ];
        foreach ($levels as $name => $c) {
            $synth[] = [$name, $c, $p($c / $n)];
        }
        $synth[] = [];
        $synth[] = [$h('Partie'), $h('Module'), $h('Réussite')];
        foreach (parts() as $k => $part) {
            $synth[] = [$part['titre'], $part['module'], $p($partGood[$k] / ($n * count($part['questions'])))];
        }
    } else {
        $synth[] = ['Aucune réponse enregistrée.'];
    }

    $head = [$h('Nom'), $h('Session'), $h('Score sur ' . $total), $h('Réussite'), $h('Niveau')];
    foreach (parts() as $k => $part) {
        $head[] = $h('M' . ($k + 1) . ' sur ' . count($part['questions']));
    }
    array_push($head, $h('Temps (min)'), $h('Envoyé le'));
    foreach ($questions as $i => $q) {
        $head[] = $h('Q' . ($i + 1));
    }
    $learners = [$head];
    foreach ($rows as $r) {
        $line = [$r['name'], $r['label'], (int) $r['score'], $p($r['score'] / $total), niveau((int) $r['score'])];
        foreach (score_by_part($r['answers']) as [$good]) {
            $line[] = $good;
        }
        array_push($line, round($r['duration_s'] / 60, 1), date_fr($r['submitted_at']));
        foreach ($questions as $i => $q) {
            $a = $r['answers'][$i] ?? null;
            $line[] = $a === null ? ['v' => '', 's' => XLSX_FAUX] : ($a === $q['ok'] ? LETTRES[$a] : ['v' => LETTRES[$a], 's' => XLSX_FAUX]);
        }
        $learners[] = $line;
    }
    $learners[] = [];
    $learners[] = ['Fond rouge : réponse fausse ou absente.'];

    $byQuestion = [[$h('N°'), $h('Question'), $h('Bonne réponse'), $h('Réussite'), $h('A'), $h('B'), $h('C'), $h('D'), $h('Sans réponse')]];
    foreach ($questions as $i => $q) {
        $line = [$i + 1, $q['q'], LETTRES[$q['ok']], $n ? $p($choice[$i][$q['ok']] / $n) : null];
        foreach ($q['o'] as $k => $_) {
            $line[] = $choice[$i][$k];
        }
        $line[] = $choice[$i][-1];
        $byQuestion[] = $line;
    }

    xlsx_send('evaluation-' . ($jour ?? date('Y-m-d')) . '.xlsx', [
        'Synthèse' => xlsx_sheet($synth, [42, 34, 12]),
        'Stagiaires' => xlsx_sheet($learners, [24, 28, 11, 10, 14, 9, 9, 9, 9, 11, 17]),
        'Questions' => xlsx_sheet($byQuestion, [5, 90, 14, 10, 6, 6, 6, 6, 13]),
    ]);
    exit;
}

// ---------- Liste des sessions ----------
if ($view === '') {
    $sessions = db()->query('SELECT s.id, s.label, s.is_open, s.created_at, COUNT(r.id) AS n, AVG(r.score) AS avg
        FROM sessions s LEFT JOIN responses r ON r.session_id = s.id GROUP BY s.id ORDER BY s.id DESC')->fetchAll();
    page_head('Espace formateur', true);
        if ($error !== '') {
        echo '<p class="alert alert-error" role="alert">' . e($error) . '</p>';
    }
    echo '<h2>Ouvrir une session</h2><p class="muted">Une seule session est ouverte à la fois : en créer une ferme les autres.</p>'
        . '<form method="post" class="form form-row">' . csrf_field() . '<input type="hidden" name="action" value="create">'
        . '<label for="label">Nom de la session</label>'
        . '<input id="label" name="label" class="input" required maxlength="80" placeholder="Squad Paiements, 14 octobre 2026">'
        . '<button class="btn">Créer la session</button></form>';
    echo '<h2>Sessions</h2>';
    if (!$sessions) {
        echo '<p class="muted">Aucune session pour l’instant. Créez-en une : les stagiaires pourront répondre aussitôt.</p>';
    } else {
        echo '<div class="scroll"><table class="table"><thead><tr><th>Session</th><th>État</th><th class="num">Réponses</th><th class="num">Moyenne</th><th>Créée le</th></tr></thead><tbody>';
        foreach ($sessions as $s) {
            echo '<tr><td><a href="admingg.php?session=' . (int) $s['id'] . '">' . e($s['label']) . '</a></td>'
                . '<td>' . ($s['is_open'] ? 'Ouverte' : 'Fermée') . '</td>'
                . '<td class="num">' . (int) $s['n'] . '</td>'
                . '<td class="num">' . ($s['n'] ? fr((float) $s['avg']) . ' / ' . $total . ' (' . pct((float) $s['avg']) . ')' : '') . '</td>'
                . '<td>' . e(date_fr($s['created_at'])) . '</td></tr>';
        }
        echo '</tbody></table></div>';
        echo '<p><a href="admingg.php?session=toutes">Statistiques de toutes les sessions réunies</a></p>';
    }
    page_foot();
    exit;
}

// ---------- Résultats d'une session, ou de toutes ----------
$session = null;
if ($sessionId !== null) {
    $stmt = db()->prepare('SELECT id, label, is_open FROM sessions WHERE id = ?');
    $stmt->execute([$sessionId]);
    $session = $stmt->fetch();
    if (!$session) {
        redirect('admingg.php');
    }
}
$allRows = load_responses($sessionId);
$rows = $jour === null ? $allRows : load_responses($sessionId, $jour);
$n = count($rows);
$self = 'admingg.php?session=' . rawurlencode((string) $view);

page_head($session ? $session['label'] : 'Toutes les sessions', true);
echo '<nav class="crumbs"><a href="admingg.php">Toutes les sessions</a></nav>';
if ($error !== '') {
    echo '<p class="alert alert-error" role="alert">' . e($error) . '</p>';
}

if ($session) {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $base = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
    $link = $base . '/';
    echo '<div class="panel"><p>Adresse à donner aux stagiaires : <a href="' . e($link) . '">' . e($link) . '</a></p>'
        . '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="' . (int) $session['id'] . '">'
        . '<p>La session est ' . ($session['is_open'] ? 'ouverte : les stagiaires peuvent répondre.' : 'fermée : plus aucune réponse n’est acceptée. La rouvrir ferme les autres sessions.')
        . ' <button class="btn btn-quiet">' . ($session['is_open'] ? 'Fermer la session' : 'Rouvrir la session') . '</button></p></form></div>';
}

// Répondants par jour de réponse : chaque jour ouvre ses propres statistiques.
if ($allRows) {
    $days = [];
    foreach ($allRows as $r) {
        $days[$r['jour']][] = (int) $r['score'];
    }
    krsort($days);
    echo '<h2>Répondants par jour</h2><table class="table table-narrow"><thead><tr><th>Jour</th><th class="num">Répondants</th><th class="num">Moyenne</th><th class="num">Acquis</th></tr></thead><tbody>';
    foreach ($days as $day => $dayScores) {
        $dayFr = implode('/', array_reverse(explode('-', $day)));
        $ok = count(array_filter($dayScores, fn (int $s): bool => $s >= SEUIL_ACQUIS));
        echo '<tr><td>' . ($day === $jour ? '<b>' . $dayFr . '</b>' : '<a href="' . e($self . '&jour=' . $day) . '">' . $dayFr . '</a>') . '</td>'
            . '<td class="num">' . count($dayScores) . '</td>'
            . '<td class="num">' . fr(array_sum($dayScores) / count($dayScores)) . ' / ' . $total . ' (' . pct(array_sum($dayScores) / count($dayScores)) . ')</td>'
            . '<td class="num">' . $ok . '</td></tr>';
    }
    echo '</tbody></table>';
    if ($jour !== null) {
        echo '<p class="alert alert-warn">Les statistiques ci-dessous portent sur le ' . e($jourFr) . ' seulement. <a href="' . e($self) . '">Voir tous les jours</a></p>';
    }
}

if ($n === 0) {
    echo '<p class="muted">Aucune réponse enregistrée pour l’instant. Rechargez cette page quand les stagiaires ont envoyé leurs réponses.</p>';
} else {
    $scores = array_map(fn (array $r): int => (int) $r['score'], $rows);
    $acquis = count(array_filter($scores, fn (int $s): bool => $s >= SEUIL_ACQUIS));
    $reprendre = count(array_filter($scores, fn (int $s): bool => $s < SEUIL_CONSOLIDER));
    $avgDuration = (int) round(array_sum(array_column($rows, 'duration_s')) / $n);

    echo '<h2>Vue d’ensemble</h2><dl class="facts">'
        . '<div><dt>Stagiaires</dt><dd>' . $n . '</dd></div>'
        . '<div><dt>Moyenne</dt><dd>' . fr(array_sum($scores) / $n) . ' / ' . $total . '</dd></div>'
        . '<div><dt>Réussite moyenne</dt><dd>' . pct(array_sum($scores) / $n) . '</dd></div>'
        . '<div><dt>Médiane</dt><dd>' . fr(mediane($scores)) . '</dd></div>'
        . '<div><dt>Plus bas, plus haut</dt><dd>' . min($scores) . ' et ' . max($scores) . '</dd></div>'
        . '<div><dt>Temps moyen</dt><dd>' . e(duree($avgDuration)) . '</dd></div></dl>';
    echo '<table class="table table-narrow"><thead><tr><th>Niveau</th><th class="num">Stagiaires</th><th class="num">Part</th></tr></thead><tbody>'
        . '<tr><td>Acquis (' . SEUIL_ACQUIS . ' et plus)</td><td class="num">' . $acquis . '</td><td class="num">' . fr($acquis * 100 / $n, 0) . ' %</td></tr>'
        . '<tr><td>À consolider (' . SEUIL_CONSOLIDER . ' à ' . (SEUIL_ACQUIS - 1) . ')</td><td class="num">' . ($n - $acquis - $reprendre) . '</td><td class="num">' . fr(($n - $acquis - $reprendre) * 100 / $n, 0) . ' %</td></tr>'
        . '<tr><td>À reprendre (moins de ' . SEUIL_CONSOLIDER . ')</td><td class="num">' . $reprendre . '</td><td class="num">' . fr($reprendre * 100 / $n, 0) . ' %</td></tr>'
        . '</tbody></table>';

    // Réussite par partie
    $partGood = array_fill(0, count(parts()), 0);
    $choice = [];   // [question][réponse ou -1] => nombre de stagiaires
    foreach ($questions as $i => $q) {
        $choice[$i] = array_fill(-1, count($q['o']) + 1, 0);
    }
    foreach ($rows as $r) {
        foreach ($questions as $i => $q) {
            $a = $r['answers'][$i] ?? null;
            $choice[$i][$a ?? -1]++;
            if ($a === $q['ok']) {
                $partGood[$q['part']]++;
            }
        }
    }
    echo '<h2>Réussite par partie</h2><table class="table"><thead><tr><th>Partie</th><th class="num">Bonnes réponses</th><th class="barcol"></th></tr></thead><tbody>';
    foreach (parts() as $p => $part) {
        $pct = $partGood[$p] * 100 / ($n * count($part['questions']));
        echo '<tr><td>' . e($part['titre']) . ' <span class="muted">(' . e($part['module']) . ')</span></td><td class="num">' . fr($pct, 0) . ' %</td><td>' . bar($pct, $pct < 50 ? 'bar-low' : '') . '</td></tr>';
    }
    echo '</tbody></table>';

    // Réussite par question
    echo '<h2>Réussite par question</h2><p class="muted">La bonne réponse est encadrée. Une ligne en orange signale une question réussie par moins d’un stagiaire sur deux : notion à reprendre.</p>'
        . '<div class="scroll"><table class="table"><thead><tr><th class="num">N°</th><th>Question</th><th class="num">Réussite</th><th class="barcol"></th><th class="num">A</th><th class="num">B</th><th class="num">C</th><th class="num">D</th><th class="num" title="Sans réponse">Sans</th></tr></thead><tbody>';
    foreach ($questions as $i => $q) {
        $pct = $choice[$i][$q['ok']] * 100 / $n;
        echo '<tr' . ($pct < 50 ? ' class="row-low"' : '') . '><td class="num">' . ($i + 1) . '</td><td>' . e($q['q']) . '</td><td class="num">' . fr($pct, 0) . ' %</td><td>' . bar($pct, $pct < 50 ? 'bar-low' : '') . '</td>';
        foreach ($q['o'] as $k => $_) {
            echo '<td class="num' . ($k === $q['ok'] ? ' cell-ok' : '') . '">' . $choice[$i][$k] . '</td>';
        }
        echo '<td class="num">' . $choice[$i][-1] . '</td></tr>';
    }
    echo '</tbody></table></div>';

    // Répartition des scores
    $dist = array_count_values($scores);
    $peak = max($dist);
    echo '<h2>Répartition des scores</h2><table class="table table-narrow"><thead><tr><th class="num">Score</th><th class="num">Stagiaires</th><th class="barcol"></th></tr></thead><tbody>';
    for ($s = max($scores); $s >= min($scores); $s--) {
        $c = $dist[$s] ?? 0;
        echo '<tr><td class="num">' . $s . '</td><td class="num">' . $c . '</td><td>' . bar($c * 100 / $peak) . '</td></tr>';
    }
    echo '</tbody></table>';

    // Stagiaires
    echo '<h2>Stagiaires</h2><div class="scroll"><table class="table"><thead><tr><th>Nom</th>' . ($session ? '' : '<th>Session</th>') . '<th class="num">Score</th><th class="num">Réussite</th><th>Niveau</th>';
    foreach (parts() as $p => $part) {
        echo '<th class="num" title="' . e($part['titre']) . '">P' . ($p + 1) . '</th>';
    }
    echo '<th class="num">Temps</th><th>Envoyé le</th>' . ($session ? '<th></th>' : '') . '</tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr><td>' . e($r['name']) . '</td>' . ($session ? '' : '<td>' . e($r['label']) . '</td>')
            . '<td class="num"><b>' . (int) $r['score'] . '</b></td><td class="num">' . pct((float) $r['score']) . '</td><td>' . e(niveau((int) $r['score'])) . '</td>';
        foreach (score_by_part($r['answers']) as [$good, $max]) {
            echo '<td class="num">' . $good . '/' . $max . '</td>';
        }
        echo '<td class="num">' . e(duree((int) $r['duration_s'])) . '</td><td>' . e(date_fr($r['submitted_at'])) . '</td>';
        if ($session) {
            echo '<td><form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="action" value="delete_response">'
                . '<input type="hidden" name="id" value="' . (int) $r['id'] . '"><input type="hidden" name="session" value="' . (int) $session['id'] . '">'
                . '<button class="link link-danger" title="Supprimer les réponses de ' . e($r['name']) . '">Supprimer</button></form></td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
    echo '<p class="muted">P1 à P4 : bonnes réponses par partie.</p>';
    $filter = $self . ($jour !== null ? '&jour=' . $jour : '');
    echo '<p><a class="btn" href="' . e($filter . '&excel=1') . '">Télécharger le classeur Excel</a> '
        . '<a class="btn btn-quiet" href="' . e($filter . '&export=1') . '">Télécharger les réponses (CSV)</a></p>';
}

if ($session) {
    echo '<h2>Supprimer la session</h2><form method="post" class="form form-row">' . csrf_field()
        . '<input type="hidden" name="action" value="delete_session"><input type="hidden" name="id" value="' . (int) $session['id'] . '">'
        . '<label for="confirm">La session et ses ' . $n . ' réponse' . ($n > 1 ? 's' : '') . ' seront effacées définitivement. Tapez SUPPRIMER pour confirmer.</label>'
        . '<input id="confirm" name="confirm" class="input input-code" autocomplete="off">'
        . '<button class="btn btn-danger">Supprimer la session</button></form>';
}
page_foot();
