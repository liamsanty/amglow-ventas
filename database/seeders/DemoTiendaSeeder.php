<?php

namespace Database\Seeders;

use App\Models\Caja;
use App\Models\Caracteristica;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Marca;
use App\Models\Persona;
use App\Models\Producto;
use App\Models\Proveedore;
use App\Models\User;
use App\Models\Venta;
use App\Services\CajaService;
use App\Services\CompraService;
use App\Services\VentaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Datos de demostración para el sitio de pruebas (staging): una tienda de
 * belleza con productos (con foto), proveedores, clientes y unas semanas de
 * compras, ventas y caja diaria.
 *
 * Todo se registra con los mismos servicios que usa la app, así que stock,
 * kardex y caja cuadran. Es determinista (misma semilla) y solo corre una vez:
 * si ya existe el producto AMG-F01 no hace nada. En producción no corre.
 */
class DemoTiendaSeeder extends Seeder
{
    /** Días de historia hacia atrás (sin contar hoy). */
    public const DIAS = 42;

    /** Productos que no se reponen (código => surtido inicial), para que aparezcan "por agotarse" en el panel. */
    private const SIN_REPOSICION = ['AMG-F02' => 12, 'AMG-K03' => 18, 'AMG-P02' => 14, 'AMG-M05' => 15];

    /** @var array<string, int> id del producto por código */
    private array $productos = [];

    /** @var array<string, array{0: string, 1: int, 2: int, 3: int}> código => [marca, costo, precio, popularidad] */
    private array $catalogo = [];

    /** @var array<int, int> */
    private array $clientes = [];

    private int $consecutivoVenta = 1000;

    private int $consecutivoCompra = 500;

    /** Generador propio: así ningún otro código que use mt_rand cambia los datos que salen. */
    private Randomizer $rng;

