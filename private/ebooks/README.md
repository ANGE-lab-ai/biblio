# Dossier sécurisé des ebooks

Ce dossier contient les fichiers PDF/ePub des livres numériques.
L'accès direct est bloqué via `.htaccess`.

Les fichiers sont servis exclusivement via l'endpoint sécurisé `/livres/{id}/lire`,
qui vérifie que l'utilisateur est connecté avant d'envoyer le fichier.

## Convention de nommage
- Nommer le fichier avec l'ID du livre : ex `livre_42.pdf`
- Renseigner le chemin dans la colonne `fichier_numerique` de la table `livres`
  - Exemple : `/private/ebooks/livre_42.pdf`
