# Journal Media Sample Website

* This website is intended to be run on an nginx server. The [routes](https://github.com/jmsample/mock-website/blob/master/website.conf#L11-L13) are defined in the `website.conf` file.
* The entry point for this website is [`public/index.php`](https://github.com/jmsample/mock-website/blob/master/public/index.php).
* Before accessing this website, run `composer install` to set up its dependencies.

## Containers

`Services` list:

* `web` – PHP 8.4 FPM + Nginx (port 27300 -> 80)
* `redis` – Redis 7 (api/system cache)

## Setting up environment

> If it's for production, set WEB_DOMAIN to the FQDN

```bash
export WEB_DOMAIN=www.example.com
docker compose up -d --build
cp .env.example .env # configure env variables
docker compose exec web composer install --no-dev
```

## Testing

Run tests (inside container or with local PHP 8.4 + extensions):

```bash
docker compose exec web composer install
docker compose exec web /vendor/bin/phpunit
```
