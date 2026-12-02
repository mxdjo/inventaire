# Inventaire du matériel ECK : cahier des charges pour Claude Code

Ce fichier décrit l'application à réaliser. Une **maquette fonctionnelle** (`maquette/inventaire-eck.html`, fichier unique) sert de référence pour les écrans et les comportements : lis-la en entier avant de commencer. La maquette n'est pas sécurisée (droits appliqués dans le navigateur, authentification factice) : tout ce qui est règle de sécurité ou règle métier doit être **réimplémenté côté serveur**.

Langue de l'interface, des messages et des exports : **français**. Fuseau horaire : Africa/Abidjan. Toutes les dates et heures de référence viennent du **serveur**, jamais du navigateur.

## 1. Contexte

L'équipe de gestion du patrimoine suit le matériel (mobilier et immobilier) de plusieurs centres ECK. Chaque matériel est placé sous la responsabilité du responsable de la coordination concernée. Environ une fois par trimestre (fréquence variable), l'équipe fait un inventaire : chaque responsable justifie son matériel et l'équipe le vérifie.

Objectifs : référentiel unique par centre, responsabilité nominative, inventaires périodiques structurés, traçabilité complète, exports Excel.

## 2. Stack

- **Laravel** (dernière version stable) avec **PostgreSQL**. Interface en Blade + Livewire + Tailwind, responsive (utilisation fréquente sur téléphone).
- Photos sur stockage objet compatible S3 (AWS S3), redimensionnées côté serveur.
- Exports Excel avec Laravel Excel (maatwebsite/excel).
- Tests avec Pest. Environnement de dev avec Docker Compose.
- Déploiement visé : AWS (EC2 ou ECS), configuration d'infrastructure en Terraform si pertinent. Propose avant de choisir.
- Si tu proposes un autre choix technique, justifie-le en quelques lignes et attends validation.

## 3. Rôles et droits

