<?php

namespace App\Dominio\Acceso;

/**
 * Todo lo que se puede hacer en el sistema, enumerado.
 *
 * Los permisos son código y no datos: aparecen cuando se escribe el módulo
 * que los usa y desaparecen cuando ese módulo se va. Guardarlos en una tabla
 * dejaría filas huérfanas apuntando a pantallas que ya no existen.
 *
 * El administrador los tiene todos sin que nadie se los dé, así que agregar
 * un caso acá no lo deja a medias.
 */
enum Permiso: string
{
    // Contabilidad
    case ContabilidadVer = 'contabilidad.ver';
    case ContabilidadAsientosCrear = 'contabilidad.asientos.crear';
    case ContabilidadAsientosAnular = 'contabilidad.asientos.anular';
    case ContabilidadPlanEditar = 'contabilidad.plan.editar';
    case ContabilidadPeriodosCerrar = 'contabilidad.periodos.cerrar';
    case ContabilidadEjercicioCerrar = 'contabilidad.ejercicio.cerrar';
    case ContabilidadInformesVer = 'contabilidad.informes.ver';

    // Terceros
    case TercerosVer = 'terceros.ver';
    case TercerosCrear = 'terceros.crear';
    case TercerosEditar = 'terceros.editar';
    case TercerosDesactivar = 'terceros.desactivar';
    case TercerosCreditoFijar = 'terceros.credito.fijar';

    // Fiscal
    case FiscalVer = 'fiscal.ver';
    case FiscalEmpresaEditar = 'fiscal.empresa.editar';
    case FiscalCertificadoCargar = 'fiscal.certificado.cargar';
    case FiscalPuntosVentaAdministrar = 'fiscal.puntos_venta.administrar';
    case FiscalLibrosVer = 'fiscal.libros.ver';

    // Inventario
    case InventarioVer = 'inventario.ver';
    case InventarioProductosEditar = 'inventario.productos.editar';
    case InventarioDepositosEditar = 'inventario.depositos.editar';
    case InventarioSeriesRecibir = 'inventario.series.recibir';
    case InventarioSeriesMover = 'inventario.series.mover';
    case InventarioAjustar = 'inventario.ajustar';

    // Posventa
    case PosventaVer = 'posventa.ver';
    case PosventaRecibir = 'posventa.recibir';
    case PosventaTrabajar = 'posventa.trabajar';
    case PosventaCerrar = 'posventa.cerrar';

    // Ventas
    case VentasVer = 'ventas.ver';
    case VentasEmitir = 'ventas.emitir';
    case VentasAnular = 'ventas.anular';
    case VentasPreciosFijar = 'ventas.precios.fijar';

    // Comercial
    case ComercialVer = 'comercial.ver';
    case ComercialTrabajar = 'comercial.trabajar';

    // Compras
    case ComprasVer = 'compras.ver';
    case ComprasRegistrar = 'compras.registrar';

    // Tesorería
    case TesoreriaVer = 'tesoreria.ver';
    case TesoreriaCobrar = 'tesoreria.cobrar';
    case TesoreriaPagar = 'tesoreria.pagar';
    case TesoreriaCuentasAdministrar = 'tesoreria.cuentas.administrar';

    // Sistema
    case SistemaUsuariosAdministrar = 'sistema.usuarios.administrar';
    case SistemaRolesAdministrar = 'sistema.roles.administrar';
    case SistemaAuditoriaVer = 'sistema.auditoria.ver';

