# PROYECTO_PROF_HIRMA

Copia ordenada del sistema de control de insumos quirúrgicos.

## Empieza aquí
1. **`NOTAS.html`** — bloc de notas visual con usuarios, claves y accesos (ábrelo con doble clic).
2. **`NOTAS.md`** — la misma información en texto.
3. **`INICIAR.bat`** — reinicia Apache y abre el sistema.

## Acceso rápido
http://127.0.0.1:8090/sistema.php

`admin` / `1234`

## Importante
- El sistema **en ejecución** está en `C:\laragon\Control_2_done`.
- Esta carpeta es la **copia de entrega** en el escritorio.
- Si editas algo aquí, recuerda copiarlo a la carpeta en ejecución (o viceversa).

## Contenido
| Carpeta / archivo | Qué es |
|---|---|
| `config/` | Conexión a MySQL |
| `docs/` | Documentación del proyecto |
| `tests/` | Consultas de validación |
| `legacy/` | Sistema anterior (`simple_stock`), no se usa |
| `bdsabimedicjesus.sql` | Esquema de la base actual |
| `sistema.php` | Panel principal y administración |
| `operaciones.php` | Recepciones, salidas y consumos |
| `flujos_avanzados.php` | Consumo quirúrgico y ajustes |
| `exportar.php` | Exportación CSV |
