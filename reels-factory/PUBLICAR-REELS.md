# Cómo publicar un reel de lista (una página)

Para quien publica en Instagram los reels de lista de la fábrica. Unos 5 minutos por reel. (English: `POSTING-REELS.md`.)

## 1. Elige el reel de hoy
- Inicio del panel → **Ver esta semana**: el reel de hoy está en la fila de hoy (las listas van primero). La lista completa está en **Todas las herramientas → Reels**.
- Los archivos están en `reels-factory/output/lista/`: el **.mp4** es el vídeo y el **.jpg** con el mismo nombre es la portada.
- Un **reel con mano** (una mano sostiene cada libro) se publica igual; sus archivos están en `reels-factory/output/hands/cartoon/`; su texto, listo para pegar, está en `hands.csv` en esa carpeta (columna *caption*). La mano es la que eligió el equipo el 18 de diciembre; antes de publicar, comprobad que el vídeo empieza con el título de la lista y que la mano sujeta cada libro por la esquina de abajo a la izquierda, con el pulgar a lo largo del borde de abajo.

## 2. Revísalo (30 segundos)
- Míralo una vez: los títulos de los libros están bien, las portadas no salen cortadas y la última pantalla muestra la lista entera.
- Las portadas salen al **tamaño real** de cada libro (los cm bajo el título). Un libro de cartón pequeño debe verse más pequeño que un álbum grande.
- Abre `reels-factory/output/preview.html`, marca **Show what Instagram covers** y comprueba que no haya texto bajo el rojo.

## 3. Publícalo (Metricool, versión web)
1. Planificación → nueva publicación → **Instagram → Reel**, y sube el .mp4.
2. **Portada:** sube el .jpg (la tarjeta del título). Es lo que se ve en la cuadrícula del perfil.
3. **Texto:** en **Todas las herramientas → Reels**, pulsa **Copiar texto** en ese reel y pégalo tal cual. Ya lleva la lista, la frase de "guárdala" y **5 hashtags**. Instagram permite 5 como máximo, así que no añadas más.
4. **Música:** el vídeo no tiene sonido a propósito. Pulsa **Add audio** en "Instagram presets" y elige una canción tranquila y popular. Si la que quieres no sale (Metricool solo muestra la música que Instagram permite a las apps), prográmalo para **publicar por notificación** y añade la canción en la app de Instagram cuando llegue el aviso.
5. **Hora:** la fecha y la hora que indica ese reel (17:30, hora de Madrid). Activa la **publicación automática**, salvo que en el paso 4 hayas elegido "por notificación".
6. **Programar.**

## 4. Después de publicarlo
- **Todas las herramientas → Reels → Marcar como publicado** en ese reel, para que el plan no lo vuelva a ofrecer.
- Todavía no respondas por mensaje privado a los comentarios que piden enlaces. El final "Comenta PALABRA" sigue apagado hasta que el jefe decida quién responde.

## Si algo sale mal
- Una palabra mal en pantalla: **Todas las herramientas → Reels → ✎ Palabras en pantalla**, corrígela y pulsa **🎬 Crear los vídeos**.
- Fechas pasadas: en el inicio sale una tarjeta naranja con el botón **Arreglar las fechas**. Púlsalo.
- El tamaño de un libro está mal (o un libro nuevo no tiene): abre su página en cuentosconvalor.es, busca **Dimensiones** y pon los dos números en `reels-factory/book_sizes.json` (ancho, alto en cm). Luego pulsa **🎬 Crear los vídeos**.
- Cualquier otra cosa: pulsa **Revisar todo** en el inicio y manda una captura.
