-- Migration: Ajouter le statut 'retour_demandé' pour les retours en attente de validation
-- Date: 2026-03-11
-- Raison: Permettre à l'admin de valider les retours avant qu'ils soient considérés comme effectifs

ALTER TABLE emprunts 
MODIFY COLUMN statut ENUM(
    'en_attente',
    'en_cours',
    'en_retard',
    'rendu',
    'retour_demande',
    'perdu'
) NOT NULL DEFAULT 'en_cours';
