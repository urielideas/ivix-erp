# IVIX ERP — arquitectura

Sistema de gestión integral para IVIX Robotics: contabilidad argentina,
inventario con control por número de serie, posventa (garantías, RMA y
servicio técnico), ventas, compras, tesorería y logística.

Es un sistema **independiente** del sitio `ivixrobotics.com`. El sitio sigue
siendo un sitio: contenido, catálogo y captación. El ERP es donde vive la
operación de la empresa.

---

## Por qué está separado

El sitio corre en hosting compartido con MySQL 5.6 —sin parches desde 2021—,
se publica por FTPS y las migraciones se aplican a mano. Eso alcanza para
páginas. No alcanza para los libros de la empresa, y menos para guardar el
certificado fiscal de ARCA.

El ERP necesita un VPS propio: PostgreSQL, procesos en segundo plano, copias
de seguridad automáticas y acceso restringido. No comparte raíz pública con
el sitio.

---

## Decisiones que no se negocian

Estas son las que cuestan años si se toman mal. Van primero porque todo lo
demás se apoya en ellas.

### 1. La plata es entera, nunca un decimal flotante

Todo importe se guarda como **entero en la unidad mínima** (centavos) junto
con su moneda. `$1.234,56` son `123456` y `ARS`. Nunca un `float`, en ningún
lugar, en ninguna etapa.

El motivo es viejo y conocido: `0,1 + 0,2` no da `0,3` en coma flotante. En
un balance eso aparece como un descuadre de un centavo que nadie encuentra.
Con enteros el problema no existe.

Las cotizaciones y los porcentajes, que sí tienen decimales, se guardan como
cadenas decimales y se operan con `bcmath`. El redondeo es explícito en cada
cuenta y está escrito: nunca queda a criterio del motor.

Consecuencia práctica: SQLite en desarrollo y PostgreSQL en producción dan
exactamente el mismo número, porque ninguno de los dos tiene que interpretar
un decimal.

### 2. El libro diario es la única fuente de verdad, y no se edita

Todo hecho económico termina en un asiento de partida doble. Un asiento
registrado (`registrado`) **no se modifica ni se borra nunca**. Si está mal,
se corrige con otro asiento que lo revierte.

Invariantes que el sistema hace cumplir, no que confía:

- La suma del debe es igual a la suma del haber, al centavo.
- Un asiento tiene al menos dos renglones.
- Solo se imputa a cuentas marcadas como imputables (las hojas del plan).
- No se registra nada en un período cerrado.
- Todos los renglones de un asiento comparten moneda de registro.

No es una validación de formulario: es una regla del dominio, probada, que
se verifica también cuando el asiento lo genera otro módulo.

### 3. Cada unidad física es una fila con su historia completa

IVIX vende robots, no cajas de tornillos. Cada equipo tiene número de serie,
y ese número es el hilo que une todo: compra → stock → venta → cliente →
garantía → RMA → service → reventa.

La serie no es un campo de texto en una factura. Es una entidad con estado y
una bitácora de todo lo que le pasó, de la que se desprenden la garantía y el
historial de servicio. Este es el corazón del negocio y por eso se construye
antes que las ventas.

### 4. Lo fiscal queda aislado detrás de una interfaz

ARCA cambia las reglas todos los años: nuevos regímenes de percepción,
cambios en el web service, formatos de libro nuevos. Si eso está mezclado con
el dominio, cada cambio de la AFIP toca medio sistema.

El módulo fiscal expone una interfaz estable (`Facturador`, `LibroIva`,
`Retenedor`) y adentro hace lo que haga falta. El resto del sistema no sabe
qué es un WSFEv1.

Además: mientras no haya certificado y punto de venta habilitados, el
facturador tiene una implementación de prueba que numera y valida igual pero
no sale a la red. El sistema se puede usar entero sin estar habilitado.

### 5. El dominio se escribe en castellano

`Asiento`, `PlanCuenta`, `Comprobante`, `Remito`, `Cuit`. No hay traducción
útil de «asiento de ajuste por inflación» ni de «percepción de IIBB
Convenio Multilateral», y traducir a medias es peor que no traducir. Es
además el idioma del sitio y de quien lo mantiene.

Lo que el framework exige en inglés (`up()`, `boot()`, `casts()`) queda en
inglés. El dominio, en castellano.

---

## Los módulos

Están en orden de construcción, no de importancia. Cada uno se apoya en los
anteriores.

