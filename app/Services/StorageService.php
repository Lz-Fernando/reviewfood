<?php

namespace App\Services;

use DomainException;
use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class StorageService
{
    public const DEFAULT_DISK = 'photos';

    public const MAX_SIZE_BYTES = 5 * 1024 * 1024; // 5 MB (RNF-SEG-006)

    /**
     * Mapeamento estrito de MIME real para extensão canônica segura (RNF-SEG-006).
     *
     * @var array<string, string>
     */
    private const ALLOWED_MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Valida MIME real e tamanho pós-compressão, salva com nome UUID aleatório
     * em bucket/disco privado e retorna metadados explícitos (disk + path).
     *
     * @return array{disk: string, path: string, mime_type: string, size_bytes: int}
     */
    public function storePhoto(UploadedFile $file, string $directory, string $disk = self::DEFAULT_DISK): array
    {
        $mimeType = $this->detectRealMimeType($file);
        $extension = self::ALLOWED_MIME_EXTENSIONS[$mimeType] ?? null;

        if ($extension === null) {
            throw new DomainException('Formato de imagem inválido. Envie arquivos JPEG, PNG ou WebP.');
        }

        $sizeBytes = (int) $file->getSize();

        if ($sizeBytes <= 0 || $sizeBytes > self::MAX_SIZE_BYTES) {
            throw new DomainException('A imagem não pode ultrapassar 5 MB.');
        }

        $cleanDirectory = trim($directory, '/');
        $filename = Str::uuid()->toString().'.'.$extension;

        $storedPath = Storage::disk($disk)->putFileAs($cleanDirectory, $file, $filename, [
            'visibility' => 'private',
        ]);

        if (! is_string($storedPath) || $storedPath === '') {
            throw new RuntimeException('Não foi possível armazenar a imagem no momento.');
        }

        return [
            'disk' => $disk,
            'path' => $storedPath,
            'mime_type' => $mimeType,
            'size_bytes' => $sizeBytes,
        ];
    }

    /**
     * Lê diretamente os magic bytes reais do arquivo temporário via finfo,
     * ignorando qualquer extensão/MIME inferido apenas pelo nome do arquivo.
     */
    public function detectRealMimeType(UploadedFile $file): string
    {
        $realPath = $file->getRealPath() ?: $file->getPathname();

        if (is_string($realPath) && $realPath !== '' && is_file($realPath)) {
            $detected = (new finfo(FILEINFO_MIME_TYPE))->file($realPath);
            if (is_string($detected) && $detected !== '') {
                return $detected;
            }
        }

        return (string) $file->getMimeType();
    }

    /**
     * Gera URL temporária assinada (TTL padrão de 15 minutos — RNF-SEG-005).
     * Em driver S3/Supabase usa presigned URL direta; em driver local/testes usa rota web assinada.
     */
    public function temporaryUrl(?string $disk, ?string $path, int $ttlMinutes = 15): ?string
    {
        if ($disk === null || $disk === '' || $path === null || $path === '') {
            return null;
        }

        $expiresAt = now()->addMinutes($ttlMinutes);
        $driver = config("filesystems.disks.{$disk}.driver");

        if ($driver === 's3') {
            return Storage::disk($disk)->temporaryUrl($path, $expiresAt);
        }

        $parameters = [
            'disk' => $disk,
            'path' => $path,
        ];

        $viewerId = auth()->id();
        if ($viewerId !== null) {
            $parameters['uid'] = (string) $viewerId;
        }

        return URL::temporarySignedRoute('media.signed', $expiresAt, $parameters);
    }

    /**
     * Agenda a remoção física do arquivo somente após o commit da transação no banco (RN-034).
     */
    public function deleteAfterCommit(?string $disk, ?string $path): void
    {
        if ($disk === null || $disk === '' || $path === null || $path === '') {
            return;
        }

        DB::afterCommit(function () use ($disk, $path): void {
            $this->deleteNow($disk, $path);
        });
    }

    /**
     * Remove imediatamente um arquivo físico tratando falhas sem interromper o fluxo do usuário.
     */
    public function deleteNow(?string $disk, ?string $path): void
    {
        if ($disk === null || $disk === '' || $path === null || $path === '') {
            return;
        }

        try {
            Storage::disk($disk)->delete($path);
        } catch (Throwable $exception) {
            Log::warning('Failed to delete private media object.', [
                'disk' => $disk,
                'path' => $path,
                'user_id' => auth()->id(),
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
