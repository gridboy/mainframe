<?php
// Les questions, leurs réponses et le corrigé. Ce fichier n'est jamais envoyé au navigateur.
// 'ok' = position de la bonne réponse (0 = A, 1 = B, 2 = C, 3 = D).
// 'mono' = réponses affichées en police à chasse fixe (code).
// Modifier une question après une session fausse la comparaison entre sessions.

return [
    [
        'titre' => 'Les impacts du numérique et l’écoconception',
        'module' => 'Module 1',
        'questions' => [
            [
                'q' => 'Selon la définition vue en formation, que signifie « écoconcevoir » un service ?',
                'o' => [
                    'Réduire sa consommation d’électricité, uniquement pendant son utilisation.',
                    'Intégrer l’environnement dès la conception, pour réduire ses impacts sur tout son cycle de vie, à service rendu équivalent ou supérieur.',
                    'Compenser ses émissions de gaz à effet de serre après sa mise en production.',
                    'Réduire son coût de fabrication.',
                ],
                'ok' => 1,
                'pourquoi' => 'Définition ISO 14062 : dès la conception, sur tout le cycle de vie, à service rendu équivalent ou supérieur.',
            ],
            [
                'q' => 'Pour les terminaux des utilisateurs (ordinateurs, smartphones), quelle étape du cycle de vie génère la plus grande part des impacts environnementaux ?',
                'o' => ['La fabrication.', 'Le transport.', 'L’utilisation.', 'La fin de vie.'],
                'ok' => 0,
                'pourquoi' => 'Selon l’ARCEP, 75 % des impacts environnementaux des terminaux surviennent lors de leur fabrication.',
            ],
            [
                'q' => 'Un datacenter a un PUE de 1,36. Que signifie ce chiffre ?',
                'o' => [
                    '36 % de l’électricité du datacenter est d’origine renouvelable.',
                    'Les machines sont utilisées à 36 % de leur capacité.',
                    'Le datacenter émet 1,36 kg de CO2e par kWh.',
                    'Pour 1 kWh consommé par les machines informatiques, le datacenter consomme 1,36 kWh au total.',
                ],
                'ok' => 3,
                'pourquoi' => 'PUE = électricité totale du datacenter ÷ électricité des seules machines informatiques. 1,36 = 36 % en plus (refroidissement et le reste).',
            ],
            [
                'q' => 'Laquelle de ces situations est un effet rebond ?',
                'o' => [
                    'Un batch optimisé consomme moins : la consommation totale de la machine baisse.',
                    'Un batch s’arrête sur incident et doit être relancé depuis le début.',
                    'Un batch optimisé libère de la capacité : de nouveaux traitements sont ajoutés et la consommation totale ne baisse pas.',
                    'Un batch est décalé la nuit pour réduire le pic d’activité.',
                ],
                'ok' => 2,
                'pourquoi' => 'Effet rebond : le gain d’efficacité entraîne de nouveaux usages, qui compensent ou dépassent le gain.',
            ],
        ],
    ],
    [
        'titre' => 'Utilité, valeur, impact',
        'module' => 'Module 2',
        'questions' => [
            [
                'q' => 'À quel moment questionner l’utilité d’une exigence réduit-il le plus son impact ?',
                'o' => ['Avant de la réaliser.', 'Pendant les tests.', 'Après la mise en production.', 'Au moment du décommissionnement.'],
                'ok' => 0,
                'pourquoi' => 'On challenge une exigence avant de la réaliser : c’est là que se joue l’essentiel de l’impact.',
            ],
            [
                'q' => 'Une exigence a une valeur forte et un impact fort. Quelle décision prend-on ?',
                'o' => ['La conserver telle quelle.', 'L’adapter : garder la même valeur avec moins d’impact.', 'La reporter.', 'La refuser.'],
                'ok' => 1,
                'pourquoi' => 'Balance valeur / impact : valeur forte et impact fort = adapter. On refuse quand la valeur est faible et l’impact fort.',
            ],
            [
                'q' => 'On ajoute un batch de reporting chaque nuit. « Puisque c’est possible », dix autres rapports quotidiens sont alors demandés. De quel ordre d’impact s’agit-il ?',
                'o' => ['Direct (1er ordre).', 'Indirect (2e ordre).', 'Systémique (3e ordre).', 'Ce n’est pas un impact.'],
                'ok' => 2,
                'pourquoi' => 'Le 3e ordre est ce que le traitement déclenche à plus grande échelle. L’effet rebond s’y cache.',
            ],
            [
                'q' => 'Quelle est la première des quatre questions à poser face à une nouvelle exigence ?',
                'o' => ['Combien de MSU faut-il prévoir ?', 'Dans quelle fenêtre batch la placer ?', 'Quelle technologie utiliser ?', 'Quelle valeur, et pour qui ?'],
                'ok' => 3,
                'pourquoi' => 'Ordre de la grille : 1 valeur, 2 impacts, 3 verdict, 4 nouvelle formulation.',
            ],
            [
                'q' => 'Exigence : « Le reporting commercial doit être recalculé toutes les nuits. » On apprend que deux personnes le lisent, le lundi. Quelle nouvelle formulation garde la même valeur avec moins d’impact ?',
                'o' => [
                    '« Le reporting est recalculé toutes les nuits, à 2 h du matin. »',
                    '« Le reporting est recalculé chaque lundi matin, et à la demande. »',
                    '« Le reporting est supprimé. »',
                    '« Le reporting est recalculé toutes les nuits, sur le zIIP. »',
                ],
                'ok' => 1,
                'pourquoi' => '52 exécutions au lieu de 365, sans rien retirer aux lecteurs. A et D gardent 365 exécutions ; C retire la valeur.',
            ],
        ],
    ],
    [
        'titre' => 'Concevoir sobrement sur le Site Central',
        'module' => 'Module 3',
        'questions' => [
            [
                'q' => 'Une application a besoin d’une donnée du Site Central. Quelles sont les trois questions à se poser avant de concevoir l’échange ?',
                'o' => ['Coût, délai, qualité.', 'Sécurité, confidentialité, disponibilité.', 'Volume, fréquence d’accès, volatilité.', 'MIPS, MSU, PUE.'],
                'ok' => 2,
                'pourquoi' => 'Combien de données ? Combien de fois les lit-on ? Tous les combien changent-elles ?',
            ],
            [
                'q' => 'La donnée est petite, lue très souvent, et elle change rarement (exemple : la liste des agences). Quel est le choix le plus sobre ?',
                'o' => [
                    'Garder une copie près de l’application, mise à jour par un batch quand la donnée change.',
                    'Appeler le Site Central à chaque lecture.',
                    'Recopier la donnée toutes les minutes, qu’elle ait changé ou non.',
                    'Recopier toute la base du Site Central chaque heure.',
                ],
                'ok' => 0,
                'pourquoi' => 'Volume faible, accès fréquents, volatilité faible = copie locale rafraîchie par batch.',
            ],
            [
                'q' => 'La donnée appartient à une table volumineuse et elle est lue rarement (exemple : l’agence d’un client précis). Quel est le choix le plus sobre ?',
                'o' => [
                    'Copier toute la table près de l’application, chaque nuit.',
                    'Copier toute la table près de l’application, chaque heure.',
                    'Copier toute la table près de l’application, à chaque demande.',
                    'Aller chercher la donnée sur le Site Central au moment du besoin, une ligne à la fois.',
                ],
                'ok' => 3,
                'pourquoi' => 'Volume fort, accès rares = appel à la demande. Copier toute la table déplace des données qui ne seront pas lues.',
            ],
            [
                'q' => 'Lequel de ces besoins relève d’un traitement transactionnel plutôt que d’un batch ?',
                'o' => [
                    'Éditer les relevés mensuels de 2 millions de clients.',
                    'Répondre à un conseiller qui consulte le dossier d’un client.',
                    'Calculer chaque mois la facturation de 100 000 clients.',
                    'Purger chaque année les données périmées.',
                ],
                'ok' => 1,
                'pourquoi' => 'Transactionnel : petit volume, réponse immédiate, un utilisateur attend. Les trois autres sont des traitements de masse à dates fixes.',
            ],
            [
                'q' => 'Un batch dure 6 heures et n’a pas de point de reprise. Il s’arrête sur incident après 5 heures de traitement. On le relance et il va jusqu’au bout. Combien d’heures de machine ont été consommées au total ?',
                'o' => ['6 heures.', '7 heures.', '11 heures.', '12 heures.'],
                'ok' => 2,
                'pourquoi' => '5 h perdues + 6 h rejouées depuis le début = 11 h. Avec un point de reprise : 5 h + 1 h = 6 h.',
            ],
        ],
    ],
    [
        'titre' => 'Mesurer et agir',
        'module' => 'Module 4',
        'questions' => [
            [
                'q' => 'Laquelle de ces grandeurs mesure une quantité de travail, comme le kWh mesure une quantité d’électricité ?',
                'o' => ['Le MIPS.', 'Le MSU.', 'La seconde CPU.', 'Le PUE.'],
                'ok' => 2,
                'pourquoi' => 'Seconde CPU et MSU·h sont des quantités, comme le kWh. Le MIPS est une capacité, le MSU un débit, comme le kW. Le PUE est un rapport.',
            ],
            [
                'q' => 'Le facteur unitaire de la machine est de 27 mg de CO2e par seconde CPU. Un job consomme 2 000 secondes CPU par exécution. Quelle est l’empreinte d’usage d’une exécution ?',
                'o' => ['5,4 g de CO2e.', '54 g de CO2e.', '540 g de CO2e.', '5,4 kg de CO2e.'],
                'ok' => 1,
                'pourquoi' => '2 000 × 27 mg = 54 000 mg = 54 g de CO2e.',
            ],
            [
                'q' => 'Un batch Java consomme 300 secondes sur les processeurs CP et 900 secondes sur le zIIP. Pour calculer son empreinte carbone, combien de secondes faut-il compter ?',
                'o' => ['300 secondes.', '600 secondes.', '900 secondes.', '1 200 secondes.'],
                'ok' => 3,
                'pourquoi' => 'Le zIIP sort de la facture en MSU, pas de la consommation électrique. Pour le carbone : CP + zIIP = 1 200 s.',
            ],
            [
                'q' => 'On décale un batch de 10 h à 2 h du matin, sans rien changer d’autre. Que devient l’électricité consommée par ce batch ?',
                'o' => ['Elle reste la même.', 'Elle baisse.', 'Elle est divisée par deux.', 'Elle augmente.'],
                'ok' => 0,
                'pourquoi' => 'Mêmes secondes CPU, donc même énergie. Ce qui baisse : le pic facturé et la capacité à prévoir.',
            ],
            [
                'q' => 'Un programme doit savoir si un client a au moins un contrat. Quelle requête est la plus sobre ?',
                'mono' => true,
                'o' => [
                    'SELECT COUNT(*) FROM CONTRAT WHERE ID_CLIENT = :ID',
                    'SELECT * FROM CONTRAT WHERE ID_CLIENT = :ID ORDER BY DT_EFFET',
                    'SELECT DISTINCT * FROM CONTRAT WHERE ID_CLIENT = :ID',
                    'SELECT 1 FROM CONTRAT WHERE ID_CLIENT = :ID FETCH FIRST 1 ROW ONLY',
                ],
                'ok' => 3,
                'pourquoi' => 'Db2 s’arrête à la première ligne trouvée, au lieu de tout parcourir pour compter ou trier.',
            ],
            [
                'q' => 'Un batch coûteux produit un fichier que plus personne n’utilise. Quelle action apporte le gain le plus fort ?',
                'o' => ['Le supprimer.', 'Optimiser ses requêtes SQL.', 'Le lancer une fois par semaine au lieu de chaque jour.', 'Le décaler hors des heures de pointe.'],
                'ok' => 0,
                'pourquoi' => 'Cinq questions dans l’ordre : utile ? moins ? moins souvent ? mieux ? plus tard ? Supprimer rapporte plus qu’optimiser.',
            ],
        ],
    ],
];
