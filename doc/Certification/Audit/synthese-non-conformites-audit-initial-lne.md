# Synthèse des non-conformités — audit initial LNE

## 1. Objet et périmètre

Ce document synthétise les non-conformités relevées lors de l'audit initial du système de caisse Dolibarr et les réponses apportées par DoliCloud. Il ne remplace pas les fiches de non-conformité et ne vaut pas clôture de celles-ci.

- **Projet LNE :** 25-760 ;
- **Système audité :** Dolibarr, module « Journaux inaltérables 2 », version 2.X.Y avec X >= 0 et Y >= 0 ;
- **Dates de l'audit :** 1er juin 2026 pour la robustesse à distance, puis du 3 au 5 juin 2026 pour les évaluations documentaire, fonctionnelle et organisationnelle ;
- **Référentiel des exigences de conformité:** certification des systèmes de caisse, révision 1.8 ;
- **Documentation du système audité:** fichier dans `doc/Certification/*.odt` ;
- **Sources :** rapport `Audit_initial_Dolibarr - Audit Initial.pdf` et fiches `Fiches NC - réponses DoliCloud.docx`.

Les statuts indiqués ci-dessous reflètent uniquement le contenu de ces deux documents.

## 2. Synthèse générale

Le rapport annonce **15 non-conformités par domaine**, mais contient **13 fiches distinctes** : les fiches **5-2026** et **R26-4** relèvent chacune de deux domaines et sont donc comptées deux fois dans le bilan par domaine.

| Domaine de suivi | Nombre | Fiches concernées |
| --- | ---: | --- |
| Documentaire | 4 | 1-2026, 2-2026, 5-2026, R26-6 |
| Fonctionnelle | 4 | 3-2026, 4-2026, 5-2026, R26-4 |
| Robustesse | 5 | R26-1, R26-2, R26-3, R26-4, R26-5 |
| Qualité (SMC) | 2 | 6-2026, 7-2026 |
| **Total des occurrences par domaine** | **15** | **13 fiches distinctes** |

Autres constats principaux :

- **2 fiches sont explicitement qualifiées de majeures** : 1-2026 et 2-2026 ;
- **2 fiches sont explicitement qualifiées de mineures** : 6-2026 et 7-2026 ;
- **9 fiches ne précisent pas de gravité** dans leur en-tête ; cette absence ne doit pas être interprétée comme une qualification de mineure ;
- à la date du rapport, le responsable d'audit coche **« certification impossible »**. Il s'agit d'une recommandation et non de la décision finale du LNE ;
- l'argumentaire du responsable d'évaluation est favorable aux actions proposées (« Actions satisfaisantes et planning cohérent »), mais précise que **leur efficacité sera appréciée lors du prochain audit** ;
- **8 fiches** portent la mention « Terminé » ou « Corrigé » ; **5 fiches** ont encore une échéance de développement à J+7 ou J+15 ;
- la case **« Les actions proposées sont à vérifier »** est cochée sur 10 fiches. Sur les fiches **4-2026**, **R26-1** et **R26-5**, aucune des deux cases de bilan n'est cochée ;
- **aucune fiche ne coche la case « La non-conformité est levée »**.

## 3. Détail des fiches et des actions déclarées

