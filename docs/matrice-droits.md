# Matrice des droits — NotaGest

Les droits sont contrôlés de deux façons :

1. **Les routes** (`routes/web.php`) : middleware `role:...` de spatie/laravel-permission.
   Si le rôle ne correspond pas → **erreur 403**.
2. **Le compte actif** : le middleware `CheckActive` déconnecte un compte désactivé (`users.is_active = 0`).

Légende : ✅ autorisé · ❌ interdit (403) · 👁️ lecture seule / seulement ses propres données

## Tableau rôle × action

| Module | Action | Notaire | Secrétaire | Client |
|---|---|:-:|:-:|:-:|
| **Accueil** | Tableau de bord (selon le rôle) | ✅ | ✅ | ✅ |
| | Changer de langue (FR / EN / AR) | ✅ | ✅ | ✅ |
| **Clients** (Mounir) | Lister, créer, modifier, désactiver | ✅ | ✅ | ❌ |
| **Dossiers** (Mounir) | Lister, créer, modifier | ✅ | ✅ | ❌ |
| | Archiver un dossier signé | ✅ | ❌ | ❌ |
| | Ajouter / modifier / retirer une partie | ✅ | ✅ | ❌ |
| **Espace client** (Mounir) | Voir ses dossiers | ❌ | ❌ | 👁️ |
| **Pièces** (Marieme) | Demander des documents | ✅ | ✅ | ❌ |
| | Déposer une pièce | ❌ | ❌ | ✅ |
| | Vérifier / valider une pièce | ✅ | ✅ | ❌ |
| | Télécharger une pièce | ✅ | ✅ | 👁️ |
| **Paiements** (Doha) | Enregistrer, annuler, imprimer un reçu | ✅ | ✅ | ❌ |
| | Voir ses paiements et reçus | ❌ | ❌ | 👁️ |
| **Équipements** (Doha) | Inventaire, déclarer un incident, consommables | ✅ | ✅ | ✅ * |
| | Décider d'un incident, clôturer une intervention | ✅ | ❌ | ❌ |
| **Personnel** (Abdelhadi) | Lister, ajouter, modifier, sortie d'un employé, salaires | ✅ | ❌ | ❌ |
| **Absences** (Abdelhadi) | Lister, ajouter, accorder / refuser | ✅ | ❌ | ❌ |
| **Paie** (Abdelhadi) | Créer, primes / retenues, valider, payer | ✅ | ❌ | ❌ |
| **Comptes** (Abdelhadi) | Lister, créer, activer / désactiver, inviter un client | ✅ | ❌ | ❌ |

\* Les routes équipements sont seulement dans le groupe `auth` (pas de `role:`), donc un client
connecté peut aussi y accéder. À corriger par Doha si ce n'est pas voulu (`role:notaire|secretaire`).

## Groupes de routes

| Groupe | Modules |
|---|---|
| `auth` | tableau de bord, profil, équipements |
| `role:notaire` | personnel (`/employes`), absences (`/absences`), paie (`/paie`), comptes (`/comptes`), décision d'incident, clôture d'intervention |
| `role:notaire\|secretaire` | clients, dossiers, participations, demandes de documents, paiements |
| `role:client` | espace client, ses paiements, ses documents |

## Test rapide

Connecté avec `secretaire@notagest.test` / `password`, aller sur `/employes` → **403**.
