<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Serviço centralizado e escalável de mídia de produtos.
 * - Disco configurável via `PRODUCT_IMAGES_DISK` (padrão `public`; pronto para S3/R2).
 * - Redimensiona e otimiza imagens automaticamente via PHP GD (máx. 800x800 em WebP/JPEG).
 * - Remove arquivos antigos órfãos ao trocar foto ou excluir produto.
 */
class ProductImageService
{
    private const MAX_DIMENSAO = 800;
    private const MAX_DIMENSAO_LOGO = 512;
    private const MAX_DIMENSAO_MOTOBOY = 400;
    private const MAX_DIMENSAO_USUARIO = 400;

    public function disco(): string
    {
        return (string) config('filesystems.product_images_disk', 'public');
    }

    public function armazenar(UploadedFile $arquivo, ?string $imagemAnteriorUrl = null): string
    {
        $disco = $this->disco();
        $otimizado = $this->otimizarComGd($arquivo, self::MAX_DIMENSAO, false);

        if ($otimizado !== null) {
            $caminhoRelativo = 'produtos/' . Str::uuid()->toString() . '.' . $otimizado['ext'];
            Storage::disk($disco)->put($caminhoRelativo, $otimizado['bytes']);
        } else {
            $caminhoRelativo = $arquivo->store('produtos', $disco);
        }

        $novaUrl = $this->gerarUrlPublica($disco, $caminhoRelativo);

        if ($imagemAnteriorUrl && $imagemAnteriorUrl !== $novaUrl) {
            $this->removerSeEnviada($imagemAnteriorUrl);
        }

        return $novaUrl;
    }

    /**
     * Armazena a logo da empresa em `loja/` preservando transparência PNG (máx. 512x512).
     */
    public function armazenarLogo(UploadedFile $arquivo, ?string $logoAnteriorUrl = null): string
    {
        $disco = $this->disco();
        $otimizado = $this->otimizarComGd($arquivo, self::MAX_DIMENSAO_LOGO, true);

        if ($otimizado !== null) {
            $caminhoRelativo = 'loja/logo-' . Str::uuid()->toString() . '.' . $otimizado['ext'];
            Storage::disk($disco)->put($caminhoRelativo, $otimizado['bytes']);
        } else {
            $caminhoRelativo = $arquivo->store('loja', $disco);
        }

        $novaUrl = $this->gerarUrlPublica($disco, $caminhoRelativo);

        if ($logoAnteriorUrl && $logoAnteriorUrl !== $novaUrl) {
            $this->removerSeEnviada($logoAnteriorUrl);
        }

        return $novaUrl;
    }

    /**
     * Armazena a foto do motoboy em `motoboys/` (máx. 400x400 otimizada) e remove a foto anterior.
     */
    public function armazenarFotoMotoboy(UploadedFile $arquivo, ?string $fotoAnteriorUrl = null): string
    {
        $disco = $this->disco();
        $otimizado = $this->otimizarComGd($arquivo, self::MAX_DIMENSAO_MOTOBOY, false);

        if ($otimizado !== null) {
            $caminhoRelativo = 'motoboys/mot-' . Str::uuid()->toString() . '.' . $otimizado['ext'];
            Storage::disk($disco)->put($caminhoRelativo, $otimizado['bytes']);
        } else {
            $caminhoRelativo = $arquivo->store('motoboys', $disco);
        }

        $novaUrl = $this->gerarUrlPublica($disco, $caminhoRelativo);

        if ($fotoAnteriorUrl && $fotoAnteriorUrl !== $novaUrl) {
            $this->removerSeEnviada($fotoAnteriorUrl);
        }

        return $novaUrl;
    }

