# Lettre d'information (newsletter) : guide d'utilisation

Ce guide explique comment proposer une lettre d'information sur votre blog Dotclear avec l'extension newsletter : recueillir des abonnés, rédiger une lettre avec vos derniers billets et l'envoyer.

> Cette extension convient aux petites listes, quelques centaines d'abonnés au plus. Les courriels partent par la fonction mail du serveur, par petits groupes, depuis une page de l'administration qui doit rester ouverte. Pour une grosse liste, utilisez un service ou un logiciel spécialisé dans l'envoi de lettres.

## Sommaire

1. [Installer l'extension](#installer-lextension)
2. [Régler l'extension](#régler-lextension)
3. [Gérer les abonnés](#gérer-les-abonnés)
4. [Rédiger une lettre](#rédiger-une-lettre)
5. [Envoyer une lettre](#envoyer-une-lettre)
6. [Côté visiteurs](#côté-visiteurs)
7. [Widgets et templates](#widgets-et-templates)
8. [Bon à savoir](#bon-à-savoir)

## Installer l'extension

Installez newsletter depuis le dépôt de plugins ou à partir de son archive, comme toute extension Dotclear. Le serveur doit pouvoir envoyer des courriels.

La version 4 est une réécriture complète de l'ancienne extension de Benoit de Marne, sans reprise des données. Si une version 3 est déjà installée, l'installation est refusée avec un message. Désinstallez d'abord l'ancienne version avec ses données, avec l'extension **Uninstaller** : table, réglages et numéro de version de newsletter. La version 4 s'installe ensuite d'elle-même. Les anciennes lettres restent dans la base, comme des billets.

## Régler l'extension

Ouvrez le menu **Blog › Lettre d'information**, puis le lien **Réglages**. Cette page est réservée aux administrateurs du blog.

![Réglages de l'extension](img/reglages.png)

La page est divisée en quatre blocs.

* **Activation** : cochez « Activer les lettres d'information sur ce blog ». Tant que ce n'est pas fait, la page d'abonnement, les widgets et l'envoi ne fonctionnent pas. L'adresse de la page d'abonnement est rappelée en dessous.
* **Courriels** :
  * le nom et l'adresse de l'expéditeur : par défaut, le nom du blog et l'adresse d'envoi de Dotclear. Utilisez une adresse du domaine du blog, sinon les courriels risquent d'être classés comme indésirables ;
  * « Abonnements sans confirmation par email » : à éviter, car n'importe qui pourrait alors abonner l'adresse de quelqu'un d'autre.
* **Billets dans les lettres** :
  * le contenu des billets : *Titre seulement*, *Chapô (ou contenu)* ou *Chapô et contenu* ;
  * la longueur maximale du texte. Avec 0, le contenu est repris en entier, avec sa mise en forme ;
  * la catégorie des billets proposés pour une nouvelle lettre ;
  * le style des lettres (CSS). « Rétablir le style par défaut » annule vos modifications.
* **Pages publiques** : le texte affiché au-dessus du formulaire d'abonnement, et le nombre de lettres par page des archives.

Cliquez sur **Enregistrer**.

## Gérer les abonnés

Le lien **Abonnés** affiche la liste des abonnés du blog.

![Liste des abonnés](img/liste-abonnes.png)

Un abonné a l'un de ces états :

* *Actif* : il reçoit les lettres ;
* *En attente* : il n'a pas encore confirmé son adresse ;
* *Suspendu* : mis de côté par un administrateur, il ne reçoit rien ;
* *Désactivé* : ne reçoit rien non plus.

Le bloc « Afficher les filtres et options d'affichage » permet de chercher une adresse, de filtrer par état et de régler le tri et le nombre d'abonnés par page.

Cochez des abonnés puis choisissez une **action** : changer leur état, renvoyer une demande de confirmation aux abonnés en attente, ou les supprimer.

Le bouton **Exporter ces abonnés (CSV)** télécharge les abonnés de la liste, avec les filtres en cours, dans un fichier lisible par un tableur.

### Ajouter des abonnés

Cliquez sur **Ajouter des abonnés**.

![Ajouter des abonnés](img/ajouter-abonnes.png)

Collez les adresses, une par ligne, ou n'importe quel texte qui en contient (un export CSV par exemple). Les adresses invalides ou déjà abonnées sont ignorées.

Choisissez l'état des nouveaux abonnés :

* *En attente*, avec la case « Envoyer une demande de confirmation » : chaque abonné reçoit un courriel avec un lien pour confirmer ;
* *Actif* : seulement pour des personnes qui ont accepté de recevoir votre lettre.

## Rédiger une lettre

Le lien **Lettres** affiche la liste des lettres, avec leur nombre de billets et la date de leur dernier envoi.

![Liste des lettres](img/liste-lettres.png)

Cliquez sur **Nouvelle lettre**.

![Nouvelle lettre](img/nouvelle-lettre.png)

* Le **sujet** sera l'objet du courriel et le titre de la lettre sur le blog.
* Le **contenu** se rédige avec l'éditeur habituel. Il contient au départ trois mots-clés, remplacés à l'envoi :
  * `LINK_VISU_ONLINE` : un lien pour lire la lettre sur le blog ;
  * `LISTPOSTS` : les billets de la lettre ;
  * `USER_DELETE` : le lien pour se désabonner. Si vous l'enlevez, il est quand même ajouté à la fin de la lettre.

  Ajoutez votre propre texte autour, par exemple un mot d'introduction avant la liste des billets.
* Les **billets de la lettre** : pour une nouvelle lettre, les billets publiés depuis la dernière lettre envoyée sont présélectionnés. Utilisez les touches Ctrl ou Maj pour changer la sélection.

Cliquez sur **Enregistrer**. Ensuite, chaque billet de la lettre a une case : décochez-la pour retirer le billet. La liste en dessous permet d'en ajouter d'autres.

![Billets d'une lettre](img/billets-lettre.png)

Seuls les billets publiés et sans mot de passe apparaissent dans la lettre.

Le bouton **Prévisualiser** montre la lettre telle qu'elle sera sur le blog.

## Envoyer une lettre

Sous le formulaire, le bloc **Envoyer la lettre** apparaît une fois la lettre enregistrée.

![Envoyer la lettre](img/envoi.png)

1. Envoyez d'abord un **test** à votre adresse pour vérifier la lettre. Dans un test, le lien de désabonnement ne fonctionne pas.
2. Cliquez sur **Envoyer à … abonnés** et confirmez.
3. Les courriels partent par groupes de 20 : gardez la page ouverte jusqu'au message de fin. La progression s'affiche sous le bouton.

Si l'envoi est interrompu (page fermée, erreur du serveur de courriel), les boutons **Reprendre l'envoi** et **Arrêter l'envoi** apparaissent à la place. Une reprise n'envoie la lettre qu'aux abonnés qui ne l'ont pas encore reçue.

Une lettre envoyée est publiée sur le blog. Voici ce que reçoivent les abonnés :

![Lettre reçue par un abonné](img/courriel.png)

Chaque courriel contient une version mise en forme et une version texte. Il donne aussi aux logiciels de messagerie un lien de désabonnement « en un clic ».

Il faut la permission de publier des billets pour envoyer une lettre.

## Côté visiteurs

### S'abonner

La page d'abonnement est à l'adresse `…/newsletter` de votre blog. Pensez à l'ajouter à votre menu, ou utilisez le widget d'abonnement.

![Page d'abonnement](img/public-abonnement.png)

Le visiteur saisit son adresse et choisit *S'abonner* ou *Se désabonner*.

![Message après l'abonnement](img/public-merci.png)

Il reçoit un courriel avec un lien de confirmation. Son abonnement devient actif quand il suit ce lien, puis il reçoit un courriel de bienvenue.

Les messages affichés ne disent jamais si une adresse est déjà abonnée. Un même courriel n'est pas envoyé plus d'une fois toutes les 10 minutes à une adresse, et un champ invisible piège les robots.

### Se désabonner

Chaque lettre se termine par un lien de désabonnement. Ce lien affiche une page de confirmation : l'abonné est supprimé quand il clique sur **Se désabonner**.

![Désabonnement](img/public-desabonnement.png)

Depuis la page d'abonnement, *Se désabonner* envoie un courriel avec ce même lien. Ainsi, personne ne peut désabonner l'adresse de quelqu'un d'autre.

### Lire les lettres

Les lettres envoyées sont rassemblées à l'adresse `…/newsletters` de votre blog.

![Archives des lettres](img/public-archives.png)

Chaque lettre a sa propre page, avec ses billets.

![Une lettre sur le blog](img/public-lettre.png)

## Widgets et templates

Deux widgets sont disponibles dans **Blog › Widgets** :

* **Lettre d'information : abonnement** : le formulaire d'abonnement, ou un simple lien vers la page d'abonnement ;
* **Lettre d'information : dernières lettres** : les dernières lettres envoyées, avec un lien vers les archives.

Les pages publiques utilisent les templates `newsletter.html`, `newsletter-letter.html` et `newsletter-letters.html`, que votre thème peut remplacer. Ils utilisent ces balises :

* `{{tpl:NewsletterForm}}` : le formulaire d'abonnement ;
* `{{tpl:NewsletterMessage}}` : le message après une demande ;
* `{{tpl:NewsletterURL}}` et `{{tpl:NewslettersURL}}` : les adresses de la page d'abonnement et des archives ;
* `{{tpl:NewsletterLetterContent}}` : le contenu d'une lettre, avec ses billets.

## Bon à savoir

* Un utilisateur qui n'est pas administrateur de contenu peut gérer les lettres avec la permission « gérer les lettres d'information », en plus de celle de rédiger des billets.
* Les abonnés sont inclus dans l'export complet ou par blog de l'extension Import / Export.
* À la désinstallation, la table des abonnés et les réglages peuvent être supprimés. Les lettres restent, comme des billets.
