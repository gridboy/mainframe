<?php
// Réglages de l'application. Seul fichier à modifier avant la mise en ligne.


// Fichier de la base SQLite. Sur un serveur sans Apache (nginx), placez-le
// hors du dossier publié, par exemple '/home/moncompte/quiz-data/quiz.sqlite'.
const DB_PATH = __DIR__ . '/../mainframe-data/quiz.sqlite';

const APP_TITLE = 'Évaluation des connaissances';
const APP_SUBTITLE = 'Formation écoconception mainframe';

// Durée conseillée, affichée aux stagiaires (minutes). Aucun blocage à l'échéance.
const DUREE_MINUTES = 25;

// Seuils de lecture du score sur 20.
const SEUIL_ACQUIS = 16;      // à partir de ce score : acquis
const SEUIL_CONSOLIDER = 12;  // à partir de ce score : à consolider ; en dessous : à reprendre

// Afficher le corrigé au stagiaire après l'envoi de ses réponses.
const MONTRER_CORRIGE = true;

const FUSEAU = 'Europe/Paris';
