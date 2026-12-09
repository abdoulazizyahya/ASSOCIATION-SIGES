# Plugins et serveurs MCP utiles pour Claude Code — SIGES

Liste établie le 09/12/2026 pour le développement de SIGES (PHP / MySQL sous WampServer, Windows 11, dépôt GitHub)
et pour l'analyse d'autres logiciels (exe, Android, sites web).

> **À lire avant d'installer quoi que ce soit**
> - Un plugin ou un serveur MCP exécute du code sur votre machine et voit ce que Claude voit (code, bases, fichiers).
>   N'installez que ce dont vous avez besoin, et lisez le dépôt avant tout projet communautaire.
> - Chaque outil ajouté charge ses instructions dans chaque session : trop de plugins ralentit Claude et coûte plus.
>   Activez-les au besoin (`/plugin` → activer / désactiver).
> - Les projets marqués **communautaire** ne sont pas vérifiés par Anthropic : nombre d'étoiles, maintenance et
>   sécurité à contrôler sur GitHub avant installation.
> - **Analyse d'autres logiciels** : décompiler un programme est légal pour l'interopérabilité (reprendre les données
>   d'un ancien logiciel, comprendre un format d'export), la sécurité de vos propres applications ou un logiciel
>   dont vous avez les droits. Copier le code, l'interface ou la marque d'un logiciel d'autrui ne l'est pas, et la
>   licence d'un logiciel peut interdire sa décompilation.

---

## Comment installer

