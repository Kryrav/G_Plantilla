# Arquitectura de Navegación y Gestión de Permisos (RBAC)

Este documento detalla la reestructuración propuesta para los módulos de **Catálogo, Compras, Almacén e Inventario**. El objetivo es eliminar vistas duplicadas, agrupar funcionalidades por afinidad operativa y establecer una segregación de funciones clara para el control de acceso basado en roles (RBAC).

---

## 1. Diagnóstico de la Estructura Actual

En las vistas originales se identificaron los siguientes problemas de arquitectura de información y seguridad:

1. **Saturación de pestañas:** La vista de *Catálogo de productos* concentra 8 pestañas heterogéneas (*Productos, Categorías, Unidades, Proveedores, Presentaciones, Existencias, Lotes y Kardex*).
2. **Duplicidad de módulos:** *Proveedores* y *Existencias* aparecen simultáneamente en *Catálogo de productos* y en *Abastecimiento*, generando rutas redundantes y mantenimiento doble de permisos.
3. **Mezcla de responsabilidades (Falta de segregación de funciones):** Se combinan datos maestros (configuración), compromisos financieros (compras) y movimientos físicos de bodega (recepciones y kardex) bajo un mismo nivel de navegación.

---

## 2. Nueva Distribución por Módulos

Para lograr una distribución equitativa e independiente, las vistas se dividen en **4 módulos principales**, cada uno con un máximo de 2 a 4 sub-vistas cohesionadas:

### Módulo 1: Catálogo Maestro

* **Propósito:** Administración de la ficha técnica y configuración estática de los artículos que comercializa o almacena la empresa.
* **Sub-vistas:**
  * **Productos:** Creación y edición de SKU, códigos de barras, precios de venta, impuestos y reglas de stock mínimo.
  * **Categorías:** Clasificación jerárquica y agrupación de productos.
  * **Presentaciones:** Formatos de empaque o venta (ej. caja, paquete, blister, unidad).
  * **Unidades:** Unidades de medida base para conversión y control (ej. kg, litro, metro, pieza).
* **Independencia:** Evita que el personal operativo de tienda o bodega altere precios o estructuras del catálogo por error.

### Módulo 2: Compras (Abastecimiento Comercial)

* **Propósito:** Gestión de relaciones comerciales con terceros y compromisos financieros de adquisición antes de la entrada física a almacén. *(Se independiza de Inventario).*
* **Sub-vistas:**
  * **Órdenes de Compra / Compras:** Registro de solicitudes de compra, negociación de costos, facturas de proveedor y condiciones de pago.
  * **Proveedores:** Directorio único de proveedores, datos fiscales (NIT), contactos y cuentas bancarias.
* **Independencia:** Protege información financiera sensible (costos de adquisición, márgenes y cuentas por pagar) frente a roles operativos de sucursal.

### Módulo 3: Operaciones de Almacén

* **Propósito:** Ejecución y validación del flujo físico de mercadería en la sucursal o casa matriz. Actúa como puente entre Compras e Inventario.
* **Sub-vistas:**
  * **Recepciones de inventario:** Verificación física de mercadería entrante (contra orden de compra o ingreso directo), asignación de lotes y confirmación de entrada al stock.
  * *(Escalable a futuro)* **Traspasos / Ajustes:** Envíos entre sucursales y bajas por merma o daño.
* **Independencia:** Permite que el bodeguero confirme cantidades recibidas sin necesidad de ver costos monetarios ni modificar facturas de compra.

### Módulo 4: Control de Inventario (Stock y Trazabilidad)

* **Propósito:** Consulta en tiempo real y auditoría histórica de las existencias de la sucursal activa.
* **Sub-vistas:**
  * **Existencias:** Consulta centralizada del stock disponible, reservado y en tránsito por almacén.
  * **Lotes:** Seguimiento de fechas de vencimiento, números de serie y trazabilidad por partida.
  * **Kardex:** Libro mayor de movimientos (entradas, salidas, ventas, traspasos) con saldo valorado o físico para auditoría.
* **Independencia:** Separa la consulta y auditoría de saldos de las pantallas de configuración y compra.

---

## 3. Matriz de Roles y Permisos (RBAC)

La siguiente tabla define la nomenclatura sugerida para los middlewares de autorización en backend y la visibilidad en el menú lateral (Frontend):

| Módulo | Sub-vista | Permisos Sugeridos (Slugs) | Roles con Acceso Típico |
| :--- | :--- | :--- | :--- |
| **Catálogo** | Productos<br>Categorías<br>Presentaciones<br>Unidades | `catalogo.ver`<br>`catalogo.crear`<br>`catalogo.editar`<br>`catalogo.eliminar` | • Administrador<br>• Gestor de Catálogo |
| **Compras** | Compras<br>Proveedores | `compras.ver`<br>`compras.crear`<br>`compras.aprobar`<br>`proveedores.gestionar` | • Encargado de Compras<br>• Gerencia / Casa Matriz |
| **Almacén** | Recepciones de inventario | `recepciones.ver`<br>`recepciones.crear`<br>`recepciones.confirmar` | • Jefe de Almacén<br>• Bodeguero de Sucursal |
| **Inventario** | Existencias<br>Lotes<br>Kardex | `inventario.ver`<br>`inventario.lotes.ver`<br>`kardex.ver`<br>`kardex.exportar` | • Jefe de Almacén<br>• Supervisor de Sucursal<br>• Auditor / Contador |

---

## 4. Reglas de Negocio para la Implementación en UI

1. **Un solo hogar por entidad:** *Proveedores* reside exclusivamente en **Compras**, y *Existencias* reside exclusivamente en **Inventario**.
2. **Renderizado condicional del menú:** Si un usuario no posee el permiso `*.ver` de ninguna sub-vista dentro de un módulo, el módulo padre debe ocultarse automáticamente de la barra lateral.
3. **Atajos contextuales sin duplicar vistas:** Si un usuario en *Compras* necesita consultar qué productos tienen stock bajo, se debe proveer un filtro o modal de consulta rápida dentro de *Compras*, evitando incrustar la pantalla completa de *Existencias* en dos lugares distintos.
4. **Modo solo lectura en Kardex:** Ningún rol debe tener permisos de edición o borrado directo sobre el *Kardex*; este debe alimentarse únicamente mediante eventos transaccionales (*Recepciones, Ventas, Ajustes*).