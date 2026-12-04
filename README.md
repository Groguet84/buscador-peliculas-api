# Buscador de películas: API

API en Symfony 8.1 que hace de intermediaria con [TMDB](https://www.themoviedb.org/). Devuelve los datos en español (`es-ES`) y guarda las respuestas en caché.

## Puesta en marcha

```bash
composer install
echo 'TMDB_API_TOKEN=tu_token_v4' > .env.local   # "API Read Access Token" de TMDB
symfony serve -d
```

## Endpoints

Todos los endpoints responden en JSON. Los errores siguen el formato `problem+json` de Symfony, con los campos `status`, `detail` y `violations`.

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/api/genres` | Lista de géneros `[{id, name}]` |
| GET | `/api/movies` | Explorar películas con filtros |
| GET | `/api/movies/search?q=…&page=1` | Buscar por título |
| GET | `/api/movies/{id}` | Detalle: sinopsis, reparto y plataformas en España |

### Filtros de `/api/movies`

| Parámetro | Ejemplo | Notas |
|---|---|---|
| `genres` | `28,878` | IDs separados por comas; la película debe tenerlos todos |
| `yearFrom` / `yearTo` | `1990` / `2005` | Año de estreno |
| `minRating` | `7.5` | De 0 a 10; exige al menos 100 votos |
| `maxRuntime` | `120` | En minutos |
| `language` | `en` | Idioma original (ISO 639-1) |
| `sort` | `popularity` | `popularity`, `rating` o `release_date` |
| `page` | `1` | De 1 a 500 |

TMDB no permite combinar la búsqueda por texto con estos filtros. Por eso la búsqueda por título tiene su propio endpoint.

### Respuestas

- Los listados devuelven `{ page, totalPages, totalResults, results: [MovieSummary] }`.
- El detalle incluye `cast` (las 10 primeras personas del reparto) y `watchProviders`:
  - `region`
  - `link`
  - `flatrate`, `free`, `ads`, `rent` y `buy`

  Los datos de plataformas vienen de JustWatch y hay que citarlos en la app.

### Códigos de error

- `422`: parámetros no válidos.
- `404`: la película no existe.
- `502`: TMDB no responde, o el token falta o no es válido.

## Caché

- **En el servidor:** el pool `cache.tmdb` guarda en ficheros. Los géneros duran 24 h, el detalle 6 h y los listados 1 h.
- **En el cliente:** las respuestas llevan `Cache-Control: public, max-age=…` con esos mismos tiempos.

## Tests

```bash
php bin/phpunit
```

Los tests no llaman a TMDB. Usan `tests/Tmdb/MockTmdbTransport.php` con los fixtures de `tests/Fixtures/tmdb/`.
