# Triage Obstétrico V20 — ERIO en dos hojas con letra grande

Este paquete contiene un actualizador para la versión reciente del proyecto **Triage_Obstetrico** en XAMPP.

## Cambios

- ERIO se imprime en **dos hojas tamaño carta**.
- Hoja 1: secciones I a VII.
- Hoja 2: Personal que acude al llamado, cierre y firmas.
- Tipografía, filas, títulos y celdas más grandes.
- Área amplia para firmas.
- Triage continúa en una sola hoja.
- No modifica MySQL, folios, datos ni almacenamiento offline.

## Instalación

1. Descarga y descomprime este ZIP.
2. Copia `actualizar_v20.php` dentro de la carpeta principal del tablero, por ejemplo:

   `C:\xampp\htdocs\Triage_Obstetrico\`

3. Abre en la computadora servidor:

   `http://localhost/Triage_Obstetrico/actualizar_v20.php`

4. Presiona **Aplicar actualización V20**.
5. Cierra las pestañas antiguas del tablero.
6. Abre:

   `http://IP-DE-LA-COMPUTADORA/Triage_Obstetrico/?v=20`

El actualizador crea automáticamente una carpeta `backup_v20_FECHA_HORA` con los archivos originales que modifica.
