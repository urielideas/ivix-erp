<?php

namespace App\Filament\Resources\CertificadoArcas\Pages;

use App\Dominio\Fiscal\Acciones\CargarCertificadoArca;
use App\Dominio\Fiscal\EntornoArca;
use App\Dominio\Fiscal\Excepciones\CertificadoInvalido;
use App\Filament\Resources\CertificadoArcas\CertificadoArcaResource;
use App\Models\Fiscal\Empresa;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class CreateCertificadoArca extends CreateRecord
{
    protected static string $resource = CertificadoArcaResource::class;

    public function getTitle(): string
    {
        return 'Cargar el certificado de ARCA';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $empresa = Empresa::actual();

        if ($empresa === null) {
            throw ValidationException::withMessages([
                'data.entorno' => 'Primero hay que cargar los datos de la empresa.',
            ]);
        }

        try {
            return app(CargarCertificadoArca::class)->handle(
                empresa: $empresa,
                certificado: $this->contenidoDe($data['archivo_certificado']),
                clavePrivada: $this->contenidoDe($data['archivo_clave']),
                entorno: EntornoArca::from($data['entorno']),
            );
        } catch (CertificadoInvalido $problema) {
            // El mensaje del dominio ya explica qué pasa y qué hacer: se
            // muestra tal cual en lugar de un «datos inválidos» genérico.
            Notification::make()
                ->title('No se pudo cargar el certificado')
                ->body($problema->getMessage())
                ->danger()
                ->persistent()
                ->send();

            throw ValidationException::withMessages([
                'data.archivo_certificado' => $problema->getMessage(),
            ]);
        }
    }

    /**
     * El archivo llega como subida temporal; lo que hace falta es su texto.
     *
     * @param  mixed  $archivo
     */
    private function contenidoDe($archivo): string
    {
        if (is_array($archivo)) {
            $archivo = reset($archivo);
        }

        if ($archivo instanceof TemporaryUploadedFile) {
            return (string) $archivo->get();
        }

        return (string) $archivo;
    }
}
