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

| Canal | Estado | API requerida |
|-------|--------|---------------|
| Facebook / Instagram | ✅ Listo | Meta Graph API (Page Access Token) |
| LinkedIn | ✅ Listo | LinkedIn API v2 (OAuth 2.0) |
| Twitter / X | ✅ Listo | Twitter API v2 (Bearer Token) |
| TikTok | ✅ Listo | TikTok Content Posting API (OAuth 2.0) |
| Google My Business | ✅ Listo | Google My Business API v4 (OAuth 2.0) |
| Mastodon | 🚧 Próximamente | |

## Requisitos

- WordPress 6.0+
- PHP 8.0+
- Apps de desarrollador en cada red social (gratuitas)

## Instalación

```bash
wp plugin install https://github.com/josecarlosnieto91/social-publisher/archive/refs/heads/main.zip
```

O descarga el ZIP desde GitHub y súbelo a Plugins > Añadir nuevo.

## Configuración

1. Ve a **Social Publisher** en el menú de administración
2. En la pestaña **Ajustes**, configura los canales que quieras usar
3. Activa la publicación automática
4. ¡Listo!

### Canales y credenciales necesarias

| Canal | Credenciales | Dónde obtenerlas |
|-------|-------------|------------------|
| Facebook | Page Access Token + Page ID | Meta Developers → App Business → Page Token |
| Instagram | Token de Facebook + Instagram Business ID | Vinculado a Facebook Page en Meta Business Suite |
| LinkedIn | OAuth 2.0 Token + Person/Company URN | LinkedIn Developer Portal → App → Productos |
| Twitter/X | Bearer Token (OAuth 2.0) | Twitter Developer Portal → Proyecto → Bearer Token |
| TikTok | Access Token + Open ID | TikTok for Developers → App → Content Posting |
| Google My Business | OAuth 2.0 Token + Location ID | Google Cloud Console → API → Business Profile |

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
