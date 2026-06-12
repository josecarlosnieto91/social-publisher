=== Social Publisher ===
Contributors: josecarlosnieto91
Tags: social media, facebook, instagram, auto-publish, scheduler
Requires at least: 6.0
Tested up to: 6.7
Stable tag: 1.0.0
Requires PHP: 8.0
License: GPLv2 or later

Publica automáticamente tus entradas de WordPress en redes sociales. Extensible, gratuito y sin dependencias externas.

== Description ==

Social Publisher te permite publicar automáticamente tus entradas de WordPress en Facebook e Instagram (y otras redes en el futuro) con solo pulsar "Publicar".

Características:

* Publicación automática al publicar una entrada
* Soporte para entradas programadas (scheduler)
* Mensaje personalizable con plantillas ({title}, {url}, {excerpt}...)
* Historial de todas las publicaciones realizadas
* Prueba de publicación desde el panel de administración
* Extensible: fácil de añadir nuevos canales (Twitter, LinkedIn, etc.)
* Sin dependencias externas, sin suscripciones

== Installation ==

1. Sube la carpeta `social-publisher` a `/wp-content/plugins/`
2. Activa el plugin desde el menú Plugins
3. Ve a Social Publisher > Ajustes
4. Configura tu token de acceso de Facebook y Page ID
5. ¡Listo! Las nuevas entradas se publicarán automáticamente

== Frequently Asked Questions ==

= ¿Necesito una app de Meta Developers? =

Sí, necesitas crear una app Business en Meta Developers y obtener un Page Access Token con permisos `pages_manage_posts`.

= ¿Publica también en Instagram? =

Si tu página de Facebook está vinculada a una cuenta de Instagram Business en Meta Business Suite, la publicación se replica automáticamente en Instagram.

= ¿Funciona con entradas programadas? =

Sí, cuando una entrada programada se publica, el plugin la publica automáticamente en redes sociales.

== Changelog ==

= 1.0.0 =
* Lanzamiento inicial
* Canal Facebook/Instagram
* Publicación automática al publicar
* Soporte para entradas programadas
* Panel de administración con ajustes e historial
* Prueba de publicación
