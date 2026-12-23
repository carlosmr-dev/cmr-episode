# Simple Podcast Importer

Preview and import selected podcast episodes from a public RSS feed.

[Carlos Martínez Romero](https://carlosmr.com) · GPL-2.0-or-later · WordPress 6.0+ · PHP 7.4+

## Uso

Ajustes → Podcast RSS. Introduce un feed HTTPS con MP3, previsualiza y elige episodios. Revisa y publica los borradores. Inserta `[cmr_episodes]`.

Instala el ZIP individual desde Plugins → Añadir plugin → Subir plugin. Para usar el código fuente, copia la carpeta del plugin en `wp-content/plugins/simple-podcast-importer/`. No requiere compilación. Prueba primero en una web aislada.

## Usage and limitations

Settings > Podcast RSS. Supply an HTTPS RSS 2.0 URL with MP3 enclosures, preview up to 50 complete items within the first 2 MB, then import selected drafts. Repeat imports skip matching GUIDs or audio URLs. Existing posts are never overwritten.

### External services

Only fetch authorized public feeds. The server contacts the supplied host and playback contacts the audio provider. Review their privacy terms and obtain consent if required. No scheduled requests. The site operator selects the provider. The preview stores episode metadata for up to 15 minutes. Requires SimpleXML. Use [cmr_episodes] on a page. Optional topic (taxonomy slug) and limit (1–50, default 12).

## Distribución

La versión 1.0.1 contiene el plugin y catálogos de español. El dominio de traducción es **simple-podcast-importer**. El ZIP instalable debe tener una única carpeta raíz con ese nombre y excluir los archivos de desarrollo de .distignore. Conserva los archivos de licencia y las traducciones. Consulta [readme.txt](readme.txt) para los requisitos y el historial.

## Verificación

Comprueba activación y desactivación por separado, acceso con perfiles diferentes, traducciones y comportamiento con el tema activo. Repite Plugin Check con cada versión. No utilices datos reales para los ejemplos.
