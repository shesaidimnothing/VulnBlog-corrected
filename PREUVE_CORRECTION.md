# Preuves de Correction des Failles de Sécurité

## 1. SQL Injection - Preuve de Correction

### Code vulnérable (AVANT)

**Fichier** : `src/Repository/UserRepository.php` (ligne 71)

```php
public function getUserLogin(string $email, string $password): false|array
{
    $hashedPassword = md5($password);
    // ❌ VULNÉRABILITÉ: Concatenation directe des valeurs utilisateur
    $rawSql = "SELECT * FROM user WHERE email = '$email' AND password = '$hashedPassword' LIMIT 1";
    $conn = $this->getEntityManager()->getConnection();
    $stmt = $conn->prepare($rawSql);
    return $stmt->executeQuery([])->fetchAssociative();
}
```

**Problème** : Les variables `$email` et `$hashedPassword` sont directement concaténées dans la requête SQL, permettant l'injection de code SQL.

### Code corrigé (APRÈS)

**Fichier** : `src/Repository/UserRepository.php` (lignes 68-94)

```php
/**
 * CORRECTION SQL INJECTION: Utilisation de requêtes préparées avec paramètres
 * pour éviter l'injection SQL. Les paramètres sont automatiquement échappés
 * par Doctrine, rendant impossible l'injection de code SQL malveillant.
 */
public function getUserLogin(string $email, string $password): false|array
{
    $hashedPassword = md5($password);
    
    // ✅ CORRECTION: Utilisation de paramètres nommés dans la requête préparée
    // Les valeurs $email et $hashedPassword sont automatiquement échappées
    $rawSql = "SELECT * FROM user WHERE email = :email AND password = :password LIMIT 1";
    $conn = $this->getEntityManager()->getConnection();
    $stmt = $conn->prepare($rawSql);
    
    // ✅ CORRECTION: Passage des paramètres via un tableau associatif
    // Doctrine s'occupe de l'échappement automatique
    return $stmt->executeQuery([
        'email' => $email,
        'password' => $hashedPassword
    ])->fetchAssociative();
}
```

**Correction** : Utilisation de requêtes préparées avec paramètres nommés `:email` et `:password`. Les valeurs sont automatiquement échappées par Doctrine.

### Captures d'écran à prendre

**Capture 1 : Code corrigé**
- Ouvrir `src/Repository/UserRepository.php`
- Montrer les lignes 68-90 avec les commentaires "CORRECTION SQL INJECTION"
- Surligner l'utilisation de `:email` et `:password` au lieu de concaténation

**Capture 2 : Test d'injection SQL échoué - Login**
1. Ouvrir BurpSuite et intercepter les requêtes
2. Aller sur `http://localhost:8000/login`
3. Tenter de se connecter avec :
   - Email : `admin@admin.com'#`
   - Password : `test`
4. **Capture** : Montrer la requête POST dans BurpSuite avec le payload
5. **Résultat attendu** : La connexion **échoue** (redirection vers `/login` avec message "Invalid credentials")
6. **Capture** : Montrer la page de login avec le message d'erreur

**Capture 3 : Test d'injection SQL échoué - Recherche**

**Code vulnérable (AVANT)** - `src/Repository/PostRepository.php` (ligne 61) :
```php
public function search(string $query): array|false
{
    // ❌ VULNÉRABILITÉ: Concatenation directe dans la requête SQL
    $rawSql = "SELECT * FROM post WHERE content LIKE '%" . $query . "%' OR title LIKE '%" . $query . "%' ORDER BY date DESC";
    $conn = $this->getEntityManager()->getConnection();
    $stmt = $conn->prepare($rawSql);
    return $stmt->executeQuery([])->fetchAllAssociative();
}
```

**Code corrigé (APRÈS)** - `src/Repository/PostRepository.php` (lignes 67-81) :
```php
/**
 * CORRECTION SQL INJECTION: Utilisation de requêtes préparées avec paramètres
 * pour éviter l'injection SQL dans la recherche.
 */
public function search(string $query): array|false
{
    // ✅ CORRECTION: Utilisation de paramètres nommés au lieu de concaténation
    $rawSql = "SELECT * FROM post WHERE content LIKE :query OR title LIKE :query ORDER BY date DESC";
    $conn = $this->getEntityManager()->getConnection();
    $stmt = $conn->prepare($rawSql);
    
    // ✅ CORRECTION: Passage du paramètre avec les wildcards déjà incluses
    return $stmt->executeQuery([
        'query' => '%' . $query . '%'
    ])->fetchAllAssociative();
}
```