Deux rôles, appliqués par des **Policies Laravel** (jamais seulement par l'affichage) :

- **Administrateur** : voit tout. Crée les utilisateurs, les centres, enregistre et affecte le matériel, ouvre et clôture les inventaires, vérifie le matériel, consulte le journal et tous les transferts, exporte.
- **Responsable de coordination** : voit **uniquement** le matériel qui lui est affecté, ses transferts, et le journal de ses propres articles. Il justifie son matériel pendant un inventaire, signale un changement d'état (avec confirmation), transfère un article, accepte ou refuse un transfert reçu. Il ne peut ni ajouter, ni supprimer, ni voir le matériel des autres.

Seuls les administrateurs créent les centres et les comptes.

## 4. Modèle de données (à affiner)

- `users` : nom, identifiant, mot de passe haché, rôle, actif, doit_changer_mot_de_passe.
- `centres` : nom unique, créé par.
- `materiels` : centre, type (`mobilier`/`immobilier`), désignation, emplacement, responsable_id (nullable, affectation courante), quantité, état (`bon`/`pas_bon`), observations, date d'acquisition, photo, code (unique, nullable), enregistré_par, horodatages, suppression logique (corbeille).
- `affectations` : historique (matériel, de, à, date, effectué par).
- `transferts` : matériel, expéditeur, destinataire, motif, statut (`en_attente`/`accepte`/`refuse`/`annule`), demandé par, dates, réponse.
- `inventaires` : nom, périmètre (un centre ou tous), échéance, statut (`ouvert`/`clos`), séparation_des_tâches (booléen), ouvert par, clôturé par et dates.
- `inventaire_lignes` : inventaire, matériel, **copie figée** des champs du matériel à la clôture, justification du responsable (statut, commentaire, auteur, date), vérification de l'équipe (statut, état constaté, commentaire, auteur, date).
- `journal` : horodatage serveur, acteur, action, détail, matériel (nullable), responsable concerné au moment de l'événement, drapeau d'alerte. **Table en ajout seul**.

## 5. Règles métier (toutes vérifiées côté serveur)

**Enregistrement d'un matériel**
- Dès l'ouverture de « Ajouter du matériel », le **Centre ECK** est la première information demandée, **une seule fois par session** : il devient l'espace de travail de l'administrateur. Un bouton en haut à droite permet d'en changer. Le formulaire reste ouvert après chaque enregistrement pour la saisie en série et conserve type, emplacement, responsable et date.
- Champs : type, désignation (liste déroulante avec autocomplétion dès 3 caractères, liste fournie par Mario), emplacement, responsable (utilisateur), quantité (≥ 1), état, observations, date d'acquisition, photo (plusieurs fichiers possibles à la sélection, **une seule conservée**), auteur de la saisie (automatique).

**Modification du nom**
- La désignation d'un article n'est modifiable **que pendant 1 heure** après son premier enregistrement, par un administrateur. Au-delà, refus côté serveur. Journaliser l'ancien et le nouveau nom.

**Changement d'état**
- Toujours avec une étape de **confirmation**. Journalisé. Un passage en « bon » par un responsable déclenche une alerte dans le journal.

**Transferts**
- Un responsable (ou un administrateur) demande le transfert d'un article vers un autre utilisateur. L'article reste sous la responsabilité de l'expéditeur **jusqu'à l'acceptation** par le destinataire.
- Le destinataire accepte ou refuse. L'expéditeur peut annuler tant que rien n'est accepté. Un seul transfert en attente par article.
- Si l'article a changé de responsable ou a été supprimé entre-temps, le transfert devient invalide automatiquement.
- L'administrateur voit tous les transferts (filtres par statut et par personne, export Excel).

**Inventaires**
- Un seul inventaire ouvert à la fois. À l'ouverture : nom, périmètre, échéance facultative, option de séparation des tâches (activée par défaut).
- Pendant l'inventaire : le responsable justifie chaque article (présent, absent, endommagé ; commentaire obligatoire sinon). L'équipe vérifie (statut constaté, état constaté, commentaire obligatoire en cas d'anomalie). Un article « endommagé » passe en « pas bon ».
- **Séparation des tâches** : un administrateur ne peut pas vérifier un article qu'il a enregistré ou affecté.
- **Écart** : si la justification diffère de la vérification, l'article est marqué en écart (affiché et exporté).
- **Gel à la clôture (irréversible)** : à la clôture, une copie figée de chaque article du périmètre est écrite dans `inventaire_lignes`. Un inventaire clos ne peut plus être modifié, et son rapport ne change plus quelles que soient les modifications ultérieures du matériel. Les lignes d'un inventaire clos sont en lecture seule (bloqué au niveau applicatif **et** en base).
- Rapport Excel par inventaire : résultat par article (Conforme, Anomalie, Non vérifié), justification, vérification, écart.

**Journal et alertes**
- Journalise tout : création, renommage, état, affectation, transferts, justification, vérification, suppression, génération de code, création et suppression de comptes, création de centres, ouverture et clôture d'inventaire, exports.
- Le journal est en **ajout seul** : aucune modification ni suppression possible depuis l'application. L'horodatage vient du serveur.
- Alertes : suppressions, passage en « bon » par un responsable, justifications « absent » ou « endommagé ». Filtre « alertes seulement ». Filtres par responsable et recherche. Export Excel.

**Codes de matériel**
- Chaque matériel reçoit un code unique. **La nomenclature sera fournie par Mario** : implémente un `CodeGenerator` configurable (motif, séparateurs, compteur par centre et par type), avec contrainte d'unicité en base et attribution dans une transaction pour éviter les doublons. Prévoir la génération en masse des codes manquants (administrateur) et un QR code par article (étiquettes imprimables) qui ouvre la fiche.
- En attendant la nomenclature, utilise un motif provisoire et facile à remplacer.

## 6. Écrans (voir la maquette)

Connexion ; choix du centre (admin) ; liste du matériel avec filtres (centre, type, recherche) et export ; ajout de matériel ; fiche matériel avec journal déroulant ; **Mon matériel** (responsable : justification, changement d'état, transfert, transferts à accepter, historique des siens) ; Affectations (admin) ; Inventaires (liste, détail, ouverture, vérification, clôture, rapport) ; Journal ; Transferts ; Utilisateurs (création, rôle).

## 7. Exports Excel

Fonctionnalité **prioritaire**. Exports : liste du matériel filtrée (code, centre, type, désignation, emplacement, responsable, quantité, état, observations, date d'acquisition, affecté à, dernier inventaire, auteur, date), rapport d'inventaire, journal, transferts. Les noms de fichier contiennent le périmètre et la date.

## 8. Sécurité

- Authentification réelle (Laravel Fortify ou Breeze), mots de passe hachés (Argon2id ou bcrypt), **changement obligatoire à la première connexion**, changement de mot de passe possible, limitation des tentatives, expiration de session.
- **Aucun compte par défaut avec mot de passe connu.** Un premier administrateur est créé par une commande artisan.
- Autorisations par Policies et vérifiées sur chaque requête, y compris les exports (un responsable ne peut jamais obtenir le matériel d'un autre).
- Validation de toutes les entrées, protection CSRF, échappement des sorties, téléversements limités (type et taille), journal d'audit non modifiable.
- Sauvegardes automatiques de la base et des photos, avec une procédure de restauration testée.

## 9. Qualité

- Tests Pest pour chaque règle métier : délai d'1 heure, séparation des tâches, transferts (acceptation, refus, invalidité), gel des inventaires, visibilité par rôle, journal en ajout seul, unicité des codes.
- Seeders de démonstration (centres, comptes de test, quelques articles). Jamais en production.
- Code clair, commenté en français quand la règle métier n'est pas évidente. Un README avec installation, commandes et déploiement.

## 10. Méthode de travail

1. Lis la maquette et ce fichier, puis passe en **mode plan** : propose l'architecture, le schéma de base de données et un découpage par étapes. Attends la validation.
2. Étapes proposées : base et authentification, rôles et centres, matériel (ajout, liste, fiche, photo), affectations, journal, transferts, inventaires, exports Excel, codes et QR, sécurité et sauvegardes, déploiement.
3. À la fin de chaque étape : tests verts, courte démonstration de ce qui marche, puis attente de validation avant la suivante.
4. En cas d'ambiguïté, pose la question au lieu de deviner.

## 11. Points à confirmer avec Mario

- Nomenclature des codes de matériel.
- Liste des désignations pour l'autocomplétion.
- Liste des centres ECK et des premiers comptes.
- Hébergement exact (AWS, région) et nom de domaine.
- Valeur patrimoniale à suivre (prix, fournisseur, numéro de série, garantie) : à prévoir dès le schéma ou plus tard.
- Besoin d'utilisation hors connexion dans certains centres.