    public function modulo(): string
    {
        return match (true) {
            str_starts_with($this->value, 'contabilidad.') => 'Contabilidad',
            str_starts_with($this->value, 'terceros.') => 'Terceros',
            str_starts_with($this->value, 'fiscal.') => 'Fiscal',
            str_starts_with($this->value, 'inventario.') => 'Inventario',
            str_starts_with($this->value, 'posventa.') => 'Posventa',
            str_starts_with($this->value, 'ventas.') => 'Ventas',
            str_starts_with($this->value, 'tesoreria.') => 'Tesorería',
            str_starts_with($this->value, 'compras.') => 'Compras',
            str_starts_with($this->value, 'comercial.') => 'Comercial',
            default => 'Sistema',
        };
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::ContabilidadVer => 'Ver el Libro Diario y el plan de cuentas',
            self::ContabilidadAsientosCrear => 'Registrar asientos',
            self::ContabilidadAsientosAnular => 'Revertir asientos registrados',
            self::ContabilidadPlanEditar => 'Modificar el plan de cuentas',
            self::ContabilidadPeriodosCerrar => 'Cerrar y reabrir períodos',
            self::ContabilidadEjercicioCerrar => 'Cerrar el ejercicio',
            self::ContabilidadInformesVer => 'Ver balances y mayores',

            self::TercerosVer => 'Ver clientes, proveedores y transportistas',
            self::TercerosCrear => 'Dar de alta un tercero',
            self::TercerosEditar => 'Modificar los datos de un tercero',
            self::TercerosDesactivar => 'Dar de baja un tercero',
            self::TercerosCreditoFijar => 'Fijar el límite de crédito y los días de pago',

            self::FiscalVer => 'Ver la configuración fiscal',
            self::FiscalEmpresaEditar => 'Modificar los datos de la empresa',
            self::FiscalCertificadoCargar => 'Cargar el certificado de ARCA',
            self::FiscalPuntosVentaAdministrar => 'Administrar los puntos de venta',
            self::FiscalLibrosVer => 'Ver los libros de IVA',

            self::InventarioVer => 'Ver productos, depósitos y números de serie',
            self::InventarioProductosEditar => 'Dar de alta y modificar productos',
            self::InventarioDepositosEditar => 'Administrar los depósitos',
            self::InventarioSeriesRecibir => 'Recibir unidades y darles número de serie',
            self::InventarioSeriesMover => 'Mover unidades: trasladar, reservar, entregar',
            self::InventarioAjustar => 'Ajustar el inventario a mano',

            self::PosventaVer => 'Ver las órdenes de servicio',
            self::PosventaRecibir => 'Recibir un equipo y abrir su orden',
            self::PosventaTrabajar => 'Mover la orden por el taller',
            self::PosventaCerrar => 'Cerrar la orden y devolver el equipo',

            self::VentasVer => 'Ver los comprobantes emitidos',
            self::VentasEmitir => 'Emitir facturas y notas',
            self::VentasAnular => 'Anular comprobantes con una nota de crédito',
            self::VentasPreciosFijar => 'Fijar precios y descuentos',

            self::ComercialVer => 'Ver las consultas que entran por el sitio',
            self::ComercialTrabajar => 'Trabajar las consultas: asignar, anotar y cerrar',

            self::ComprasVer => 'Ver las facturas de proveedores',
            self::ComprasRegistrar => 'Cargar facturas de proveedores',

            self::TesoreriaVer => 'Ver cobros, pagos y cuentas',
            self::TesoreriaCobrar => 'Registrar cobros',
            self::TesoreriaPagar => 'Registrar pagos',
            self::TesoreriaCuentasAdministrar => 'Administrar cajas y cuentas bancarias',

            self::SistemaUsuariosAdministrar => 'Administrar usuarios',
            self::SistemaRolesAdministrar => 'Administrar roles y permisos',
            self::SistemaAuditoriaVer => 'Ver la bitácora del sistema',
        };
    }

    /**
     * Los permisos agrupados por módulo, para poder mostrarlos en pantalla
     * sin una lista suelta de cincuenta renglones.
     *
     * @return array<string, list<self>>
     */
    public static function porModulo(): array
    {
        $agrupados = [];

        foreach (self::cases() as $permiso) {
            $agrupados[$permiso->modulo()][] = $permiso;
        }

        return $agrupados;
    }
}
