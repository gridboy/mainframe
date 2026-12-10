<?php
declare(strict_types=1);

require __DIR__ . '/lib.php';

$questions = questions();
$total = count($questions);
$error = '';
$missing = [];
$answers = array_fill(0, $total, null);
$action = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['action'] ?? '') : '';

if ($action === 'start') {
    csrf_check();
    $name = post_string('name', 80);
    $session = open_session();
    if ($name === '') {
        $error = 'Renseignez votre prénom et votre nom.';
    } elseif (!$session) {
        $error = 'Aucune session n’est ouverte. Demandez au formateur d’en ouvrir une.';
    } else {
        $dup = db()->prepare('SELECT 1 FROM responses WHERE session_id = ? AND name_key = ?');
        $dup->execute([$session['id'], lower($name)]);
        if ($dup->fetchColumn()) {
            $error = 'Des réponses sont déjà enregistrées sous ce nom pour cette session. Si ce n’est pas vous, ajoutez l’initiale de votre deuxième prénom.';
        } else {
            session_regenerate_id(true);
            unset($_SESSION['done']);
            $_SESSION['quiz'] = ['sid' => (int) $session['id'], 'label' => $session['label'], 'name' => $name, 't0' => time()];
            redirect('index.php');
        }
    }
}

if ($action === 'submit' && isset($_SESSION['quiz'])) {
    csrf_check();
    $quiz = $_SESSION['quiz'];
    $sent = is_array($_POST['a'] ?? null) ? $_POST['a'] : [];
    foreach ($questions as $i => $q) {
        $v = $sent[$i] ?? null;
        if (is_string($v) && ctype_digit($v) && (int) $v < count($q['o'])) {
            $answers[$i] = (int) $v;
        } else {
            $missing[] = $i + 1;
        }
    }
    if (!$missing || !empty($_POST['force'])) {
        $open = db()->prepare('SELECT is_open FROM sessions WHERE id = ?');
        $open->execute([$quiz['sid']]);
        if (!$open->fetchColumn()) {
            $error = 'La session a été fermée : vos réponses ne sont pas enregistrées. Gardez cette page ouverte et prévenez le formateur, puis envoyez à nouveau.';
        } else {
            try {
                $ins = db()->prepare('INSERT INTO responses (session_id, name, name_key, answers, score, duration_s, submitted_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $ins->execute([
                    $quiz['sid'], $quiz['name'], lower($quiz['name']), json_encode($answers),
                    score($answers), max(0, time() - $quiz['t0']), gmdate('Y-m-d\TH:i:s\Z'),
                ]);
                $_SESSION['done'] = (int) db()->lastInsertId();
                unset($_SESSION['quiz']);
                redirect('index.php');
            } catch (PDOException $ex) {
                if ($ex->getCode() !== '23000') {
                    throw $ex;
                }
                $error = 'Des réponses sont déjà enregistrées sous ce nom pour cette session.';
            }
        }
    }
}

if ($action === 'quit') {
    csrf_check();
    unset($_SESSION['done'], $_SESSION['quiz']);
    redirect('index.php');
}

// ---------- Résultat ----------
if (isset($_SESSION['done'])) {
    $stmt = db()->prepare('SELECT r.name, r.answers, r.score, r.duration_s, s.label FROM responses r JOIN sessions s ON s.id = r.session_id WHERE r.id = ?');
    $stmt->execute([$_SESSION['done']]);
    $r = $stmt->fetch();
    if (!$r) {
        unset($_SESSION['done']);
        redirect('index.php');
    }
    $given = json_decode($r['answers'], true);
    page_head('Vos réponses sont enregistrées');
    echo '<p class="lead">' . e($r['name']) . ', session « ' . e($r['label']) . ' ».</p>';
    echo '<p class="score"><strong>' . (int) $r['score'] . '</strong> sur ' . $total . ', soit ' . pct((float) $r['score']) . ' de réussite <span class="score-level">' . e(niveau((int) $r['score'])) . '</span></p>';
    echo '<p class="muted">Temps passé : ' . e(duree((int) $r['duration_s'])) . '.</p>';
    echo '<table class="table"><thead><tr><th>Partie</th><th class="num">Bonnes réponses</th></tr></thead><tbody>';
    foreach (score_by_part($given) as $p => [$good, $n]) {
        echo '<tr><td>' . e(parts()[$p]['titre']) . '</td><td class="num">' . $good . ' / ' . $n . '</td></tr>';
    }
    echo '</tbody></table>';
    if (MONTRER_CORRIGE) {
        echo '<h2>Le corrigé</h2>';
        foreach ($questions as $i => $q) {
            $mine = $given[$i] ?? null;
            $good = $mine === $q['ok'];
            $cls = !empty($q['mono']) ? ' class="mono"' : '';
            echo '<section class="q q-review"><h3><span class="q-num">' . ($i + 1) . '</span>' . e($q['q']) . '</h3>';
            echo '<p class="' . ($good ? 'verdict-ok' : 'verdict-ko') . '">';
            if ($mine === null) {
                echo 'Pas de réponse.';
            } else {
                echo ($good ? 'Juste. ' : 'Faux. ') . 'Votre réponse : <b>' . LETTRES[$mine] . '</b>. <span' . $cls . '>' . e($q['o'][$mine]) . '</span>';
            }
            echo '</p>';
            if (!$good) {
                echo '<p>Bonne réponse : <b>' . LETTRES[$q['ok']] . '</b>. <span' . $cls . '>' . e($q['o'][$q['ok']]) . '</span></p>';
            }
            echo '<p class="muted">' . e($q['pourquoi']) . '</p></section>';
        }
    }
    echo '<form method="post" class="actions">' . csrf_field() . '<input type="hidden" name="action" value="quit">'
        . '<button class="btn btn-quiet">Fermer mes résultats</button></form>';
    page_foot();
    exit;
}

