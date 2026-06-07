# NikoCrow Blocks

Plugin de WordPress que añade bloques Gutenberg personalizados, Custom Post Types y funcionalidad de servidor para el portfolio cyberpunk de [nikocrow.com](https://nikocrow.com).

**Versión:** 1.9.0 · **PHP:** 8.0+ · **WordPress:** 6.1+

---

## Bloques incluidos

| Bloque | Descripción |
|---|---|
| `hero` | Sección principal de bienvenida con animaciones |
| `developer-stack` | Grid de tecnologías con iconos Devicon o SVG personalizados |
| `recent-projects` | Listado paginado de proyectos con animación GSAP |
| `contact-cta` | Formulario de contacto con envío AJAX |
| `cta-button` | Botón de llamada a la acción reutilizable |
| `brand-marquee` | Marquee horizontal de marcas o logos |
| `banner` | Banner con video de fondo YouTube (privacy-enhanced) |
| `social-links` | Iconos de redes sociales |
| `blender-cards` | Tarjetas de proyectos 3D / Blender |
| `ai-chat` | Chat interactivo con IA (Claude + voz ElevenLabs) |
| `pricing-plans` | Tabla de planes de precios |
| `github-contributions` | Gráfico de contribuciones de GitHub |

---

## Custom Post Types

### `nk_stack_item` — Stack Items
Gestiona las tecnologías del Developer Stack. Cada ítem tiene:
- `nk_icon_type` — `devicon` o `svg`
- `nk_icon_class` — clase CSS de Devicon (p.ej. `devicon-react-original`)
- `nk_icon_svg` — markup SVG inline personalizado
- `nk_icon_color` — color hex del icono

Incluye seeder con 15 ítems por defecto (GitHub, Claude, JS, PHP, WordPress, Laravel, etc.) accesible desde **Stack Items → Seed Data** en el admin.

### `nk_project` — Projects
Proyectos del portfolio. Campos meta:
- `nk_project_number` — número de orden visible
- `nk_project_tag` — etiqueta corta (p.ej. "Web App")
- `nk_project_url` — URL del proyecto
- `nk_project_icon` — icono representativo
- `nk_project_tech` — clases Devicon separadas por coma

**Taxonomía:** `nk_project_type` — clasifica proyectos por tipo.

---

## Bloque AI Chat

Integra dos APIs externas para crear una experiencia de chat con voz:

- **Claude (Anthropic)** — responde preguntas sobre Nicolas Castro usando el modelo `claude-sonnet-4-5`. Mantiene historial de conversación por sesión (últimos 10 mensajes via transients).
- **ElevenLabs** — convierte la respuesta de Claude a audio MP3 (`eleven_multilingual_v2`), devuelto como base64. El frontend decodifica y conecta el audio a un Web Audio analyser para animar partículas en tiempo real.

El asistente se llama **LUNA** y su system prompt es configurable desde el panel de administración.

### Configuración de las APIs

Ir a **Ajustes → NikoCrow AI Chat** (vía REST endpoint):

```
GET  /wp-json/nikocrow/v1/ai-settings
POST /wp-json/nikocrow/v1/ai-settings
```

Las API keys nunca se devuelven en texto plano. Enviar string vacío en el POST conserva la key existente.

---

## Formulario de contacto

El bloque `contact-cta` envía mensajes por AJAX y los procesa con `wp_mail`. La dirección receptora se configura en **Ajustes → NikoCrow Contact** o via:

```
GET  /wp-json/nikocrow/v1/contact-settings
POST /wp-json/nikocrow/v1/contact-settings
```

Para evitar que los correos caigan en spam se recomienda instalar **WP Mail SMTP** y configurarlo con Gmail App Password u otro proveedor SMTP.

---

## Instalación y desarrollo

```bash
# Instalar dependencias
npm install

# Desarrollo con hot-reload
npm run start

# Build de producción
npm run build
```

Los assets se compilan en `build/` con `@wordpress/scripts`. Esta carpeta **no se versiona** (ver `.gitignore`).

---

## Funcionalidad PHP adicional

- **Devicon CDN** — carga `devicon.min.css` desde jsDelivr solo en el frontend.
- **SVG uploads** — permite subir archivos `.svg` y `.svgz` a administradores.
- **Banner YouTube** — convierte iframes de `youtube.com` a `youtube-nocookie.com` y elimina `enablejsapi=1` para pasar los filtros de privacidad de Firefox y Safari.
- **Hero title** — oculta el título de la página en el DOM cuando contiene el bloque `hero` (sin afectar SEO ni menús).
- **Project thumbnail** — suprime la imagen destacada en el single de `nk_project` para que el tema no la duplique.
- **Emoji desactivados** — elimina el script de Twemoji de WordPress para evitar peticiones externas.
