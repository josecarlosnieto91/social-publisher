# Social Publisher

Plugin WordPress para autopublicar entradas en redes sociales. Gratuito, extensible y sin dependencias externas.

## Características

- Publicación automática al publicar una entrada
- Soporte para entradas programadas (scheduler vía WP-Cron)
- Mensaje personalizable con plantillas (`{title}`, `{url}`, `{excerpt}`, etc.)
- Historial de publicaciones desde el panel de admin
- Prueba de publicación integrada
- Arquitectura extensible por canales
- Sin suscripciones ni servicios externos

## Canales disponibles

| Canal | Estado |
|-------|--------|
| Facebook / Instagram | ✅ Listo |
| Twitter (X) | 🚧 Próximamente |
| LinkedIn | 🚧 Próximamente |
| Mastodon | 🚧 Próximamente |

## Requisitos

- WordPress 6.0+
- PHP 8.0+
- App Business en Meta Developers (gratis)

## Instalación

```bash
wp plugin install https://github.com/josecarlosnieto91/social-publisher/archive/refs/heads/main.zip
```

O descarga el ZIP desde GitHub y súbelo a Plugins > Añadir nuevo.

## Configuración

1. Ve a **Social Publisher** en el menú de administración
2. En la pestaña **Ajustes**, configura:
   - **Token de Acceso**: Page Access Token de Meta con permisos `pages_manage_posts`
   - **ID de la Página**: ID numérico de tu página de Facebook
3. Activa la publicación automática
4. ¡Listo!

## Desarrollo

### Añadir un nuevo canal

Crea un archivo en `includes/channels/class-nuevocanal.php` implementando `ChannelInterface`:

```php
<?php
namespace SocialPublisher\Channels;

class Nuevocanal implements ChannelInterface {
    public function get_id(): string { return 'nuevocanal'; }
    public function get_name(): string { return 'Nuevo Canal'; }
    public function is_available(): bool { /* check config */ }
    public function publish(int $post_id, string $message, string $url, string $image_url = ''): array { /* API call */ }
    public function get_settings_fields(): array { /* fields array */ }
    public function validate_settings(array $settings): array { /* validation */ }
}
```

El plugin lo detecta automáticamente.

## Licencia

GPL v2 or later
