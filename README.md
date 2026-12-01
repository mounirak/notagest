# NotaGest

NotaGest est un projet de Master ISI à l’Université Cadi Ayyad de Marrakech (2026–2027). Il vise à centraliser les clients, les dossiers, les actes, les pièces justificatives et les paiements d’une étude notariale.

Le dépôt est initialisé. Les fonctionnalités ci-dessous reprennent le périmètre prévu par le cahier des charges.

## Fonctionnalités prévues

| Références | Module | Fonctionnalités |
| --- | --- | --- |
| F1–F3 | Authentification et rôles | Connexion et déconnexion par e-mail et mot de passe. Création et désactivation des comptes par le notaire, attribution des rôles et contrôle des accès. |
| F4–F6 | Clients | Ajout, modification et consultation des personnes physiques et morales. Recherche par nom, CIN ou ICE et consultation des dossiers associés. |
| F7–F11 | Dossiers et pièces | Référence unique générée automatiquement, type, objet et clerc responsable. Association des clients avec leur qualité, filtres par statut, type et responsable, et gestion des pièces PDF et images. |
| F12–F14 | Actes | Génération depuis un modèle prérempli, modification, soumission, validation, passage au statut signé et export PDF. |
| F15–F17 | Paiements et tableau de bord | Saisie du montant, de la date et du mode de paiement. Affichage du total payé et du solde, reçus PDF, dossiers par statut et paiements du mois. |

**Hors périmètre** — signature électronique, paiement en ligne, comptabilité complète et échanges avec l’administration.

## Acteurs

| Rôle | Responsabilités |
| --- | --- |
| Notaire | Administre les comptes, valide les actes, les marque comme signés et consulte les données et le tableau de bord. |
| Clerc | Ouvre et suit les dossiers, renseigne les parties et les pièces, puis rédige les actes. |
| Secrétaire | Gère les fiches clients, dépose des documents et enregistre les paiements. |

## Règles de gestion

- **RG1** — Chaque dossier a un seul clerc responsable et au moins un client.
- **RG2** — Un client peut participer à plusieurs dossiers avec une qualité qui varie selon le dossier.
- **RG3** — Un dossier peut contenir plusieurs actes. Chaque acte appartient à un seul dossier.
- **RG4** — Seul le notaire valide et marque un acte comme signé. Un acte signé est verrouillé.
- **RG5** — L’archivage d’un dossier requiert la signature de ses actes et son paiement intégral.
- **RG6** — Un client lié à un dossier ne peut pas être supprimé.

Les statuts d’un dossier sont **ouvert**, **en cours**, **signé** et **archivé**.

## Stack prévue

- PHP 8.2, Laravel 11 en architecture MVC et MySQL.
- Blade et Bootstrap pour une interface responsive en français.
- Laravel Breeze pour l’authentification et Spatie Laravel Permission pour les rôles.
- Barryvdh Laravel DomPDF pour les actes et les reçus.

Le cahier des charges prévoit le hachage des mots de passe, le contrôle d’accès par rôle et le stockage privé des pièces. Les listes seront paginées. L’objectif de chargement est inférieur à deux secondes par page.

## Répartition des tâches

| Membre | Responsabilités |
| --- | --- |
| Abdelhadi | Initialisation de Laravel, authentification, rôles et comptes utilisateurs. |
| Mounir | Clients et dossiers. |
| Marieme | Actes, modèles, export PDF et pièces jointes. |
| Doha | Paiements, reçus, tableau de bord et design de l’interface. |

La conception de la base de données, les tests, le rapport et la soutenance sont des tâches communes.
