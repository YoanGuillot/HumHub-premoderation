[English](README.md) · **Français**

Developpé par la Communauté des Communes de la Haute-Saintonge.

# Pré-modération des publications (HumHub 1.19)

Dans tous les espaces, les **publications, événements du calendrier et sondages** des membres ne sont plus
publiés directement : ils sont mis **en attente de validation**. Seuls les modérateurs peuvent les publier.

## Fonctionnement

- Un membre crée normalement sa publication, son événement ou son sondage.
  Le contenu passe en **attente de validation** (badge « En attente de validation » ; techniquement, le module utilise l'état « brouillon » de HumHub) : seuls l'auteur et les modérateurs le voient.
- Les modérateurs reçoivent une notification et trouvent la liste dans le menu de l'espace :
  **« Contenus à valider (n) »**. Pour chaque publication :
  - **Valider et publier** : la publication devient visible de tous (notifications habituelles envoyées à ce moment) ;
  - **Ouvrir / modifier** : le modérateur peut corriger le texte avant de valider (menu « Modifier » de la publication) ;
  - **Ne pas valider** (motif facultatif) : l'auteur est prévenu, le contenu reste invisible des autres (badge « Non validé »),
    l'auteur peut le modifier puis cliquer sur « Publier le brouillon » pour le soumettre à nouveau.
- Les modérateurs publient directement, sans validation.

**Qui est prévenu ?** Seuls les membres au rôle « Modérateur » de l'espace reçoivent la notification « à valider »
(pas les administrateurs système, ni les administrateurs ou le propriétaire de l'espace). Si l'espace n'a aucun modérateur,
ce sont l'administrateur et le propriétaire de l'espace qui sont prévenus, pour qu'aucune demande ne soit ignorée.
Tous les administrateurs et le propriétaire de l'espace peuvent quand même valider depuis « Contenus à valider ».

**Qui est modérateur ?** Toute personne ayant le droit « Gérer le contenu » dans l'espace
(propriétaire, administrateurs, modérateurs de l'espace) et les administrateurs système.

## Espaces exemptés

*Administration > Modules > Pré-modération > Configurer* : choisir les espaces où les membres publient directement.
Partout ailleurs, la validation reste obligatoire. Seuls les administrateurs système gèrent cette liste (les propriétaires
d'espace ne peuvent pas s'exempter eux-mêmes). Un contenu déjà en attente dans un espace qui devient exempté reste en attente
jusqu'à sa validation ; l'entrée de menu « Contenus à valider » reste visible tant qu'il en reste.

## Installation

1. Télécharger le dépôt (*Code → Download ZIP*, ou `git clone`) et le copier dans `protected/modules/`. **Le dossier doit s'appeler exactement `premoderation`** : le renommer (ex. `HumHub-premoderation-main` → `premoderation`) avant d'activer le module.
   Avec git : `git clone https://github.com/YoanGuillot/HumHub-premoderation.git premoderation`
2. Activer le module : *Administration > Modules*, ou en ligne de commande :
   `php protected/yii module/enable premoderation`
   (la table `premoderation_pending` est créée à l'activation).
3. Vérifier que le traitement de la file de tâches HumHub tourne (cron `queue/run`), comme pour toutes les notifications.

Pour désactiver : désactiver le module. Les publications encore en brouillon restent des brouillons de leurs auteurs.

## Limites connues

- Sont soumis à validation : les publications, les événements du calendrier et les sondages.
  Les commentaires, fichiers, tâches, etc. restent directs. La liste est dans `moderatedModels` (`Module.php`).
- La **modification d'un contenu déjà publié** n'est pas soumise à validation.
- Les événements récurrents n'ont pas été testés.
- Les membres ne peuvent plus **programmer** une publication (elle partirait sans validation).
- Le module s'applique à tous les espaces, sauf ceux que l'administrateur exempte (voir « Espaces exemptés »).
- Le contenu en attente est affiché avec le badge « En attente de validation » ; prévenez les membres dans la description de l’espace.

## Statut et licence

Version **bêta**, publiée sous licence AGPL-3.0-only. Auteur : Yoan Guillot. Retours et contributions bienvenus via les « Issues » du dépôt.

## Test

Testé sur HumHub 1.19.4/1.19.5 avec Calendrier 1.9.9 et Sondages 1.5.2 (instance locale) : mise en attente, invisibilité pour les autres membres,
blocage de l'auto-publication, validation, refus, re-soumission, notifications, entrée de menu et rendu
de la page de validation. Les actions du contrôleur (boutons) n'ont pas été testées en navigateur.
