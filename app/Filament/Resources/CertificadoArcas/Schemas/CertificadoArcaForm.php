<?php

namespace App\Filament\Resources\CertificadoArcas\Schemas;

use App\Dominio\Fiscal\EntornoArca;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CertificadoArcaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('El par que entrega ARCA')
                ->description(
                    'Subí el certificado que devuelve ARCA y la clave privada con la que '.
                    'generaste el pedido. Tienen que ser el par: el sistema lo verifica '.
                    'antes de guardarlos, porque si no coinciden ARCA rechaza el primer '.
                    'comprobante y recién ahí se descubriría.',
                )
                ->schema([
                    Select::make('entorno')
                        ->label('Entorno')
                        ->options([
                            EntornoArca::Homologacion->value => EntornoArca::Homologacion->etiqueta(),
                            EntornoArca::Produccion->value => EntornoArca::Produccion->etiqueta(),
                        ])
                        ->default(EntornoArca::Homologacion->value)
                        ->required()
                        ->helperText('Lo que salga de homologación no tiene validez fiscal.'),

                    FileUpload::make('archivo_certificado')
                        ->label('Certificado (.crt o .pem)')
                        ->acceptedFileTypes(['application/x-x509-ca-cert', 'application/pkix-cert', 'text/plain'])
                        ->storeFiles(false)
                        ->required()
                        ->helperText('Empieza con «-----BEGIN CERTIFICATE-----».'),

                    FileUpload::make('archivo_clave')
                        ->label('Clave privada (.key)')
                        ->storeFiles(false)
                        ->required()
                        ->helperText(
                            'Se guarda cifrada y no se vuelve a mostrar. Guardá una copia '.
                            'en un lugar seguro antes de subirla.',
                        ),
                ])
                ->columns(1),
        ]);
    }
}
