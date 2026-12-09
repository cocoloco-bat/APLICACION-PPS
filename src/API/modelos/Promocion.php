<?php
/*
Aquí vamos a poner las funciones de crear promociones, aplicarlas y demás.
*/

require_once __DIR__ . '/Bebida.php';

class Promocion
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    /*
     * Crea una promoción.
     * Devuelve el id de la promoción creada.
     */
    public function crear(
        string $codigo,
        string $descripcion,
        string $tipoDescuento,
        float $descuento,
        string $alcanceBebidas,
        ?int $bebidaId,
        ?int $clienteId,
        string $fechaInicio,
        string $fechaFin
    ): int {
        if ($codigo === '') {
            throw new InvalidArgumentException('El código es obligatorio');
        }

        if ($descripcion === '') {
            throw new InvalidArgumentException('La descripción es obligatoria');
        }

        if ($descuento <= 0) {
            throw new InvalidArgumentException('El descuento debe ser mayor que 0');
        }

        if ($tipoDescuento === 'PORCENTAJE' && $descuento > 100) {
            throw new InvalidArgumentException('El descuento porcentual no puede ser mayor que 100');
        }

        if ($alcanceBebidas === 'ESPECIFICA' && $bebidaId === null) {
            throw new InvalidArgumentException('Debes seleccionar una bebida específica');
        }

        if ($alcanceBebidas !== 'ESPECIFICA' && $bebidaId !== null) {
            throw new InvalidArgumentException('No puedes seleccionar una bebida si el alcance no es específica');
        }

        if ($fechaFin < $fechaInicio) {
            throw new InvalidArgumentException('La fecha de fin debe ser posterior o igual a la de inicio');
        }

        if ($bebidaId !== null) {
            $bebidas = new Bebida($this->conexion);
            $bebida = $bebidas->buscar($bebidaId);

            if ($bebida === null) {
                throw new DomainException('La bebida seleccionada no existe');
            }
        }

        $consulta = $this->conexion->prepare(
            "INSERT INTO promociones
            (codigo, descripcion, tipo_descuento, descuento, bebida_id,
            alcance_bebidas, cliente_id, fecha_inicio, fecha_fin, estado)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'ACTIVA')"
        );

        $consulta->execute([
            $codigo,
            $descripcion,
            $tipoDescuento,
            $descuento,
            $bebidaId,
            $alcanceBebidas,
            $clienteId,
            $fechaInicio,
            $fechaFin
        ]);

        return (int) $this->conexion->lastInsertId();
    }

    /*
     * Comprueba si una promoción se puede aplicar.
     * Devuelve los datos de la promoción.
     */
    public function aplicar(string $codigo): array
    {
        $consulta = $this->conexion->prepare(
            "SELECT * FROM promociones WHERE codigo = ?"
        );

        $consulta->execute([$codigo]);

        $promocion = $consulta->fetch();

        if ($promocion === false) {
            throw new DomainException('El código introducido no existe');
        }

        if ($promocion['estado'] !== 'ACTIVA') {
            throw new DomainException('Esta promoción no está activa');
        }

        if (date('Y-m-d H:i:s') < $promocion['fecha_inicio']) {
            throw new DomainException('Esta promoción todavía no ha empezado');
        }

        if (date('Y-m-d H:i:s') > $promocion['fecha_fin']) {
            throw new DomainException('Esta promoción ya ha finalizado');
        }

        $tipoDescuento = $promocion['tipo_descuento'];
        $descuento = (float) $promocion['descuento'];

        if ($tipoDescuento === 'PORCENTAJE') {
            $descuentoTexto = $descuento . '%';
        } else {
            $descuentoTexto = number_format($descuento, 2) . ' €';
        }

        return [
            'descripcion' => $promocion['descripcion'],
            'tipo_descuento' => $tipoDescuento,
            'descuento' => $descuentoTexto,
            'alcance_bebidas' => $promocion['alcance_bebidas'],
            'bebida_id' => $promocion['bebida_id'],
            'cliente_id' => $promocion['cliente_id']
        ];
    }
}
?>