<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Aplica las migraciones nuevas en hosting sin consola (InfinityFree).
 *
 * El despliegue sube los archivos de database/migrations por FTP. En la
 * siguiente visita se compara la lista de archivos con la última aplicada
 * (una "huella" guardada en storage/) y, solo si cambió, se corre
 * `migrate --force` una vez. Mientras la lista no cambie no se toca la base.
 *
 * Se activa con AUTO_MIGRATE=true en el .env del servidor.
 */
class MigracionesAutomaticas
{
    public function __construct(
        private readonly string $carpetaMigraciones,
        private readonly string $archivoHuella,
    ) {}

    public static function desdeConfig(): self
    {
        return new self(database_path('migrations'), storage_path('framework/migraciones.huella'));
    }

    public function huellaActual(): string
    {
        $archivos = glob($this->carpetaMigraciones.'/*.php') ?: [];
        $nombres = array_map('basename', $archivos);
        sort($nombres);

        return md5(implode('|', $nombres));
    }

    public function hayCambios(): bool
    {
        return @file_get_contents($this->archivoHuella) !== $this->huellaActual();
    }

    /**
     * @return bool true si corrió migrate en esta llamada
     */
    public function ejecutarSiHaceFalta(): bool
    {
        if (! $this->hayCambios()) {
            return false;
        }

        // Candado: si otra visita ya está migrando, esta sigue de largo
        $candado = @fopen($this->archivoHuella.'.lock', 'c');
        if ($candado === false || ! flock($candado, LOCK_EX | LOCK_NB)) {
            return false;
        }

        try {
            if (! $this->hayCambios()) {
                return false; // la hizo otra visita mientras esperábamos
            }

            $huella = $this->huellaActual();
            Artisan::call('migrate', [
                '--force' => true,
                '--path' => $this->carpetaMigraciones,
                '--realpath' => true,
            ]);
            Log::info('Migraciones automáticas aplicadas', ['salida' => trim(Artisan::output())]);
            file_put_contents($this->archivoHuella, $huella);

            return true;
        } catch (Throwable $e) {
            // No se guarda la huella: se reintenta en la próxima visita
            report($e);

            return false;
        } finally {
            flock($candado, LOCK_UN);
            fclose($candado);
        }
    }
}
