# NotaGest

NotaGest est un projet de Master ISI à l’Université Cadi Ayyad de Marrakech (2026–2027). L’application centralise le travail d’une étude notariale et donne à chaque client un accès aux éléments qui le concernent.

Les fonctionnalités ci-dessous décrivent le périmètre prévu par le cahier des charges de décembre 2026.

## Acteurs

| Rôle | Responsabilités et accès |
| --- | --- |
| Notaire | Gère les comptes et les droits, supervise les dossiers, valide les actes et publie les copies signées. Gère le personnel, les absences et la paie, décide des interventions sur le matériel et consulte les indicateurs du cabinet. |
| Secrétaire | Gère les clients, ouvre les dossiers, contrôle les pièces, prépare les actes et saisit les règlements. Tient l’inventaire et suit les incidents et tâches opérationnelles. |
| Client | Suit ses dossiers et notifications, dépose ses pièces et consulte les documents publiés à son intention, ses reçus et ses soldes. Pour une société, l’accès passe par un représentant habilité. |

Une fiche employé peut exister sans compte de connexion.

## Fonctionnalités prévues

| Références | Domaine | Périmètre |
| --- | --- | --- |
| F01 | Comptes | Connexion, création et désactivation des comptes, invitation client à usage unique et réinitialisation par lien temporaire. |
| F02–F07 | Gestion notariale | Fiches clients et parties, dossiers à référence unique, pièces versionnées, actes issus de modèles, règlements par partie, reçus PDF et archivage. |
| F08–F12 | Portail client et langues | Suivi des dossiers et actions attendues, dépôt de pièces et corrections, accès aux documents et soldes individuels, notifications et interface AR/FR/EN. |
| F13–F16 | Personnel et paie | Fiches employés, historique salarial, absences et congés, préparation, validation, règlement et régularisation de la paie mensuelle. |
| F17–F20 | Fournitures et équipements | Inventaire, historique des affectations, incidents, réparations, remplacements, réformes et mouvements de stock avec seuils d’alerte. |
| §6 | Tableaux de bord | Indicateurs notaire par mois et par date de consultation, tâches opérationnelles pour la secrétaire, suivi individuel pour le client. |

**Hors périmètre** — signature électronique, paiement en ligne, virements bancaires, déclarations sociales, comptabilité générale et échanges automatisés avec l’administration. Le notaire enregistre la date de signature physique dans l’application.

## Règles de gestion et qualité

- Un dossier a un notaire responsable et au moins une partie identifiée par sa qualité. Un dossier devient signé lorsqu’il contient au moins un acte et que tous ses actes sont signés. Le notaire peut l’archiver une fois son solde nul.
- Un acte signé est verrouillé. Les dépôts restent hors du répertoire public et chaque publication, consultation et téléchargement vérifie les droits de l’utilisateur. Chaque partie voit ses propres pièces et reçus.
- Les soldes reposent sur les règlements valides. Une annulation conserve la référence, le motif et l’auteur. La confidentialité des salaires individuels et agrégés est réservée au notaire.
- La paie possède une fiche unique par employé et par mois. Les interventions sur le matériel et les corrections financières restent traçables. Les sorties de consommables sont limitées au stock disponible.
- L’interface et les libellés suivent la langue du profil. L’arabe utilise le RTL. Les actes et pièces déposées conservent leur langue d’origine.
- La recette sur données fictives couvre le cloisonnement, les dépôts, l’intégrité financière, la traçabilité, les performances, le mobile et les langues, la restauration et la maintenance (NF01–NF09).

## Stack prévue

- PHP 8.2, Laravel 11 (MVC), MySQL, Blade et Bootstrap.
- Laravel Breeze et Spatie Laravel Permission pour l’authentification et les rôles, avec contrôle des autorisations par ressource côté serveur.
- Barryvdh Laravel DomPDF pour les actes et les reçus, avec vérification du rendu arabe dès le prototype.

### Traduction automatique des actes

NotaGest utilise un serveur LibreTranslate local pour compléter les traductions d’un acte en brouillon. Installez et démarrez le service avec les modèles français, anglais et arabe.

```powershell
python -m pip install libretranslate==1.11.0
$env:PYTHONUTF8 = '1'
libretranslate --host 127.0.0.1 --port 5000 --load-only fr,en,ar --update-models --disable-web-ui
```

L’adresse par défaut est `http://127.0.0.1:5000`. `LIBRETRANSLATE_URL` permet de choisir un autre port local. Dans la fiche d’un brouillon, **Traduire automatiquement** complète les champs manquants. Les identifiants, les références et les traductions déjà saisies sont conservés. Relisez les textes avant la validation.
- Laragon ou XAMPP pour l’environnement local. GitHub pour le code et [Jira NOTA](https://uca-team-wms2g2ec.atlassian.net/jira/software/projects/NOTA/boards/3/backlog) pour le suivi des tâches.

## Répartition proposée

| Membre | Périmètre |
| --- | --- |
| Abdelhadi | Socle Laravel, comptes, droits, personnel, absences et paie. |
| Mounir | Clients, dossiers, habilitations des parties et portail client. |
| Marieme | Actes, modèles, pièces versionnées, publication et essais PDF trilingues. |
| Doha | Paiements, reçus, inventaire, incidents et tableaux de bord. |

Toute l’équipe contribue aux traductions, au modèle de données, aux tests croisés et à la soutenance.