| # | Módulo | Qué resuelve |
|---|--------|--------------|
| 1 | **Común** | Monto, Cuit, Cuil, redondeo, fechas, moneda |
| 2 | **Núcleo** | Empresa, sucursales, puntos de venta, monedas y cotizaciones, unidades de medida, ejercicios y períodos |
| 3 | **Contabilidad** | Plan de cuentas, asientos, mayor, balances, apertura y cierre de ejercicio, ajuste por inflación |
| 4 | **Terceros** | Clientes, proveedores, empleados y transportistas como roles de una misma entidad; condición de IVA e IIBB |
| 5 | **Inventario** | Artículos, depósitos, ubicaciones, movimientos, valuación, recuentos |
| 6 | **Series** | Cada unidad física, su estado y su historia |
| 7 | **Posventa** | Garantías por serie, RMA, órdenes de servicio, repuestos y mano de obra |
| 8 | **Ventas** | Presupuesto, pedido, remito, factura, nota de crédito y débito, cuenta corriente |
| 9 | **Compras** | Orden de compra, recepción, factura de proveedor, retenciones, cuenta corriente |
| 10 | **Tesorería** | Cajas, bancos, cheques propios y de terceros, conciliación |
| 11 | **Fiscal** | Factura electrónica ARCA, libros de IVA, percepciones y retenciones |
| 12 | **Logística** | Remitos, transportistas, hojas de ruta, seguimiento de entregas |
| 13 | **Integración** | API para el sitio: leads, consultas de ROI, disponibilidad, estado de un service |
| 14 | **Auditoría** | Bitácora inmutable, roles y permisos finos, segundo factor |

---

## Cómo se integra con el sitio

El sitio **no deja de funcionar si el ERP se cae**. Esa es la condición, y es
la misma disciplina que ya tiene `ivix-php` con sus migraciones: el código
sobrevive a que le falte la tabla.

Dirección del tráfico: **el sitio llama al ERP**, nunca al revés. El ERP no
necesita saber que el sitio existe.

- **Leads, consultas del calculador y pedidos de concesionario**: el sitio los
  guarda primero en su propia base, como hoy, y después los empuja al ERP. Si
  el empuje falla, queda pendiente y se reintenta. Nunca se pierde un lead
  porque el ERP no contestó.
- **Disponibilidad y plazos de entrega**: el sitio consulta y guarda la
  respuesta en caché con vencimiento. Si no hay respuesta, no muestra el dato
  — no inventa uno.
- **Estado de un service**: una página donde el cliente consulta su RMA con
  número de serie. Lectura, con token de un solo uso.
- **Precios**: siguen sin publicarse, que es una decisión tomada y escrita en
  el sitio. El ERP los tiene; la API pública no los devuelve.

Autenticación entre los dos: token de servicio con permisos acotados
(`leads.crear`, `stock.leer`), no un usuario con acceso a todo.

---

## El stack, y por qué

| Pieza | Elección | Motivo |
|-------|----------|--------|
| Lenguaje | PHP 8.3 | El mismo del sitio. Un lenguaje para mantener, no dos. Y el mejor ecosistema para ARCA. |
| Framework | Laravel 13 | Migraciones, transacciones, colas, pruebas y permisos resueltos y probados por millones. |
| Back-office | Filament 5 | Son más de treinta pantallas de alta y consulta. Escribirlas a mano son meses. |
| Base en producción | PostgreSQL 16 | Numéricos exactos, restricciones que se cumplen de verdad, y aislamiento serializable para el cierre de ejercicio. |
| Base en desarrollo | SQLite | Las pruebas corren en memoria y en segundos. Los importes son enteros, así que los dos motores coinciden. |
| API | Laravel + tokens | Lo que consume el sitio. |

---

## Decisiones tomadas

Respondidas el 10 de diciembre de 2026. Cada una define cómo se construye el
módulo que le toca, así que están acá y no en una conversación.

| # | Decisión | Qué implica |
|---|---|---|
| 1 | **IVIX es responsable inscripto** | Emite A a responsables inscriptos y B a monotributistas, exentos y consumidores finales. Nunca C. Lleva libro de IVA ventas y compras. |
| 2 | **Sin punto de venta ni certificado de ARCA todavía** | La facturación electrónica arranca en **homologación**. El sistema tiene que poder cargar el certificado y la clave cuando lleguen, y pasar a producción sin tocar código. |
| 3 | **IIBB por Convenio Multilateral** | El impuesto se reparte entre jurisdicciones por coeficiente. Las percepciones se calculan por jurisdicción del cliente, y hay que consultar el padrón de cada una. |
| 4 | **Ejercicio en curso cierra el 31/12/2026** | Hay que **cargar saldos de apertura** de un sistema anterior: un asiento de apertura que cuadre, cuenta por cuenta. |
| 5 | **Ajuste por inflación RT 6: se aplica, desde el ejercicio nuevo** | El ejercicio que cierra el 31/12/2026 va sin ajustar. El siguiente lleva reexpresión por índice y RECPAM. |
| 6 | **Cuatro usuarios, dos roles** | **Administrador** hace todo. **Usuario** arranca sin nada y se le habilita permiso por permiso, pantalla por pantalla. |

### Lo que falta para la decisión 2

El certificado de ARCA se tramita con una clave privada que genera la empresa.
El sistema guarda las dos cosas cifradas y nunca las muestra enteras. Lo que
hace falta de afuera:

1. El **CUIT** de IVIX y su clave fiscal nivel 3.
2. Generar el pedido de certificado (CSR) y subirlo a ARCA.
3. El **certificado** que ARCA devuelve (`.crt`).
4. El **punto de venta** habilitado para comprobantes electrónicos.

Hasta que estén, todo comprobante se emite contra el entorno de homologación y
queda marcado como de prueba: no tiene validez fiscal y no entra en los libros.
