- [Introduction](#introduction)
  - [Installation](#installation)
  - [Configuration](#configuration)
- [Utilisation](#utilisation)
  - [Configuration pour Bow](#configuration-pour-bow)
  - [Affichage des données](#affichage-des-données)
    - [Affichage des données non échappées](#affichage-des-données-non-échappées)
    - [Ajouter un commentaire](#ajouter-un-commentaire)
  - [La directive %verbatim](#la-directive-verbatim)
  - [les directives `%if`](#les-directives-if)
  - [La directive `%switch`](#la-directive-switch)
  - [Les directives `%loop` / `%for` / `%while`](#les-directives-loop--for--while)
    - [L'utilisation de `%loop`](#lutilisation-de-loop)
    - [Les sucres syntaxiques `%jump` et `%stop`](#les-sucres-syntaxiques-jump-et-stop)
    - [La branche `%empty` d'une boucle](#la-branche-empty-dune-boucle)
    - [L'utilisation de `%for` et `%while`](#lutilisation-de-for-et-while)
  - [Classes et styles conditionnels](#classes-et-styles-conditionnels)
  - [Inclure les sous-vues](#inclure-les-sous-vues)
  - [PHP brut](#php-brut)
  - [Flash session](#flash-session)
  - [Injection de services](#injection-de-services)
  - [Directives d'authentification](#directives-dauthentification)
  - [Environment Guidelines](#environment-guidelines)
  - [Champ CSRF](#champ-csrf)
  - [Champ Méthode](#champ-méthode)
  - [Héritage avec %extends, %block et %inject](#héritage-avec-extends-block-et-inject)
    - [Explication](#explication)
    - [Directive personnelisée](#directive-personnelisée)
    - [Ajouter vos directives de la configuration](#ajouter-vos-directives-de-la-configuration)
  - [La directive `%macro`](#la-directive-macro)

# Introduction

Tintin est un template PHP qui se veut très simple et extensible. Il peut être utilisable dans n'importe quel projet PHP.

## Installation

Pour installer le package il sera plus mieux utiliser `composer` qui est gestionnaire de package `php`.

```bash
composer require bowphp/tintin
```

## Configuration

Vous pouvez utiliser le package simplement, comme ceci. Mais sauf que cette façon de faire ne permet pas d'exploiter le système d'héritage de façon optimal. Utilisez cette façon de faire, seulement si vous voulez tester le package ou pour les petites applications.

```php
require 'vendor/autoload.php';

$tintin = new Tintin\Tintin;

echo $tintin->render('Hello, world {{ strtoupper($name) }}', ['name' => 'tintin']);
// -> Hello, world TINTIN
```

Pour utiliser proprement le package, il faut suivre plutôt la configuration qui suivant:

```php
require 'vendor/autoload.php';

$loader = new Tintin\Loader\Filesystem([
  'path' => '/path/to/the/views/source',
  'extension' => 'tintin.php',
  'cache' => '/path/to/the/cache/directory'
]);

$tintin = new Tintin\Tintin($loader);
```

| paramêtre | Description |
|---------|-------------|
| __php__ | Le chemin vers le dossier des vues de votre applications |
| __extension__ | l'extension des fichiers de template. Par defaut, la valeur est `tintin.php` |
| __cache__ | Le dossier de cache. C'est là que `tintin` va créé le cache. S'il n'est pas défini, `tintin` mettra en cache les fichiers compilés dans le répertoire temporaire de `php`.  |

# Utilisation

```php
// Configuration faite qu préalabe
$tintin = new Tintin\Tintin($loader);

$tintin->render('filename', ['name' => 'data']);
// Ou
$tintin->render('dossier/filename', ['name' => 'data']);
// Ou
$tintin->render('dossier.filename', ['name' => 'data']);
```

> Notez que la source des fichiers est toujour le chemin vers `path`.

## Configuration pour Bow

Pour permet à Bow d'utiliser Tintin comme moteur de template par defaut, il va faloir faire quelque petit configuration.

Ajouter cette configuration dans le fichier `app/Kernel.php`:

```php
public function configurations() {
  return [
    ...
    \Tintin\Bow\TintinConfiguration::class,
    ...
  ];
}
```

Et encore dans le fichier de configuration des vues situés dans `config/view.php`.

> Bow framework utilise actuellement tintin comme template par défaut

```php
return [
  // Définir le moteur à utiliser
  'engine' => 'tintin',

  // Extension de fichier
  'extension' => '.tintin.php'
];
```

Et c'est tout, désormais votre moteur de template par defaut est `tintin` :+1:

## Affichage des données

Vous pouvez afficher le contenu de la variable name de la manière suivante:

```t
Hello, {{ $name }}.
```

Bien entendu, vous n'êtes pas limité à afficher le contenu des variables transmises à la vue. Vous pouvez également faire écho aux résultats de toute fonction PHP. En fait, vous pouvez insérer n'importe quel code PHP dans une instruction echo Tintin:

```t
Hello, {{ strtoupper($name) }}.
```

> Les instructions Tintin `{{ }}` sont automatiquement envoyées via la fonction PHP `htmlspecialchars` pour empêcher les attaques XSS.

### Affichage des données non échappées

Par défaut, les instructions Tintin `{{ }}` sont automatiquement envoyées via la fonction PHP `htmlspecialchars` pour empêcher les attaques XSS. Si vous ne souhaitez pas que vos données soient protégées, vous pouvez utiliser la syntaxe suivante:

```t
Hello, {{{ $name }}}.
```

### Ajouter un commentaire

Cette clause `{## ##}` permet d'ajouter un commentaire à votre code `tintin`.

```t
{## This comment will not be present in the rendered HTML ##}
```

## La directive %verbatim

Si vous affichez des variables JavaScript dans une grande partie de votre modèle, vous pouvez envelopper le code HTML dans la directive `%verbatim` afin de ne pas avoir à préfixer chaque instruction Tintin echo avec un symbole `%` :

```t
%verbatim
  <div class="container">
    Hello, {{ name }}.
  </div>
%endverbatim
```

## les directives `%if`

Ce sont les clauses qui permettent d'établir des branchements conditionnels comme dans la plupart des langages de programmation.

Vous pouvez construire des instructions if en utilisant les directives `%if`, `%elseif`, `%elif`, `%else` et `%endif`. Ces directives fonctionnent de la même manière que leurs homologues PHP :

```t
%if ($name == 'tintin')
  {{ $name }}
%elseif ($name == 'template')
  {{ $name }}
%else
  {{ $name }}
%endif
```

> Vous pouvez utiliser `%elif` à la place de `%elseif`.

Petite spécificité, le `%unless` quant à lui, il permet de faire une condition inverse du `%if`.
Pour faire simple, voici un exemple:

```t
%unless ($user->isAdmin())
  // do something else
%endunless
```

En plus des directives conditionnelles déjà discutées, les directives `%isset`, `%empty`, `%notempty` peuvent être utilisées comme raccourcis pratiques pour leurs fonctions PHP respectives :

```t
%isset($records)
  // $records is defined and is not null...
%endisset

%empty($records)
  // $records is "empty"...
%endempty

%notempty($records)
  // $records is not "empty"...
%endnotempty
```

> Vous pouvez ajouter `%else` pour effectuer une action contraire

## La directive `%switch`

Quand une valeur peut prendre plusieurs formes connues, un `%switch` se lit mieux qu'une suite de `%elseif`. On le construit avec les directives `%switch`, `%case`, `%default` et `%endswitch`, qui fonctionnent comme le `switch` de PHP :

```t
%switch($order->status)
  %case("paid")
    <span class="badge green">Payée</span>
    %stop
  %case("refunded")
    <span class="badge grey">Remboursée</span>
    %stop
  %default
    <span class="badge orange">En attente</span>
%endswitch
```

Terminez chaque cas par `%stop` (compilé en `break` PHP). Sans lui, le cas suivant s'exécute aussi, comme en PHP :

```t
%switch($plan)
  %case("pro")
    <li>Support prioritaire</li>
  %case("starter")
    <li>Support par e-mail</li>
    %stop
%endswitch
```

Avec ce template, le plan `pro` affiche les deux lignes et le plan `starter` seulement la seconde.

> `%case` accepte n'importe quelle expression PHP entre ses parenthèses, par exemple `%case(Status::PAID)`. Vous pouvez indenter le template librement, et un `%switch` peut se trouver dans un `%loop` ou dans un autre `%switch`.

## Les directives `%loop` / `%for` / `%while`

Souvent vous pouvez être amener à faire des listes ou répétitions sur des éléments. Par exemple, afficher tout les utilisateurs de votre plateforme.

### L'utilisation de `%loop`

Cette clause faire exactement l'action de `foreach`.

```t
%loop($names as $name)
  Bonjour {{ $name }}
%endloop
```

Tout ce que le `foreach` de PHP accepte fonctionne dans l'en-tête, comme les paires clé/valeur ou la déstructuration de liste:

```t
%loop($users as $id => $user)
  {{ $id }}: {{ $user->name }}
%endloop
```

La boucle entière peut aussi tenir sur une seule ligne:

```t
<ul>%loop($names as $name) <li>{{ $name }}</li> %endloop</ul>
```

Cette clause peut aussi être couplée avec toute autre clause telle que `%if`.
Un exemple rapide.

```t
%loop($names as $name)
  %if($name == 'tintin')
    Bonjour {{ $name }}
    %stop
  %endif
%endloop
```

Vous avez peut-être remarquer le `%stop` il permet de stoper l'éxécution de la boucle. Il y a aussi son conjoint le `%jump`, lui parcontre permet d'arrêter l'éxécution à son niveau et de lancer s'éxécution du prochain tour de la boucle.

### Les sucres syntaxiques `%jump` et `%stop`

Souvent le dévéloppeur est amené à faire des conditions d'arrêt de la boucle `%loop` comme ceci:

```t
%loop($names as $name)
  %if($name == 'tintin')
    %stop
    // Ou
    %jump
  %endif
%endloop
```

Avec les sucres syntaxique, on peut réduire le code comme ceci:

```t
%loop($names as $name)
  %stop($name == 'tintin')
  // Ou
  %jump($name == 'tintin')
%endloop
```

`%stop` compile vers `break` et `%jump` vers `continue`. Les deux fonctionnent dans `%loop`, `%for` et `%while`, avec ou sans condition, et la condition peut contenir n'importe quelle expression PHP, y compris des parenthèses imbriquées.

### La branche `%empty` d'une boucle

Lorsque la liste parcourue peut être vide, on finit souvent par entourer le `%loop` d'un `%if`. Un `%empty` seul dans la boucle permet de déclarer le contenu à afficher lorsque le corps de la boucle n'a jamais été exécuté:

```t
%loop($users as $user)
  Bonjour {{ $user->name }}
%empty
  Aucun utilisateur pour le moment.
%endloop
```

La branche `%empty` n'est affichée que si `$users` est vide. Elle fonctionne avec les boucles imbriquées, chaque `%loop` garde son propre `%empty`. Cette branche n'est disponible qu'avec `%loop`.

> Note: `%empty` sans parenthèses est la branche de boucle. `%empty($valeur)` avec parenthèses reste l'aide conditionnelle décrite plus haut et peut toujours être utilisée dans une boucle.

### L'utilisation de `%for` et `%while`

`%for` fait exactement l'action de `for`.

```t
%for($i = 0; $i < 10; $i++)
  {{ $i }}
%endfor
```

`%while` fait exactement l'action de `while`.

```t
%while($name != 'tintin')
  {{ $name = next($names) }}
%endwhile
```

`%jump` et `%stop` sont disponibles dans les deux, exactement comme dans `%loop`:

```t
%for($i = 0; $i < 10; $i++)
  %jump($i % 2 == 0)
  %stop($i > 7)
  {{ $i }}
%endfor
```

> Note: la branche `%empty` n'est disponible qu'avec `%loop`. `%for` et `%while` n'ont pas d'équivalent.

## Classes et styles conditionnels

La directive `%class` compile conditionnellement une chaîne de classe CSS. La directive accepte un tableau de classes où la clé du tableau contient la ou les classes que vous souhaitez ajouter, tandis que la valeur est une expression booléenne. Si l'élément de tableau a une clé numérique, il sera toujours inclus dans la liste de classe rendue :

```t
%php
  $isActive = false;
  $hasError = true;
%endphp

<span %class([
  'p-4',
  'font-bold' => $isActive,
  'text-gray-500' => ! $isActive,
  'bg-red' => $hasError,
])></span>
 
<span class="p-4 text-gray-500 bg-red"></span>
```

De même, la directive `%style` peut être utilisée pour ajouter conditionnellement des styles CSS en ligne à un élément HTML :

```t
%php
  $isActive = true;
%endphp
 
<span %style([
    'background-color: red',
    'font-weight: bold' => $isActive,
])></span>
 
<span style="background-color: red; font-weight: bold;"></span>
```

## Inclure les sous-vues

Souvent lorsque vous dévéloppez votre code, vous êtes amener à subdiviser les vues de votre application pour être plus flexible et écrire moin de code.

`%include` permet d'include un autre fichier de template dans un autre.

```t
<div id="container">
  %include('filename', %data)
</div>
```

Si vous essayez d'inclure une vue qui n'existe pas, Tintin lancera une erreur. Si vous souhaitez inclure une vue qui peut ou non être présente, vous devez utiliser la directive `%includeIf` :

```t
%includeIf("filename", ["name" => "Tintin"])
```

Si vous souhaitez `%include` une vue si une expression booléenne donnée est évaluée comme vraie ou fausse, vous pouvez utiliser les directives `%includeWhen` et `%includeUnless`:

```t
%includeWhen($user->isAdmin(), "include-file-name", ["name" => "Tintin"])
```

## PHP brut

Dans certaines situations, il est utile d'intégrer du code PHP dans vos vues. Vous pouvez utiliser la directive Tintin `%php` ou `%raw` pour exécuter un bloc de PHP simple dans votre template:

```t
%php
  $counter = 1;
%endphp

%raw
  $counter = 1;
%endraw
```

## Flash session

Dans le cas ou vous voulez afficher un message flash directement vue vous pouvez utiliser `%flash`. Et pour vérifier si une message flash existe `%hasflash` et `%endhasflash` :

```t
%hasflash("error")
  <div class="alert alert-danger">
    %flash("error")
  </div>
%endhasflash
```

## Injection de services

La directive `%service` peut être utilisée pour récupérer un service du conteneur. Le premier argument passé à `%service` est le nom de la variable dans laquelle le service sera placé, tandis que le second argument est le nom de la classe ou de l'interface du service que vous souhaitez résoudre :

```t
%service('user_service', 'App\Services\UserService')
 
<div>
  %loop($user_service->all() as $user)
    <p>{{ $user->name }}</p>
  %endloop
</div>
```

## Directives d'authentification

Les directives `%auth` et `%guest` peuvent être utilisées pour déterminer rapidement si l'utilisateur actuel est authentifié ou est un invité :

```t
%auth
  // The user is authenticated...
%endauth
 
%guest
  // The user is not authenticated...
%endguest
```

Si nécessaire, vous pouvez spécifier la garde d'authentification qui doit être vérifiée lors de l'utilisation des directives `%auth` et `%guest` :

```t
%auth('admin')
  // The user is authenticated...
%endauth
 
%guest('admin')
  // The user is not authenticated...
%endguest
```

## Environment Guidelines

Vous pouvez vérifier si l'application s'exécute dans l'environnement de production à l'aide de la directive `%production` :

```t
%production
  // Production specific content...
%endproduction
```

Ou, vous pouvez déterminer si l'application s'exécute dans un environnement spécifique à l'aide de la directive `%env` :

```t
%env('staging')
  // The application is running in "staging"...
%endenv

%env(['staging', 'production'])
  // The application is running in "staging" or "production"...
%endenv
```

## Champ CSRF

Chaque fois que vous définissez un formulaire HTML dans votre application, vous devez inclure un champ de jeton CSRF masqué dans le formulaire afin que le middleware de protection CSRF puisse valider la demande. Vous pouvez utiliser la directive `%csrf` Tintin pour générer le champ de jeton :

```t
<form method="POST" action="/profile">
  %csrf
</form>
```

## Champ Méthode

Étant donné que les formulaires HTML ne peuvent pas effectuer de requêtes `PUT`, `PATCH` ou `DELETE`, vous devrez ajouter un champ _method masqué pour usurper ces verbes HTTP. La directive `%method` Tintin peut créer ce champ pour vous :

```t
<form action="/foo/bar" method="POST">
  %method('PUT')
</form>
```

## Héritage avec %extends, %block et %inject

Comme tout bon système de template __tintin__ support le partage de code entre fichier. Ceci permet de rendre votre code flexible et maintenable.

Considérérons le code __tintin__ suivant:

```t
# le fichier `layout.tintin.php`
<!DOCTYPE html>
<html>
<head>
  <title>Hello, world</title>
</head>
<body>
  <h1>Page header</h1>
  <div>
    %inject('content')
  </div>
  <p>Page footer</p>
</body>
</html>
```

Et aussi, on a un autre fichier qui hérite du code du fichier `layout.tintin.php`

```t
# le fichier se nomme `content.tintin.php`
%extends('layout')

%block('content')
  <p>This is the page content</p>
%endblock
```

### Explication

Le fichier `content.tintin.php` va hérité du code de `layout.tintin.php` et si vous rémarquez bien, dans le fichier `layout.tintin.php` on a la clause `%inject` qui a pour paramètre le nom du `%block` de `content.tintin.php` qui est `content`. Ce qui veut dire que le contenu du `%block` `content` sera remplacé par `%inject`. Ce qui donnéra à la fin ceci:

```html
<!DOCTYPE html>
<html>
<head>
  <title>Hello, world</title>
</head>
<body>
  <h1>Page header</h1>
  <div>
    <p>This is the page content</p>
  </div>
  <p>Page footer</p>
</body>
</html>
```

### Directive personnelisée

Tintin peut être étendu avec son systême de directive personnalisé, pour ce faire utilisé la méthode `directive`
Créons des directives pour gérer un formulaires:

```php
$tintin->directive('input', function (string $type, string $name, ?string $value) {
  return '<input type="'.$type.'" name="'.$name.'" value="'.$value.'" />';
});

$tintin->directive('button', function (string $type, string $label) {
  return '<button type="'.$type.'">'.$label.'"</button>';
});

$tintin->directive('form', function (string $action, string $method, string $enctype = "multipart/form-data") {
  return '<form action="'.$action.'" method="'.$method.'" enctype="'.$enctype.'">';
});

$tintin->directive('endform', function () {
  return '</form>';
});
```

Pour utiliser ces directives, rien de plus simple. Ecrivez le nom de la directive précédé la par `%`. Ensuite si cette directive prend des paramètres, lancer la directive comme vous lancez les fonctions dans votre programme.

```t
<div class="container">
  %form("/posts", "post", "multipart/form-data")
    %input("text", "name")
    %button('submit', 'Add')
  %endform
</div>
```

La compilation se fait comme d'habitude, pour plus d'information sur la [compilation](#utilisation).

```php
echo $tintin->render('form');
```

Sortie après compilation:

```html
<form action="/posts" method="post" enctype="multipart/form-data">
  <input type="text" name="name" value="" />
  <button type="submit">Add</button>
</form>
```

### Ajouter vos directives de la configuration

Dans le cas ou vous utilisez la configuration Tintin pour Bow Framework.
Changer le vos configuration dans le `ApplicationController::class` dans le dossier `app/Configurations`.

```php
namespace App\Configurations;

use Bow\Configuration\Loader as Config;

class ApplicationConfiguration extends Configuration
{
  /**
   * Launch configuration
   *
   * @param Config $config
   * @return void
   */
  public function create(Config $config): void
  {
    $tintin = app('view')->getEngine();

    $tintin->directive('super', function () {
      return "Super !";
    });
  }
}
```

Maintenant la directive `%super` est disponible et vous pouvez l'utiliser.

```php
return $tintin->render('%super');
// => Super !
```

## La directive `%macro`

Souvent, vous serez amené utiliser ou réutiliser un bloc de template pour optimiser l'écriture de votre application. Alors les macros sont là pour cela.

> Les macros doivent être définies dans un fichier séparé.

Pour vous utiliser les `%macro` vous devez passer en premier paramêtre le nom du macro et ensuite les paramêtres du macro.

Considérons le fichier `user-macro.tintin.php`.

```t
%macro('users', array $users)
  %loop($users as $user)
    <div>{{ $user }}</div>
  %endloop
%endmacro
```

Pour utiliser le macro vous devez l'importer dans un autre fichier avec `%import`. Nous allons appeler le fichier `app.tintin.php` contenant le template suivant:

```t
%import('user-macro')

%extends('layout')

%block('content')
  <div class="container">
    {{ users($users) }}
  </div>
%endblock
```

Pour la compilation nous allons passer la liste des utilisateurs suivant:

```php
$users = ["franck", "lucien", "brice"];

$tintin->render('app', compact('users'));
```

Après compilation du fichier

```html
<div>franck</div>
<div>lucien</div>
<div>brice</div>
```