| Fiche et pages du rapport | Domaine et exigence | Gravité | Constat synthétique | Action déclarée et état dans les sources |
| --- | --- | --- | --- | --- |
| **1-2026** (p. 85-86) | Documentaire — 4.1 | Majeure | Documentation incomplète : mise à jour et livraison, sauvegardes et responsabilités, supervision, distinction intégrateurs/utilisateurs ; mention d'une clôture hebdomadaire non implémentée. | Procédure déplacée et enrichie dans le dossier de maintenance, dossier d'exploitation complété et mention de clôture hebdomadaire supprimée. **Terminé le 19/06/2026 ; actions à vérifier.** |
| **2-2026** (p. 87-88) | Documentaire — 4.1 et 4.19 | Majeure | Libellés et méthodes de calcul des totaux cumulatifs et récapitulatifs incohérents entre l'archive, le guide fiscal et les spécifications. | Harmonisation des documents, écrans et archives avec les libellés « Total de la période » et « Total perpétuel » (FIX #223). **Terminé le 19/06/2026 ; actions à vérifier.** |
| **3-2026** (p. 89-90) | Fonctionnelle — 4.6 | Non indiquée | Les fonctions « Réouvrir » et « Supprimer » permettent des écritures sur une période clôturée. | Blocage du trigger, suppression des fonctions d'écran devenues inutilisables et ajout d'un message sur le caractère irréversible (FIX #38911). **Développement annoncé à J+7 après retour ; actions à vérifier.** |
| **4-2026** (p. 91-92) | Fonctionnelle — 4.9 | Non indiquée | Les tickets provisoires incrémentent le compteur des tickets définitifs ; le premier ticket définitif est donc incorrectement marqué « duplicata ». | Correction de l'incrémentation dans `receipt.php` (commit `0c72f82`). **Terminé le 19/06/2026 ; argumentaire favorable, cases de bilan non cochées.** |
| **5-2026** (p. 93-94) | Documentaire + Fonctionnelle — 4.9, 4.15 et 4.19 | Non indiquée | Impossible de distinguer sans ambiguïté les opérations TakePOS de celles du back-office dans les journaux et justificatifs. | Écran et filtres revus, TakePOS défini comme vue par défaut, guide utilisateur complété et total perpétuel du point de vente isolable (FIX #38913). **Terminé le 19/06/2026 ; actions à vérifier.** |
| **6-2026** (p. 95) | Qualité (SMC) — 3.5 | Mineure | La fréquence de contrôle du package enregistrée dans Digiquali (365 jours) est incohérente avec le contrôle réel avant chaque release. | Clarification du délai maximal avant alerte et passage de cette alerte à 180 jours (FIX #224). **Terminé le 18/06/2026 ; actions à vérifier.** |
| **7-2026** (p. 96) | Qualité (SMC) — 3.8 | Mineure | Le client ne dispose pas des informations sur le processus de mise à jour ni sur les responsabilités de l'utilisateur et de l'hébergeur. | Ajout d'un chapitre dédié dans le guide utilisateur (FIX #223). **Terminé le 19/06/2026 ; actions à vérifier.** |
| **R26-1** (p. 97-99) | Robustesse — 8, inaltérabilité | Non indiquée | Sur une installation hébergée et maintenue par l'assujetti, le secret protégeant la clé HMAC est stocké en clair et accessible à un administrateur du serveur. | Solution **A** : engagement juridique et déclaration du SIREN de l'intégrateur externe. Si elle est jugée insuffisante, complément **B** : composant binaire non open source pour obfusquer la clé, ou **C** : récupération de la clé par API auprès d'un tiers. **Arbitrage préalable nécessaire ; développement visé à J+15 après retour LNE ; cases de bilan non cochées.** |
| **R26-2** (p. 99-101) | Robustesse — 8, inaltérabilité | Non indiquée | Utilisation de `str_shuffle`, `uniqid` et MD5, fonctions ou algorithmes obsolètes ou non adaptés à la cryptographie. | Remplacement par `bin2hex(random_bytes(32))` pour la génération de la clé HMAC (commit `47b7b0d`). **Terminé le 19/06/2026 ; actions à vérifier.** |
| **R26-3** (p. 102-103) | Robustesse — 8, inaltérabilité | Non indiquée | Au moins deux scénarios empêchent de détecter la suppression d'un élément en bout de chaîne : coupure avec le serveur distant et altération du flag sur ce serveur. | Stockage du flag ROWID/signature dans la base et dans la même transaction, contrôles à l'insertion, à la consultation et à l'archivage. Si R26-1 retient B ou C, conservation du serveur distant avec envoi transactionnel et protection contre l'effacement. **Développement visé à J+15 ; actions à vérifier ; dépendance à R26-1.** |
| **R26-4** (p. 103-105) | Fonctionnelle + Robustesse — 10, archivage | Non indiquée | Une suppression de la dernière ligne avant génération de l'archive n'y laisse aucune trace d'altération. | Contrôle du flag dès l'insertion puis lors de la consultation et de l'archivage, avec mention de chaîne rompue dans la signature, à l'écran ou dans l'archive. **Développement en cours, cible J+15 ; actions à vérifier.** |
| **R26-5** (p. 105-106) | Robustesse — 12, intégrité des archives | Non indiquée | Le contrôle d'intégrité et d'authenticité d'une archive échoue sur l'interface de l'assujetti. | Correction du lien invalide et du paramètre manquant dans `blockedlog_archives.php` (FIX #38912). **Corrigé ; argumentaire favorable, cases de bilan non cochées.** |
| **R26-6** (p. 107-108) | Documentaire — 20, périmètre fiscal | Non indiquée | La liste du périmètre fiscal omet plusieurs fichiers qui impactent les exigences 7 et 8. | Ajout de `modBlockedLog.class.php` et `cashcontrol.class.php`, déplacement de fonctions, suppression de code devenu inutilisé et justification des exclusions de `check.php` et `step1.php` ; trois commits cités. **Cible J+7 ; actions à vérifier ; exclusion de `step1.php` liée au choix retenu pour R26-1.** |

## 4. Points d'attention et dépendances

1. **Arbitrer R26-1 en priorité.** Le rapport demande une attention particulière sur cette fiche. Le choix entre la solution A seule et les combinaisons A+B ou A+C conditionne notamment l'architecture retenue pour R26-3 et le traitement de `step1.php` dans R26-6.
2. **Finaliser et prouver la détection des suppressions en bout de chaîne.** R26-3 et R26-4 portent sur le cœur de l'exigence d'inaltérabilité : les tests devront couvrir coupure réseau, altération ou effacement du flag, suppression de la dernière ligne, consultation et génération d'archive.
3. **Finaliser les cinq fiches sans mention « Terminé » ou « Corrigé »** : 3-2026, R26-1, R26-3, R26-4 et R26-6.
4. **Fournir les preuves d'efficacité des huit corrections déjà déclarées terminées ou corrigées.** Une action jugée satisfaisante sur le plan documentaire ne démontre pas encore son efficacité en conditions réelles.
5. **Obtenir une clôture formelle.** À ce stade documentaire, aucune fiche n'est cochée « non-conformité levée » et le responsable d'évaluation renvoie l'appréciation de l'efficacité au prochain audit.

## 5. Conclusion

Les réponses DoliCloud couvrent les 13 fiches avec des corrections documentaires, fonctionnelles et techniques, et le responsable d'évaluation les juge satisfaisantes avec un planning cohérent. La certification reste néanmoins conditionnée par la finalisation des développements encore planifiés, par l'arbitrage de R26-1, par la démonstration de l'efficacité des corrections et par la levée formelle des non-conformités par le LNE.

---

*Sources : `Audit_initial_Dolibarr - Audit Initial.pdf`, notamment pages 2-3 et 85-108 ; `Fiches NC - réponses DoliCloud.docx`, fiches 1-2026 à 7-2026 et R26-1 à R26-6, document modifié le 23/06/2026.*
