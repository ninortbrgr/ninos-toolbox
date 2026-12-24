<?php
declare(strict_types=1);

const IMAGE_MAX_BYTES = 2 * 1024 * 1024;
const IMAGE_TYPES = [
    'image/png' => 'png',
    'image/jpeg' => 'jpg',
    'image/webp' => 'webp',
    'image/gif' => 'gif',
];

/** Prüft das hochgeladene Bild. Rückgabe: Fehlermeldung oder null. */
function image_error(string $field): ?string
{
    $file = $_FILES[$field] ?? null;
    if (!$file || is_array($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > IMAGE_MAX_BYTES) {
        return 'Das Bild ist zu groß (höchstens 2 MB).';
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return 'Das Bild konnte nicht hochgeladen werden. Versuch es noch einmal.';
    }
    return image_type($file['tmp_name']) ? null : 'Bitte ein Bild als PNG, JPG, WebP oder GIF wählen.';
}

function image_type(string $path): ?string
{
    $type = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    return isset(IMAGE_TYPES[$type]) && @getimagesize($path) ? $type : null;
}

/** Speichert ein zuvor mit image_error() geprüftes Bild. */
function store_image(string $field): ?string
{
    $file = $_FILES[$field] ?? null;
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $name = bin2hex(random_bytes(16)) . '.' . IMAGE_TYPES[image_type($file['tmp_name'])];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        throw new RuntimeException('Bild konnte nicht gespeichert werden.');
    }
    return $name;
}

function delete_image(?string $name): void
{
    if ($name) {
        @unlink(UPLOAD_DIR . '/' . basename($name));
    }
}

/**
 * Speichert einen Eintrag samt Bildwechsel: $save bekommt den neuen Bildnamen.
 * Das alte Bild verschwindet erst, wenn die Datenbank den neuen Stand hat.
 */
function save_with_image(?string $oldImage, callable $save): void
{
    $uploaded = store_image('image');
    $image = $uploaded ?? (post('remove_image') === '1' ? null : $oldImage);
    try {
        transaction(fn() => $save($image));
    } catch (Throwable $error) {
        delete_image($uploaded);
        throw $error;
    }
    if ($image !== $oldImage) {
        delete_image($oldImage);
    }
}
