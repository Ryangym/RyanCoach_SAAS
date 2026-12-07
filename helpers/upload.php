<?php
/**
 * ============================================================================
 *  helpers/upload.php — Validação segura de upload de imagens
 * ============================================================================
 *  Antes, o sistema só olhava a extensão do arquivo (ex: "foto.jpg"), o que
 *  permite enviar um .php renomeado. Aqui a gente confere o CONTEÚDO real
 *  com finfo e ainda reescreve a imagem se o GD estiver disponível.
 *
 *  Uso:
 *      require_once __DIR__ . '/../helpers/upload.php';
 *      $ext = validarImagemUpload($_FILES['foto'], 5 * 1024 * 1024);
 * ============================================================================
 */

if (!function_exists('validarImagemUpload')) {

    /**
     * Valida um arquivo de imagem recebido por upload.
     *
     * @param array $arquivo Item de $_FILES (ex: $_FILES['foto'])
     * @param int   $tamanho_max Tamanho máximo em bytes
     * @return string Extensão segura já normalizada ('jpg','png','gif','webp')
     * @throws Exception Com mensagem amigável quando o arquivo é inválido
     */
    function validarImagemUpload($arquivo, $tamanho_max = 5242880)
    {
        if (!is_array($arquivo) || !isset($arquivo['error'])) {
            throw new Exception('Nenhum arquivo recebido.');
        }

        if ($arquivo['error'] === UPLOAD_ERR_NO_FILE) {
            throw new Exception('Nenhum arquivo enviado.');
        }

        if ($arquivo['error'] === UPLOAD_ERR_INI_SIZE || $arquivo['error'] === UPLOAD_ERR_FORM_SIZE) {
            throw new Exception('Arquivo muito grande.');
        }

        if ($arquivo['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Erro no upload. Tente novamente.');
        }

        if (!is_uploaded_file($arquivo['tmp_name'])) {
            throw new Exception('Arquivo inválido.');
        }

        if ((int) $arquivo['size'] > $tamanho_max) {
            $mb = round($tamanho_max / 1048576, 1);
            throw new Exception("Arquivo maior que {$mb}MB.");
        }

        // --- CONFERE O CONTEÚDO REAL (não a extensão) ---
        $mime = '';
        if (class_exists('finfo')) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string) $finfo->file($arquivo['tmp_name']);
        } else {
            // Fallback raro (finfo desabilitado)
            $info = @getimagesize($arquivo['tmp_name']);
            $mime = $info['mime'] ?? '';
        }

        $mapa = [
            'image/jpeg' => 'jpg',
            'image/pjpeg' => 'jpg',
            'image/png'  => 'png',
            'image/gif'  => 'gif',
            'image/webp' => 'webp',
        ];

        if (!isset($mapa[$mime])) {
            throw new Exception('Formato inválido. Envie JPG, PNG, GIF ou WEBP.');
        }

        return $mapa[$mime];
    }

    /**
     * Reescreve a imagem (se o GD estiver disponível) para remover qualquer
     * conteúdo estranho embutido no arquivo. Se não der, mantém o original.
     *
     * @return bool true se a imagem foi reprocessada
     */
    function reprocessarImagem($caminho, $ext)
    {
        if (!function_exists('imagecreatefromjpeg')) {
            return false;
        }

        $img = false;
        switch ($ext) {
            case 'jpg':
                $img = @imagecreatefromjpeg($caminho);
                break;
            case 'png':
                $img = @imagecreatefrompng($caminho);
                break;
            case 'gif':
                $img = @imagecreatefromgif($caminho);
                break;
            case 'webp':
                if (function_exists('imagecreatefromwebp')) {
                    $img = @imagecreatefromwebp($caminho);
                }
                break;
        }

        if (!$img) {
            return false;
        }

        switch ($ext) {
            case 'jpg':
                imagejpeg($img, $caminho, 88);
                break;
            case 'png':
                imagepng($img, $caminho, 8);
                break;
            case 'gif':
                imagegif($img, $caminho);
                break;
            case 'webp':
                if (function_exists('imagewebp')) {
                    imagewebp($img, $caminho, 85);
                }
                break;
        }

        imagedestroy($img);
        return true;
    }
}