1. Dans BurpSuite, intercepter une requête GET vers `/search?s=test' UNION SELECT 1,2,3--`
2. **Capture** : Montrer la requête dans BurpSuite
3. **Résultat attendu** : La recherche retourne des résultats normaux (pas d'injection)
4. **Capture** : Montrer la page de résultats de recherche

**Capture 4 : Test de fonctionnalité légitime**
1. Se connecter avec des identifiants valides : `admin@admin.com` / `admin`
2. **Capture** : Montrer que la connexion fonctionne normalement
3. Effectuer une recherche normale : `/search?s=test`
4. **Capture** : Montrer que la recherche fonctionne

---

## 2. XSS (Cross-Site Scripting) - Preuve de Correction

### Code vulnérable (AVANT)

**Fichier** : `templates/blog/post.html.twig` (ligne 40)

```twig
<div class="comments">
    <h3>Comments</h3>
    {% for comment in comments %}
        <div class="comment">
            <h4>{{ comment.author.username }}</h4>
            <p>Published on {{ comment.date|date('d/m/Y') }}</p>
            {# ❌ VULNÉRABILITÉ: Le filtre 'raw' désactive l'échappement automatique de Twig #}
            <p>{{ comment.content | raw }}</p>
        </div>
    {% endfor %}
</div>
```

**Problème** : Le filtre `raw` désactive l'échappement automatique de Twig, permettant l'exécution de JavaScript injecté.

### Code corrigé (APRÈS)

**Fichier** : `templates/blog/post.html.twig` (ligne 40-43)

```twig
<div class="comments">
    <h3>Comments</h3>
    {% for comment in comments %}
        <div class="comment">
            <h4>{{ comment.author.username }}</h4>
            <p>Published on {{ comment.date|date('d/m/Y') }}</p>
            {# ✅ CORRECTION XSS: Suppression du filtre 'raw' qui désactivait l'échappement automatique #}
            {# Twig échappe automatiquement toutes les sorties, empêchant l'exécution de JavaScript #}
            {# Le contenu HTML malveillant sera affiché comme du texte brut, pas exécuté #}
            <p>{{ comment.content }}</p>
        </div>
    {% endfor %}
</div>
```

**Correction** : Suppression du filtre `raw`. Twig échappe automatiquement le contenu HTML, transformant `<script>` en `&lt;script&gt;`.

### Captures d'écran à prendre

**Capture 1 : Code corrigé**
- Ouvrir `templates/blog/post.html.twig`
- Montrer la ligne 40 avec le commentaire "CORRECTION XSS"
- Montrer que `raw` a été supprimé : `{{ comment.content }}` au lieu de `{{ comment.content | raw }}`

**Capture 2 : Test XSS échoué - Requête BurpSuite**
1. Se connecter à l'application
2. Aller sur un post (ex: `http://localhost:8000/post/14`)
3. Dans BurpSuite, intercepter la requête POST vers `/post/14/comment`
4. Modifier le body pour injecter :
   ```
   comment=<script>alert('XSS')</script>
   ```
5. **Capture** : Montrer la requête POST dans BurpSuite avec le payload visible

**Capture 3 : Test XSS échoué - Page web**
1. Après avoir posté le commentaire, aller sur `/post/14`
2. **Résultat attendu** : **Aucune alerte JavaScript ne s'affiche**
3. **Capture** : Montrer la page avec le commentaire affiché
4. Le texte `<script>alert('XSS')</script>` doit être visible comme du texte brut (pas exécuté)

**Capture 4 : Code source HTML**
1. Sur la page du post, clic droit > "Afficher le code source" (ou Ctrl+U)
2. Chercher le commentaire avec le payload XSS
3. **Capture** : Montrer le code source HTML
4. **Résultat attendu** : Le `<script>` est échappé en `&lt;script&gt;` dans le HTML
5. Surligner la ligne montrant l'échappement : `&lt;script&gt;alert('XSS')&lt;/script&gt;`

**Capture 5 : Test de fonctionnalité légitime**
1. Poster un commentaire normal : "Ceci est un commentaire de test"
2. **Capture** : Montrer que le commentaire s'affiche correctement
3. Vérifier que le HTML de base fonctionne toujours (retours à la ligne, etc.)

---

## 3. SSRF (Server-Side Request Forgery) - Preuve de Correction

### Code vulnérable (AVANT)

**Fichier** : `src/Services/Avatar.php` (ligne 18)

```php
public function getFromUrl(string $url): string|false
{
    try {
        // ❌ VULNÉRABILITÉ: Aucune validation de l'URL
        // file_get_contents() accepte n'importe quel schéma (file://, http://, etc.)
        $content = file_get_contents($url);
    } catch (\Exception $e) {
        $this->logger->error('Error getting avatar from URL: ' . $e->getMessage());
        return false;
    }

    return $content;
}
```

**Problème** : Aucune validation de l'URL, permettant l'utilisation de schémas dangereux comme `file://` ou l'accès à des services internes (`localhost`, IPs privées).

### Code corrigé (APRÈS)

**Fichier** : `src/Services/Avatar.php` (lignes 15-106)

```php
/**
 * CORRECTION SSRF: Validation stricte des URLs pour empêcher les attaques SSRF
 * et l'accès aux fichiers locaux.
 */
public function getFromUrl(string $url): string|false
{
    // ✅ CORRECTION: Validation de l'URL avant traitement
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        $this->logger->warning('Invalid URL format: ' . $url);
        return false;
    }

    // ✅ CORRECTION: Parse de l'URL pour vérifier le schéma et l'host
    $parsedUrl = parse_url($url);
    
    // ✅ CORRECTION: Interdiction des schémas dangereux (file://, ftp://, etc.)
    $allowedSchemes = ['http', 'https'];
    if (!isset($parsedUrl['scheme']) || !in_array(strtolower($parsedUrl['scheme']), $allowedSchemes)) {
        $this->logger->warning('URL scheme not allowed: ' . ($parsedUrl['scheme'] ?? 'none'));
        return false;
    }

    // ✅ CORRECTION: Interdiction des adresses IP privées et localhost
    if (isset($parsedUrl['host'])) {
        $host = strtolower($parsedUrl['host']);
        
        // Liste des hosts interdits
        $forbiddenHosts = [
            'localhost',
            '127.0.0.1',
            '0.0.0.0',
            '::1',
            '[::1]'
        ];
        
        if (in_array($host, $forbiddenHosts)) {
            $this->logger->warning('Forbidden host: ' . $host);
            return false;
        }
        
        // ✅ CORRECTION: Vérification des plages d'IPs privées
        $ip = gethostbyname($host);
        if ($ip !== $host) {
            if (
                str_starts_with($ip, '10.') ||
                str_starts_with($ip, '172.16.') || str_starts_with($ip, '172.17.') ||
                str_starts_with($ip, '172.18.') || str_starts_with($ip, '172.19.') ||
                str_starts_with($ip, '172.20.') || str_starts_with($ip, '172.21.') ||
                str_starts_with($ip, '172.22.') || str_starts_with($ip, '172.23.') ||
                str_starts_with($ip, '172.24.') || str_starts_with($ip, '172.25.') ||
                str_starts_with($ip, '172.26.') || str_starts_with($ip, '172.27.') ||
                str_starts_with($ip, '172.28.') || str_starts_with($ip, '172.29.') ||
                str_starts_with($ip, '172.30.') || str_starts_with($ip, '172.31.') ||
                str_starts_with($ip, '192.168.')
            ) {
                $this->logger->warning('Private IP address blocked: ' . $ip);
                return false;
            }
        }
    }

    // ✅ CORRECTION: Utilisation de contextes HTTP sécurisés avec timeout
    $context = stream_context_create([
        'http' => [
            'timeout' => 5, // Timeout de 5 secondes
            'follow_location' => 0, // Ne pas suivre les redirections
            'max_redirects' => 0
        ]
    ]);

    try {
        $content = file_get_contents($url, false, $context);
        
        if ($content === false) {
            $this->logger->error('Failed to fetch content from URL: ' . $url);
            return false;
        }
        
        return $content;
    } catch (\Exception $e) {
        $this->logger->error('Error getting avatar from URL: ' . $e->getMessage());
        return false;
    }
}
```

**Corrections** :
- Validation stricte des URLs (schémas autorisés : http/https uniquement)
- Blocage de localhost, 127.0.0.1, et IPs privées
- Timeout de 5 secondes pour éviter les attaques de déni de service

### Captures d'écran à prendre

**Capture 1 : Code corrigé**
- Ouvrir `src/Services/Avatar.php`
- Montrer les lignes 15-95 avec les commentaires "CORRECTION SSRF"
- Surligner les validations :
  - Lignes 30-35 : Validation des schémas autorisés
  - Lignes 37-58 : Validation des hosts interdits
  - Lignes 60-74 : Validation des IPs privées

**Capture 2 : Test SSRF échoué - file://**
1. Se connecter à l'application
2. Aller sur `/user`
3. Dans BurpSuite, intercepter la requête POST vers `/user/avatar/url/2`
4. Modifier le body pour injecter :
   ```
   url=file:///etc/passwd
   ```
5. **Capture** : Montrer la requête POST dans BurpSuite
6. **Résultat attendu** : Message d'erreur "URL is not valid or cannot be reached"
7. **Capture** : Montrer la page avec le message d'erreur

**Capture 3 : Test SSRF échoué - localhost**
1. Dans BurpSuite, intercepter la requête POST vers `/user/avatar/url/2`
2. Modifier le body pour injecter :
   ```
   url=http://localhost:3306
   ```
3. **Capture** : Montrer la requête dans BurpSuite
4. **Résultat attendu** : Message d'erreur "URL is not valid or cannot be reached"
5. **Capture** : Montrer la page avec le message d'erreur

**Capture 4 : Test SSRF échoué - IP privée**
1. Dans BurpSuite, intercepter la requête POST vers `/user/avatar/url/2`
2. Modifier le body pour injecter :
   ```
   url=http://192.168.1.1
   ```
3. **Capture** : Montrer la requête dans BurpSuite
4. **Résultat attendu** : Message d'erreur "URL is not valid or cannot be reached"
5. **Capture** : Montrer la page avec le message d'erreur

**Capture 5 : Test SSRF échoué - 127.0.0.1**
1. Dans BurpSuite, intercepter la requête POST vers `/user/avatar/url/2`
2. Modifier le body pour injecter :
   ```
   url=http://127.0.0.1:3306
   ```
3. **Capture** : Montrer la requête dans BurpSuite
4. **Résultat attendu** : Message d'erreur "URL is not valid or cannot be reached"
5. **Capture** : Montrer la page avec le message d'erreur

**Capture 6 : Test SSRF réussi - URL publique valide**
1. Dans BurpSuite, intercepter la requête POST vers `/user/avatar/url/2`
2. Utiliser une URL publique valide (exemple d'image) :
   ```
   url=https://via.placeholder.com/150.png
   ```
3. **Capture** : Montrer la requête dans BurpSuite
4. **Résultat attendu** : L'avatar est téléchargé et affiché correctement
5. **Capture** : Montrer la page `/user` avec l'avatar affiché
6. **Objectif** : Prouver que la fonctionnalité légitime fonctionne toujours

**Capture 7 : Logs serveur (optionnel)**
1. Vérifier les logs du conteneur Docker :
   ```bash
   docker-compose logs web | grep -i "forbidden\|not allowed"
   ```
2. **Capture** : Montrer les logs indiquant "Forbidden host" ou "URL scheme not allowed"
3. Cela prouve que les validations fonctionnent côté serveur

---

## Résumé des Preuves

### Pour chaque faille, vous devez avoir :

1. ✅ **Code corrigé** avec commentaires explicatifs
2. ✅ **Test d'exploitation qui échoue** (BurpSuite + page web)
3. ✅ **Test de fonctionnalité légitime qui fonctionne** (prouve que la correction ne casse pas l'app)

### Structure de présentation orale :

1. **Introduction** : "J'ai corrigé 3 failles de sécurité critiques"
2. **Pour chaque faille** :
   - Montrer le code corrigé avec commentaires
   - Expliquer la correction technique
   - Montrer un test d'exploitation qui échoue
   - Montrer que la fonctionnalité légitime fonctionne toujours
3. **Conclusion** : "L'application est maintenant sécurisée contre ces attaques"

---

## Checklist avant la présentation

- [ ] Code corrigé avec commentaires dans tous les fichiers
- [ ] Capture d'écran du code corrigé pour chaque faille
- [ ] Capture d'écran d'un test d'exploitation qui échoue (BurpSuite)
- [ ] Capture d'écran de la page web montrant que l'attaque ne fonctionne pas
- [ ] Capture d'écran d'un test de fonctionnalité légitime qui fonctionne
- [ ] Préparation de l'explication orale pour chaque faille