    /**
     * Armazena a foto do usuário em `usuarios/` (máx. 400x400 otimizada) e remove a foto anterior.
     */
    public function armazenarFotoUsuario(UploadedFile $arquivo, ?string $fotoAnteriorUrl = null): string
    {
        $disco = $this->disco();
        $otimizado = $this->otimizarComGd($arquivo, self::MAX_DIMENSAO_USUARIO, false);

        if ($otimizado !== null) {
            $caminhoRelativo = 'usuarios/use-' . Str::uuid()->toString() . '.' . $otimizado['ext'];
            Storage::disk($disco)->put($caminhoRelativo, $otimizado['bytes']);
        } else {
            $caminhoRelativo = $arquivo->store('usuarios', $disco);
        }

        $novaUrl = $this->gerarUrlPublica($disco, $caminhoRelativo);

        if ($fotoAnteriorUrl && $fotoAnteriorUrl !== $novaUrl) {
            $this->removerSeEnviada($fotoAnteriorUrl);
        }

        return $novaUrl;
    }

    public function excluirArquivoAnteriorAoTrocar(?string $urlAnterior, ?string $urlNova): void
    {
        if ($urlAnterior && $urlAnterior !== $urlNova) {
            $this->removerSeEnviada($urlAnterior);
        }
    }

    public function removerSeEnviada(?string $url): void
    {
        if (! $url) {
            return;
        }

        // Nunca remove ilustrações SVG padrão em /images/ ou /icons/
        if (str_starts_with($url, '/images/') || str_starts_with($url, '/icons/')) {
            return;
        }

        $caminhoRelativo = null;
        if (
            str_starts_with($url, '/storage/produtos/')
            || str_starts_with($url, '/storage/loja/')
            || str_starts_with($url, '/storage/motoboys/')
            || str_starts_with($url, '/storage/usuarios/')
        ) {
            $caminhoRelativo = substr($url, strlen('/storage/'));
        } else {
            foreach (['/produtos/', '/loja/', '/motoboys/', '/usuarios/'] as $prefixo) {
                $pos = strpos($url, $prefixo);
                if ($pos !== false) {
                    $caminhoRelativo = ltrim(substr($url, $pos), '/');
                    break;
                }
            }
        }

        if ($caminhoRelativo && Storage::disk($this->disco())->exists($caminhoRelativo)) {
            Storage::disk($this->disco())->delete($caminhoRelativo);
        }
    }

    private function gerarUrlPublica(string $disco, string $caminhoRelativo): string
    {
        if ($disco === 'public') {
            return '/storage/' . ltrim($caminhoRelativo, '/');
        }

        return Storage::disk($disco)->url($caminhoRelativo);
    }

    /**
     * Redimensiona proporcionalmente via GD.
     * Quando `$preservarPng` é true (logos), gera PNG preservando 100% da transparência alfa.
     *
     * @return array{bytes: string, ext: string}|null
     */
    private function otimizarComGd(UploadedFile $arquivo, int $maxDimensao, bool $preservarPng): ?array
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        $raw = @file_get_contents($arquivo->getRealPath());
        if ($raw === false) {
            return null;
        }

        $origem = @imagecreatefromstring($raw);
        if (! $origem) {
            return null;
        }

        $origW = imagesx($origem);
        $origH = imagesy($origem);
        if ($origW <= 0 || $origH <= 0) {
            imagedestroy($origem);
            return null;
        }

        $escala = min(1.0, $maxDimensao / max($origW, $origH));
        $destW = max(1, (int) round($origW * $escala));
        $destH = max(1, (int) round($origH * $escala));

        $canvas = imagecreatetruecolor($destW, $destH);
        if (! $canvas) {
            imagedestroy($origem);
            return null;
        }

        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparente = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
        imagefilledrectangle($canvas, 0, 0, $destW, $destH, $transparente);
        imagecopyresampled($canvas, $origem, 0, 0, 0, 0, $destW, $destH, $origW, $origH);

        ob_start();
        if ($preservarPng && function_exists('imagepng')) {
            $ok = imagepng($canvas, null, 6);
            $ext = 'png';
        } elseif (function_exists('imagewebp')) {
            $ok = imagewebp($canvas, null, 82);
            $ext = 'webp';
        } else {
            $ok = imagejpeg($canvas, null, 85);
            $ext = 'jpg';
        }
        $bytes = ob_get_clean();

        imagedestroy($origem);
        imagedestroy($canvas);

        if (! $ok || ! is_string($bytes) || $bytes === '') {
            return null;
        }

        return ['bytes' => $bytes, 'ext' => $ext];
    }
}
