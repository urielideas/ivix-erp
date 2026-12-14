# Manual de usuario — IVIX ERP

Este manual describe lo que el sistema hace hoy. Si algo no está acá, no está
en el sistema: la última sección, [Lo que todavía no hace](#lo-que-todavía-no-hace),
dice qué falta, para que nadie busque una función que no existe.

---

## Índice

1. [Antes de empezar](#antes-de-empezar)
2. [Cómo está armado el sistema](#cómo-está-armado-el-sistema)
3. [Comercial](#comercial)
4. [Ventas](#ventas)
5. [Compras](#compras)
6. [Tesorería](#tesorería)
7. [Inventario](#inventario)
8. [Posventa](#posventa)
9. [Contabilidad](#contabilidad)
10. [Sistema](#sistema)
11. [El puente con el sitio web](#el-puente-con-el-sitio-web)
12. [Cuando el sistema no te deja](#cuando-el-sistema-no-te-deja)
13. [Lo que todavía no hace](#lo-que-todavía-no-hace)

---

## Antes de empezar

### Entrar

El sistema se abre en el navegador, en la dirección `/admin` del servidor donde
esté instalado. En una máquina de desarrollo es `http://localhost:8001/admin`.

Se entra con correo y contraseña. El primer usuario se crea al instalar, con los
datos que estén en el archivo de configuración del servidor (`ERP_USUARIO_INICIAL`
y `ERP_CLAVE_INICIAL`). Esa contraseña inicial es para arrancar: conviene
cambiarla desde **Sistema → Usuarios** la primera vez que se entra.

### El menú

Todo cuelga de ocho grupos en la barra de la izquierda. El orden no es
alfabético: va del trabajo diario hacia la configuración.

| Grupo | Para qué |
|---|---|
| **Comercial** | Las consultas que entran por el sitio y la ficha de cada cliente, proveedor o prospecto. |
| **Ventas** | Emitir facturas y notas, y ver lo emitido. |
| **Compras** | Cargar las facturas de los proveedores. |
| **Tesorería** | Cobrar, pagar y administrar cajas y cuentas bancarias. |
| **Inventario** | Productos, depósitos y el seguimiento de cada unidad por número de serie. |
| **Posventa** | Garantías, RMA y órdenes de servicio técnico. |
| **Contabilidad** | El plan de cuentas, el Libro Diario y los cinco informes contables. |
| **Sistema** | Usuarios, permisos, datos de la empresa y configuración fiscal. |

Cada usuario ve solamente los grupos para los que tiene permiso. Si falta una
opción del menú, no está roto: falta el permiso.

Dos opciones del menú llevan un número al lado, y las dos dicen lo mismo: algo
está esperando. **Consultas del sitio** cuenta las consultas nuevas sin atender y
**Órdenes de servicio** las órdenes abiertas.

### Quién puede qué

Hay dos clases de usuario:

- **Administrador**: puede todo, sin excepciones. No se le revisan permisos.
- **Usuario**: puede lo que su rol le dé, permiso por permiso.

Los permisos se agrupan por módulo y se asignan desde
**Sistema → Roles y permisos**. Son 42 y están descritos en
[Sistema → Roles y permisos](#roles-y-permisos).

La regla general de cada módulo es la misma: hay un permiso de *ver* y uno o
varios de *hacer*. Dar «ver» sin «hacer» es la forma de que alguien consulte sin
poder tocar nada.

---

## Cómo está armado el sistema

Cinco decisiones atraviesan todo el sistema. Entenderlas ahorra sorpresas.

### 1. Nada se borra

No hay botón de borrar en los comprobantes, los asientos, los cobros ni los
pagos. Un error no se borra: se corrige con otro documento que lo da vuelta.

- Un comprobante de venta mal emitido se anula con una **nota de crédito**.
- Un asiento mal registrado se **revierte**: queda el asiento original y al lado
  su contra-asiento.

Esto es lo que hace auditable al sistema. Un botón de «editar» rompería eso en
silencio: nadie sabría qué decía antes.

**Tampoco lo borra el administrador.** No es una cuestión de jerarquía: un libro
que alguien puede vaciar no respalda nada, y para eso están los libros. Lo que
no se borra nunca, por nadie:

| No se borra | Por qué |
|---|---|
| Asientos | Se revierten con otro asiento, y quedan los dos. |
| Comprobantes de venta | Se anulan con nota de crédito. La numeración no puede tener huecos. |
| Facturas de compra | Ya computaron IVA crédito fiscal: borrarlas descuadra el mes. |
| Cobros y pagos | Ya movieron plata y ya hicieron su asiento. |
| Datos de la empresa | Borrarla se lleva por delante el certificado de ARCA y los puntos de venta. |
| Certificados de ARCA | Se reemplazan cargando otro. |
| Números de serie | Son la historia de una unidad física. |
| Órdenes de servicio | Son el respaldo de lo que se le hizo al equipo de un cliente. |
| Oportunidades | Se cierran como perdidas. Son el rastro de alguien que pidió algo. |
| Usuarios | Se desactivan, así lo que hicieron sigue teniendo nombre. |

Sí se borra lo de catálogo que todavía no se usó: una cuenta del plan, un
producto, un depósito, una cuenta de tesorería, un punto de venta, un rol, un
tercero. Y aun así, si ya tiene movimientos, la base lo impide.

### 2. Lo que se registra, queda balanceado

Todo asiento cuadra al centavo o no entra. No hay forma de guardar un asiento
desbalanceado «para arreglarlo después».

### 3. La plata se guarda en centavos

Internamente todos los importes son números enteros de centavos. Es la razón por
la que las cuentas cierran siempre y no aparecen diferencias de un centavo al
sumar una lista larga.

En pantalla se escriben con coma decimal y punto de miles: `1.234.567,89`.

### 4. Las monedas no se mezclan

Un importe en pesos y uno en dólares no se suman por accidente: el sistema lo
impide. Donde hace falta, el comprobante guarda la moneda de origen y su
cotización.

### 5. Cada operación es una sola cosa

Facturar numera el comprobante, calcula el IVA, entrega los equipos y registra el
asiento **en una sola operación**. Si algo falla, no pasa nada de todo eso.

Por eso no existe «facturar ahora y asentar después»: habría equipos facturados
que siguen figurando disponibles, o ventas sin asiento.

---

## Comercial

### Consultas del sitio

**Menú:** Comercial → Consultas del sitio

Acá llega todo el que consulta por `www.ivixrobotics.com`: el formulario de
contacto, el calculador de recupero de inversión, el newsletter y el formulario
de concesionarios.

El número que aparece en rojo al lado del menú son las consultas **nuevas**, sin
atender. Se ve desde cualquier pantalla.

**La lista** muestra, de la más reciente a la más vieja:

| Columna | Qué dice |
|---|---|
| Entró | Cuándo consultó. Es la fecha del sitio, no la de la carga. |
| Quién | La persona, y debajo la empresa si la dio. |
| Por dónde | Formulario de contacto, Calculador de ROI, Newsletter o Quiero ser concesionario. Las dos marcadas en verde son de alta intención. |
| Calculó ahorrar | Solo en las del calculador: el ahorro mensual que el visitante vio, con el recupero en meses. |
| Estado | Nueva, Contactada, Cotizada, Ganada o Perdida. |
| La sigue | Qué usuario la tiene asignada. |

Se puede filtrar por estado y por origen.

**La ficha de una consulta** (botón «Abrir») muestra arriba de todo, cuando viene
del calculador, el recuadro **«Con esto llegó convencido»**: el ahorro por mes,
el ahorro anual, el modelo, cuántos equipos y el recupero.

> **Ese número es el que el visitante vio en el sitio y no se recalcula nunca.**
> Es con el que conviene abrir la conversación. Si el sistema lo rehiciera con
> los precios de hoy, estarías hablando de un número que el prospecto nunca vio.

Abajo: quién consultó (con el correo y el teléfono como vinieron), cómo viene la
consulta, qué escribió y las notas que se le fueron agregando.

**Cuatro botones arriba:**

- **Asignar** — elegir qué usuario la sigue.
- **Cambiar estado** — moverla por el embudo y anotar qué pasó. Lo que se anota
  se **suma** a las notas anteriores con fecha y hora, no las reemplaza: cuando
  la retoma otra persona, el historial es lo que sirve. Al pasar a Ganada o
  Perdida queda registrada la fecha de cierre.
- **Marcar como cliente** — ver abajo.
- **Ver la ficha** — ir al tercero.

**Permisos:** `comercial.ver` para la lista y la ficha; `comercial.trabajar` para
asignar, cambiar estado y marcar como cliente.

### Terceros

**Menú:** Comercial → Terceros

La ficha única de cada persona o empresa con la que IVIX tiene relación. Una sola
ficha por CUIT: el sistema no permite dos, porque dos fichas son dos cuentas
corrientes del mismo CUIT y esa plata después no cierra con nada.

**Los roles no son tipos.** El mismo taller puede comprarnos equipos y vendernos
repuestos, así que una ficha puede tener varios roles a la vez:

| Rol | Qué significa | Cuenta corriente |
|---|---|---|
| **Prospecto** | Consultó pero todavía no compró. | No tiene: no se le vendió nada. |
| **Cliente** | Le vendemos. | `1.1.02.001` Deudores por ventas |
| **Proveedor** | Nos vende. | `2.1.01.001` Proveedores locales |
| **Empleado** | Trabaja en IVIX. | `2.1.03.001` Sueldos a pagar |
| **Transportista** | Nos hace los fletes. | `2.1.01.004` |

> **Quien consulta por el sitio entra como Prospecto, no como Cliente.** Marcarlo
> cliente de entrada lo mete en la cartera de cobranzas y en los informes de
> deuda sin haber comprado nada.

**Marcar como cliente** (desde la consulta o desde la ficha) hace tres cosas, no
una: le da el rol de cliente, le abre la cuenta corriente —sin ella el primer
comprobante no tiene dónde acumular el saldo— y le saca el rol de prospecto, que
dice lo contrario. Los demás roles no se tocan.

**Qué se carga en la ficha:**

- Razón social y nombre de fantasía.
- CUIT o documento. El sistema valida el dígito verificador del CUIT y elige solo
  el tipo de documento que corresponde.
- Condición de IVA: Responsable inscripto, Exento, Consumidor final,
  Monotributista, No categorizado, Proveedor del exterior, Cliente del exterior,
  Monotributista social o No alcanzado.
- Condición de Ingresos Brutos: Local, Convenio Multilateral, Exento o
  No inscripto, con su número.
- Si es agente de retención y/o de percepción.
- Límite de crédito y días de pago (solo para el rol Cliente).
- **Domicilios**, cada uno con su tipo: Legal, Comercial, De entrega o De
  depósito. El legal es el que va en la factura; si no hay, vale el comercial.
- **Contactos**, con el detalle de a quién se le manda cada cosa: no siempre es
  la misma persona la que recibe la factura y la que atiende un service.

La ficha muestra también **lo que debe** (si es cliente) y **lo que se le debe**
(si es proveedor), calculado de los comprobantes y los pagos, no cargado a mano.

**Permisos:** `terceros.ver`, `terceros.crear`, `terceros.editar`,
`terceros.desactivar`, `terceros.credito.fijar`.

---

## Ventas

### Facturar

**Menú:** Ventas → Facturar

La pantalla para emitir un comprobante. Se eligen el punto de venta, el tipo, el
cliente y la fecha; después se cargan los renglones.

**La letra la elige el sistema**, no el usuario: sale de la condición de IVA de
IVIX cruzada con la del cliente. Responsable inscripto a responsable inscripto es
**A**; a consumidor final o monotributista es **B**; al exterior es **E**. Elegir
la letra a mano es la forma más común de emitir mal un comprobante.

**Tipos:** Factura, Nota de crédito, Nota de débito y Remito.

**Cada renglón** lleva producto o descripción, cantidad, precio unitario,
descuento opcional y alícuota de IVA. Las alícuotas disponibles son las de ARCA:
No gravado, Exento, 0 %, 2,5 %, 5 %, 10,5 %, 21 % y 27 %.

**Los totales se ven mientras se carga**, antes de emitir: neto, IVA por alícuota
y total. El IVA se calcula sobre el neto acumulado de cada alícuota y no renglón
por renglón; sumar el IVA de cada renglón redondeado da un total distinto del que
calcula ARCA, y el comprobante se rechaza.

**Si el producto se sigue por número de serie**, hay que elegir qué unidades se
entregan. Al emitir, esas unidades pasan a Entregada en el inventario. No hay
forma de facturar un equipo y que siga figurando disponible.

**Lo que pasa al presionar Emitir**, todo junto o nada:

1. Se numera el comprobante, correlativo y sin huecos por punto de venta y tipo.
2. Se calculan el neto, el IVA y el total.
3. Se entregan las unidades con número de serie.
4. Se registra el asiento en el Libro Diario.

**Un comprobante emitido no se toca.** Para corregirlo se emite una nota de
crédito.

**Permisos:** `ventas.emitir`, y `ventas.precios.fijar` para cargar precios y
descuentos.

### Comprobantes

**Menú:** Ventas → Comprobantes

La lista de todo lo emitido, con su número, cliente, fecha, total y estado de
cobro. La ficha de cada uno muestra los renglones, el IVA por alícuota, el saldo
pendiente y el enlace al asiento que generó.

No se puede crear, editar ni borrar desde acá: los comprobantes se emiten en
**Facturar**.

**Permisos:** `ventas.ver`; `ventas.anular` para la nota de crédito de anulación.

---

## Compras

### Cargar una factura

**Menú:** Compras → Cargar una factura

La diferencia de fondo con las ventas: **el número no lo pone IVIX, lo pone el
proveedor.** Así que acá el control no es numerar bien, es no cargar dos veces la
misma factura.

Se cargan el tipo, el proveedor, la letra, el punto de venta y el número tal como
vienen impresos en el papel, más la fecha, el vencimiento y el CAE si lo tiene.

> **La misma factura dos veces es pagarle dos veces al proveedor y computar el
> IVA dos veces.** El sistema lo rechaza con un aviso que dice con qué fecha ya
> está cargada. La garantía está en la base de datos, así que vale incluso si dos
> personas la cargan al mismo tiempo.

**Cada renglón** se imputa a una cuenta. El selector no ofrece el plan completo:
solo gastos (`5.x`), bienes de cambio (`1.1.04`) y bienes de uso (`1.2`). Ofrecer
todo el plan es invitar a imputar una compra al patrimonio neto.

**Percepciones.** Se cargan aparte de los renglones, una por tipo: IVA, Ingresos
Brutos o Ganancias. Van a su propia cuenta de crédito fiscal, no a gasto: son
plata a favor de IVIX, no un costo.

**La cuenta de la deuda depende del proveedor:** si es del exterior va a
`2.1.01.002` Proveedores del exterior, y si es local a `2.1.01.001` Proveedores
locales. No es un detalle de prolijidad: mezclarlas hace imposible saber cuánta
deuda está expuesta al tipo de cambio.

**Permisos:** `compras.registrar`.

### Facturas de proveedores

**Menú:** Compras → Facturas de proveedores

La lista de lo cargado, con el saldo de cada factura y si está pagada. La ficha
muestra los renglones, las percepciones, el saldo y el asiento.

**Permisos:** `compras.ver`.

---

## Tesorería

### Cobrar

**Menú:** Tesorería → Cobrar

Al elegir el cliente, la pantalla **trae lo que debe con el saldo de cada
comprobante ya puesto**. La cuenta de cuánto falta no la tiene que hacer quien
cobra.

Se cargan:

- **Lo que entra**, un renglón por medio de pago: Efectivo, Transferencia,
  Cheque, Cheque diferido, Tarjeta, Depósito o Compensación. Cada uno indica a
  qué caja o cuenta bancaria entra.
- **Las retenciones que el cliente practicó**, si practicó: Ganancias, IVA, SUSS
  o Ingresos Brutos, con el número de certificado.
- **Qué comprobantes cancela** y por cuánto.

> **Una retención cancela deuda igual que la plata.** El cliente que retiene
> cancela la factura completa pero te entrega menos: la diferencia la deposita él
> a ARCA en tu nombre, y ese certificado es plata tuya a cuenta de impuestos. Si
> no se carga, la factura queda figurando impaga y el certificado se pierde.

La pantalla muestra en todo momento cuánto entró, cuánto se retuvo, cuánto se
cancela y cuánto queda a cuenta, y avisa en rojo si se está cancelando más de lo
que entró más lo retenido.

**Lo que sobra queda a cuenta** del cliente, en `2.1.05.001` Anticipos de
clientes. No se pierde ni obliga a inventar una imputación.

**Permisos:** `tesoreria.cobrar`.

### Pagar

**Menú:** Tesorería → Pagar

Parecido a cobrar, pero **no es su espejo**. Al pagar, IVIX actúa como agente de
retención: lo que el proveedor cancela y lo que se lleva son dos números
distintos, y la diferencia es plata que hay que depositarle a ARCA.

La pantalla muestra cuatro columnas: **Sale del banco**, **Se retiene**,
**Cancela deuda** y **Queda a cuenta**, y el texto explica la diferencia:
«El proveedor cancela 234.950,00 pero se lleva 228.950,00. La diferencia no es de
IVIX: hay que depositarla.»

La sección de retenciones está siempre a la vista, no colapsada: en Argentina
retener es lo normal, no la excepción, y lo que se esconde se olvida. Olvidar una
retención es pagar de más y quedar expuesto a la multa por no retener.

Cada tipo de retención va a su cuenta de «Retenciones a depositar»:
Ganancias a `2.1.02.003`, IVA a `2.1.02.004`, SUSS a `2.1.02.005` e Ingresos
Brutos a `2.1.02.010`.

**Permisos:** `tesoreria.pagar`.

### Recibos y Órdenes de pago

**Menú:** Tesorería → Recibos · Tesorería → Órdenes de pago

Las listas de lo cobrado y lo pagado. Cada ficha muestra de dónde salió o entró
la plata, qué canceló, qué retenciones llevó, cuánto quedó a cuenta y el enlace
al asiento.

**Permisos:** `tesoreria.ver`.

### Cajas y bancos

**Menú:** Tesorería → Cajas y bancos

Las cuentas por donde pasa la plata, cada una atada a una cuenta del plan
contable. Cuatro tipos: Caja, Banco, Tarjeta y Virtual (billeteras).

Una cuenta de tesorería sin cuenta contable asignada no sirve: el sistema rechaza
el cobro o el pago antes de registrarlo, porque el asiento no tendría dónde
imputar la plata.

**Permisos:** `tesoreria.cuentas.administrar`.

---

## Inventario

### Productos

**Menú:** Inventario → Productos

El catálogo. Tres tipos:

| Tipo | Ejemplo | Mueve stock |
|---|---|---|
| **Bien** | Un robot Gausium GS140 | Sí |
| **Repuesto** | Una rueda, un sensor | Sí |
| **Servicio** | Instalación, mano de obra | No |

Cada producto define:

- Código, nombre y descripción.
- Unidad de medida.
- **Si lleva número de serie.** Esta es la decisión importante: ver abajo.
- **Meses de garantía.** Es lo que fija hasta cuándo responde IVIX por cada
  unidad que se entregue.
- La alícuota de IVA con la que se factura.
- Precio de lista.
- Las tres cuentas contables: de venta, de costo y de stock.

> **Un producto que se sigue por número de serie no se puede facturar sin elegir
> qué unidad se entrega.** Es lo que permite saber, dos años después, qué equipo
> exacto tiene cada cliente y si está en garantía.

**Permisos:** `inventario.ver`, `inventario.productos.editar`.

### Números de serie

**Menú:** Inventario → Números de serie

Una ficha por unidad física. Cada equipo que entra a la casa tiene la suya, con
toda su historia: cuándo entró, a qué depósito, a quién se le vendió, cuándo
volvió al taller y por qué.

**Cinco estados:**

| Estado | Qué significa |
|---|---|
| **En stock** | Está en un depósito, disponible. |
| **Reservada** | Comprometida para un cliente, todavía sin entregar. |
| **Entregada** | Se facturó y está en poder del cliente. |
| **En servicio** | Volvió al taller. |
| **De baja** | No vuelve a circular. |

**El estado no se edita a mano.** Cambia solo por un movimiento, y cada
movimiento queda registrado con su motivo: Recepción, Traslado, Reserva,
Liberación de reserva, Entrega, Ingreso por servicio, Devolución, Reemplazo, Baja
o Ajuste.

> El movimiento y el estado se escriben juntos, en la misma operación. Si se
> hicieran por separado, un fallo en el medio dejaría la ficha diciendo una cosa
> y la historia otra, y no habría forma de saber cuál tiene razón.

**Recibir una unidad** es darla de alta: la primera vez que entra a la casa. Se
indican el producto, el número de serie, el depósito y, si corresponde, la
factura de compra.

**Permisos:** `inventario.series.recibir` para recibir;
`inventario.series.mover` para trasladar, reservar y entregar;
`inventario.ajustar` para los ajustes a mano.

### Depósitos

**Menú:** Inventario → Depósitos

Los lugares físicos donde están las unidades. Cada uno con su código, nombre,
dirección y si está activo.

**Permisos:** `inventario.depositos.editar`.

---

## Posventa

### Órdenes de servicio

**Menú:** Posventa → Órdenes de servicio

Garantías, RMA y servicio técnico, todo en el mismo circuito.

El número al lado del menú son las **órdenes abiertas**: las que todavía no se
entregaron ni se rechazaron.

**Recibir un equipo abre su orden, y las dos cosas pasan juntas:** el equipo está
en el taller porque hay una orden, y hay una orden porque el equipo está en el
taller. Si se pudieran hacer por separado habría equipos en el taller sin orden
que los explique.

Al recibir se indican la unidad (por número de serie), quién la trae, qué falla
reporta y en qué estado llegó. La unidad pasa a **En servicio** en el inventario.

**Ocho estados**, en el orden en que suele avanzar una orden:

1. **Recibida** — entró al taller.
2. **En diagnóstico** — se está revisando.
3. **Presupuestada** — hay un número para pasarle al cliente.
4. **Esperando repuestos** — el presupuesto se aprobó y falta material.
5. **En reparación** — se está trabajando.
6. **Terminada** — lista para devolver.
7. **Entregada** — volvió al cliente.
8. **Rechazada** — el cliente no aprobó el presupuesto.

**La garantía la decide el sistema, no el usuario.** Cada número de serie guarda
hasta cuándo le corre la garantía; al recibir el equipo, el sistema compara esa
fecha con la de recepción y deja la orden marcada como en garantía o fuera de
ella. Queda guardada también la fecha de garantía que tenía al recibirla, así que
la decisión se puede revisar después aunque la ficha cambie.

> **Sin fecha de garantía, no hay garantía: el sistema no asume una por las
> dudas.** Si una unidad vieja no tiene la fecha cargada, hay que cargarla.

Y hay una regla que el sistema hace cumplir: **una orden en garantía no se
cobra.** Si se intenta marcarla como cobrable estando en garantía, la rechaza.
Dejar que se marque a mano es dejar que se le cobre a quien está en garantía, que
es la forma más rápida de perder un cliente de medio millón de pesos.

**Cerrar la orden y devolver el equipo son una sola cosa**: si se pudieran hacer
por separado quedarían equipos entregados con la orden abierta, o al revés.

**Permisos:** `posventa.ver`, `posventa.recibir`, `posventa.trabajar`,
`posventa.cerrar`.

---

## Contabilidad

### Plan de cuentas

**Menú:** Contabilidad → Plan de cuentas

El plan viene cargado completo según normas argentinas, con cuatro niveles de
código (`1.1.02.001`). Los cinco grandes grupos:

| Código | Grupo | Saldo normal |
|---|---|---|
| `1` | Activo | Debe |
| `2` | Pasivo | Haber |
| `3` | Patrimonio neto | Haber |
| `4` | Resultados positivos (ingresos) | Haber |
| `5` | Resultados negativos (gastos) | Debe |

Dos marcas por cuenta importan:

- **Imputable** — si se le pueden cargar asientos. Las cuentas de agrupación
  (`1`, `1.1`, `1.1.02`) no son imputables: son títulos.
- **Regularizadora** — si resta del rubro que corrige en lugar de sumar. La
  amortización acumulada de bienes de uso es activo y **resta** del activo; no es
  una deuda. Aparece en los informes entre paréntesis.

**Permisos:** `contabilidad.ver`, `contabilidad.plan.editar`.

### Libro Diario

**Menú:** Contabilidad → Libro Diario

Todos los asientos, numerados y en orden. Cada uno muestra la fecha, el concepto,
el tipo, los renglones con su debe y haber, y de dónde vino: un comprobante, un
cobro, un pago o una carga a mano.

**Cinco tipos de asiento:**

| Tipo | Cuándo |
|---|---|
| **Normal** | El movimiento de todos los días. |
| **Apertura** | El asiento número uno del ejercicio. |
| **Ajuste** | Correcciones y devengamientos. |
| **Refundición** | Cierra las cuentas de resultado contra el patrimonio. |
| **Cierre** | El último del ejercicio. |

**Dos estados:** Borrador y Registrado. Un borrador todavía no tiene efecto
contable y no aparece en ningún informe. Un asiento registrado no se modifica
nunca.

**Para corregir un asiento registrado se usa Revertir.** El sistema genera el
contra-asiento, los deja vinculados en los dos sentidos y no permite revertir dos
veces el mismo. Queda lo que pasó, y al lado su corrección: eso es lo que hace
auditable al libro.

**Permisos:** `contabilidad.ver`, `contabilidad.asientos.crear`,
`contabilidad.asientos.anular`.

### Saldos de apertura

**Menú:** Contabilidad → Saldos de apertura

Para traer los saldos del sistema anterior al arrancar un ejercicio.

La pantalla **muestra lo que entendió del archivo y cuánto falta para que cuadre,
antes de tocar la contabilidad**: un balance de apertura mal cargado se arrastra
a todo el ejercicio, y revertirlo es una maniobra, no un botón.

Tres reglas que solo valen para una apertura:

- Va primero: ningún asiento puede ser anterior.
- No lleva cuentas de resultado: un ejercicio arranca sin ganancias ni pérdidas.
- Cada cuenta aparece una sola vez.

**Permisos:** `contabilidad.asientos.crear`.

### Los cinco informes

Todos piden un ejercicio y un período, y todos excluyen los borradores.

Un detalle que vale para los cinco: el último día del rango **entra**. Si se pide
hasta el 31 de marzo, lo del 31 de marzo está incluido.

#### Balance de sumas y saldos

**Menú:** Contabilidad → Balance de sumas y saldos

Sirve para controlar que la contabilidad cierre. Cuatro columnas por cuenta: debe,
haber, saldo deudor y saldo acreedor.

> **Tiene que cuadrar dos veces:** las sumas entre sí y los saldos entre sí. Lo
> segundo no se sigue de lo primero. Si no cuadra, la pantalla lo dice arriba de
> todo y no al final de una columna de cien números.

**El lado del saldo sale de los números, no del tipo de cuenta:** un banco girado
en descubierto tiene saldo acreedor aunque sea una cuenta de activo.

Cada cuenta enlaza a su mayor.

#### Libro mayor

**Menú:** Contabilidad → Libro mayor

El detalle de una cuenta: cada movimiento con su fecha, el asiento que lo generó,
el concepto, el debe, el haber y el **saldo corrido**.

Arranca con el **saldo anterior** al período. Sin eso la cuenta parecería haber
nacido el primer día del mes que se está mirando.

#### Posición de IVA

**Menú:** Contabilidad → Posición de IVA

Cuánto IVA hay que depositar en un mes. Se pide por mes y no por fechas sueltas,
porque la declaración es mensual.

```
  IVA débito fiscal          (2.1.02.001)
− IVA crédito fiscal         (1.1.03.001)
− Retenciones sufridas       (1.1.03.002)
− Percepciones sufridas      (1.1.03.003)
= A depositar  o  Saldo a favor
```

Sale **de las cuentas y no de los comprobantes**, así que incluye los ajustes
asentados a mano. Si el crédito supera al débito no muestra un «a pagar»
negativo: muestra saldo a favor.

#### Estado de resultados

**Menú:** Contabilidad → Estado de resultados

Cómo le fue a la empresa **en un período**. Ingresos menos gastos, agrupados por
cuenta, con el resultado arriba de todo y en verde o rojo según sea ganancia o
pérdida. Al costado, cuánto de cada $100 vendidos queda como ganancia.

Dos cosas que no entran, y es a propósito:

- **Mover plata entre cuentas no es resultado.** Un cobro no gana nada; contarlo
  como ingreso mostraría una ganancia que no existe.
- **La refundición no entra.** Cierra las cuentas de resultado contra el
  patrimonio, así que si entrara el resultado daría cero justo cuando ya está
  calculado.

#### Situación patrimonial

**Menú:** Contabilidad → Situación patrimonial

Qué tiene y qué debe la empresa **a una fecha**. Por eso pide un día y no dos: un
activo no «pasa» como pasa una venta, se acumula desde el inicio del ejercicio.

Tres totales arriba —Activo, Pasivo y Patrimonio neto— y el detalle por cuenta
abajo, agrupable por rubro.

> **El resultado del ejercicio es parte del patrimonio neto aunque todavía no se
> haya refundido**, y aparece como una línea propia. Sin eso el activo no cerraría
> con pasivo más patrimonio, y el estado quedaría inservible justo cuando más se
> usa: antes del cierre.

Dos presentaciones que importan:

- Una **cuenta de activo con saldo acreedor va al pasivo**: un banco en
  descubierto es una deuda, no un activo negativo.
- Una **regularizadora se queda en su rubro, restando**, entre paréntesis. La
  amortización acumulada en el pasivo inflaría los dos lados por el mismo
  importe: el total cuadraría igual y mostraría una empresa que tiene más y debe
  más de lo que es.

Si el estado no cuadra, lo dice arriba con la diferencia exacta.

Si el patrimonio neto es negativo, también lo dice: la empresa debe más de lo que
tiene.

**Permisos (los cinco informes):** `contabilidad.informes.ver`.

---

## Sistema

### Usuarios

**Menú:** Sistema → Usuarios

Alta, baja y modificación de quién entra al sistema, y qué rol tiene cada uno.

**Permisos:** `sistema.usuarios.administrar`.

### Roles y permisos

**Menú:** Sistema → Roles y permisos

Un rol es un conjunto de permisos. El rol **Administrador** puede todo y no se le
revisan permisos; los demás tienen exactamente lo que se les marque.

Los 42 permisos, por módulo:

| Módulo | Permisos |
|---|---|
| **Contabilidad** | Ver el Libro Diario y el plan · Registrar asientos · Revertir asientos · Modificar el plan · Cerrar y reabrir períodos · Cerrar el ejercicio · Ver balances y mayores |
| **Terceros** | Ver · Dar de alta · Modificar · Dar de baja · Fijar límite de crédito y días de pago |
| **Fiscal** | Ver la configuración · Modificar los datos de la empresa · Cargar el certificado de ARCA · Administrar puntos de venta · Ver los libros de IVA |
| **Inventario** | Ver · Dar de alta y modificar productos · Administrar depósitos · Recibir unidades · Mover unidades · Ajustar a mano |
| **Posventa** | Ver las órdenes · Recibir un equipo · Mover la orden por el taller · Cerrar y devolver |
| **Ventas** | Ver los comprobantes · Emitir · Anular con nota de crédito · Fijar precios y descuentos |
| **Comercial** | Ver las consultas del sitio · Trabajarlas |
| **Compras** | Ver las facturas de proveedores · Cargarlas |
| **Tesorería** | Ver cobros, pagos y cuentas · Cobrar · Pagar · Administrar cajas y cuentas |
| **Sistema** | Administrar usuarios · Administrar roles y permisos · Ver la bitácora |

**Permisos:** `sistema.roles.administrar`.

### Datos de la empresa

**Menú:** Sistema → Datos de la empresa

Razón social, CUIT, condición de IVA, domicilio fiscal, inicio de actividades y
condición de Ingresos Brutos.

Para IVIX: **responsable inscripto** y **Convenio Multilateral**.

Estos datos salen impresos en los comprobantes y viajan a ARCA, así que un error
acá sale en cada factura.

**Permisos:** `fiscal.empresa.editar`.

### Certificados de ARCA

**Menú:** Sistema → Certificados de ARCA

Para cargar el certificado digital el día que ARCA lo entregue. Se suben el
archivo `.crt` y la clave privada con la que se generó el pedido, y **el sistema
verifica que sean el par correcto antes de guardarlos**.

Sin esa verificación, una clave equivocada recién se descubriría cuando ARCA
rechaza el primer comprobante.

Cada certificado indica su entorno: **Homologación** (pruebas) o **Producción**.

> **Mientras no haya certificado de producción, la facturación electrónica
> trabaja en modo de prueba.** Los comprobantes se numeran y se asientan
> normalmente, pero no se autorizan ante ARCA.

**Permisos:** `fiscal.certificado.cargar`.

### Puntos de venta

**Menú:** Sistema → Puntos de venta

Los puntos de venta habilitados, con su número, nombre y modalidad:
**Electrónico**, **Manual** o **Controlador fiscal**.

La numeración de los comprobantes es correlativa y sin huecos **por punto de
venta y por tipo**.

**Permisos:** `fiscal.puntos_venta.administrar`.

---

## El puente con el sitio web

Las consultas de `www.ivixrobotics.com` llegan solas al ERP: el sitio las manda
apenas alguien completa un formulario, y aparecen en
**Comercial → Consultas del sitio**.

**Cómo funciona, en criollo:**

1. Alguien completa un formulario en el sitio (contacto, calculador de recupero,
   newsletter o concesionarios).
2. El sitio la guarda, le manda el correo a ventas como siempre, y **además** la
   manda al ERP.
3. En el ERP se crea la consulta y, si el correo es nuevo, la ficha del prospecto.

**Tres cosas que conviene saber:**

- **Si el ERP está caído, el sitio no se rompe.** El visitante recibe su hoja de
  recupero y su «gracias» igual. La consulta queda guardada en el sitio y se
  recupera después, con la herramienta `tools/erp_reenviar.php`.
- **Reenviar de más no duplica nada.** Cada consulta viaja con su número del
  sitio, y el ERP descarta la que ya tiene.
- **El spam no cruza.** Ensuciar el embudo del vendedor con basura es peor que no
  tener embudo.
- **La puerta tiene dos frenos.** Uno cuenta todo lo que golpea, con clave o sin
  ella, y es lo que impide que alguien pruebe claves de a millones. El otro
  cuenta solo lo que ya pasó la clave, hasta 60 consultas por minuto, que es muy
  por encima de lo que el sitio manda incluso reenviando las atrasadas. Si
  alguna vez el sitio recibe una respuesta «Demasiadas consultas seguidas», la
  consulta no se perdió: queda guardada y se reenvía.

**Lo que el ERP no contesta nunca:** por ese endpoint no sale ningún detalle de
cómo está hecho el sistema, ni siquiera cuando algo falla de verdad. Es lo único
que responde sin sesión, y una pantalla de error con el detalle adentro es el
mapa que busca cualquiera que esté probando. El sitio recibe «No se pudo
procesar la consulta» y nada más.

**El estado hoy:** el puente está **apagado** hasta que se configure. Para
encenderlo hacen falta tres cosas, y las tres se hacen una sola vez:

1. Un servidor donde esté instalado el ERP, accesible desde el servidor del sitio.
2. La dirección del ERP y una clave compartida: en el sitio van en `config.php`
   (`erp.url` y `erp.clave`), y la misma clave en el ERP como `SITIO_CLAVE`.
3. Aplicar `db/erp-puente.sql` en la base del sitio.

Mientras esas tres cosas no estén, el sitio funciona exactamente como antes.

---

## Cuando el sistema no te deja

El sistema no muestra «Error 500» ni «Datos inválidos»: cuando rechaza algo
explica qué está mal y por qué. Estos son los avisos que más se ven y qué hacer
con cada uno.

### Al registrar un asiento

| Aviso | Qué hacer |
|---|---|
| *«El asiento no cuadra: el debe suma X y el haber Y, una diferencia de Z.»* | Revisar los renglones. La diferencia está dicha, no hay que buscarla. |
| *«La cuenta X no acepta imputaciones: es de agrupación o está inactiva.»* | Elegir una cuenta del último nivel. `1.1.02` es un título; `1.1.02.001` es la cuenta. |
| *«La fecha X está fuera del ejercicio N, que va del A al B.»* | La fecha o el ejercicio están equivocados. |
| *«El período que contiene al X está cerrado.»* | Para corregir algo de un período cerrado hace falta un asiento en uno abierto. |
| *«Un renglón lleva un importe positivo; el lado lo decide el debe o el haber.»* | No se usan importes negativos: se cambia de columna. |

### Al emitir un comprobante

| Aviso | Qué hacer |
|---|---|
| *«Un comprobante sin renglones no documenta nada.»* | Cargar al menos un renglón. |
| *«Un precio negativo no baja el total: para eso está la nota de crédito.»* | Si hay que descontar, va como descuento o como nota de crédito. |
| *«No hay ningún ejercicio abierto para registrar el asiento de la venta.»* | Falta abrir el ejercicio en Contabilidad. |

### Al cargar una factura de compra

| Aviso | Qué hacer |
|---|---|
| *«Factura A 0004-00001193 de [proveedor] ya está cargada, con fecha dd/mm/aaaa.»* | **No cargarla de nuevo.** Está cargada; cargarla otra vez sería pagarle dos veces al proveedor y computar el IVA dos veces. |
| *«Una factura sin renglones no documenta ninguna compra.»* | Cargar al menos un renglón. |

### Al cobrar o pagar

| Aviso | Qué hacer |
|---|---|
| *«Un recibo sin ningún pago no documenta nada: no entró plata.»* | Cargar al menos un medio de pago. |
| *«Se está cancelando más de lo que entró más lo retenido.»* | Revisar las imputaciones: no se puede cancelar deuda sin plata o retención que la respalde. |
| *«La cuenta de tesorería no tiene cuenta contable asignada.»* | Asignársela en Tesorería → Cajas y bancos. |
| *«La factura es de otro proveedor.»* | Un pago no puede cancelar la deuda de un tercero distinto. |

### Al dar de alta un tercero

| Aviso | Qué hacer |
|---|---|
| *«Un tercero tiene que ser por lo menos una cosa: cliente, proveedor…»* | Marcar al menos un rol. |
| *«Falta el número de Ingresos Brutos: sin él no se puede calcular la retención.»* | Cargarlo, o cambiar la condición de IIBB. |
| CUIT rechazado | El dígito verificador no da. Está mal tipeado. |

### Al recibir o mover una unidad

| Aviso | Qué hacer |
|---|---|
| *«Si llegaron dos unidades, cada una tiene su propio número.»* | Recibirlas de a una. Un número de serie es de una sola unidad. |
| *«Hay que decir a quién se le entrega.»* | Sin eso no hay garantía que se pueda reclamar después. |

### Al cargar el certificado de ARCA

| Aviso | Qué hacer |
|---|---|
| *«Esa clave privada no es la del certificado.»* | Son el par con el que se generó el pedido. Buscar la clave correcta: no sirve otra. |
| *«El certificado no se pudo leer.»* | Tiene que ser el archivo que entregó ARCA, sin modificar. |

### Al administrar usuarios

| Aviso | Qué hacer |
|---|---|
| *«No se puede dejar al sistema sin administradores: nadie podría volver a entrar.»* | Nombrar otro administrador primero. |

### Operando importes

| Aviso | Qué hacer |
|---|---|
| *«No se pueden operar importes de monedas distintas.»* | Convertir uno a la moneda del otro con una cotización explícita. El sistema no inventa el tipo de cambio. |

---

### Cuando no aparece lo que buscás

No hay un aviso: la opción directamente no está en el menú, o la pantalla no
abre. **Eso no es una falla, es el permiso que falta.**

Cada pantalla pide el suyo, y el permiso gobierna la pantalla entera: verla,
crear, modificar y borrar. Un rol que puede ver Tesorería no por eso puede
cobrar, y uno que puede mirar los datos de la empresa no por eso puede
cambiarlos.

Si falta algo que necesitás para trabajar, es un cambio de rol: lo hace un
administrador en **Sistema → Roles y permisos**, no se resuelve volviendo a
entrar.

---

## Lo que todavía no hace

Un manual que promete lo que el sistema no hace es peor que no tener manual. Esto
es lo que falta, para que nadie lo busque:

### Facturación electrónica ante ARCA

El circuito de facturación está completo y los comprobantes se numeran, calculan
y asientan bien. **Lo que falta es la autorización en línea ante ARCA**: pedir el
CAE y recibirlo. Hasta que ARCA entregue el certificado de producción, la
facturación trabaja en modo de prueba.

La función para cargar el certificado ya está hecha
([Sistema → Certificados de ARCA](#certificados-de-arca)) y verifica el par
certificado/clave: el día que llegue el certificado, se sube y listo.

### Remitos y logística

El tipo de comprobante **Remito** existe, pero su circuito propio —preparación,
despacho, transportista, seguimiento de entrega— todavía no está. Hoy un remito
se emite como comprobante pero no mueve un circuito logístico aparte.

### Cierre de ejercicio

Los permisos de *cerrar períodos* y *cerrar el ejercicio* existen y los asientos
de **Refundición** y **Cierre** están contemplados como tipos, pero la operación
asistida de cierre —refundir las cuentas de resultado contra el patrimonio y
generar la apertura del ejercicio siguiente— todavía se hace a mano, con asientos
cargados en el Libro Diario.

### Ajuste por inflación (RT 6)

Decidido que se aplica, **a partir del ejercicio siguiente al que cierra el
31/12/2026**. Todavía no está implementado.

### Bitácora del sistema

El permiso *Ver la bitácora* existe, pero la pantalla de auditoría todavía no.
Mientras tanto, la trazabilidad está en los documentos mismos: cada asiento, cobro
y pago registra quién lo hizo y cuándo, y nada se borra.

### Imputación contable de la posventa

La orden de servicio registra si está en garantía y si se cobra, pero **el asiento
del costo de la garantía todavía no se genera solo**. Las cuentas están en el plan
(`5.2.05.001` Gastos de garantía, `2.1.05.002` Provisión para garantías); la
imputación se hace a mano desde el Libro Diario.

Lo que sí sale solo es la factura, cuando la orden se cobra: se emite desde
Ventas como cualquier otra.

### Libros de IVA

El permiso *Ver los libros de IVA* existe y la **Posición de IVA** ya da el número
a depositar, pero los libros de IVA Compras e IVA Ventas en formato de
presentación todavía no se emiten.

### Sueldos

Hay cuentas en el plan (`2.1.03.001` Sueldos a pagar, `2.1.03.002` Cargas
sociales a pagar) y el rol **Empleado** en terceros, pero no hay módulo de
liquidación de sueldos. Se asienta a mano.

---

## Mantenimiento de este manual

Este manual se actualiza con cada cambio del sistema. Si al usar el sistema algo
no coincide con lo que dice acá, el manual está atrasado: avisá, porque es un
error que hay que corregir.

La regla está escrita en el `CLAUDE.md` del proyecto, para que cualquiera que
trabaje en el código —persona o asistente— actualice el manual en el mismo commit
que el cambio.