    public function __construct(
        private CompraService $compras,
        private VentaService $ventas,
        private CajaService $cajas,
    ) {}

    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }
        if (Producto::where('codigo', 'AMG-F01')->exists()) {
            return;
        }

        if (function_exists('set_time_limit')) {
            @set_time_limit(600);
        }
        $this->rng = new Randomizer(new Mt19937(20261128));

        $admin = User::role('Administrador')->where('estado', 1)->orderBy('id')->first();
        $vendedor = User::role('Vendedor')->where('estado', 1)->orderBy('id')->first() ?? $admin;
        if (! $admin) {
            return;
        }

        $antes = Auth::user();
        Auth::setUser($admin);

        try {
            // Una caja que haya quedado abierta se cierra cuadrada antes de empezar
            if ($abierta = $this->cajas->abierta()) {
                $this->cajas->cerrar($abierta, $this->cajas->resumen($abierta)['efectivo_esperado']);
            }

            DB::transaction(function () use ($admin, $vendedor) {
                $this->desactivarProductosDePrueba();
                $proveedores = $this->crearProveedores();
                $this->crearCatalogo();
                $this->crearClientes();
                $this->simularDias($proveedores, $admin, $vendedor);
            });
        } finally {
            Carbon::setTestNow();
            $antes ? Auth::setUser($antes) : Auth::forgetUser();
        }
    }

    private function desactivarProductosDePrueba(): void
    {
        Producto::whereIn('nombre', ['adsfasdfasdfasf', 'A.B.C'])->update(['estado' => 0]);
    }

    /**
     * @return array<string, int> id del proveedor por marca que surte
     */
    private function crearProveedores(): array
    {
        $nit = $this->documento('NIT');
        $lista = [
            ['Laboratorios Kaia S.A.S.', '901.452.318-6', 'Cra. 15 # 93-47, Bogotá', ['Kaia Beauty']],
            ['Andina Naturales S.A.S.', '900.871.240-3', 'Cl. 10 # 43D-25, Medellín', ['Andina Natural', 'Selva Pura']],
            ['Cosméticos Brisa Caribe Ltda.', '890.112.574-1', 'Vía 40 # 79-110, Barranquilla', ['Brisa Caribe']],
            ['Flor de Café Cosmética S.A.S.', '901.233.906-9', 'Av. 6N # 23-61, Cali', ['Flor de Café']],
            ['Maquila Belleza Total S.A.S.', '900.664.105-2', 'Cl. 80 # 69Q-50, Bogotá', ['AMEGLOW']],
        ];

        $porMarca = [];
        foreach ($lista as [$nombre, $numero, $direccion, $marcas]) {
            $persona = Persona::create([
                'razon_social' => $nombre,
                'direccion' => $direccion,
                'tipo_persona' => 'juridica',
                'documento_id' => $nit,
                'numero_documento' => $numero,
                'estado' => 1,
            ]);
            $id = Proveedore::create(['persona_id' => $persona->id])->id;
            foreach ($marcas as $marca) {
                $porMarca[$marca] = $id;
            }
        }

        return $porMarca;
    }

    private function crearCatalogo(): void
    {
        $categorias = [];
        foreach ([
            'Cuidado facial' => 'Limpieza, hidratación y protección del rostro',
            'Cuidado corporal' => 'Cremas, aceites, exfoliantes y jabones',
            'Cuidado capilar' => 'Champú, acondicionador y tratamientos',
            'Maquillaje' => 'Labiales, bases, polvos y pestañinas',
            'Uñas' => 'Esmaltes y cuidado de cutícula',
            'Fragancias' => 'Perfumes y splash corporales',
        ] as $nombre => $descripcion) {
            $categorias[$nombre] = $this->caracteristica($nombre, $descripcion, 'categoria');
        }

        $marcas = [];
        foreach ([
            'AMEGLOW' => 'Marca propia',
            'Kaia Beauty' => 'Maquillaje y tratamientos',
            'Andina Natural' => 'Ingredientes naturales de los Andes',
            'Brisa Caribe' => 'Cuidado corporal y solar',
            'Flor de Café' => 'Cosmética con café colombiano',
            'Selva Pura' => 'Productos artesanales y botánicos',
        ] as $nombre => $descripcion) {
            $marcas[$nombre] = $this->caracteristica($nombre, $descripcion, 'marca');
        }

        // código, nombre, descripción, categoría, marca, costo, precio, popularidad (1-10), vence
        $productos = [
            ['AMG-F01', 'Limpiador facial de arroz 150 ml', 'Gel suave para limpieza diaria, piel mixta', 'Cuidado facial', 'AMEGLOW', 14000, 26900, 8, '2028-03-31'],
            ['AMG-F02', 'Sérum de vitamina C 30 ml', 'Ilumina y unifica el tono de la piel', 'Cuidado facial', 'Kaia Beauty', 28000, 54900, 3, '2027-09-30'],
            ['AMG-F03', 'Crema hidratante de aloe 50 g', 'Hidratación ligera de día y de noche', 'Cuidado facial', 'Andina Natural', 16500, 32900, 7, '2028-01-31'],
            ['AMG-F04', 'Tónico de agua de rosas 200 ml', 'Refresca y equilibra el pH de la piel', 'Cuidado facial', 'Flor de Café', 11000, 22900, 5, '2028-02-29'],
            ['AMG-F05', 'Protector solar FPS 50 60 ml', 'Toque seco, sin color, uso diario', 'Cuidado facial', 'Brisa Caribe', 19000, 38900, 9, '2027-12-31'],
            ['AMG-F06', 'Contorno de ojos de café 15 ml', 'Reduce ojeras y bolsas', 'Cuidado facial', 'Flor de Café', 15000, 29900, 4, '2027-11-30'],
            ['AMG-F07', 'Mascarilla de arcilla verde 100 g', 'Purifica y controla el brillo', 'Cuidado facial', 'Selva Pura', 12000, 24900, 4, '2028-06-30'],
            ['AMG-C01', 'Crema corporal de coco 400 ml', 'Hidratación profunda con aroma a coco', 'Cuidado corporal', 'Brisa Caribe', 13500, 27900, 8, '2028-04-30'],
            ['AMG-C02', 'Aceite corporal de almendras 120 ml', 'Aceite puro para piel seca y estrías', 'Cuidado corporal', 'Andina Natural', 14000, 28900, 5, '2028-05-31'],
            ['AMG-C03', 'Exfoliante de café y panela 250 g', 'Exfoliación corporal suave', 'Cuidado corporal', 'Flor de Café', 12500, 25900, 6, '2027-10-31'],
            ['AMG-C04', 'Jabón artesanal de avena 120 g', 'Hecho a mano, para piel sensible', 'Cuidado corporal', 'Selva Pura', 4500, 9900, 10, '2028-08-31'],
            ['AMG-C05', 'Crema de manos de karité 75 ml', 'Repara manos resecas', 'Cuidado corporal', 'AMEGLOW', 7000, 14900, 7, '2028-03-31'],
            ['AMG-C06', 'Gel de sábila post solar 250 ml', 'Calma la piel después del sol', 'Cuidado corporal', 'Brisa Caribe', 9000, 18900, 5, '2028-01-31'],
            ['AMG-K01', 'Champú de romero 400 ml', 'Fortalece y estimula el crecimiento', 'Cuidado capilar', 'Selva Pura', 13000, 26900, 8, '2028-02-29'],
            ['AMG-K02', 'Acondicionador de aguacate 400 ml', 'Nutre y desenreda', 'Cuidado capilar', 'Andina Natural', 13000, 26900, 6, '2028-02-29'],
            ['AMG-K03', 'Mascarilla capilar de keratina 300 g', 'Tratamiento reparador semanal', 'Cuidado capilar', 'Kaia Beauty', 18000, 36900, 3, '2027-12-31'],
            ['AMG-K04', 'Aceite de argán para puntas 60 ml', 'Controla el frizz y da brillo', 'Cuidado capilar', 'Kaia Beauty', 15500, 31900, 5, '2028-04-30'],
            ['AMG-M01', 'Labial mate tono rosa 4 g', 'Larga duración, acabado mate', 'Maquillaje', 'Kaia Beauty', 9000, 19900, 7, '2028-06-30'],
            ['AMG-M02', 'Labial mate tono rojo 4 g', 'Larga duración, acabado mate', 'Maquillaje', 'Kaia Beauty', 9000, 19900, 6, '2028-06-30'],
            ['AMG-M03', 'Base líquida tono medio 30 ml', 'Cobertura media, acabado natural', 'Maquillaje', 'AMEGLOW', 21000, 42900, 4, '2027-10-31'],
            ['AMG-M04', 'Polvo compacto translúcido 10 g', 'Sella el maquillaje y quita el brillo', 'Maquillaje', 'AMEGLOW', 14000, 28900, 5, '2028-09-30'],
            ['AMG-M05', 'Pestañina de volumen 10 ml', 'Volumen y curvatura, a prueba de agua', 'Maquillaje', 'Kaia Beauty', 12000, 24900, 4, '2027-08-31'],
            ['AMG-U01', 'Esmalte nude 12 ml', 'Secado rápido, alto brillo', 'Uñas', 'AMEGLOW', 4000, 8900, 7, '2028-12-31'],
            ['AMG-U02', 'Esmalte rojo cereza 12 ml', 'Secado rápido, alto brillo', 'Uñas', 'AMEGLOW', 4000, 8900, 6, '2028-12-31'],
            ['AMG-U03', 'Aceite de cutícula 15 ml', 'Suaviza e hidrata cutículas', 'Uñas', 'Andina Natural', 6000, 12900, 4, '2028-05-31'],
            ['AMG-U04', 'Removedor sin acetona 120 ml', 'No reseca las uñas', 'Uñas', 'Brisa Caribe', 4500, 9900, 5, '2028-10-31'],
            ['AMG-P01', 'Splash de vainilla 240 ml', 'Fragancia corporal fresca', 'Fragancias', 'Brisa Caribe', 15000, 32900, 6, '2028-07-31'],
            ['AMG-P02', 'Perfume floral 50 ml', 'Notas de rosa, jazmín y café', 'Fragancias', 'Flor de Café', 38000, 79900, 3, '2029-01-31'],
        ];

        foreach ($productos as [$codigo, $nombre, $descripcion, $categoria, $marca, $costo, $precio, $popularidad, $vence]) {
            $producto = Producto::create([
                'codigo' => $codigo,
                'nombre' => $nombre,
                'descripcion' => $descripcion,
                'fecha_vencimiento' => $vence,
                'img_path' => $this->copiarImagen($codigo),
                'marca_id' => $marcas[$marca],
                'stock' => 0,
                'estado' => 1,
            ]);
            $producto->categorias()->attach($categorias[$categoria]);

            $this->productos[$codigo] = $producto->id;
            $this->catalogo[$codigo] = [$marca, $costo, $precio, $popularidad];
        }
    }

    private function crearClientes(): void
    {
        $cc = $this->documento('CC');
        $nit = $this->documento('NIT');
        $lista = [
            ['Laura Sofía Gómez Rincón', '1.020.456.789', 'Cl. 127 # 19-33, Bogotá', 'natural'],
            ['Valentina Rodríguez Pardo', '1.015.332.874', 'Cra. 7 # 45-12, Bogotá', 'natural'],
            ['María Camila Torres Ruiz', '52.874.106', 'Cl. 63 # 24-50, Bogotá', 'natural'],
            ['Daniela Martínez Ospina', '1.032.489.115', 'Cra. 50 # 128B-20, Bogotá', 'natural'],
            ['Andrea Carolina López Vega', '53.106.442', 'Cl. 26 Sur # 51-14, Bogotá', 'natural'],
            ['Natalia Herrera Castaño', '1.019.876.230', 'Cra. 19 # 82-35, Bogotá', 'natural'],
            ['Juliana Ramírez Quintero', '1.000.235.687', 'Cl. 145 # 12-80, Bogotá', 'natural'],
            ['Paula Andrea Sánchez Mejía', '52.990.318', 'Av. Boyacá # 64-20, Bogotá', 'natural'],
            ['Carolina Jiménez Duarte', '1.026.554.901', 'Cra. 68 # 22-45, Bogotá', 'natural'],
            ['Diana Marcela Rojas Peña', '39.788.452', 'Cl. 170 # 54-60, Bogotá', 'natural'],
            ['Sara Lucía Moreno Cárdenas', '1.010.778.346', 'Cra. 11 # 98-07, Bogotá', 'natural'],
            ['Manuela Castro Bermúdez', '1.034.120.558', 'Cl. 53 # 14-28, Bogotá', 'natural'],
            ['Isabella Vargas Londoño', '1.001.667.932', 'Cra. 30 # 1-45, Bogotá', 'natural'],
            ['Catalina Ortiz Salazar', '52.341.776', 'Cl. 100 # 60-19, Bogotá', 'natural'],
            ['Alejandra Muñoz Restrepo', '1.022.903.441', 'Cra. 9 # 72-81, Bogotá', 'natural'],
            ['Felipe Andrés Cruz Ávila', '80.765.213', 'Cl. 85 # 15-42, Bogotá', 'natural'],
            ['Santiago Pérez Galindo', '1.018.445.672', 'Cra. 24 # 39-16, Bogotá', 'natural'],
            ['Luisa Fernanda Acosta Mora', '1.030.661.209', 'Cl. 39 Sur # 72-30, Bogotá', 'natural'],
            ['Salón de Belleza Divina S.A.S.', '901.388.742-5', 'Cl. 116 # 18-25, Bogotá', 'juridica'],
            ['Spa Aguas Claras S.A.S.', '900.947.215-8', 'Cra. 13 # 63-40, Bogotá', 'juridica'],
        ];

        foreach ($lista as [$nombre, $numero, $direccion, $tipo]) {
            $persona = Persona::create([
                'razon_social' => $nombre,
                'direccion' => $direccion,
                'tipo_persona' => $tipo,
                'documento_id' => $tipo === 'juridica' ? $nit : $cc,
                'numero_documento' => $numero,
                'estado' => 1,
            ]);
            $this->clientes[] = Cliente::create(['persona_id' => $persona->id])->id;
        }
    }

    /**
     * @param  array<string, int>  $proveedores
     */
    private function simularDias(array $proveedores, User $admin, User $vendedor): void
    {
        $factura = (int) DB::table('comprobantes')->where('tipo_comprobante', 'FACTURA')->value('id');
        $ahora = Carbon::now(); // hora real, antes de empezar a mover el reloj
        $hoy = $ahora->copy()->startOfDay();
        $inicio = $hoy->copy()->subDays(self::DIAS);
        $anuladas = 0;

        // Surtido inicial la víspera del primer día
        $this->en($inicio->copy()->subDay()->setTime(15, 0));
        $this->reponer($proveedores, $factura, inicial: true);

        for ($dia = $inicio->copy(); $dia->lte($hoy); $dia->addDay()) {
            $esHoy = $dia->isSameDay($hoy);
            // Hoy solo se vende si ya pasó la hora de abrir (las ventas no pueden quedar en el futuro)
            if ($dia->isSunday() || ($esHoy && $ahora->lt($hoy->copy()->setTime(10, 0)))) {
                continue;
            }
            $numeroDia = (int) $inicio->diffInDays($dia);
            // Dos devoluciones: desde el día 12 y desde el día 30 (si ese día no hay venta con tarjeta, al siguiente)
            $anularHoy = $anuladas < count(array_filter([12, 30], fn ($d) => $numeroDia >= $d));

            // Reposición los lunes de lo que esté por debajo de la mitad
            if ($dia->isMonday() && $numeroDia >= 6) {
                $this->en($dia->copy()->setTime(8, 30));
                Auth::setUser($admin); // las compras las hace el administrador
                $this->reponer($proveedores, $factura, inicial: false, subirPrecios: $numeroDia > 25);
            }

            $cajero = $this->azar(0, 1) ? $vendedor : $admin;
            Auth::setUser($cajero);
            $this->en($dia->copy()->setTime(9, $this->azar(0, 10)));
            $caja = $this->cajas->abrir((float) ($this->azar(10, 20) * 10000), $cajero->id);

            $cuantas = $esHoy ? 3 : ($dia->isSaturday() ? $this->azar(6, 9) : $this->azar(3, 6));
            $tope = $esHoy ? (int) min(600, $hoy->copy()->setTime(9, 0)->diffInMinutes($ahora) - 5) : 600;
            $minutos = $this->horasDeVenta($cuantas, $tope);
            foreach ($minutos as $i => $minuto) {
                $this->en($dia->copy()->setTime(9, 0)->addMinutes($minuto));
                Auth::setUser($this->azar(0, 3) ? $cajero : ($cajero->is($admin) ? $vendedor : $admin));
                $venta = $this->vender($factura);

                // Dos devoluciones en toda la historia: la primera venta con tarjeta de esos días
                if ($venta && $anularHoy && $venta->metodo_pago === 'TARJETA') {
                    $this->en($dia->copy()->setTime(9, 0)->addMinutes($minuto + 25));
                    $this->ventas->anular($venta);
                    $anuladas++;
                    $anularHoy = false;
                }

                if ($i === intdiv(count($minutos), 2) && $this->azar(1, 4) === 1) {
                    $this->retiro($caja);
                }
            }

            if (! $esHoy) {
                $this->en($dia->copy()->setTime(19, $this->azar(30, 50)));
                $esperado = $this->cajas->resumen($caja)['efectivo_esperado'];
                $diferencia = $this->azar(1, 7) === 1 ? $this->azar(-4, 2) * 500 : 0;
                $this->cajas->cerrar($caja, max(0, $esperado + $diferencia));
            }
        }
    }

    /**
     * Minutos desde las 9:00 en que ocurre cada venta, en orden.
     *
     * @return array<int, int>
     */
    private function horasDeVenta(int $cuantas, int $tope): array
    {
        $minutos = [];
        for ($i = 0; $i < $cuantas; $i++) {
            $minutos[] = $this->azar(20, $tope);
        }
        sort($minutos);

        return $minutos;
    }

    private function vender(int $factura): ?Venta
    {
        $lineas = ['producto_id' => [], 'cantidad' => [], 'descuento' => []];
        $elegidos = [];
        $cuantos = [1, 1, 1, 2, 2, 3][$this->azar(0, 5)];

        for ($n = 0; $n < $cuantos; $n++) {
            $codigo = $this->productoAlAzar($elegidos);
            if (! $codigo) {
                break;
            }
            $stock = (int) Producto::whereKey($this->productos[$codigo])->value('stock');
            $cantidad = min($stock, [1, 1, 1, 1, 2, 2, 3][$this->azar(0, 6)]);
            if ($cantidad < 1) {
                continue;
            }
            $elegidos[] = $codigo;
            $lineas['producto_id'][] = $this->productos[$codigo];
            $lineas['cantidad'][] = $cantidad;
            $lineas['descuento'][] = $this->azar(1, 8) === 1 ? $this->azar(1, 4) * 1000 : 0;
        }

        if (! $lineas['producto_id']) {
            return null;
        }

        $metodo = ['EFECTIVO', 'EFECTIVO', 'EFECTIVO', 'EFECTIVO', 'EFECTIVO', 'TARJETA', 'TARJETA', 'TARJETA', 'TRANSFERENCIA', 'TRANSFERENCIA'][$this->azar(0, 9)];

        return $this->ventas->registrar([
            'numero_comprobante' => $this->numero('ventas', 'FV-', $this->consecutivoVenta),
            'cliente_id' => $this->clientes[$this->azar(0, count($this->clientes) - 1)],
            'comprobante_id' => $factura,
            'metodo_pago' => $metodo,
        ], (int) Auth::id(), $lineas);
    }

    /**
     * @param  array<int, string>  $excluir
     */
    private function productoAlAzar(array $excluir): ?string
    {
        $bolsa = [];
        foreach ($this->catalogo as $codigo => [, , , $popularidad]) {
            if (! in_array($codigo, $excluir, true)) {
                $bolsa = array_merge($bolsa, array_fill(0, $popularidad, $codigo));
            }
        }

        return $bolsa ? $bolsa[$this->azar(0, count($bolsa) - 1)] : null;
    }

    /**
     * Compra a cada proveedor lo que le falta a sus productos para llegar a su
     * nivel normal de inventario.
     *
     * @param  array<string, int>  $proveedores
     */
    private function reponer(array $proveedores, int $factura, bool $inicial, bool $subirPrecios = false): void
    {
        $pedidos = [];
        foreach ($this->catalogo as $codigo => [$marca, $costo, $precio, $popularidad]) {
            if (! $inicial && isset(self::SIN_REPOSICION[$codigo])) {
                continue;
            }
            $objetivo = isset(self::SIN_REPOSICION[$codigo]) ? self::SIN_REPOSICION[$codigo] : $popularidad * 3 + 8;
            $stock = (int) Producto::whereKey($this->productos[$codigo])->value('stock');
            if ($stock > $objetivo * 0.5 && ! $inicial) {
                continue;
            }
            $cantidad = $objetivo - $stock;
            if ($cantidad <= 0) {
                continue;
            }
            if ($subirPrecios && in_array($codigo, ['AMG-F05', 'AMG-C01', 'AMG-K01'], true)) {
                $costo = (int) round($costo * 1.06, -2);
                $precio = (int) (round($precio * 1.06, -3) - 100);
                $this->catalogo[$codigo][1] = $costo;
                $this->catalogo[$codigo][2] = $precio;
            }
            $pedidos[$proveedores[$marca]][] = [$this->productos[$codigo], $cantidad, $costo, $precio];
        }

        foreach ($pedidos as $proveedorId => $lineas) {
            $this->compras->registrar([
                'proveedore_id' => $proveedorId,
                'comprobante_id' => $factura,
                'numero_comprobante' => $this->numero('compras', 'FC-', $this->consecutivoCompra),
            ], [
                'producto_id' => array_column($lineas, 0),
                'cantidad' => array_column($lineas, 1),
                'precio_compra' => array_column($lineas, 2),
                'precio_venta' => array_column($lineas, 3),
            ]);
        }
    }

    private function retiro(Caja $caja): void
    {
        [$motivo, $minimo, $maximo] = [
            ['Pago de domicilio', 8, 15],
            ['Compra de bolsas y empaques', 20, 35],
            ['Pago de servicio de aseo', 25, 40],
        ][$this->azar(0, 2)];
        $monto = $this->azar($minimo, $maximo) * 1000;

        if ($monto <= $this->cajas->resumen($caja)['efectivo_esperado']) {
            $this->cajas->retirar($caja, (float) $monto, $motivo);
        }
    }

    private function numero(string $tabla, string $prefijo, int &$consecutivo): string
    {
        do {
            $consecutivo++;
            $numero = $prefijo.str_pad((string) $consecutivo, 6, '0', STR_PAD_LEFT);
        } while (DB::table($tabla)->where('numero_comprobante', $numero)->exists());

        return $numero;
    }

    private function caracteristica(string $nombre, string $descripcion, string $tipo): int
    {
        $modelo = $tipo === 'marca' ? Marca::class : Categoria::class;
        $existente = $modelo::whereHas('caracteristica', fn ($q) => $q->where('nombre', $nombre))->first();
        if ($existente) {
            return $existente->id;
        }

        $caracteristica = Caracteristica::create(['nombre' => $nombre, 'descripcion' => $descripcion, 'estado' => 1]);

        return $modelo::create(['caracteristica_id' => $caracteristica->id])->id;
    }

    private function documento(string $tipo): int
    {
        $id = DB::table('documentos')->where('tipo_documento', $tipo)->value('id');

        return (int) ($id ?? DB::table('documentos')->insertGetId(['tipo_documento' => $tipo, 'created_at' => now(), 'updated_at' => now()]));
    }

    private function copiarImagen(string $codigo): ?string
    {
        $archivo = strtolower($codigo).'.jpg';
        $origen = database_path('demo/productos/'.$archivo);
        if (! is_file($origen)) {
            return null;
        }
        Storage::disk('public')->put('productos/'.$archivo, (string) file_get_contents($origen));

        return $archivo;
    }

    private function en(Carbon $momento): void
    {
        Carbon::setTestNow($momento);
    }

    private function azar(int $minimo, int $maximo): int
    {
        return $this->rng->getInt($minimo, $maximo);
    }
}
