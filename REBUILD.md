# Guide de Reconstruction de l'Application

Ce guide explique comment reconstruire et redémarrer l'application pour appliquer les corrections de sécurité.

---

## Option 1 : Reconstruction complète (Recommandée)

Cette méthode reconstruit l'image Docker et applique tous les changements.

### Étapes :

1. **Arrêter les conteneurs existants** :
```bash
docker-compose down
```

2. **Reconstruire l'image Docker** :
```bash
docker-compose build --no-cache
```

L'option `--no-cache` force la reconstruction complète sans utiliser le cache, garantissant que tous les changements sont pris en compte.

3. **Démarrer les conteneurs** :
```bash
docker-compose up -d
```

4. **Vérifier que l'application fonctionne** :
```bash
docker-compose ps
```

L'application devrait être accessible sur `http://localhost:8000`

---

## Option 2 : Reconstruction rapide (si le code est monté en volume)

Si vous modifiez le docker-compose.yml pour monter le code source en volume, les changements seront appliqués automatiquement sans reconstruction.

### Modification du docker-compose.yml :

Ajoutez un volume pour monter le code source :

```yaml
services:
  web:
    build:
      context: .
      dockerfile: Dockerfile
    ports:
      - '8000:80'
    volumes:
      - ./docker/.env.local:/app/.env.local:ro
      - ./:/app  # Ajoutez cette ligne pour monter le code source
```

Puis redémarrez simplement :
```bash
docker-compose restart
```

**Note** : Cette méthode nécessite que PHP soit déjà installé dans le conteneur (ce qui est le cas).

---

## Option 3 : Reconstruction partielle (plus rapide)

Si vous voulez juste reconstruire sans recréer toute l'image :

```bash
# Arrêter les conteneurs
docker-compose down

# Reconstruire avec cache (plus rapide)
docker-compose build

# Redémarrer
docker-compose up -d
```

---

## Vérification des corrections

Après reconstruction, vérifiez que les corrections sont bien appliquées :

### 1. Vérifier les logs
```bash
docker-compose logs web
```

### 2. Accéder au conteneur pour vérifier les fichiers
```bash
docker-compose exec web bash
```

Puis dans le conteneur :
```bash
# Vérifier que les fichiers corrigés sont présents
cat src/Repository/UserRepository.php | grep "CORRECTION"
cat src/Services/Avatar.php | grep "CORRECTION"
cat templates/blog/post.html.twig | grep "CORRECTION"
```

### 3. Tester l'application
- Ouvrir `http://localhost:8000`
- Vérifier que l'application fonctionne normalement
- Tester les corrections selon le guide `PREUVE_CORRECTIONS.md`

---

## Commandes utiles

### Voir les logs en temps réel
```bash
docker-compose logs -f web
```

### Redémarrer un service spécifique
```bash
docker-compose restart web
```

### Accéder au shell du conteneur
```bash
docker-compose exec web bash
```

### Nettoyer les conteneurs et volumes (ATTENTION : supprime les données)
```bash
docker-compose down -v
```

### Voir l'état des conteneurs
```bash
docker-compose ps
```

---

## Dépannage

### Problème : L'application ne démarre pas

1. Vérifier les logs :
```bash
docker-compose logs web
```

2. Vérifier que le port 8000 n'est pas déjà utilisé :
```bash
lsof -i :8000
```

### Problème : Les changements ne sont pas appliqués

1. Vérifier que vous avez bien reconstruit :
```bash
docker-compose build --no-cache
```

2. Vérifier que les fichiers sont bien dans le conteneur :
```bash
docker-compose exec web cat src/Repository/UserRepository.php
```

### Problème : Erreurs de base de données

Si la base de données n'est pas initialisée :
```bash
docker-compose exec web php bin/console doctrine:schema:update --force
docker-compose exec web php bin/console blog:init 15
```

---

## Résumé rapide

Pour appliquer les corrections de sécurité :

```bash
# 1. Arrêter
docker-compose down

# 2. Reconstruire
docker-compose build --no-cache

# 3. Démarrer
docker-compose up -d

# 4. Vérifier
docker-compose logs -f web
```

Puis ouvrir `http://localhost:8000` dans votre navigateur.