| Type | Commande |
|---|---|
| Plugin de la marketplace officielle (ajoutée d'office) | `/plugin install <nom>@claude-plugins-official` ou `/plugin` → onglet *Discover* |
| Marketplace communautaire Anthropic | `/plugin marketplace add anthropics/claude-plugins-community` |
| Serveur MCP (projet seul) | `claude mcp add <nom> -- <commande>` |
| Serveur MCP (tous les projets) | `claude mcp add --scope user <nom> -- <commande>` |
| Voir / retirer | `/plugin`, `claude mcp list`, `claude mcp remove <nom>` |

Catalogue officiel complet : <https://claude.com/plugins> et
<https://github.com/anthropics/claude-plugins-official> (fichier `.claude-plugin/marketplace.json`).

---

## 1. Priorité pour SIGES (recommandés)

| Plugin | Source | Utilité pour SIGES |
|---|---|---|
| `php-lsp` | officiel | Vrai serveur de langage PHP (Intelephense) : Claude voit les erreurs, les définitions et les références de fonctions dans `noyau/fonctions.php` et ailleurs sans tout relire. Nécessite Node.js + `npm i -g intelephense`. |
| `github` | officiel | Issues, pull requests, revue, recherche dans les dépôts `ASSOCIATION-SIGES` et `jaynitaare_v2`. Complète la commande `gh` déjà utilisée. |
| `commit-commands` | officiel | Commit, push et création de PR en une commande. |
| `code-review` / `pr-review-toolkit` | officiel | Revue automatique des changements avant mise en ligne (bugs, oublis). |
| `security-guidance` | officiel | Relit le code écrit par Claude pour les failles (injection SQL, XSS, upload) — important pour un logiciel qui gère des élèves, des notes et des paiements. |
| `playwright` | officiel | Pilote un navigateur : tester réellement les pages SIGES (saisie de notes, bulletins PDF, portail parents) après une modification. |
| `chrome-devtools-mcp` | officiel | Console, réseau et performances d'une page dans Chrome : déboguer les erreurs JavaScript / AJAX. |
| `context7` | officiel (géré par la communauté) | Documentation à jour des bibliothèques (TCPDF/FPDF, PhpSpreadsheet, Bootstrap, jQuery…) au lieu de souvenirs parfois périmés. |
| `frontend-design` | officiel | Interfaces plus soignées (tableaux de bord, portail parents, pages publiques). |
| `claude-md-management` | officiel | Créer et tenir à jour un `CLAUDE.md` pour SIGES (règles du projet, conventions, bases). |
| `hookify` | officiel | Créer des règles automatiques (ex. : bloquer un `DROP`/`DELETE` sans sauvegarde, lancer `php -l` après chaque modification). |
| MySQL MCP (`benborla/mcp-server-mysql`) | **communautaire** | Claude interroge directement les bases des écoles (lecture seule recommandée). Aujourd'hui Claude passe déjà par `mysql.exe` : utile seulement si vous voulez un accès plus structuré. |

## 2. Productivité et contrôle du code

| Plugin | Source | Utilité |
|---|---|---|
| `feature-dev` | officiel | Démarche guidée pour une grosse fonctionnalité : exploration du code, architecture, puis implémentation. |
| `code-simplifier` | officiel | Simplifie le code récemment modifié. |
| `superpowers` | officiel | Méthodes de travail : brainstorming, tests d'abord, débogage systématique. |
| `serena` | officiel (communauté) | Navigation sémantique du code (symboles, références) via LSP — utile sur un gros code PHP. |
| `code-modernization` | officiel | Moderniser du code ancien (archives, vieux scripts). |
| `claude-code-setup` | officiel | Analyse le projet et recommande hooks, skills et serveurs MCP adaptés. |
| `semgrep` / `sonarqube` / `aikido` | officiel | Analyse statique de sécurité et qualité (SonarQube : qualité, secrets). |
| `sentry` | officiel | Suivi des erreurs en production si vous installez Sentry sur le serveur. |
| `session-report` | officiel | Rapport d'utilisation de Claude Code (temps, coûts). |

## 3. Contrôle du système Windows et des logiciels

| Outil | Source | Utilité |
|---|---|---|
| `desktop-commander` | officiel | Terminal, processus et fichiers étendus (recherche, édition, longues commandes). |
| Computer use (application Claude Desktop) | Anthropic, intégré | Claude voit l'écran et clique / tape dans n'importe quelle application Windows (WampServer, phpMyAdmin, Word…). À activer dans Claude Desktop, pas un plugin. |
| Claude in Chrome | Anthropic, extension | Pilote votre Chrome avec vos connexions (phpMyAdmin du serveur, cPanel, GitHub). Déjà disponible dans cette installation. |
| Windows-MCP (`CursorTouch/Windows-MCP`) | **communautaire** | Automatisation de l'interface Windows (fenêtres, clics, PowerShell) depuis Claude Code. |

## 4. Analyse d'autres logiciels (exe, DLL, Android, web)

À utiliser dans le cadre légal rappelé en tête (interopérabilité, migration de données, sécurité).

### Programmes Windows (exe / dll)
| Outil | Source | Utilité |
|---|---|---|
| GhidraMCP (`LaurieWired/GhidraMCP`) | **communautaire** | Le plus connu : relie Ghidra (désassembleur gratuit de la NSA) à Claude — fonctions, chaînes, décompilation. |
| ReVa (`cyberkaida/reverse-engineering-assistant`) | **communautaire** | Extension Ghidra + MCP pensée pour Claude Code (commande `claude mcp add` fournie, skills incluses). |
| pyghidra-mcp (`clearbluejar/pyghidra-mcp`) | **communautaire** | Ghidra sans interface, pour l'analyse automatisée de nombreux fichiers. |
| MCPyIDA | **communautaire** | Équivalent pour IDA Pro (logiciel payant). |
| Craft Anything (`storytold/craft-anything`) | **communautaire** (alpha) | Application complète d'analyse de logiciels compilés (exe, APK, Electron, WebAssembly) avec serveur MCP et skill. Lourd (≈ 60 Mo). |

Prérequis : Java 21 (JDK) + Ghidra (<https://ghidra-sre.org>), Python 3.

### Android (APK)
| Outil | Source | Utilité |
|---|---|---|
| jadx-mcp-server (`Qtty/jadx-mcp-server`) | **communautaire** | Décompile un APK en Java lisible, liste activités / permissions. |
| apktool-mcp-server (`zinja-coder/apktool-mcp-server`) | **communautaire** | Manifeste, ressources, smali ; reconstruction d'APK. Java 8+ et apktool requis. |
| adb-mcp / DeepADB | **communautaire** | Pilote un téléphone Android branché en USB : captures, clics, logcat — utile pour tester une future application mobile SIGES. |

### Sites et applications web
| Outil | Source | Utilité |
|---|---|---|
| `playwright`, `chrome-devtools-mcp`, `browser-use` | officiel | Observer le fonctionnement d'un site (pages, requêtes réseau, API) pour s'en inspirer ou s'y connecter. |
| `firecrawl` | officiel | Récupère le contenu de sites entiers sous forme exploitable. |

## 5. Non recommandés pour SIGES aujourd'hui

- Plugins de cloud (AWS, Azure, Vercel, Supabase…) et bases non utilisées (PostgreSQL, MongoDB…) : SIGES tourne sur Wamp / MySQL.
- `laravel-boost` : SIGES n'utilise pas Laravel.
- Plugins de vente / CRM / finance : hors sujet.

---

## Sources

- Marketplaces Anthropic : <https://code.claude.com/docs/en/plugins/anthropic-marketplaces>
- Découvrir les plugins : <https://code.claude.com/docs/en/discover-plugins>
- Marketplace officielle : <https://github.com/anthropics/claude-plugins-official>
- GhidraMCP : <https://github.com/LaurieWired/GhidraMCP>
- ReVa : <https://github.com/cyberkaida/reverse-engineering-assistant>
- pyghidra-mcp : <https://docsearch.algolia.com/mcp/docs/repo/clearbluejar/pyghidra-mcp>
- MCPyGhidra / MCPyIDA : <https://pypi.org/project/mcpyghidra/>
- jadx-mcp-server : <https://github.com/Qtty/jadx-mcp-server>
- apktool-mcp-server : <https://claudemarketplaces.com/mcp/zinja-coder/apktool-mcp-server>
- DeepADB : <https://mcpservers.org/servers/fullread/deepadb>
- adb-mcp : <https://enterprisedna.co/directories/mcp/iksnerd-adb-mcp>
- MySQL MCP : <https://docsearch.algolia.com/mcp/docs/repo/benborla/mcp-server-mysql>
- Craft Anything : <https://github.com/storytold/craft-anything>
