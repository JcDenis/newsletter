# newsletter : conception

Pourquoi le plugin est construit ainsi. À lire avant de changer la conception, le modèle de données ou les permissions.

## Origine

Fork du plugin _Newsletter_ de Benoit de Marne (version 3.9.7 de 2015, Dotclear 2.7,
dépôt [kwonk/newsletter](https://github.com/kwonk/newsletter)), réécrit entièrement en version 4 pour Dotclear 2.40.

### Ce que faisait la version 3

* Abonnés dans la table `newsletter`, abonnement depuis une page publique et un widget, avec captcha (images GD).
* Lettres stockées comme billets de type `newsletter`, billets associés par une métadonnée posée sur les billets.
* Envoi manuel (Ajax depuis l'admin), automatique à la publication d'un billet, ou planifié par le plugin dcCron.
* Choix du format HTML ou texte par abonné, suspension du compte par l'abonné, environ 80 réglages
  (sujets et textes de chaque type de courriel, styles des liens…) sérialisés dans un seul réglage.
* Édition de fichiers CSS dans le dossier du plugin, copie de templates et de CSS dans le dossier du thème.

### Ce qui n'allait pas

* Sécurité :
  * liens de désabonnement, de suspension et d'activation avec la seule adresse en base64 :
    n'importe qui pouvait désabonner ou réactiver n'importe quelle adresse ;
  * formulaire public : désabonnement immédiat de n'importe quelle adresse ;
  * `unserialize()` du cookie `dc_passwd` (injection d'objets PHP) ;
  * services REST d'admin sans contrôle de permission, dont un qui envoyait un contenu quelconque à une adresse quelconque.
* Bugs : liens de désabonnement cassés dans les lettres (guillemet manquant), erreur fatale en PHP 8
  (`count()` sur une chaîne avec le filtre de sous-catégories), code de débogage qui lève une exception (`rendering_text`),
  messages publics qui révèlent si une adresse est abonnée.
* Envoi automatique de toute la lettre à tous les abonnés pendant la requête d'enregistrement d'un billet (délai dépassé).
* Dépendances mortes (dcCron) et API de Dotclear 2.7 (`$core`, `dcCore`, `$GLOBALS`) qui n'existent plus en 2.41.

## Ce que fait la version 4

Un blog propose une lettre d'information : les visiteurs s'abonnent et confirment leur adresse,
l'auteur rédige une lettre avec les billets à annoncer, l'envoie, et la lettre reste lisible sur le blog.

### Décisions

* **Lettres = billets** de type `newsletter` (comme avant, pour garder les lettres existantes) :
  éditeur, formats, statuts, URL, aperçu et recherche du cœur. Une lettre est publiée quand elle est envoyée.
* **Billets d'une lettre = métadonnées de la lettre** (`newsletter_post`, valeur = id du billet),
  et non plus des billets : les droits sur les métadonnées portent sur la lettre, pas sur les billets des autres auteurs.
* **Pas de migration depuis la version 3** (choix de l'auteur) : si la version 3 est installée, l'installation
  de la version 4 est refusée avec un message qui demande de la désinstaller avec ses données (plugin Uninstaller :
  table, réglages, version), et rien d'autre ne tourne sur les anciennes données (`My::isOldVersion()`).
  Après la désinstallation, la version 4 s'installe d'elle-même. Les anciennes lettres restent des billets de type `newsletter`.
* **Petites listes seulement** : envoi par la fonction mail du serveur, par petits groupes, depuis une page d'admin ouverte.
  Pour une grosse liste, un service ou un logiciel dédié (avertissement dans le README).
* **Jeton aléatoire par abonné** (champ `regcode`, 40 caractères hexadécimaux) dans tous les liens (confirmation,
  désabonnement).
* **Désabonnement** : un lien GET demande confirmation (les antivirus de messagerie suivent les liens),
  un POST désabonne (formulaire de la page, ou désabonnement en un clic des clients de messagerie, RFC 8058,
  avec les en-têtes `List-Unsubscribe` et `List-Unsubscribe-Post`). L'abonné désabonné est supprimé de la table.
* **Formulaire public** : abonnement ou demande d'un lien de désabonnement par courriel ; messages neutres
  (ne disent jamais si une adresse est abonnée) ; champ piège (honeypot) au lieu du captcha ;
  au plus un courriel par adresse toutes les 10 minutes (`requestdt`). Pas de session publique (règle des conventions).
* **Courriels multipart** (texte et HTML) au lieu du choix du format par abonné : chaque client affiche ce qu'il sait lire.
* **Envoi par petits groupes** (20 courriels par requête REST, enchaînées par la page d'admin) : pas de délai dépassé,
  envoi arrêtable et reprenable. Début de l'envoi en métadonnée de la lettre (`newsletter_sending`), dernier envoi
  par abonné (`lastsent`) : sont servis les abonnés actifs qui n'ont rien reçu depuis le début de l'envoi.
  Fin de l'envoi en métadonnée `newsletter_sent`. Dates en UTC.
* **Nouvelle lettre** : billets publiés depuis la dernière lettre envoyée (ou le dernier mois) présélectionnés,
  dans la catégorie choisie dans les réglages. Remplace l'envoi automatique.
* **Mots-clés** du contenu gardés de la version 3 (`LISTPOSTS`, `LINK_VISU_ONLINE`, `USER_DELETE`),
  `USER_SUSPEND` remplacé par rien. Lien de désabonnement ajouté à la fin s'il manque (obligatoire).
* **Réglages réduits** à l'essentiel (activation, expéditeur, confirmation, contenu et longueur des billets,
  catégorie proposée, style CSS des lettres, texte du formulaire, lettres par page des archives).
  Les textes des courriels système sont traduits, plus réglables. Le style par défaut n'est pas stocké :
  il suit les mises à jour du plugin.
* **Rien n'est écrit dans les dossiers du plugin ou du thème** : le style des lettres est un réglage,
  les templates du plugin peuvent être surchargés par le thème comme ceux du cœur.

### Options écartées

* Envoi automatique ou planifié : une lettre envoyée à tous sans relecture est risquée, et le planificateur dcCron
  n'existe plus. Piste pour plus tard : envoi par petits groupes déclenché côté public (comme les mises à jour
  de zoneclearFeedServer), à discuter.
* Captcha : peu accessible, fichiers temporaires publics ; remplacé par le champ piège et la limite par adresse.
* Suspension par l'abonné : peu utile, se désabonner puis se réabonner suffit. L'état « suspendu » reste pour l'admin.
* Migration des données de la version 3 : modèle trop différent pour peu d'installations, l'auteur préfère
  une désinstallation propre.
* Verrou de table pour calculer les ids : `LOCK TABLES` casse l'import et les contrôles de clés étrangères avec MySQL.

## Modèle de données

* Table `newsletter` : `subscriber_id` (unique pour tous les blogs), `blog_id`, `email` (en minuscules), `regcode` (jeton),
  `state` (`pending`, `enabled`, `suspended`, `disabled` pour les anciens désabonnements), `subscribed`, `lastsent`,
  `requestdt` (dates UTC).
* Billets de type `newsletter` ; métadonnées `newsletter_post`, `newsletter_sending`, `newsletter_sent`.
* Réglages du blog dans l'espace `newsletter`.

## Permissions

* Gérer les lettres et les abonnés : administrateur de contenu, ou permission « gérer les lettres d'information »
  avec la permission d'écrire des billets (les lettres sont des billets).
* Envoyer : en plus, permission de publier (une lettre envoyée est publiée).
* Réglages : administrateur du blog.

## Pour plus tard

* Guide d'utilisation en français avec captures (`docs/fr/`), à faire avant la première release.
* Outils pour ClaudetteMcp (lister les lettres, compter les abonnés), si utile.