// ---------- Questionnaire ----------
if (isset($_SESSION['quiz'])) {
    $quiz = $_SESSION['quiz'];
    page_head(APP_TITLE);
    echo '<p class="lead">' . e($quiz['name']) . ', session « ' . e($quiz['label']) . ' ».</p>';
    echo '<ul class="rules"><li>' . $total . ' questions, une seule bonne réponse par question.</li>'
        . '<li>Durée conseillée : ' . DUREE_MINUTES . ' minutes, sans document.</li>'
        . '<li>Une bonne réponse vaut 1 point. Une mauvaise réponse ne retire aucun point.</li>'
        . '<li>Rien n’est enregistré avant le bouton « Envoyer mes réponses », en bas de page.</li></ul>';
    if ($error !== '') {
        echo '<p class="alert alert-error" role="alert">' . e($error) . '</p>';
    }
    echo '<form method="post" action="index.php">' . csrf_field() . '<input type="hidden" name="action" value="submit">';
    $current = -1;
    foreach ($questions as $i => $q) {
        if ($q['part'] !== $current) {
            $current = $q['part'];
            echo '<h2>' . e(parts()[$current]['titre']) . '</h2>';
        }
        $flag = in_array($i + 1, $missing, true) ? ' q-missing' : '';
        echo '<fieldset class="q' . $flag . '" id="q' . ($i + 1) . '"><legend><span class="q-num">' . ($i + 1) . '</span>' . e($q['q']) . '</legend>';
        foreach ($q['o'] as $k => $opt) {
            $checked = $answers[$i] === $k ? ' checked' : '';
            echo '<label class="opt"><input type="radio" name="a[' . $i . ']" value="' . $k . '"' . $checked . '>'
                . '<span class="opt-letter">' . LETTRES[$k] . '</span>'
                . '<span class="opt-text' . (!empty($q['mono']) ? ' mono' : '') . '">' . e($opt) . '</span></label>';
        }
        echo '</fieldset>';
    }
    echo '<div class="actions">';
    if ($missing) {
        $links = array_map(fn (int $n): string => '<a href="#q' . $n . '">' . $n . '</a>', $missing);
        echo '<div class="alert alert-warn" role="alert"><p>Rien n’est encore enregistré. '
            . (count($missing) > 1 ? 'Questions sans réponse : ' : 'Question sans réponse : ') . implode(', ', $links) . '.</p>'
            . '<label class="check"><input type="checkbox" name="force" value="1"> Envoyer quand même, sans y répondre</label></div>';
    }
    echo '<button class="btn">Envoyer mes réponses</button></div></form>';
    page_foot();
    exit;
}

// ---------- Accueil ----------
$session = open_session();
page_head(APP_TITLE);
echo '<p class="lead">' . count($questions) . ' questions à choix unique, ' . DUREE_MINUTES . ' minutes environ.</p>';
if ($error !== '') {
    echo '<p class="alert alert-error" role="alert">' . e($error) . '</p>';
}
if (!$session) {
    echo '<p class="alert alert-warn">Aucune session n’est ouverte pour l’instant. Rechargez cette page quand le formateur a ouvert la session.</p>';
    page_foot();
    exit;
}
echo '<p>Session « ' . e($session['label']) . ' ».</p>';
echo '<form method="post" action="index.php" class="form">' . csrf_field() . '<input type="hidden" name="action" value="start">'
    . '<label for="name">Prénom et nom</label>'
    . '<input id="name" name="name" class="input" required maxlength="80" autocomplete="name" value="' . e($action === 'start' ? post_string('name', 80) : '') . '">'
    . '<p class="muted">Votre nom et vos réponses sont enregistrés pour le formateur, afin d’évaluer la formation.</p>'
    . '<button class="btn">Commencer le questionnaire</button></form>';
page_foot();
